<?php

namespace app\job;

use app\model\Order;
use app\model\OrderHistory;
use app\model\PayOrder;
use app\model\PayOrderHistory;
use Exception;
use think\facade\Log;
use think\facade\Db;
use think\queue\Job;

class OrderMigration
{
    /**
     * fire是消息队列默认调用的方法
     * @param Job $job 当前的任务对象
     * @param array|mixed $data 发布任务时自定义的数据
     */
    public function fire(Job $job, $data)
    {
        Log::channel('job')->info('开始执行订单迁移任务: ' . json_encode($data));
        
        // 检查任务重试次数
        if ($job->attempts() >= 5) {
            Log::channel('job')->error("订单迁移任务重试次数超限，停止执行");
            $job->delete(); // 删除任务
            return;
        }

        try {
            // 执行业务处理
            if ($this->doMigration($data)) {
                $job->delete(); // 任务执行成功后删除
                Log::channel('job')->info("订单迁移任务执行成功并删除");
            } else {
                Log::channel('job')->error("订单迁移任务执行失败，准备重试");
                
                // 计算重试延迟时间
                $delay = $this->calculateRetryDelay($job->attempts());
                $job->release($delay);
            }
        } catch (Exception $e) {
            Log::channel('job')->error('订单迁移任务异常: ' . $e->getMessage());
            
            // 计算重试延迟时间
            $delay = $this->calculateRetryDelay($job->attempts());
            $job->release($delay);
        }
    }

    /**
     * 执行订单迁移
     */
    private function doMigration($data)
    {
        $targetDate = $data['target_date'] ?? $this->getTargetDate();
        $batchSize = $data['batch_size'] ?? 1000;
        $migrationType = $data['type'] ?? 'all'; // all, order, payorder
        
        // 修改逻辑：迁移30天前的数据，而不是指定日期当天的数据
        $cutoffTime = $targetDate . ' 00:00:00';
        
        Log::channel('job')->info("开始迁移30天前数据: 创建时间 < {$cutoffTime}, 类型: {$migrationType}");
        
        $totalMoved = 0;
        
        // 迁移代收订单
        if ($migrationType === 'all' || $migrationType === 'order') {
            $orderCount = $this->moveOrdersToHistory($cutoffTime, $batchSize);
            $totalMoved += $orderCount;
            Log::channel('job')->info("代收订单迁移完成: {$orderCount}条");
        }
        
        // 迁移代付订单
        if ($migrationType === 'all' || $migrationType === 'payorder') {
            $payOrderCount = $this->movePayOrdersToHistory($cutoffTime, $batchSize);
            $totalMoved += $payOrderCount;
            Log::channel('job')->info("代付订单迁移完成: {$payOrderCount}条");
        }
        
        Log::channel('job')->info("迁移完成: 总共迁移 {$totalMoved} 条记录");
        
        return true;
    }
    
    /**
     * 迁移代收订单到历史表
     */
    private function moveOrdersToHistory($cutoffTime, $batchSize)
    {
        $movedCount = 0;
        
        // 分批查询需要迁移的订单（迁移所有30天前的订单，不管状态如何）
        $orders = Order::where('created_at', '<', $cutoffTime)
                      ->limit($batchSize)
                      ->select();
        
        if ($orders->isEmpty()) {
            Log::channel('job')->info("代收订单: 没有需要迁移的数据");
            return 0;
        }
        
        Log::channel('job')->info("代收订单: 找到{$orders->count()}条需要迁移的数据");
        
        // 开始事务
        Db::startTrans();
        
        try {
            foreach ($orders as $order) {
                // 1. 检查历史表是否已存在该订单
                $existingHistory = OrderHistory::where('out_trade_no', $order->out_trade_no)->find();
                if ($existingHistory) {
                    Log::channel('job')->info("代收订单: 订单 {$order->out_trade_no} 已存在于历史表，直接删除原表数据");
                    $order->delete();
                    $movedCount++;
                    continue;
                }
                
                // 2. 插入到历史表
                $historyData = $order->toArray();
                unset($historyData['id']); // 移除主键，让历史表自动生成
                $historyData['migrated_at'] = date('Y-m-d H:i:s'); // 记录迁移时间
                
                OrderHistory::create($historyData);
                
                // 3. 删除原表数据（节省存储空间）
                $order->delete();
                
                $movedCount++;
            }
            
            Db::commit();
            Log::channel('job')->info("代收订单: 成功迁移{$movedCount}条");
            
        } catch (Exception $e) {
            Db::rollback();
            Log::channel('job')->error("代收订单迁移失败: " . $e->getMessage());
            throw $e;
        }
        
        return $movedCount;
    }
    
    /**
     * 迁移代付订单到历史表
     */
    private function movePayOrdersToHistory($cutoffTime, $batchSize)
    {
        $movedCount = 0;
        
        // 分批查询需要迁移的代付订单（迁移所有30天前的订单，不管状态如何）
        $payOrders = PayOrder::where('created_at', '<', $cutoffTime)
                            ->limit($batchSize)
                            ->select();
        
        if ($payOrders->isEmpty()) {
            Log::channel('job')->info("代付订单: 没有需要迁移的数据");
            return 0;
        }
        
        Log::channel('job')->info("代付订单: 找到{$payOrders->count()}条需要迁移的数据");
        
        // 开始事务
        Db::startTrans();
        
        try {
            foreach ($payOrders as $payOrder) {
                // 1. 检查历史表是否已存在该订单
                $existingHistory = PayOrderHistory::where('out_trade_no', $payOrder->out_trade_no)->find();
                if ($existingHistory) {
                    Log::channel('job')->info("代付订单: 订单 {$payOrder->out_trade_no} 已存在于历史表，直接删除原表数据");
                    $payOrder->delete();
                    $movedCount++;
                    continue;
                }
                
                // 2. 插入到历史表
                $historyData = $payOrder->toArray();
                unset($historyData['id']);
                $historyData['migrated_at'] = date('Y-m-d H:i:s');
                
                PayOrderHistory::create($historyData);
                
                // 3. 删除原表数据（节省存储空间）
                $payOrder->delete();
                
                $movedCount++;
            }
            
            Db::commit();
            Log::channel('job')->info("代付订单: 成功迁移{$movedCount}条");
            
        } catch (Exception $e) {
            Db::rollback();
            Log::channel('job')->error("代付订单迁移失败: " . $e->getMessage());
            throw $e;
        }
        
        return $movedCount;
    }
    
    /**
     * 统一按30天前迁移
     */
    private function getTargetDate()
    {
        // 统一按30天前迁移，不管是否是月初
        $targetDate = date('Y-m-d', strtotime('-30 days'));
        
        Log::channel('job')->info("统一迁移策略: 30天前={$targetDate}");
        
        return $targetDate;
    }
    
    /**
     * 计算重试延迟时间（秒）
     * 优化策略：前3次快速重试，后面逐渐延长
     */
    private function calculateRetryDelay($attempts)
    {
        $delays = [
            1 => 60,    // 第1次重试：1分钟后
            2 => 300,   // 第2次重试：5分钟后
            3 => 900,   // 第3次重试：15分钟后
            4 => 1800,  // 第4次重试：30分钟后
        ];
        
        return $delays[$attempts] ?? 3600; // 默认1小时
    }

    /**
     * 任务失败回调
     */
    public function failed($data)
    {
        Log::channel('job')->error('订单迁移任务达到最大重试次数后失败: ' . json_encode($data));
    }
}
