<?php

namespace app\api\controller;

use app\factory\Tgchat;
use app\model\Admin;
use app\model\Dashboard;
use app\model\Mch;
use app\model\MchDaycout;
use app\model\MoneyLog;
use app\model\PayOrder;
use app\tgbot\logic\Action;
use app\job\AdminReportJob;

class Report
{

//http://jc.musk.org/api/report/adminReport
    public function adminReport()
    {

        $list = Admin::where('status', '1')->column('name,role,ip');
        $string = "";
        foreach ($list as $k => $v) {
            $string .= "管理登录名称:" . $v['name'] . ", 角色:" . $v['role'] . '  IP:' . $v['ip'] . PHP_EOL . PHP_EOL;
        }
        dump($string);

        $chatId = Tgchat::getWarnChatId(0, Tgchat::TYPE_YUJJIN);
        Action::sendMessage($string, $chatId);


    }

    public function index()
    {
        $resData = [];
        $countArray = [];
        $countArray['get']['today_sum_num'] = $this->getBaseOrderModel()->count();
        $countArray['get']['today_sum_money'] = $this->getBaseOrderModel()->sum('total_fee');

        $countArray['get']['today_pending_num'] = $this->getBaseOrderModel()->where('status', \app\model\Order::STATUS_PAYING)->count();
        $countArray['get']['today_pending_money'] = $this->getBaseOrderModel()->where('status', \app\model\Order::STATUS_PAYING)->sum('total_fee');
        $countArray['get']['today_ok_num'] = $this->getBaseOrderModel()->where('status', \app\model\Order::STATUS_FINISH)->count();
        $countArray['get']['today_ok_money'] = $this->getBaseOrderModel()->where('status', \app\model\Order::STATUS_FINISH)->sum('total_fee');

        $countArray['out']['today_sum_num'] = $this->getBasePayOrderModel()->count();
        $countArray['out']['today_sum_money'] = $this->getBasePayOrderModel()->sum('order_fee');

        $countArray['out']['today_pending_num'] = $this->getBasePayOrderModel()->where('status', PayOrder::STATUS_PAYING)->count();
        $countArray['out']['today_pending_money'] = $this->getBasePayOrderModel()->where('status', PayOrder::STATUS_PAYING)->sum('order_fee');
        $countArray['out']['today_ok_num'] = $this->getBasePayOrderModel()->whereIn('status', [
            PayOrder::STATUS_PAYED,
            PayOrder::STATUS_FINISH
        ])->count();
        $countArray['out']['today_ok_money'] = $this->getBasePayOrderModel()->whereIn('status', [
            PayOrder::STATUS_PAYED,
            PayOrder::STATUS_FINISH
        ])->sum('order_fee');


        $getData = $countArray['get'];
        $getData['type'] = 'get';
        $getData['created_at'] = date('Y-m-d H:i:s');
        Dashboard::insert($getData);

        $outData = $countArray['out'];
        $outData['type'] = 'out';
        $outData['created_at'] = date('Y-m-d H:i:s');
        Dashboard::insert($outData);


        if ($countArray['get']['today_sum_num'] > 0) {
            $countArray['get']['day_lv'] = $countArray['get']['today_ok_num'] / $countArray['get']['today_sum_num'] * 100;

        } else {
            $countArray['get']['day_lv'] = 0;
        }

        if ($countArray['out']['today_sum_num'] > 0) {
            $countArray['out']['day_lv'] = $countArray['out']['today_ok_num'] / $countArray['out']['today_sum_num'] * 100;

        } else {
            $countArray['out']['day_lv'] = 0;
        }

        $countArray['get']['day_lv'] = sprintf('%.2f%%', $countArray['get']['day_lv']);
        $countArray['out']['day_lv'] = sprintf('%.2f%%', $countArray['out']['day_lv']);

        $resData['count'] = $countArray;

        $time = date('Y-m-d H:i:s');
        $string = <<<DOC
{$time}
========================
代收
订单总数:{$countArray['get']['today_sum_num']}
订单金额:{$countArray['get']['today_sum_money']}
待支付总数:{$countArray['get']['today_pending_num']}
待支付金额:{$countArray['get']['today_pending_money']}
成功总数:{$countArray['get']['today_ok_num']}
成功金额:{$countArray['get']['today_ok_money']}
成功率:{$countArray['get']['day_lv']}
==========================
代付
订单总数:{$countArray['out']['today_sum_num']}
订单金额:{$countArray['out']['today_sum_money']}
待支付总数:{$countArray['out']['today_pending_num']}
待支付金额:{$countArray['out']['today_pending_money']}
成功总数:{$countArray['out']['today_ok_num']}
成功金额:{$countArray['out']['today_ok_money']}
成功率:{$countArray['out']['day_lv']}

DOC;

        $chatId = Tgchat::getWarnChatId(0, Tgchat::TYPE_YUJJIN);
        Action::sendMessage($string, $chatId);

        $this->dbCount();
        return $string;
    }

    private function getBaseOrderModel($mchId = null)
    {
        $orderModel = new \app\model\Order();
        if ($mchId) {
            $orderModel = $orderModel->where('mch_id', $mchId);
        }
        $orderModel = $orderModel->whereDay('created_at');
        return $orderModel;
    }

    private function getBasePayOrderModel($mchId = null)
    {
        $payModel = new PayOrder();
        if ($mchId) {
            $payModel = $payModel->where('mch_id', $mchId);
        }
        $payModel = $payModel->whereDay('created_at');
        return $payModel;
    }

    public function dbCount()
    {
        $orderCount = (new \app\model\Order())->count();
        $payOrderCount = (new PayOrder())->count();
        $moneyLogCount = (new MoneyLog())->count();

        $chatId = Tgchat::getWarnChatId(9, Tgchat::TYPE_YUJJIN);
        $string = <<<DOC
代收表总条数：{$orderCount}
代付表总条数：{$payOrderCount}
资金表总条数：{$moneyLogCount}
DOC;
        Action::sendMessage($string, $chatId);
        return $string;
    }

    public function saveTodb()
    {
        // 添加执行锁，防止并发执行
        $lockKey = 'report_saveTodb_lock';
        $redis = \app\factory\RedisFactory::getClient();
        
        if (!$redis->set($lockKey, 1, 'EX', 300, 'NX')) {
            return json(makeErrorData([], 'Statistics task is already running, please wait'));
        }
        
        try {
            $startTime = microtime(true);
            
            // 清理旧数据（超过2天的）
            $deletedCount = MchDaycout::delOldData();
            
            // 获取今天有订单的商户ID列表
            $mchIds = \app\model\Order::whereDay('created_at')
                ->limit(1000)
                ->distinct(true)
                ->column('mch_id');
            
            if (empty($mchIds)) {
                $redis->del($lockKey);
                return json(makeSuccessData([
                    'status' => 'success',
                    'total_merchants' => 0,
                    'message' => 'No merchants with orders today'
                ], 'No data to process'));
            }
            
            $totalMch = count($mchIds);
            $successCount = 0;
            $errorCount = 0;
            
            // 优化：批量查询所有商户的统计数据（一次SQL完成）
            $today = date('Y-m-d');
            $daishouStats = $this->batchQueryOrderStats($mchIds, $today);
            $daifuStats = $this->batchQueryPayOrderStats($mchIds, $today);
            
            // 批量处理数据库更新
            \think\facade\Db::startTrans();
            try {
                foreach ($mchIds as $mchId) {
                    try {
                        // 从批量查询结果中获取数据
                        $daishouData = $daishouStats[$mchId] ?? $this->getEmptyStats();
                        $daifuData = $daifuStats[$mchId] ?? $this->getEmptyStats();
                        
                        // 计算成功率
                        $daishouData['day_lv'] = $daishouData['today_sum_num'] > 0 
                            ? ($daishouData['today_ok_num'] / $daishouData['today_sum_num'] * 100) 
                            : 0;
                        $daifuData['day_lv'] = $daifuData['today_sum_num'] > 0 
                            ? ($daifuData['today_ok_num'] / $daifuData['today_sum_num'] * 100) 
                            : 0;
                        
                        // 更新商户表（合并为一次UPDATE）
                        Mch::where('id', $mchId)->update([
                            'daishou_chenglv' => $daishouData['day_lv'],
                            'daifu_chenglve' => $daifuData['day_lv']
                        ]);
                        
                        // 检查今天是否已有记录，决定插入或更新
                        $this->saveOrUpdateDaycout($mchId, $daishouData, MchDaycout::TYPE_DAISHOU, $today);
                        $this->saveOrUpdateDaycout($mchId, $daifuData, MchDaycout::TYPE_DAIFU, $today);
                        
                        $successCount++;
                    } catch (\Exception $e) {
                        $errorCount++;
                        \think\facade\Log::error("商户 {$mchId} 统计数据更新失败: " . $e->getMessage());
                    }
                }
                
                \think\facade\Db::commit();
            } catch (\Exception $e) {
                \think\facade\Db::rollback();
                throw $e;
            }
            
            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);
            
            $result = [
                'status' => 'success',
                'total_merchants' => $totalMch,
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'deleted_old_records' => $deletedCount,
                'execution_time' => $executionTime . 's',
                'executed_at' => date('Y-m-d H:i:s')
            ];
            
            return json(makeSuccessData($result, 'Statistics completed'));
            
        } finally {
            // 释放锁
            $redis->del($lockKey);
        }
    }

    /**
     * 批量查询代收订单统计数据（一次SQL完成）
     * @param array $mchIds 商户ID数组
     * @param string $today 今天的日期 Y-m-d
     * @return array 以mch_id为键的统计数据数组
     */
    private function batchQueryOrderStats($mchIds, $today)
    {
        if (empty($mchIds)) {
            return [];
        }
        
        $placeholders = implode(',', array_fill(0, count($mchIds), '?'));
        
        // 一次SQL查询获取所有商户的所有统计数据
        $sql = "
            SELECT 
                mch_id,
                COUNT(*) as today_sum_num,
                COALESCE(SUM(total_fee), 0) as today_sum_money,
                COUNT(CASE WHEN status = 1 THEN 1 END) as today_pending_num,
                COALESCE(SUM(CASE WHEN status = 1 THEN total_fee ELSE 0 END), 0) as today_pending_money,
                COUNT(CASE WHEN status IN (2,3) THEN 1 END) as today_ok_num,
                COALESCE(SUM(CASE WHEN status IN (2,3) THEN total_fee ELSE 0 END), 0) as today_ok_money
            FROM `order`
            WHERE mch_id IN ($placeholders)
              AND DATE(created_at) = ?
            GROUP BY mch_id
        ";
        
        $params = array_merge($mchIds, [$today]);
        $results = \think\facade\Db::query($sql, $params);
        
        $stats = [];
        foreach ($results as $row) {
            $stats[$row['mch_id']] = [
                'today_sum_num' => (float)$row['today_sum_num'],
                'today_sum_money' => (float)$row['today_sum_money'],
                'today_pending_num' => (float)$row['today_pending_num'],
                'today_pending_money' => (float)$row['today_pending_money'],
                'today_ok_num' => (float)$row['today_ok_num'],
                'today_ok_money' => (float)$row['today_ok_money'],
            ];
        }
        
        return $stats;
    }

    /**
     * 批量查询代付订单统计数据（一次SQL完成）
     * @param array $mchIds 商户ID数组
     * @param string $today 今天的日期 Y-m-d
     * @return array 以mch_id为键的统计数据数组
     */
    private function batchQueryPayOrderStats($mchIds, $today)
    {
        if (empty($mchIds)) {
            return [];
        }
        
        $placeholders = implode(',', array_fill(0, count($mchIds), '?'));
        
        $sql = "
            SELECT 
                mch_id,
                COUNT(*) as today_sum_num,
                COALESCE(SUM(order_fee), 0) as today_sum_money,
                COUNT(CASE WHEN status = 1 THEN 1 END) as today_pending_num,
                COALESCE(SUM(CASE WHEN status = 1 THEN order_fee ELSE 0 END), 0) as today_pending_money,
                COUNT(CASE WHEN status IN (2,3) THEN 1 END) as today_ok_num,
                COALESCE(SUM(CASE WHEN status IN (2,3) THEN order_fee ELSE 0 END), 0) as today_ok_money
            FROM pay_order
            WHERE mch_id IN ($placeholders)
              AND DATE(created_at) = ?
            GROUP BY mch_id
        ";
        
        $params = array_merge($mchIds, [$today]);
        $results = \think\facade\Db::query($sql, $params);
        
        $stats = [];
        foreach ($results as $row) {
            $stats[$row['mch_id']] = [
                'today_sum_num' => (float)$row['today_sum_num'],
                'today_sum_money' => (float)$row['today_sum_money'],
                'today_pending_num' => (float)$row['today_pending_num'],
                'today_pending_money' => (float)$row['today_pending_money'],
                'today_ok_num' => (float)$row['today_ok_num'],
                'today_ok_money' => (float)$row['today_ok_money'],
            ];
        }
        
        return $stats;
    }

    /**
     * 获取空统计数据
     * @return array
     */
    private function getEmptyStats()
    {
        return [
            'today_sum_num' => 0,
            'today_sum_money' => 0,
            'today_pending_num' => 0,
            'today_pending_money' => 0,
            'today_ok_num' => 0,
            'today_ok_money' => 0,
        ];
    }

    /**
     * 保存或更新统计数据（检查是否存在今天的数据）
     * @param int $mchId 商户ID
     * @param array $data 统计数据
     * @param string $type 类型 daishou/daifu
     * @param string $today 今天的日期 Y-m-d
     */
    private function saveOrUpdateDaycout($mchId, $data, $type, $today)
    {
        // 检查今天是否已有记录
        $existing = MchDaycout::where('mch_id', $mchId)
            ->where('type', $type)
            ->whereDay('created_at', $today)
            ->findOrEmpty();
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['mch_id'] = $mchId;
        $data['type'] = $type;
        
        if ($existing->isEmpty()) {
            // 不存在，插入新记录
            MchDaycout::insert($data);
        } else {
            // 存在，更新记录
            $data['updated_at'] = date('Y-m-d H:i:s');
            MchDaycout::where('id', $existing->id)->update($data);
        }
    }

    public function actionToDd($mchId)
    {
        // 修复：每次查询都使用全新的模型实例，避免查询对象复用导致的条件叠加问题
        // 使用whereDay保持与其他商户的一致性，但确保每次查询都是独立的
        
        // 代收订单统计
        $countArray['get']['today_sum_num'] = (new \app\model\Order())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->count();
        
        $countArray['get']['today_sum_money'] = (new \app\model\Order())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->sum('total_fee');

        $countArray['get']['today_pending_num'] = (new \app\model\Order())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->where('status', \app\model\Order::STATUS_PAYING)
            ->count();
        
        $countArray['get']['today_pending_money'] = (new \app\model\Order())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->where('status', \app\model\Order::STATUS_PAYING)
            ->sum('total_fee');
        
        $countArray['get']['today_ok_num'] = (new \app\model\Order())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->where('status', \app\model\Order::STATUS_FINISH)
            ->count();
        
        $countArray['get']['today_ok_money'] = (new \app\model\Order())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->where('status', \app\model\Order::STATUS_FINISH)
            ->sum('total_fee');

        // 代付订单统计
        $countArray['out']['today_sum_num'] = (new PayOrder())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->count();
        
        $countArray['out']['today_sum_money'] = (new PayOrder())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->sum('order_fee');

        $countArray['out']['today_pending_num'] = (new PayOrder())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->where('status', PayOrder::STATUS_PAYING)
            ->count();
        
        $countArray['out']['today_pending_money'] = (new PayOrder())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->where('status', PayOrder::STATUS_PAYING)
            ->sum('order_fee');
        
        $countArray['out']['today_ok_num'] = (new PayOrder())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->whereIn('status', [
                PayOrder::STATUS_PAYED,
                PayOrder::STATUS_FINISH
            ])
            ->count();
        
        $countArray['out']['today_ok_money'] = (new PayOrder())
            ->where('mch_id', $mchId)
            ->whereDay('created_at')
            ->whereIn('status', [
                PayOrder::STATUS_PAYED,
                PayOrder::STATUS_FINISH
            ])
            ->sum('order_fee');


        if ($countArray['get']['today_sum_num'] > 0) {
            $countArray['get']['day_lv'] = $countArray['get']['today_ok_num'] / $countArray['get']['today_sum_num'] * 100;

        } else {
            $countArray['get']['day_lv'] = 0;
        }

        if ($countArray['out']['today_sum_num'] > 0) {
            $countArray['out']['day_lv'] = $countArray['out']['today_ok_num'] / $countArray['out']['today_sum_num'] * 100;

        } else {
            $countArray['out']['day_lv'] = 0;
        }
        Mch::where('id', $mchId)->update(['daishou_chenglv' => $countArray['get']['day_lv']]);
        Mch::where('id', $mchId)->update(['daifu_chenglve' => $countArray['out']['day_lv']]);
        MchDaycout::addLog($countArray['get'], $mchId, MchDaycout::TYPE_DAISHOU);
        MchDaycout::addLog($countArray['out'], $mchId, MchDaycout::TYPE_DAIFU);


    }


     /**
     * 后台用户报告推送 - 定时任务专用
     * http://api.zhrgkj.com/api/report/adminUserReport
     */
    public function adminUserReport()
    {
        try {
            // 创建管理员报告任务实例并执行
            $job = new AdminReportJob();
            $job->execute();
            
            return json([
                'status' => 'success',
                'message' => '后台用户报告推送成功',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
        } catch (\Exception $e) {
            return json([
                'status' => 'error',
                'message' => '后台用户报告推送失败: ' . $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ], 500);
        }
    }
}
