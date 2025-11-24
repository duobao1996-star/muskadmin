<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\model\Order;
use app\model\OrderHistory;
use app\model\PayOrder;
use app\model\PayOrderHistory;
use think\facade\Log;
use think\facade\Db;

class MoveOrdersToHistory extends Command
{
    protected function configure()
    {
        $this->setName('orders:move-to-history')
             ->setDescription('将指定日期的订单移动到历史表')
             ->addOption('date', 'd', \think\console\input\Option::VALUE_OPTIONAL, '指定迁移日期，格式：Y-m-d，默认为昨天')
             ->addOption('days-ago', null, \think\console\input\Option::VALUE_OPTIONAL, '迁移多少天前的数据，如：7表示迁移7天前的数据')
             ->addOption('type', 't', \think\console\input\Option::VALUE_OPTIONAL, '迁移类型：all|order|payorder，默认为all')
             ->addOption('dry-run', null, \think\console\input\Option::VALUE_NONE, '试运行模式，不实际迁移数据');
    }

    protected function execute(Input $input, Output $output)
    {
        $type = $input->getOption('type') ?: 'all';
        $dryRun = $input->getOption('dry-run');
        $daysAgo = $input->getOption('days-ago');
        
        // 处理迁移日期
        if ($daysAgo) {
            $date = date('Y-m-d', strtotime("-{$daysAgo} days"));
            $startTime = $date . ' 00:00:00';
            $endTime = $date . ' 23:59:59';
            $output->writeln("迁移 {$daysAgo} 天前的数据");
        } else {
            $date = $input->getOption('date') ?: date('Y-m-d', strtotime('-1 day'));
            $startTime = $date . ' 00:00:00';
            $endTime = $date . ' 23:59:59';
            $output->writeln("迁移指定日期的数据");
        }
        
        $output->writeln("开始迁移订单到历史表...");
        $output->writeln("迁移日期: {$date}");
        $output->writeln("迁移类型: {$type}");
        $output->writeln("试运行模式: " . ($dryRun ? '是' : '否'));
        
        // 验证日期格式
        if (!$this->validateDate($date)) {
            $output->writeln("<error>日期格式错误，请使用 Y-m-d 格式</error>");
            return 1;
        }
        
        $output->writeln("时间范围: {$startTime} 到 {$endTime}");
        
        try {
            // 开始事务
            Db::startTrans();
            
            $totalMoved = 0;
            
            // 迁移代收订单
            if ($type === 'all' || $type === 'order') {
                $movedOrders = $this->moveOrdersToHistory($startTime, $endTime, $dryRun);
                $totalMoved += $movedOrders;
                $output->writeln("代收订单迁移完成，共迁移 {$movedOrders} 条");
            }
            
            // 迁移代付订单
            if ($type === 'all' || $type === 'payorder') {
                $movedPayOrders = $this->movePayOrdersToHistory($startTime, $endTime, $dryRun);
                $totalMoved += $movedPayOrders;
                $output->writeln("代付订单迁移完成，共迁移 {$movedPayOrders} 条");
            }
            
            if (!$dryRun) {
                Db::commit();
                $output->writeln("<info>迁移成功完成，共迁移 {$totalMoved} 条记录</info>");
                Log::info("订单迁移完成", [
                    'date' => $date,
                    'type' => $type,
                    'total_moved' => $totalMoved
                ]);
            } else {
                Db::rollback();
                $output->writeln("<info>试运行完成，共将迁移 {$totalMoved} 条记录</info>");
            }
            
            return 0;
            
        } catch (\Exception $e) {
            Db::rollback();
            $output->writeln("<error>迁移失败: " . $e->getMessage() . "</error>");
            Log::error("订单迁移失败", [
                'date' => $date,
                'type' => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
    
    /**
     * 迁移代收订单
     */
    private function moveOrdersToHistory($startTime, $endTime, $dryRun = false)
    {
        $output = $this->output;
        
        // 查询需要迁移的订单（只迁移已完成的订单）
        $orders = Order::where('created_at', '>=', $startTime)
                      ->where('created_at', '<=', $endTime)
                      ->where('status', 'finished') // 只迁移已完成订单
                      ->select();
        
        $count = $orders->count();
        $output->writeln("找到 {$count} 条代收订单需要迁移");
        
        if ($count === 0) {
            return 0;
        }
        
        if ($dryRun) {
            $output->writeln("试运行模式：将迁移以下订单");
            foreach ($orders as $order) {
                $output->writeln("  - 订单ID: {$order->id}, 订单号: {$order->out_trade_no}, 状态: {$order->status}");
            }
            return $count;
        }
        
        // 分批处理，避免内存溢出
        $movedCount = 0;
        $orders->chunk(1000, function($chunk) use (&$movedCount, $output) {
            foreach ($chunk as $order) {
                try {
                    // 插入到历史表
                    OrderHistory::create($order->toArray());
                    
                    // 删除原记录
                    $order->delete();
                    
                    $movedCount++;
                    
                    if ($movedCount % 100 === 0) {
                        $output->writeln("已迁移 {$movedCount} 条代收订单...");
                    }
                    
                } catch (\Exception $e) {
                    $output->writeln("<error>迁移订单 {$order->id} 失败: " . $e->getMessage() . "</error>");
                    Log::error("迁移订单失败", [
                        'order_id' => $order->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        });
        
        return $movedCount;
    }
    
    /**
     * 迁移代付订单
     */
    private function movePayOrdersToHistory($startTime, $endTime, $dryRun = false)
    {
        $output = $this->output;
        
        // 查询需要迁移的代付订单（迁移所有30天前的订单，不管状态如何）
        $cutoffTime = date('Y-m-d H:i:s', strtotime('-30 days'));
        $payOrders = PayOrder::where('created_at', '<', $cutoffTime)
                           ->select();
        
        $count = $payOrders->count();
        $output->writeln("找到 {$count} 条代付订单需要迁移");
        
        if ($count === 0) {
            return 0;
        }
        
        if ($dryRun) {
            $output->writeln("试运行模式：将迁移以下代付订单");
            foreach ($payOrders as $order) {
                $output->writeln("  - 订单ID: {$order->id}, 订单号: {$order->out_trade_no}, 状态: {$order->status}");
            }
            return $count;
        }
        
        // 分批处理
        $movedCount = 0;
        foreach ($payOrders as $order) {
            try {
                // 插入到历史表
                PayOrderHistory::create($order->toArray());
                
                // 删除原记录
                $order->delete();
                
                $movedCount++;
                
                if ($movedCount % 100 === 0) {
                    $output->writeln("已迁移 {$movedCount} 条代付订单...");
                }
                
            } catch (\Exception $e) {
                $output->writeln("<error>迁移代付订单 {$order->id} 失败: " . $e->getMessage() . "</error>");
                Log::error("迁移代付订单失败", [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return $movedCount;
    }
    
    /**
     * 验证日期格式
     */
    private function validateDate($date)
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
