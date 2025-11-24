<?php

namespace app\admin\controller;

use app\common\service\JwtAuth;
use app\model\Admin;
use app\model\AdminActionLog;
use Exception;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Queue;
use think\response\Json;

class Order extends AdminBase
{

    public function dealNotice()
    {
        $ids = $this->request->param('ids');
        $ids = explode(',', $ids);
        $tempList = $this->model->order('id desc')
            ->whereIn('id', $ids)
            ->column('status,id');
        
        $successCount = 0;
        foreach ($tempList as $k => $v) {
            if (in_array($v['status'], [
                \app\model\Order::STATUS_PAYED,
                \app\model\Order::STATUS_FINISH
            ])) {
                Queue::push(\app\job\OrderNotice::class, ['id' => $v['id']], 'OrderNotice');
                $successCount++;
            }
        }
        
        return json(makeSuccessData([
            'message' => '处理完成',
            'success_count' => $successCount,
            'total_count' => count($ids)
        ]));
    }


    public function getCount()
    {

    }

    public function index()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('order_view');
        
        $params = [
            // 页码
            'page'                => $this->request->param('page', 1),
            'page_size'           => $this->request->param('limit', 10),
            'order_num'           => $this->request->param('order_num', null),
            'out_trade_no'        => $this->request->param('out_trade_no', null),
            'created_at'          => $this->request->param('created_at', null),
            'pay_at'              => $this->request->param('pay_at', null),
            'status'              => $this->request->param('status', null),
            'passageway_id'       => $this->request->param('passageway_id', null),
            'passageway_type_id'  => $this->request->param('passageway_type_id', null),
            'mch_id'              => $this->request->param('mch_id', null),
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
            'dongjie_status'      => $this->request->param('dongjie_status', null),
            'supplier_number'      => $this->request->param('supplier_number', null),
            'out_trade_no_string'      => $this->request->param('out_trade_no_string', null),
            'order_num_string'      => $this->request->param('order_num_string', null),
            // 金额区间查询
            'min_amount'          => $this->request->param('min_amount', null),
            'max_amount'          => $this->request->param('max_amount', null),
        ];
//        $params = array_filter($params, function ($v) {
//           return !is_null($v);
//        });
        $params = array_filter($params);

        // ✅ 性能优化：status 字段是 varchar 类型，强制转为字符串避免类型转换
        if (isset($params['status'])) {
            $params['status'] = (string)$params['status'];
        }

//        $this->model = $this->model->with([
////            'passageway' => function ($query) {
////                $query->withField('id,name');
////            },
////            //            'passagewayType' => function ($query) {
////            //                $query->withField('id,name');
////            //            },
////            //'mchReq',
////            'mch'        => function ($query) {
////                $query->withField('id,name,daili_id');
////            }
//        ]);
        if (!empty($params['out_trade_no_string'])){
            $out_trade_no_string =str_replace("\r\n",",",trim($params['out_trade_no_string']));
            $out_trade_no_string =str_replace("\n",",",trim($out_trade_no_string));
            $outTradeNoArray = explode(',', $out_trade_no_string);
            if (!empty($outTradeNoArray)){
                $this->model = $this->model->whereIn('out_trade_no', $outTradeNoArray);
            }
        }

        if (!empty($params['order_num_string'])){
            $out_trade_no_string =str_replace("\n",",",trim($params['order_num_string']));
            $outTradeNoArray = explode(',', $out_trade_no_string);
            if (!empty($outTradeNoArray)){
                $this->model = $this->model->whereIn('order_num', $outTradeNoArray);
            }
        }
//        create_at  左前缀
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['supplier_number']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }

        $simple = false;

        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
            if (strtotime($params['created_at'][0]) > time() - 86400) {
                $simple = true;
            }
        }
        if (!empty($params['pay_at'])) {
            $this->model = $this->model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
        }

        // 金额区间查询
        if (!empty($params['min_amount'])) {
            $this->model = $this->model->where('total_fee', '>=', $params['min_amount']);
        }
        if (!empty($params['max_amount'])) {
            $this->model = $this->model->where('total_fee', '<=', $params['max_amount']);
        }

        if (!empty($params['status']) && $params['status'] == '99') {
            $params['status'] = '0';
            $this->model = $this->model->where('status', '=', '0');
        }

        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'passageway_id',
            'status',
            'passageway_type_id',
            'supplier_resp_error',
            'dongjie_status',
            'mch_id',
            'supplier_number'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }


//        $field = '*';
        $field = 'id,mch_id,order_num,out_trade_no,passageway_type_id,passageway_id,status,created_at,order_at,pay_at,notice_at,total_fee,mch_income,supplier_number,supplier_resp_error,dongjie_status,notice_times';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;


        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['mch_id' => $mchId]);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的订单
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where(['mch_id' => $mchChild->mch_id]);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where(['mch_id' => -1]);
            }
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)
                ->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }

        $passagewayList = \app\model\Passageway::column('name,id', 'id');

        $MchList = Cache::get("OrderMchList:" . date('YmdH'));
        if (empty($MchList)) {
            $MchList = \app\model\Mch::column('id,name,daili_id', 'id');
            Cache::set("OrderMchList:" . date('YmdH'), $MchList, 300);
        }
//        $start = ($page - 1) * $limit;
//        $idList = (new \app\model\Order())->field('id')->order('id desc')->limit($start, $limit)->column('id');


        // ✅ 性能优化：改用 created_at 排序，充分利用 idx_status_created_id 索引
        $orderList = $this->model->field($field)
            ->order('created_at desc, id desc')
//            ->whereIn('id', $idList)
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ], $simple)
            ->each(function ($item, $key) use ($passagewayList, $MchList) {
                // 安全获取通道信息，避免数组下标不存在
                $item->passageway = isset($passagewayList[$item->passageway_id]) 
                    ? $passagewayList[$item->passageway_id] 
                    : ['id' => $item->passageway_id, 'name' => '未知通道'];
                
                // 安全获取商户信息，避免数组下标不存在
                $item->mch = isset($MchList[$item->mch_id]) 
                    ? $MchList[$item->mch_id] 
                    : ['id' => $item->mch_id, 'name' => '未知商户'];
                
                return $item;
            })
            ->toArray();
        $countInfo = [];
        $countInfo['total'] = $orderList['total'];
        $countInfo['sum_cost'] = 0;
        $countInfo['total_fee'] = 0;
        $orderList['count'] = $countInfo;
//        $orderList['total'] = $countInfo['total'];
//        dd();
        $orderList['data'] = array_values($orderList['data']);
        $orderList['sql'] = $this->model->getLastSql();
//        $orderList['data']['total'] = $countInfo['total'];

        return json(makeSuccessData($orderList));
    }

    public function getOrderCount()
    {
        $params = [
            // 页码
            'page'                => $this->request->param('page', 1),
            'page_size'           => $this->request->param('limit', 10),
            'order_num'           => $this->request->param('order_num', null),
            'out_trade_no'        => $this->request->param('out_trade_no', null),
            'created_at'          => $this->request->param('created_at', null),
            'pay_at'              => $this->request->param('pay_at', null),
            'status'              => $this->request->param('status', null),
            'passageway_id'       => $this->request->param('passageway_id', null),
            'passageway_type_id'  => $this->request->param('passageway_type_id', null),
            'mch_id'              => $this->request->param('mch_id', null),
            'supplier_id'          => $this->request->param('supplier_id', null),
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
            'dongjie_status'      => $this->request->param('dongjie_status', null),
            'count_key'           => $this->request->param('count_key', null),
            'count_keys'          => $this->request->param('count_keys', null),
            // 金额区间查询
            'min_amount'          => $this->request->param('min_amount', null),
            'max_amount'          => $this->request->param('max_amount', null),
        ];

        // 过滤空值，但保留0和false等有效值
        $params = array_filter($params, function($value) {
            return $value !== null && $value !== '';
        });

        // ✅ 性能优化：status 字段是 varchar 类型，强制转为字符串避免类型转换
        if (isset($params['status'])) {
            $params['status'] = (string)$params['status'];
        }

        // 必须有时间范围或单号，防止全表扫描
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }

        // 重新初始化模型，避免之前的查询条件影响
        $this->model = new \app\model\Order();

        // 处理订单号批量查询
        if (!empty($this->request->param('order_num_string'))) {
            $orderNumString = str_replace(["\r\n", "\n"], ",", trim($this->request->param('order_num_string')));
            $orderNumArray = array_filter(explode(',', $orderNumString));
            if (!empty($orderNumArray)) {
                $this->model = $this->model->whereIn('order_num', $orderNumArray);
            }
        }

        // 处理商户订单号批量查询
        if (!empty($this->request->param('out_trade_no_string'))) {
            $outTradeNoString = str_replace(["\r\n", "\n"], ",", trim($this->request->param('out_trade_no_string')));
            $outTradeNoArray = array_filter(explode(',', $outTradeNoString));
            if (!empty($outTradeNoArray)) {
                $this->model = $this->model->whereIn('out_trade_no', $outTradeNoArray);
            }
        }

        // 时间范围查询 - 优先处理，使用索引
        if (!empty($params['created_at']) && is_array($params['created_at'])) {
            $startTime = $params['created_at'][0] ?? null;
            $endTime = $params['created_at'][1] ?? null;
            if ($startTime && $endTime) {
                $this->model = $this->model->whereBetweenTime('created_at', $startTime, $endTime);
            }
        }

        if (!empty($params['pay_at']) && is_array($params['pay_at'])) {
            $startTime = $params['pay_at'][0] ?? null;
            $endTime = $params['pay_at'][1] ?? null;
            if ($startTime && $endTime) {
                $this->model = $this->model->whereBetweenTime('pay_at', $startTime, $endTime);
            }
        }

        // 处理status特殊值
        if (isset($params['status'])) {
            if ($params['status'] == '99') {
                $this->model = $this->model->where('status', '=', '0');
            } else {
                $this->model = $this->model->where('status', '=', $params['status']);
            }
        }

        // 处理 supplier_id 查询（需要通过 passageway 表关联）
        if (isset($params['supplier_id']) && $params['supplier_id'] !== '' && $params['supplier_id'] !== null) {
            // 通过 passageway 表关联查询 supplier_id
            $passagewayIds = \app\model\Passageway::where('supplier_id', $params['supplier_id'])->column('id');
            if (!empty($passagewayIds)) {
                $this->model = $this->model->whereIn('passageway_id', $passagewayIds);
            } else {
                // 如果没有找到对应的通道，返回空结果
                $this->model = $this->model->where('passageway_id', -1);
            }
        }

        // 等值查询条件
        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'passageway_id',
            'passageway_type_id',
            'supplier_resp_error',
            'dongjie_status',
            'mch_id',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (isset($params[$value]) && $params[$value] !== '' && $params[$value] !== null) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }

        // 金额区间查询
        if (isset($params['min_amount']) && $params['min_amount'] !== '' && $params['min_amount'] !== null) {
            $this->model = $this->model->where('total_fee', '>=', $params['min_amount']);
        }
        if (isset($params['max_amount']) && $params['max_amount'] !== '' && $params['max_amount'] !== null) {
            $this->model = $this->model->where('total_fee', '<=', $params['max_amount']);
        }

        // 角色权限过滤
        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['mch_id' => $mchId]);
        }
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where(['mch_id' => $mchChild->mch_id]);
            } else {
                $this->model = $this->model->where(['mch_id' => -1]);
            }
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            if (empty($mchIds)) {
                // 如果没有关联商户，返回空结果
                $this->model = $this->model->where(['mch_id' => -1]);
            } else {
                $this->model = $this->model->whereIn('mch_id', $mchIds);
            }
        }

        // 生成统计查询缓存键
        $cacheParams = $params;
        unset($cacheParams['page'], $cacheParams['page_size']);
        $statsCacheKey = 'order_stats:' . md5(serialize($cacheParams) . $this->role . ($this->mch_id ?? 0));
        
        // 判断是否需要实时数据
        $needRealTime = $this->needRealTimeData($params);
        // ✅ 优化：历史数据缓存1小时（原来10分钟），减少数据库压力
        $cacheTime = $needRealTime ? 60 : 3600;
        
        // 尝试从缓存获取统计结果
        $cachedStats = \think\facade\Cache::get($statsCacheKey);
        if (!empty($cachedStats) && !$needRealTime) {
            $resData = [];
            $resData['count'] = $cachedStats;
            return json(makeSuccessData($resData));
        }

        // 确定需要统计的字段
        $countKeys = [];
        if (!empty($params['count_keys']) && is_array($params['count_keys'])) {
            $countKeys = $params['count_keys'];
        } elseif (!empty($params['count_key'])) {
            $countKeys = is_array($params['count_key']) ? $params['count_key'] : [$params['count_key']];
        }
        
        // 默认统计字段
        $selectFields = ['COUNT(*) as total'];
        $resultKeys = ['total'];
        
        // 根据 count_keys 动态构建查询字段
        if (in_array('sum_cost', $countKeys) || empty($countKeys)) {
            $selectFields[] = 'SUM(COALESCE(mch_cost, 0)) as sum_cost';
            $resultKeys[] = 'sum_cost';
        }
        if (in_array('total_fee', $countKeys) || empty($countKeys)) {
            $selectFields[] = 'SUM(COALESCE(total_fee, 0)) as total_fee';
            $resultKeys[] = 'total_fee';
        }
        if (in_array('total', $countKeys) || empty($countKeys)) {
            // total 已经在默认字段中
        }

        // ✅ 性能优化：使用一次SQL查询完成所有聚合统计（合并原来的3次查询）
        $optimizedSql = '';
        try {
            // 克隆模型用于构建WHERE条件
            $countModel = clone $this->model;
            // 移除order、limit等对统计查询无用的条件
            $countModel->removeOption('order')->removeOption('limit')->removeOption('page')->removeOption('field');
            
            // 使用一次SQL查询完成所有统计（COUNT + SUM）
            $selectSql = implode(', ', $selectFields);
            $sql = $countModel->buildSql();
            $optimizedSql = "SELECT {$selectSql} FROM ({$sql}) as t";
            
            \think\facade\Log::info('Order统计SQL: ' . $optimizedSql);
            
            $statsResult = \think\facade\Db::query($optimizedSql)[0] ?? [];
            
            // 确保结果包含所有需要的字段
            if (!isset($statsResult['total'])) {
                $statsResult['total'] = 0;
            }
            if (in_array('sum_cost', $countKeys) || empty($countKeys)) {
                $statsResult['sum_cost'] = $statsResult['sum_cost'] ?? 0;
            }
            if (in_array('total_fee', $countKeys) || empty($countKeys)) {
                $statsResult['total_fee'] = $statsResult['total_fee'] ?? 0;
            }
            
            \think\facade\Log::info('Order统计结果: ' . json_encode($statsResult, JSON_UNESCAPED_UNICODE));
        } catch (\think\db\exception\DbException $e) {
            // 数据库异常（包括超时）
            \think\facade\Log::error('Order统计查询异常: ' . $e->getMessage() . ' | SQL: ' . ($optimizedSql ?: 'N/A'));
            
            // 如果查询超时，尝试使用更简单的查询
            try {
                // 只统计总数，不统计金额（更快）
                $simpleSql = $this->model->buildSql();
                $simpleResult = \think\facade\Db::query("SELECT COUNT(*) as total FROM ({$simpleSql}) as t")[0] ?? [];
                
                $countInfo = [
                    'total' => $simpleResult['total'] ?? 0,
                    'sum_cost' => 0,
                    'total_fee' => 0
                ];
            } catch (\Exception $e2) {
                \think\facade\Log::error('Order统计简单查询也失败: ' . $e2->getMessage());
                $countInfo = [
                    'total' => 0,
                    'sum_cost' => 0,
                    'total_fee' => 0
                ];
            }
            
            $resData = [];
            $resData['count'] = $countInfo;
            return json(makeSuccessData($resData));
        } catch (\Exception $e) {
            \think\facade\Log::error('Order统计查询错误: ' . $e->getMessage());
            $countInfo = [
                'total' => 0,
                'sum_cost' => 0,
                'total_fee' => 0
            ];
            $resData = [];
            $resData['count'] = $countInfo;
            return json(makeSuccessData($resData));
        }

        // 构建返回数据
        $countInfo = [];
        foreach ($resultKeys as $key) {
            $countInfo[$key] = $statsResult[$key] ?? 0;
            // 确保数值类型正确
            if (is_numeric($countInfo[$key])) {
                $countInfo[$key] = floatval($countInfo[$key]);
            }
        }

        // 缓存统计结果
        \think\facade\Cache::set($statsCacheKey, $countInfo, $cacheTime);

        $resData = [];
        $resData['count'] = $countInfo;
        return json(makeSuccessData($resData));
    }

    /**
     * 判断是否需要实时数据
     */
    private function needRealTimeData($params)
    {
        // 如果查询今天的数据，需要实时性
        if (!empty($params['created_at'])) {
            $today = date('Y-m-d');
            $startDate = date('Y-m-d', strtotime($params['created_at'][0]));
            $endDate = date('Y-m-d', strtotime($params['created_at'][1]));
            
            // 如果查询范围包含今天，需要实时数据
            if ($startDate <= $today && $endDate >= $today) {
                return true;
            }
        }
        
        // 如果查询最近1小时的数据，需要实时性
        if (!empty($params['created_at'])) {
            $oneHourAgo = date('Y-m-d H:i:s', strtotime('-1 hour'));
            if ($params['created_at'][0] >= $oneHourAgo) {
                return true;
            }
        }
        
        // 如果有特定订单号查询，需要实时性
        if (!empty($params['order_num']) || !empty($params['out_trade_no'])) {
            return true;
        }
        
        return false;
    }

    public function info()
    {
        $params = [
            'id' => $this->request->param('id', null),

        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);

        $this->model = $this->model->with([
            'passageway'     => function ($query) {
                $query->withField('id,name');
            },
            'passagewayType' => function ($query) {
                $query->withField('id,name');
            },
            'mchReq',
            'mch'            => function ($query) {
                $query->withField('id,name,daili_id');
            }
        ]);
        $orderInfo = $this->model->where('id', '=', $params['id'])
            ->find();
        if(empty($orderInfo)){
            $orderInfo = ( new \app\model\OrderHistory())->with([
                'passageway'     => function ($query) {
                    $query->withField('id,name');
                },
                'passagewayType' => function ($query) {
                    $query->withField('id,name');
                },
                'mchReq',
                'mch'            => function ($query) {
                    $query->withField('id,name,daili_id');
                }
            ])->where('id', '=', $params['id'])
                ->find();
        }

        $orderInfo->supplier_cost_type_name = \app\model\Order::getMoneyTypeName($orderInfo->supplier_cost_type);
        $orderInfo->mch_cost_type_name = \app\model\Order::getMoneyTypeName($orderInfo->mch_cost_type);
        return json(makeSuccessData($orderInfo));
    }

    /**
     * 创建空订单（Empty订单）
     * @return Json
     */
    public function createEmptyOrder()
    {
        // 验证操作权限
        $this->checkActionAdminId();
        
        try {
            return json(makeSuccessData([], '创建空订单接口已开放'));
        } catch (Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 手动付款成功
     * @return
     */
    public function handToPay()
    {
        $params = [
            'id'       => $this->request->param('id', null),
            'remark'   => $this->request->param('remark', null),
            'password' => $this->request->param('password', null),
        ];
        $rule = [
            'id'       => 'require',
            'remark'   => 'require',
            'password' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);

//        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }


        $info = $this->model->where('id', $params['id'])
            ->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '未找到订单'));
        }

        if ((int)$info->status !== \app\model\Order::STATUS_PAYING) {
            return json(makeErrorData([], '当前订单状态无法执行手动调整'));
        }

        // 启动事务
        Db::startTrans();
        try {
            \app\model\Order::paySuccess($params['id'], $params['remark'], "手动付款成功");

            AdminActionLog::addLog($params['id'], $this->admin_id, '手动模拟充值成功入账金额:' . $info->mch_income, json_encode([
                $info,
                $params
            ]));
            // 提交事务
            Db::commit();
            //付款成功 发起通知
            Queue::push(\app\job\OrderNotice::class, ['id' => $info->id], 'OrderNotice');
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage()));
        }

        return json(makeSuccessData([], '调整完毕'));

    }

    /**
     * @return Json|void
     * 手动模拟通知
     */
    public function handNotice()
    {

        $params = [
            'id' => $this->request->param('id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $res = \app\model\Order::doNotice($params['id']);
        if ($res) {
            return json(makeSuccessData([], '通知成功'));
        } else {
            return json(makeErrorData([], '通知错误'));
        }
    }

    public function handToDongjie()
    {
        $params = [
            'id'       => $this->request->param('id', null),
            'remark'   => $this->request->param('remark', null),
            'password' => $this->request->param('password', null),
            'type'     => $this->request->param('type', null),
        ];
        $rule = [
            'id'       => 'require',
            'remark'   => 'require',
            'password' => 'require',
            'type'     => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);

//        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }


        $info = $this->model->where('id', $params['id'])
            ->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '未找到订单'));
        }

        // 启动事务
        Db::startTrans();
        try {

            if ($params['type'] === 'dongjie') {
                \app\model\Order::handToDongjie($params['id'], $params['remark'], "代收订单冻结");
                AdminActionLog::addLog($params['id'], $this->admin_id, '代收订单冻结:' . $info->total_fee, json_encode([
                    $info,
                    $params
                ]));

            }
            if ($params['type'] === 'jiedong') {
                \app\model\Order::handToJiedong($params['id'], $params['remark'], "代收订单解冻");
                AdminActionLog::addLog($params['id'], $this->admin_id, '代收订单解冻:' . $info->total_fee, json_encode([
                    $info,
                    $params
                ]));
            }
            // 提交事务
            Db::commit();
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage()));
        }
        return json(makeSuccessData([], '冻结完毕'));
    }


//    冻结订单

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\Order();
    }


}