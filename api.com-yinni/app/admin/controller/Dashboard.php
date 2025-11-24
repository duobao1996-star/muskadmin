<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminLoginLog;
use think\facade\Cache;

class Dashboard extends AdminBase
{

    public function index()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('dashboard');
        
        \think\facade\Log::info("Dashboard index方法被调用 - refresh=" . input('refresh', false));
        \think\facade\Log::info("Dashboard index - role={$this->role}, admin_id={$this->admin_id}, mch_id=" . ($this->mch_id ?? 'null'));
        
        $resData = [];

        if ($this->isEmployee()) {
            $resData['last_login_info'] = AdminLoginLog::where('admin_id', $this->admin_id)->order('id desc')->limit(1)->find();
            $resData['google_bind_at'] = Admin::where('id', $this->admin_id)->value('google_bind_at');
            // 强制使用实时计算，确保数据实时性
            $countArray = $this->dealGetCount(input('refresh', false));
        } else {
            // 区分主商户和子账号
            if ($this->role === 'mch_child') {
                // 子账号：查询子账号的谷歌绑定状态
                $resData['last_login_info'] = \app\model\LoginLog::where('mch_id', $this->mch_id)->order('id desc')->limit(1)->find();
                $resData['google_bind_at'] = \app\model\MchChild::where('id', $this->mch_id)->value('google_bind_at');
            } else {
                // 主商户：查询主商户的谷歌绑定状态
                $resData['last_login_info'] = \app\model\LoginLog::where('mch_id', $this->mch_id)->order('id desc')->limit(1)->find();
                $resData['google_bind_at'] = \app\model\Mch::where('id', $this->mch_id)->value('google_bind_at');
            }
            $countArray = $this->dealGetCount();
        }

        $resData['count'] = $countArray;
        return json(makeSuccessData($resData, '数据获取成功'));
    }


    private function dealGetCount($forceRefresh = false)
    {
        // 生成缓存键
        $cacheKey = 'dashboard_stats:' . $this->role . ':' . ($this->mch_id ?? 'admin') . ':' . date('Y-m-d');
        
        // 如果不是强制刷新，尝试从缓存获取（缓存10分钟）
        if (!$forceRefresh) {
            $cachedData = \think\facade\Cache::get($cacheKey);
            if (!empty($cachedData)) {
                \think\facade\Log::info("Dashboard从缓存获取数据: role={$this->role}, mch_id=" . ($this->mch_id ?? 'admin'));
                return $cachedData;
            }
        }
        
        // 检查数据量（仅用于日志记录）
        $dataVolume = $this->checkDataVolume();
        \think\facade\Log::info("Dashboard数据量检查: role={$this->role}, mch_id=" . ($this->mch_id ?? 'admin') . ", volume={$dataVolume}");
        
        $countArray = [];
        
        // 获取基础查询条件
        $today = date('Y-m-d');
        $startTime = $today . ' 00:00:00';
        $endTime = $today . ' 23:59:59';
        
        \think\facade\Log::info("Dashboard查询时间范围: {$startTime} 到 {$endTime}");
        
        // 使用优化的分组查询方式，性能更好
        try {
            // 尝试取消查询超时限制（仅对order表）
            try {
                \think\facade\Db::execute("SET SESSION max_execution_time = 0");
            } catch (\Exception $e) {
                \think\facade\Log::warning("无法取消查询超时: " . $e->getMessage());
            }
            
            // 构建WHERE条件
            $whereConditions = $this->buildWhereConditions($startTime, $endTime);
            
            // 代收订单统计 - 使用统计表优化
            try {
                $orderTotalSql = "SELECT COUNT(*) as total_count, COALESCE(SUM(o.total_fee), 0) as total_money FROM `order` o WHERE {$whereConditions['order']}";
                $orderTotal = \think\facade\Db::query($orderTotalSql)[0] ?? [];
            } catch (\Exception $e) {
                \think\facade\Log::error("代收总数查询失败: " . $e->getMessage() . " | 堆栈: " . $e->getTraceAsString());
                $orderTotal = ['total_count' => 0, 'total_money' => 0, '_error' => $e->getMessage()];
            }
            
            try {
                $orderPendingSql = "SELECT COUNT(*) as count, COALESCE(SUM(o.total_fee), 0) as money FROM `order` o WHERE {$whereConditions['order']} AND o.status = " . \app\model\Order::STATUS_PAYING;
                $orderPending = \think\facade\Db::query($orderPendingSql)[0] ?? [];
            } catch (\Exception $e) {
                \think\facade\Log::error("代收待支付查询失败: " . $e->getMessage());
                $orderPending = ['count' => 0, 'money' => 0, '_error' => $e->getMessage()];
            }
            
            try {
                // 代收订单成功状态包括：2(支付成功)和3(业务处理完成)
                $orderOkSql = "SELECT COUNT(*) as count, COALESCE(SUM(o.total_fee), 0) as money FROM `order` o WHERE {$whereConditions['order']} AND o.status IN (" . \app\model\Order::STATUS_PAYED . "," . \app\model\Order::STATUS_FINISH . ")";
                $orderOk = \think\facade\Db::query($orderOkSql)[0] ?? [];
            } catch (\Exception $e) {
                \think\facade\Log::error("代收成功查询失败: " . $e->getMessage());
                $orderOk = ['count' => 0, 'money' => 0, '_error' => $e->getMessage()];
            }
            
            $countArray['get']['today_sum_num'] = intval($orderTotal['total_count'] ?? 0);
            $countArray['get']['today_sum_money'] = $orderTotal['total_money'] ?? 0;
            $countArray['get']['today_pending_num'] = intval($orderPending['count'] ?? 0);
            $countArray['get']['today_pending_money'] = $orderPending['money'] ?? 0;
            $countArray['get']['today_ok_num'] = intval($orderOk['count'] ?? 0);
            $countArray['get']['today_ok_money'] = $orderOk['money'] ?? 0;
            
            // 如果有错误，添加调试信息
            if (isset($orderTotal['_error']) || isset($orderPending['_error']) || isset($orderOk['_error'])) {
                $countArray['get']['_debug_error'] = '代收查询部分失败 - 总数:' . ($orderTotal['_error'] ?? 'ok') . ', 待支付:' . ($orderPending['_error'] ?? 'ok') . ', 成功:' . ($orderOk['_error'] ?? 'ok');
            }
            
            // 代付订单统计
            try {
                $payOrderTotalSql = "SELECT COUNT(*) as total_count, COALESCE(SUM(po.order_fee), 0) as total_money FROM `pay_order` po WHERE {$whereConditions['pay_order']}";
                $payOrderTotal = \think\facade\Db::query($payOrderTotalSql)[0] ?? [];
            } catch (\Exception $e) {
                \think\facade\Log::error("代付总数查询失败: " . $e->getMessage());
                $payOrderTotal = ['total_count' => 0, 'total_money' => 0];
            }
            
            try {
                $payOrderPendingSql = "SELECT COUNT(*) as count, COALESCE(SUM(po.order_fee), 0) as money FROM `pay_order` po WHERE {$whereConditions['pay_order']} AND po.status = " . \app\model\PayOrder::STATUS_PAYING;
                $payOrderPending = \think\facade\Db::query($payOrderPendingSql)[0] ?? [];
            } catch (\Exception $e) {
                \think\facade\Log::error("代付待支付查询失败: " . $e->getMessage());
                $payOrderPending = ['count' => 0, 'money' => 0];
            }
            
            try {
                $payOrderOkSql = "SELECT COUNT(*) as count, COALESCE(SUM(po.order_fee), 0) as money FROM `pay_order` po WHERE {$whereConditions['pay_order']} AND po.status IN (" . \app\model\PayOrder::STATUS_PAYED . "," . \app\model\PayOrder::STATUS_FINISH . ")";
                $payOrderOk = \think\facade\Db::query($payOrderOkSql)[0] ?? [];
            } catch (\Exception $e) {
                \think\facade\Log::error("代付成功查询失败: " . $e->getMessage());
                $payOrderOk = ['count' => 0, 'money' => 0];
            }
            
            $countArray['out']['today_sum_num'] = intval($payOrderTotal['total_count'] ?? 0);
            $countArray['out']['today_sum_money'] = $payOrderTotal['total_money'] ?? 0;
            $countArray['out']['today_pending_num'] = intval($payOrderPending['count'] ?? 0);
            $countArray['out']['today_pending_money'] = $payOrderPending['money'] ?? 0;
            $countArray['out']['today_ok_num'] = intval($payOrderOk['count'] ?? 0);
            $countArray['out']['today_ok_money'] = $payOrderOk['money'] ?? 0;
            
            // 代收订单通道类型统计
            try {
                $countArray['get']['channel_types'] = $this->getOrderChannelTypeStats($whereConditions['order']);
            } catch (\Exception $e) {
                \think\facade\Log::error("代收订单通道类型统计失败: " . $e->getMessage());
                $countArray['get']['channel_types'] = [];
            }
            
            // 代付订单通道类型统计
            try {
                $countArray['out']['channel_types'] = $this->getPayOrderChannelTypeStats($whereConditions['pay_order']);
            } catch (\Exception $e) {
                \think\facade\Log::error("代付订单通道类型统计失败: " . $e->getMessage());
                $countArray['out']['channel_types'] = [];
            }
            
        } catch (\Exception $e) {
            // 如果查询出错，记录错误并返回零数据
            \think\facade\Log::error('Dashboard统计查询失败: ' . $e->getMessage());
            \think\facade\Log::error('Dashboard统计查询失败 - 堆栈: ' . $e->getTraceAsString());
            
            // 返回零数据，包含调试信息
            $countArray = [
                'get' => [
                    'today_sum_num' => 0,
                    'today_sum_money' => 0,
                    'today_pending_num' => 0,
                    'today_pending_money' => 0,
                    'today_ok_num' => 0,
                    'today_ok_money' => 0,
                    'day_lv' => '0.00%',
                    'channel_types' => [],
                    '_debug_error' => '查询异常: ' . $e->getMessage() . ' | 文件: ' . $e->getFile() . ' | 行号: ' . $e->getLine()
                ],
                'out' => [
                    'today_sum_num' => 0,
                    'today_sum_money' => 0,
                    'today_pending_num' => 0,
                    'today_pending_money' => 0,
                    'today_ok_num' => 0,
                    'today_ok_money' => 0,
                    'day_lv' => '0.00%',
                    'channel_types' => [],
                    '_debug_error' => '查询异常: ' . $e->getMessage() . ' | 文件: ' . $e->getFile() . ' | 行号: ' . $e->getLine()
                ]
            ];
            return $countArray;
        }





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
        
        // 确保通道类型统计字段存在
        if (!isset($countArray['get']['channel_types'])) {
            $countArray['get']['channel_types'] = [];
        }
        if (!isset($countArray['out']['channel_types'])) {
            $countArray['out']['channel_types'] = [];
        }
        
        // 缓存统计结果（10分钟）
        \think\facade\Cache::set($cacheKey, $countArray, 600);
        
        \think\facade\Log::info("Dashboard查询结果: " . json_encode($countArray, JSON_UNESCAPED_UNICODE));
        
        // 添加调试信息（仅在开发环境）
        if (config('app.app_debug')) {
            $countArray['get']['_debug_info'] = "查询成功 - 时间范围: {$startTime} 到 {$endTime}, 角色: {$this->role}";
            $countArray['out']['_debug_info'] = "查询成功 - 时间范围: {$startTime} 到 {$endTime}, 角色: {$this->role}";
        }
        
        return $countArray;
    }

    /**
     * 构建WHERE查询条件
     */
    private function buildWhereConditions($startTime, $endTime)
    {
        $conditions = [];
        
        // 代收订单条件 - 添加表别名o.，因为后续会用于JOIN查询
        $orderConditions = ["o.created_at >= '{$startTime}'", "o.created_at <= '{$endTime}'"];
        if ($this->role == 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            if (!empty($mchIds)) {
                $mchIdsStr = implode(',', $mchIds);
                $orderConditions[] = "o.mch_id IN ({$mchIdsStr})";
            } else {
                $orderConditions[] = "1=0"; // 没有商户ID，返回空结果
            }
        } elseif ($this->role == 'mch') {
            $orderConditions[] = "o.mch_id = {$this->mch_id}";
        } elseif ($this->role == 'mch_child') {
            // 子账户只能看所属主商户的订单
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $orderConditions[] = "o.mch_id = {$mchChild->mch_id}";
            } else {
                $orderConditions[] = "1=0"; // 没有找到子账户或主商户ID，返回空结果
            }
        }

        $conditions['order'] = implode(' AND ', $orderConditions);
        
        // 代付订单条件 - 添加表别名po.，因为后续会用于JOIN查询
        $payOrderConditions = ["po.created_at >= '{$startTime}'", "po.created_at <= '{$endTime}'"];
        if ($this->role == 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            if (!empty($mchIds)) {
                $mchIdsStr = implode(',', $mchIds);
                $payOrderConditions[] = "po.mch_id IN ({$mchIdsStr})";
            } else {
                $payOrderConditions[] = "1=0"; // 没有商户ID，返回空结果
            }
        } elseif ($this->role == 'mch') {
            $payOrderConditions[] = "po.mch_id = {$this->mch_id}";
        }elseif ($this->role == 'mch_child') {
            // 子账户只能看所属主商户的代付订单
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $payOrderConditions[] = "po.mch_id = {$mchChild->mch_id}";
            } else {
                $payOrderConditions[] = "1=0"; // 没有找到子账户或主商户ID，返回空结果
            }
        }
        $conditions['pay_order'] = implode(' AND ', $payOrderConditions);
        
        return $conditions;
    }

    /**
     * 检查今日数据量（优化版本）
     */
    private function checkDataVolume()
    {
        try {
            $today = date('Y-m-d');
            $startTime = $today . ' 00:00:00';
            $endTime = $today . ' 23:59:59';
            
            // 构建WHERE条件（考虑角色过滤）
            $whereConditions = $this->buildWhereConditions($startTime, $endTime);
            
            // 使用原生SQL查询，性能更好
            $orderCount = \think\facade\Db::query("
                SELECT COUNT(*) as count FROM `order` o
                WHERE {$whereConditions['order']}
            ")[0]['count'] ?? 0;
            
            $payOrderCount = \think\facade\Db::query("
                SELECT COUNT(*) as count FROM `pay_order` po
                WHERE {$whereConditions['pay_order']}
            ")[0]['count'] ?? 0;
            
            return $orderCount + $payOrderCount;
        } catch (\Exception $e) {
            \think\facade\Log::error('检查数据量失败: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * 降级策略：返回简化的统计数据
     */
    private function getDegradedStats()
    {
        $countArray = [
            'get' => [
                'today_sum_num' => 0,
                'today_sum_money' => 0,
                'today_pending_num' => 0,
                'today_pending_money' => 0,
                'today_ok_num' => 0,
                'today_ok_money' => 0,
                'day_lv' => '0.00%'
            ],
            'out' => [
                'today_sum_num' => 0,
                'today_sum_money' => 0,
                'today_pending_num' => 0,
                'today_pending_money' => 0,
                'today_ok_num' => 0,
                'today_ok_money' => 0,
                'day_lv' => '0.00%'
            ]
        ];
        
        // 尝试从预计算表获取数据（仅管理员使用）
        if ($this->isEmployee()) {
            try {
                $dashboardData = \app\model\Dashboard::where(['type' => 'get'])->order('id desc')->find();
                if ($dashboardData) {
                    $countArray['get'] = $dashboardData->toArray();
                    // 实时计算 day_lv，因为数据库表中没有这个字段
                    if ($countArray['get']['today_sum_num'] > 0) {
                        $countArray['get']['day_lv'] = $countArray['get']['today_ok_num'] / $countArray['get']['today_sum_num'] * 100;
                    } else {
                        $countArray['get']['day_lv'] = 0;
                    }
                    $countArray['get']['day_lv'] = sprintf('%.2f%%', $countArray['get']['day_lv']);
                }
                
                $dashboardData = \app\model\Dashboard::where(['type' => 'out'])->order('id desc')->find();
                if ($dashboardData) {
                    $countArray['out'] = $dashboardData->toArray();
                    // 实时计算 day_lv，因为数据库表中没有这个字段
                    if ($countArray['out']['today_sum_num'] > 0) {
                        $countArray['out']['day_lv'] = $countArray['out']['today_ok_num'] / $countArray['out']['today_sum_num'] * 100;
                    } else {
                        $countArray['out']['day_lv'] = 0;
                    }
                    $countArray['out']['day_lv'] = sprintf('%.2f%%', $countArray['out']['day_lv']);
                }
            } catch (\Exception $e) {
                \think\facade\Log::error('降级策略获取数据失败: ' . $e->getMessage());
            }
        }
        
        return $countArray;
    }

    private function getBaseOrderModel()
    {
        $orderModel = new \app\model\Order();
        
        // 使用更精确的时间范围，避免whereDay的性能问题
        $today = date('Y-m-d');
        $startTime = $today . ' 00:00:00';
        $endTime = $today . ' 23:59:59';

        if ($this->role == 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $orderModel = $orderModel->whereBetweenTime('created_at', $startTime, $endTime)->whereIn('mch_id', $mchIds);
        } else {
            if ($this->role == 'mch') {
                $orderModel = $orderModel->whereBetweenTime('created_at', $startTime, $endTime)->where('mch_id', $this->mch_id);
            } else {
                $orderModel = $orderModel->whereBetweenTime('created_at', $startTime, $endTime);
            }
        }
        return $orderModel;
    }

    private function getBasePayOrderModel()
    {
        $payModel = new \app\model\PayOrder();
        
        // 使用更精确的时间范围，避免whereDay的性能问题
        $today = date('Y-m-d');
        $startTime = $today . ' 00:00:00';
        $endTime = $today . ' 23:59:59';
        
        if ($this->role == 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $payModel = $payModel->whereBetweenTime('created_at', $startTime, $endTime)->whereIn('mch_id', $mchIds);
        } else {
            if ($this->role == 'mch') {
                $payModel = $payModel->whereBetweenTime('created_at', $startTime, $endTime)->where('mch_id', $this->mch_id);
            } else {
                $payModel = $payModel->whereBetweenTime('created_at', $startTime, $endTime);
            }
        }
        return $payModel;
    }
    private function dealAdminGetCount()
    {

        $countArray =[];
        $countArray['get'] = \app\model\Dashboard::where(['type' => 'get'])->order('id desc')->find()->toArray();
        $countArray['out'] = \app\model\Dashboard::where(['type' => 'out'])->order('id desc')->find()->toArray();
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
        return $countArray;
    }

    /**
     * 获取通道类型统计数据
     * @param string $type 类型：'get' 代收订单，'out' 代付订单
     * @param string $startTime 开始时间
     * @param string $endTime 结束时间
     * @return array 通道类型统计数组
     */
    public function getChannelTypeStats($type = 'get', $startTime = null, $endTime = null)
    {
        try {
            // 如果没有指定时间，使用今天
            if (empty($startTime) || empty($endTime)) {
                $today = date('Y-m-d');
                $startTime = $today . ' 00:00:00';
                $endTime = $today . ' 23:59:59';
            }
            
            // 构建WHERE条件
            $whereConditions = $this->buildWhereConditions($startTime, $endTime);
            
            if ($type === 'get') {
                // 代收订单按通道类型统计
                return $this->getOrderChannelTypeStats($whereConditions['order']);
            } else {
                // 代付订单按通道类型统计
                return $this->getPayOrderChannelTypeStats($whereConditions['pay_order']);
            }
        } catch (\Exception $e) {
            \think\facade\Log::error("获取通道类型统计失败 - type: {$type}, 错误: " . $e->getMessage());
            \think\facade\Log::error("获取通道类型统计失败堆栈: " . $e->getTraceAsString());
            // 抛出异常，让上层能捕获到详细错误
            throw $e;
        }
    }

    /**
     * 获取代收订单按通道类型统计（优化版本：分离查询提升性能）
     * @param string $whereCondition WHERE条件
     * @return array 通道类型统计数组
     */
    private function getOrderChannelTypeStats($whereCondition)
    {
        try {
            // 性能优化：三步查询法，避免大表JOIN
            // 第一步：按 passageway_id 分组统计（单表查询，无JOIN，超快）
            $passagewayStatsSql = "
                SELECT 
                    o.passageway_id,
                    COUNT(*) as total_count,
                    COALESCE(SUM(o.total_fee), 0) as total_money,
                    SUM(CASE WHEN o.status = " . \app\model\Order::STATUS_PAYING . " THEN 1 ELSE 0 END) as pending_count,
                    COALESCE(SUM(CASE WHEN o.status = " . \app\model\Order::STATUS_PAYING . " THEN o.total_fee ELSE 0 END), 0) as pending_money,
                    SUM(CASE WHEN o.status IN (" . \app\model\Order::STATUS_PAYED . "," . \app\model\Order::STATUS_FINISH . ") THEN 1 ELSE 0 END) as ok_count,
                    COALESCE(SUM(CASE WHEN o.status IN (" . \app\model\Order::STATUS_PAYED . "," . \app\model\Order::STATUS_FINISH . ") THEN o.total_fee ELSE 0 END), 0) as ok_money
                FROM `order` o
                WHERE {$whereCondition}
                GROUP BY o.passageway_id
            ";
            
            $passagewayStats = \think\facade\Db::query($passagewayStatsSql);
            
            if (empty($passagewayStats)) {
                return [];
            }
            
            // 第二步：批量查询所有 passageway_id 对应的 type_id（查询小表 passageway）
            $passagewayIds = array_unique(array_column($passagewayStats, 'passageway_id'));
            $passagewayIds = array_filter($passagewayIds); // 过滤掉NULL或0
            
            $passagewayToType = [0 => 0]; // passageway_id为NULL或0时，type_id为0
            if (!empty($passagewayIds)) {
                $passagewayIdsStr = implode(',', array_map('intval', $passagewayIds));
                $passagewayTypeSql = "SELECT id as passageway_id, type_id FROM passageway WHERE id IN ({$passagewayIdsStr})";
                $passagewayTypeResults = \think\facade\Db::query($passagewayTypeSql);
                
                foreach ($passagewayTypeResults as $row) {
                    $passagewayToType[intval($row['passageway_id'])] = intval($row['type_id'] ?? 0);
                }
            }
            
            // 第三步：在PHP中按 type_id 聚合数据
            $typeStatsMap = []; // type_id => 统计数据
            foreach ($passagewayStats as $stat) {
                $passagewayId = intval($stat['passageway_id'] ?? 0);
                $typeId = $passagewayToType[$passagewayId] ?? 0;
                
                // 初始化该 type_id 的统计数据
                if (!isset($typeStatsMap[$typeId])) {
                    $typeStatsMap[$typeId] = [
                        'type_id' => $typeId,
                        'total_count' => 0,
                        'total_money' => 0,
                        'pending_count' => 0,
                        'pending_money' => 0,
                        'ok_count' => 0,
                        'ok_money' => 0,
                    ];
                }
                
                // 累加统计数据
                $typeStatsMap[$typeId]['total_count'] += intval($stat['total_count']);
                $typeStatsMap[$typeId]['total_money'] += floatval($stat['total_money']);
                $typeStatsMap[$typeId]['pending_count'] += intval($stat['pending_count']);
                $typeStatsMap[$typeId]['pending_money'] += floatval($stat['pending_money']);
                $typeStatsMap[$typeId]['ok_count'] += intval($stat['ok_count']);
                $typeStatsMap[$typeId]['ok_money'] += floatval($stat['ok_money']);
            }
            
            // 转换为数组
            $channelTypeStats = array_values($typeStatsMap);
            
            if (empty($channelTypeStats)) {
                return [];
            }
            
            // 批量获取通道类型名称（一次性查询，避免 N+1）
            $typeIds = array_filter(array_unique(array_column($channelTypeStats, 'type_id')));
            $typeMap = [0 => '未分类'];
            
            if (!empty($typeIds)) {
                // 确保typeIds是整数数组
                $typeIds = array_map('intval', $typeIds);
                
                // 使用原生查询确保类型匹配
                $typeIdsStr = implode(',', $typeIds);
                $typeResults = \think\facade\Db::query("
                    SELECT id, name 
                    FROM passageway_type 
                    WHERE id IN ({$typeIdsStr})
                ");
                
                // 转换为以id为键的数组
                foreach ($typeResults as $row) {
                    $typeMap[intval($row['id'])] = $row['name'];
                }
                
                // 检查哪些typeId没有找到对应的名称
                $missingTypeIds = array_diff($typeIds, array_keys($typeMap));
                if (!empty($missingTypeIds)) {
                    \think\facade\Log::warning("Dashboard代收订单通道类型查询 - 以下typeId在passageway_type表中不存在: " . json_encode($missingTypeIds));
                }
            }
            
            $channelTypes = [];
            foreach ($channelTypeStats as $stat) {
                $typeId = intval($stat['type_id']);
                $typeName = $typeMap[$typeId] ?? '未知类型';
                
                // 过滤掉测试通道（名称包含"测试"）
                if (mb_strpos($typeName, '测试') !== false) {
                    continue;
                }
                
                $todaySumNum = intval($stat['total_count']);
                $todayOkNum = intval($stat['ok_count']);
                
                // 计算成功率
                $dayLv = $todaySumNum > 0 ? sprintf('%.2f%%', ($todayOkNum / $todaySumNum * 100)) : '0.00%';
                
                $channelTypes[] = [
                    'type_id' => $typeId,
                    'type_name' => $typeName,
                    'today_sum_num' => $todaySumNum,
                    'today_sum_money' => floatval($stat['total_money']),
                    'today_pending_num' => intval($stat['pending_count']),
                    'today_pending_money' => floatval($stat['pending_money']),
                    'today_ok_num' => $todayOkNum,
                    'today_ok_money' => floatval($stat['ok_money']),
                    'day_lv' => $dayLv
                ];
            }
            
            return $channelTypes;
        } catch (\Exception $e) {
            \think\facade\Log::error("代收订单按通道类型统计失败: " . $e->getMessage());
            \think\facade\Log::error("代收订单按通道类型统计失败堆栈: " . $e->getTraceAsString());
            // 抛出异常，让调试信息能显示错误
            throw $e;
        }
    }

    /**
     * 获取代付订单按通道类型统计（优化版本：减少JOIN层级）
     * @param string $whereCondition WHERE条件
     * @return array 通道类型统计数组
     */
    private function getPayOrderChannelTypeStats($whereCondition)
    {
        try {
            // 优化：只 JOIN pay_way（小表），获取 pay_way_type_id 后批量查询类型名称
            $channelTypeSql = "
                SELECT 
                    COALESCE(pw.pay_way_type_id, 0) as type_id,
                    COUNT(*) as total_count,
                    COALESCE(SUM(po.order_fee), 0) as total_money,
                    SUM(CASE WHEN po.status = " . \app\model\PayOrder::STATUS_PAYING . " THEN 1 ELSE 0 END) as pending_count,
                    COALESCE(SUM(CASE WHEN po.status = " . \app\model\PayOrder::STATUS_PAYING . " THEN po.order_fee ELSE 0 END), 0) as pending_money,
                    SUM(CASE WHEN po.status IN (" . \app\model\PayOrder::STATUS_PAYED . "," . \app\model\PayOrder::STATUS_FINISH . ") THEN 1 ELSE 0 END) as ok_count,
                    COALESCE(SUM(CASE WHEN po.status IN (" . \app\model\PayOrder::STATUS_PAYED . "," . \app\model\PayOrder::STATUS_FINISH . ") THEN po.order_fee ELSE 0 END), 0) as ok_money
                FROM `pay_order` po
                LEFT JOIN pay_way pw ON pw.id = po.pay_way_id
                WHERE {$whereCondition}
                GROUP BY pw.pay_way_type_id
                ORDER BY pw.pay_way_type_id
            ";
            
            // 设置查询超时（防止大数据量查询超时）
            try {
                \think\facade\Db::execute("SET SESSION max_execution_time = 120");
            } catch (\Exception $e) {
                \think\facade\Log::warning("设置查询超时失败: " . $e->getMessage());
            }
            
            $channelTypeStats = \think\facade\Db::query($channelTypeSql);
            
            if (empty($channelTypeStats)) {
                return [];
            }
            
            // 批量获取通道类型名称
            $typeIds = array_filter(array_unique(array_column($channelTypeStats, 'type_id')));
            $typeMap = [0 => '未分类'];
            
            if (!empty($typeIds)) {
                // 确保typeIds是整数数组
                $typeIds = array_map('intval', $typeIds);
                
                // 使用原生查询确保类型匹配
                $typeIdsStr = implode(',', $typeIds);
                $typeResults = \think\facade\Db::query("
                    SELECT id, name 
                    FROM pay_way_type 
                    WHERE id IN ({$typeIdsStr})
                ");
                
                // 转换为以id为键的数组
                foreach ($typeResults as $row) {
                    $typeMap[intval($row['id'])] = $row['name'];
                }
                
                // 检查哪些typeId没有找到对应的名称
                $missingTypeIds = array_diff($typeIds, array_keys($typeMap));
                if (!empty($missingTypeIds)) {
                    \think\facade\Log::warning("Dashboard代付订单通道类型查询 - 以下typeId在pay_way_type表中不存在: " . json_encode($missingTypeIds));
                }
            }
            
            $channelTypes = [];
            foreach ($channelTypeStats as $stat) {
                $typeId = intval($stat['type_id']);
                $typeName = $typeMap[$typeId] ?? '未知类型';
                
                // 过滤掉测试通道（名称包含"测试"）
                if (mb_strpos($typeName, '测试') !== false) {
                    continue;
                }
                
                $todaySumNum = intval($stat['total_count']);
                $todayOkNum = intval($stat['ok_count']);
                
                // 计算成功率
                $dayLv = $todaySumNum > 0 ? sprintf('%.2f%%', ($todayOkNum / $todaySumNum * 100)) : '0.00%';
                
                $channelTypes[] = [
                    'type_id' => $typeId,
                    'type_name' => $typeName,
                    'today_sum_num' => $todaySumNum,
                    'today_sum_money' => floatval($stat['total_money']),
                    'today_pending_num' => intval($stat['pending_count']),
                    'today_pending_money' => floatval($stat['pending_money']),
                    'today_ok_num' => $todayOkNum,
                    'today_ok_money' => floatval($stat['ok_money']),
                    'day_lv' => $dayLv
                ];
            }
            
            return $channelTypes;
        } catch (\Exception $e) {
            \think\facade\Log::error("代付订单按通道类型统计失败: " . $e->getMessage());
            \think\facade\Log::error("代付订单按通道类型统计失败堆栈: " . $e->getTraceAsString());
            return [];
        }
    }

    /**
     * 获取通道类型统计数据接口
     */
    public function channelTypeStats()
    {
        try {
            $type = input('type', 'get'); // get: 代收, out: 代付
            $date = input('date', date('Y-m-d')); // 日期，默认今天
            $debug = input('debug', 0); // 调试模式
            
            $startTime = $date . ' 00:00:00';
            $endTime = $date . ' 23:59:59';
            
            // 构建WHERE条件
            $whereConditions = $this->buildWhereConditions($startTime, $endTime);
            
            $stats = $this->getChannelTypeStats($type, $startTime, $endTime);
            
            // 保持数组格式返回，不使用 makeSuccessData（避免数组被转换为对象）
            return json([
                'code' => 200,
                'msg' => '通道类型统计获取成功',
                'data' => $stats  // 直接使用数组，保持数组格式
            ]);
        } catch (\Exception $e) {
            \think\facade\Log::error("通道类型统计接口异常: " . $e->getMessage());
            \think\facade\Log::error("通道类型统计接口异常堆栈: " . $e->getTraceAsString());
            return json([
                'code' => 400,
                'msg' => '获取统计失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }
}
