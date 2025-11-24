<?php

namespace app\admin\controller;

use app\common\service\JwtAuth;
use app\exception\RunErrorException;
use app\job\PayNotice;
use app\model\Admin;
use app\model\AdminActionLog;
use app\model\Config;
use app\model\Mch;
use app\model\PayWay;
use app\supplier\factory\SupplierFactory;
use Exception;
use RuntimeException;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Queue;
use think\response\Json;

class PayOrderHistory extends AdminBase
{


    public function query()
    {
//      $orderData, $payWayInfo
        $id = $this->request->param('id/d');
        if (!empty($id)) {
            $orderData = $this->model->find($id)->findOrEmpty();
        }
        $out_trade_no = $this->request->param('out_trade_no', null);
        if (!empty($out_trade_no)) {
            $orderData = $this->model->where('out_trade_no', $out_trade_no)->findOrEmpty();

        }
        if ($orderData->isEmpty()) {
            return json(makeErrorData([], '参数错误未找到数据'));
        }

        $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
        $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $payWayInfo['controller']);
        if (empty($orderPayImpl)) {
            throw new RuntimeException('配置错误,请联系技术');
        }
        $resData = $orderPayImpl->query($orderData, $payWayInfo);

        $queryData = $this->model->field('evidence')->find($id)->toArray();
        $resData['evidence'] = $queryData['evidence'];
//        $resData['evidence'] = 'https://api.winpay.site/payment/br/voucher.webapp?casOrdNo=A20241109232610006258zLiHcmYxk';
        return json(makeSuccessData($resData));
    }

    public function dealNotice()
    {

        $ids = $this->request->param('ids');
        $ids = explode(',', $ids);
        $tempList = $this->model->order('id desc')->whereIn('id', $ids)->column('status,id');
        foreach ($tempList as $k => $v) {
            if (in_array($v['status'], [
                \app\model\PayOrder::STATUS_PAYED,
                \app\model\PayOrder::STATUS_FINISH
            ])) {
                Queue::push(PayNotice::class, ['id' => $v['id']], 'PayNotice');
            }
        }
    }

    public function index()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('pay_order_history_view');
        
        $params = [
            // 页码
            'page'                => $this->request->param('page', 1),
            'page_size'           => $this->request->param('limit', 10),
            'order_num'           => $this->request->param('order_num', null),
            'out_trade_no'        => $this->request->param('out_trade_no', null),
            'created_at'          => $this->request->param('created_at', null),
            'pay_at'              => $this->request->param('pay_at', null),
            'status'              => $this->request->param('status', null),
            'pay_way_id'          => $this->request->param('pay_way_id', null),
            'passageway_type_id'  => $this->request->param('passageway_type_id', null),
            'mch_id'              => $this->request->param('mch_id', null),
            'interceptStatus'     => $this->request->param('interceptStatus', null),
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
            'bank_number'         => $this->request->param('bank_number', null),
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
        $hasBankNumber = $this->request->has('bank_number');


        $this->model = $this->model->with([
//            'mch'    => function ($query) {
//                $query->withField('id,name,daili_id');
//            },
//            'mchReq',
//            'payway' => function ($query) {
//                $query->withField('id,name');
//            },
        ]);
        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $this->model = $this->model->where('status', '=', 0);
        }
        $eqKeyList = [
            'order_num',
            'bank_number',
            'supplier_resp_error',
            'out_trade_no',
            'pay_way_id',
            'status',
            'passageway_type_id',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
//
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }
//
        if (!empty($params['created_at'])) {
            $dateDiff = strtotime($params['created_at'][1]) - strtotime($params['created_at'][0]);
            $maxDays = 3; // 默认最大3天
            
            // 如果有商户ID、订单号、外部订单号或银行卡号，放宽时间限制
            $hasSpecificCondition = $hasMchId || $hasOrderNum || $hasOutTradeNo || $hasBankNumber;
            
            if ($hasSpecificCondition) {
                $maxDays = 30; // 有具体查询条件时允许30天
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
        if (!empty($params['interceptStatus'])) {
            if ($params['interceptStatus'] > 0) {
                $this->model = $this->model->where('intercept_at', '>', '0000-00-00 00:00:00');
            }
            if ($params['interceptStatus'] < 0) {
                $this->model = $this->model->where('intercept_at', '=', '0000-00-00 00:00:00');
            }
            unset($params['interceptStatus']);

        }

        $field = '*';
        $field = 'id,mch_id,evidence,bank_number,supplier_number,supplier_resp_error,supplier_notice_status,order_num,out_trade_no,pay_way_id,status,created_at,order_at,pay_at,notice_at,order_fee,total_fee,mch_outcome,intercept_at,notice_times';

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
            $mchIds = Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }

        // 判断是否需要隐藏 payway 信息（商户、子商户、代理不返回）
        $shouldHidePayway = in_array($this->role, ['mch', 'mch_child', 'daili']);
        // 判断是否需要隐藏上游通道订单号（商户、子商户、代理不返回）
        $shouldHideSupplierNumber = in_array($this->role, ['mch', 'mch_child', 'daili']);

        $payWayList = PayWay::column('name,id', 'id');

        // 优化商户列表缓存，使用更长的缓存时间
        $cacheKey = "OrderMchList:" . date('YmdH');
        $MchList = Cache::get($cacheKey);
        if (empty($MchList)) {
            $MchList = Mch::column('id,name,daili_id', 'id');
            Cache::set($cacheKey, $MchList, 600); // 缓存10分钟
        }

        // 生成查询缓存键
        $queryCacheKey = 'pay_order_history_query:' . md5(serialize($params) . $this->role . $this->mch_id);
        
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
                if (!$shouldHidePayway) {
                    $item['payway'] = $payWayList[$item['pay_way_id']] ?? ['name' => '未知通道', 'id' => $item['pay_way_id']];
                }
                // 隐藏上游通道订单号
                if ($shouldHideSupplierNumber) {
                    unset($item['supplier_number']);
                }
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

    public function getCountInfo()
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
            'pay_way_id'          => $this->request->param('pay_way_id', null),
            'passageway_type_id'  => $this->request->param('passageway_type_id', null),
            'mch_id'              => $this->request->param('mch_id', null),
            'interceptStatus'     => $this->request->param('interceptStatus', null),
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
        ];

        // 过滤掉null值，但保留空字符串（用于判断是否有参数传递）
        $params = array_filter($params, function($value) {
            return $value !== null;
        });
        
        // 检查原始请求中是否包含特定参数（即使值为空）
        $hasMchId = $this->request->has('mch_id');
        $hasOrderNum = $this->request->has('order_num');
        $hasOutTradeNo = $this->request->has('out_trade_no');
        $hasBankNumber = $this->request->has('bank_number');

        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $this->model = $this->model->where('status', '=', 0);
        }
        $eqKeyList = [
            'order_num',
            'supplier_resp_error',
            'out_trade_no',
            'pay_way_id',
            'status',
            'passageway_type_id',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }
//
        if (!empty($params['created_at'])) {
            $dateDiff = strtotime($params['created_at'][1]) - strtotime($params['created_at'][0]);
            $maxDays = 3; // 默认最大3天
            
            // 如果有商户ID、订单号、外部订单号或银行卡号，放宽时间限制
            $hasSpecificCondition = $hasMchId || $hasOrderNum || $hasOutTradeNo || $hasBankNumber;
            
            if ($hasSpecificCondition) {
                $maxDays = 30; // 有具体查询条件时允许30天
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
        if (!empty($params['interceptStatus'])) {
            if ($params['interceptStatus'] > 0) {
                $this->model = $this->model->where('intercept_at', '>', '0000-00-00 00:00:00');
            }
            if ($params['interceptStatus'] < 0) {
                $this->model = $this->model->where('intercept_at', '=', '0000-00-00 00:00:00');
            }
            unset($params['interceptStatus']);
        }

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
            $mchIds = Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }


        // 生成统计查询缓存键
        $statsCacheKey = 'pay_order_history_stats:' . md5(serialize($params) . $this->role . $this->mch_id);
        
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
            $statsResult = \think\facade\Db::query("SELECT COUNT(*) as total, SUM(mch_outcome) as sum_cost, SUM(order_fee) as total_fee FROM ({$sql}) as t")[0] ?? [];
        } catch (\Exception $e) {
            // 如果查询超时或出错，返回默认值
            \think\facade\Log::error('PayOrderHistory统计查询超时: ' . $e->getMessage());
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
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);

//        $this->model = $this->model->with(['mch']);

        $this->model = $this->model->with([
            'mch'    => function ($query) {
                $query->withField('id,name,daili_id');
            },
            'mchReq',
            'payway' => function ($query) {
                $query->withField('id,name');
            },
        ]);
        $orderInfo = $this->model->where('id', '=', $params['id'])->find();

        // 判断是否需要隐藏 payway 和上游通道订单号（商户、子商户、代理不返回）
        $shouldHidePayway = in_array($this->role, ['mch', 'mch_child', 'daili']);
        $shouldHideSupplierNumber = in_array($this->role, ['mch', 'mch_child', 'daili']);
        
        if ($orderInfo) {
            if ($shouldHidePayway) {
                unset($orderInfo->payway);
            }
            if ($shouldHideSupplierNumber) {
                unset($orderInfo->supplier_number);
            }
        }

        return json(makeSuccessData($orderInfo));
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

        if (Config::getValueByKey('admin_order_to_pay_verify')) {
//        验证管理员密码
            $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
            if (!$resPassword) {
                return json(makeErrorData([], '密码错误'));
            }
        }


        $info = $this->model->where('id', $params['id'])->findOrEmpty();
        if ($info->isEmpty()) {
            return json(makeErrorData([], '未找到订单'));
        }

        if ((int)$info->status !== \app\model\PayOrder::STATUS_PAYING) {
            return json(makeErrorData([], '当前订单状态无法执行手动调整'));
        }


        // 启动事务
        Db::startTrans();
        try {
            \app\model\PayOrderHistory::paySuccess($params['id'], $params['remark']);
            AdminActionLog::addLog($info->mch_id, $this->admin_id, '手动代付成功', json_encode([
                $info,
                $params
            ]));
            // 提交事务
            Db::commit();

            //代付付款成功 发起通知
            Queue::push(PayNotice::class, ['id' => $info->id], 'PayNotice');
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

        $res = \app\model\PayOrderHistory::doNotice($params['id']);
        if ($res) {
            return json(makeSuccessData([], '通知成功'));
        } else {
            return json(makeErrorData([], '通知错误'));
        }

    }

    /**
     * 订单转失败  手动退回
     * @return
     */
    public function postToFail()
    {
        $params = [
            'id' => $this->request->param('id', null),

            'password' => $this->request->param('password', null),
        ];
        $rule = [
            'id'       => 'require',
            'password' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        if (Config::getValueByKey('admin_order_to_fail_verify')) {
            $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
            if (!$resPassword) {
                return json(makeErrorData([], '密码错误'));
            }
        }


        $info = $this->model->where('id', $params['id'])->findOrEmpty();

        if ($info->isEmpty()) {
            throw new RunErrorException('未找到订单#pf001');
        }
        if ((int)$info->status === \app\model\PayOrder::STATUS_FAIL) {
            throw new RunErrorException('当前订单状态无法执行手动退回#pf001');
        }
        // 启动事务
        Db::startTrans();
        try {

            \app\model\PayOrderHistory::ToFailWithMoney($params['id']);

            AdminActionLog::addLog($info->mch_id, $this->admin_id, "代付订单退回:" . $info->total_fee, json_encode([
                $info,
                $params
            ]));
            // 提交事务
            Db::commit();
//            发通知
            Queue::push(PayNotice::class, ['id' => $info->id], 'PayNotice');
            $info = $this->model->where('id', $params['id'])->findOrEmpty();
            return json(makeSuccessData($info, '退回成功'));
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            throw new RunErrorException($e->getMessage());
        }

    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\PayOrderHistory();
    }


}
