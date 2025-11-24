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

class OrderGuidang extends AdminBase
{



    public function index()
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
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
            'dongjie_status'      => $this->request->param('dongjie_status', null),
        ];
//        $params = array_filter($params, function ($v) {
//           return !is_null($v);
//        });
        // 过滤掉null值，但保留空字符串（用于判断是否有参数传递）
        $params = array_filter($params, function($value) {
            return $value !== null;
        });
        
        // 检查原始请求中是否包含特定参数（即使值为空）
        $hasMchId = $this->request->has('mch_id');
        $hasOrderNum = $this->request->has('order_num');
        $hasOutTradeNo = $this->request->has('out_trade_no');

//
//        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
//            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
//        }

        if (!empty($params['created_at'])) {
            $dateDiff = strtotime($params['created_at'][1]) - strtotime($params['created_at'][0]);
            $maxDays = 31; // 默认最大31天
            
            // 如果有商户ID、订单号或外部订单号，放宽时间限制
            $hasSpecificCondition = $hasMchId || $hasOrderNum || $hasOutTradeNo;
            
            if ($hasSpecificCondition) {
                $maxDays = 31; // 有具体查询条件时也允许31天
            }
            
            // 检查日期跨度
            if ($dateDiff > $maxDays * 86400) {
                return json(makeErrorData([], "查询日期跨度不能大于{$maxDays}天"));
            }
            
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        } else {
            // 如果没有日期条件，必须有其他查询条件
            if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['mch_id'])) {
                return json(makeErrorData([], '历史订单查询,请至少提供日期、订单号或商户ID条件'));
            }
        }

        if (!empty($params['pay_at'])) {
            $this->model = $this->model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
        }

        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $this->model = $this->model->where('status', '=', 0);
        }

        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'passageway_id',
            'status',
            'passageway_type_id',
            'supplier_resp_error',
            'dongjie_status',
            'mch_id'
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

        // 限制每页最大数量，避免大数据量查询
        $limit = min($limit, 50); // 限制为50条
        
        // 限制最大页码，防止深度分页性能问题
        $maxPage = 1000; // 最多允许查询到第1000页
        if ($page > $maxPage) {
            return json(makeErrorData([], "页码不能超过{$maxPage}页"));
        }


        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['mch_id' => $mchId]);
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }

        $passagewayList = \app\model\Passageway::column('name,id', 'id');

        // 优化商户列表缓存，使用更长的缓存时间
        $cacheKey = "OrderMchList:" . date('YmdH');
        $MchList = Cache::get($cacheKey);
        if (empty($MchList)) {
            $MchList = \app\model\Mch::column('id,name,daili_id', 'id');
            Cache::set($cacheKey, $MchList, 600); // 缓存10分钟
        }

        // 生成查询缓存键
        $queryCacheKey = 'order_guidang_query:' . md5(serialize($params) . $this->role . $this->mch_id);
        
        // 尝试从缓存获取结果（仅对前几页缓存）
        if ($page <= 3) {
            $cachedResult = Cache::get($queryCacheKey);
            if (!empty($cachedResult)) {
                return json(makeSuccessData($cachedResult));
            }
        }

        // 优化分页查询：先获取ID列表，再获取详细信息
        $start = ($page - 1) * $limit;
        $idList = $this->model->field('id')->order('id desc')->limit($start, $limit)->column('id');
        
        if (empty($idList)) {
            $orderList = [
                'data' => [],
                'total' => 0,
                'per_page' => $limit,
                'current_page' => $page,
                'last_page' => 1
            ];
        } else {
            $orderList = $this->model->field($field)->whereIn('id', $idList)
                ->order('id desc')
                ->select()
                ->toArray();
            
            // 手动处理数据，添加关联信息
            foreach ($orderList as &$item) {
                $item['passageway'] = $passagewayList[$item['passageway_id']] ?? ['name' => '未知通道', 'id' => $item['passageway_id']];
                $item['mch'] = $MchList[$item['mch_id']] ?? ['name' => '未知商户', 'id' => $item['mch_id'], 'daili_id' => 0];
            }
            
            // 手动设置分页信息
            $total = $this->model->count();
            $orderList = [
                'data' => $orderList,
                'total' => $total,
                'per_page' => $limit,
                'current_page' => $page,
                'last_page' => ceil($total / $limit)
            ];
        }
        $countInfo = [];
        $countInfo['total'] = $orderList['total'];
        $countInfo['sum_cost'] = 0;
        $countInfo['total_fee'] = 0;
        $orderList['count'] = $countInfo;
        $orderList['data'] = array_values($orderList['data']);

        // 缓存前几页结果（缓存3分钟）
        if ($page <= 3) {
            Cache::set($queryCacheKey, $orderList, 180);
        }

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
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
            'dongjie_status'      => $this->request->param('dongjie_status', null),
        ];
        // 过滤掉null值，但保留空字符串（用于判断是否有参数传递）
        $params = array_filter($params, function($value) {
            return $value !== null;
        });
        
        // 检查原始请求中是否包含特定参数（即使值为空）
        $hasMchId = $this->request->has('mch_id');
        $hasOrderNum = $this->request->has('order_num');
        $hasOutTradeNo = $this->request->has('out_trade_no');
        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $this->model = $this->model->where('status', '=', 0);
        }

        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'passageway_id',
            'status',
            'passageway_type_id',
            'supplier_resp_error',
            'dongjie_status',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
//        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
//            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
//        }


        if (!empty($params['created_at'])) {
            $dateDiff = strtotime($params['created_at'][1]) - strtotime($params['created_at'][0]);
            $maxDays = 31; // 默认最大31天
            
            // 如果有商户ID、订单号或外部订单号，放宽时间限制
            $hasSpecificCondition = $hasMchId || $hasOrderNum || $hasOutTradeNo;
            
            if ($hasSpecificCondition) {
                $maxDays = 31; // 有具体查询条件时也允许31天
            }
            
            // 检查日期跨度
            if ($dateDiff > $maxDays * 86400) {
                return json(makeErrorData([], "查询日期跨度不能大于{$maxDays}天"));
            }
            
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        } else {
            // 如果没有日期条件，必须有其他查询条件
            if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['mch_id'])) {
                return json(makeErrorData([], '历史订单查询,请至少提供日期、订单号或商户ID条件'));
            }
        }
        if (!empty($params['pay_at'])) {
            $this->model = $this->model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
        }


        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['mch_id' => $mchId]);
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }


        // 生成统计查询缓存键
        $statsCacheKey = 'order_guidang_stats:' . md5(serialize($params) . $this->role . $this->mch_id);
        
        // 尝试从缓存获取统计结果（缓存10分钟）
        $cachedStats = Cache::get($statsCacheKey);
        if (!empty($cachedStats)) {
            $resData = [];
            $resData['count'] = $cachedStats;
            return json(makeSuccessData($resData));
        }

        // 使用原生SQL查询，性能更好
        try {
            $sql = $this->model->buildSql();
            $statsResult = \think\facade\Db::query("SELECT COUNT(*) as total, SUM(mch_cost) as sum_cost, SUM(total_fee) as total_fee FROM ({$sql}) as t")[0] ?? [];
        } catch (\Exception $e) {
            // 如果查询超时或出错，返回默认值
            \think\facade\Log::error('OrderGuidang统计查询超时: ' . $e->getMessage());
            $countInfo = [
                'total' => 0,
                'sum_cost' => 0,
                'total_fee' => 0
            ];
            $resData = [];
            $resData['count'] = $countInfo;
            return json(makeSuccessData($resData));
        }

        $countInfo = [];
        $countInfo['total'] = $statsResult['total'] ?? 0;
        $countInfo['sum_cost'] = $statsResult['sum_cost'] ?? 0;
        $countInfo['total_fee'] = $statsResult['total_fee'] ?? 0;

        // 缓存统计结果10分钟
        Cache::set($statsCacheKey, $countInfo, 600);

        $resData = [];
        $resData['count'] = $countInfo;
        return json(makeSuccessData($resData));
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
        // 过滤掉null值，但保留空字符串（用于判断是否有参数传递）
        $params = array_filter($params, function($value) {
            return $value !== null;
        });
        
        // 检查原始请求中是否包含特定参数（即使值为空）
        $hasMchId = $this->request->has('mch_id');
        $hasOrderNum = $this->request->has('order_num');
        $hasOutTradeNo = $this->request->has('out_trade_no');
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
        $orderInfo = $this->model->where('id', '=', $params['id'])->find();

        $orderInfo->supplier_cost_type_name = \app\model\Order::getMoneyTypeName($orderInfo->supplier_cost_type);
        $orderInfo->mch_cost_type_name = \app\model\Order::getMoneyTypeName($orderInfo->mch_cost_type);
        return json(makeSuccessData($orderInfo));
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\OrderHistoryGuidan();
    }


}
