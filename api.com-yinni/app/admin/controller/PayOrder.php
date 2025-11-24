<?php

namespace app\admin\controller;

use app\api\logic\PayOrderIntercept;
use app\common\service\JwtAuth;
use app\exception\RunErrorException;
use app\job\PayNotice;
use app\model\Admin;
use app\model\AdminActionLog;
use app\model\Config;
use app\model\Mch;
use app\model\PayWay;
use app\model\TgGroup;
use app\supplier\factory\SupplierFactory;
use app\tgbot\logic\Action;
use Exception;
use RuntimeException;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;
use think\facade\Queue;
use think\response\Json;

class PayOrder extends AdminBase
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
        $this->checkMchChildPermission('pay_order_view');
        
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
            'payway_type_id'      => $this->request->param('payway_type_id', null),
            'passageway_type_id'  => $this->request->param('passageway_type_id', null),
            'mch_id'              => $this->request->param('mch_id', null),
            'interceptStatus'     => $this->request->param('interceptStatus', null),
            'supplier_resp_error' => $this->request->param('supplier_resp_error', null),
            'bank_number'         => $this->request->param('bank_number', null),
            'supplier_number'         => $this->request->param('supplier_number', null),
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
            'mch_id',
            'supplier_number'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        
        // 处理代付通道类型筛选（payway_type_id）
        if (!empty($params['payway_type_id'])) {
            // 先获取符合条件的 pay_way_id 列表
            $payWayIds = PayWay::where('pay_way_type_id', $params['payway_type_id'])->column('id');
            if (!empty($payWayIds)) {
                $this->model = $this->model->whereIn('pay_way_id', $payWayIds);
            } else {
                // 如果没有符合条件的通道，返回空结果
                $this->model = $this->model->where('pay_way_id', -1);
            }
        }
//
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }
        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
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

        // 获取所有代付通道信息（包含通道类型ID）
        $payWayData = PayWay::field('id,name,pay_way_type_id')->select()->toArray();
        $payWayList = [];
        foreach ($payWayData as $way) {
            $payWayList[$way['id']] = [
                'name' => $way['name'],
                'id' => $way['id'],
                'pay_way_type_id' => $way['pay_way_type_id']
            ];
        }

        // 获取所有通道类型信息
        $payWayTypeList = \app\model\PayWayType::column('name', 'id');

        $MchList = Cache::get("OrderMchList:" . date('YmdH'));
        if (empty($MchList)) {
            $MchList = Mch::column('id,name,daili_id', 'id');
            Cache::set("OrderMchList:" . date('YmdH'), $MchList, 1800);
        }


        // 判断是否需要隐藏 payway 信息（商户、子商户、代理不返回）
        $shouldHidePayway = in_array($this->role, ['mch', 'mch_child', 'daili']);
        // 判断是否需要隐藏上游通道订单号（商户、子商户、代理不返回）
        $shouldHideSupplierNumber = in_array($this->role, ['mch', 'mch_child', 'daili']);
        
        $orderList = $this->model->field($field)
            ->order('id desc')
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ])->each(function ($item, $key) use ($payWayList, $MchList, $payWayTypeList, $shouldHidePayway, $shouldHideSupplierNumber) {
                if (!$shouldHidePayway) {
                    $paywayInfo = $payWayList[$item->pay_way_id] ?? ['name' => '未知通道', 'id' => $item->pay_way_id, 'pay_way_type_id' => 0];
                    $item->payway = [
                        'name' => $paywayInfo['name'],
                        'id' => $paywayInfo['id']
                    ];
                    // 添加通道类型信息
                    if (!empty($paywayInfo['pay_way_type_id']) && isset($payWayTypeList[$paywayInfo['pay_way_type_id']])) {
                        $item->payway_type = [
                            'id' => $paywayInfo['pay_way_type_id'],
                            'name' => $payWayTypeList[$paywayInfo['pay_way_type_id']]
                        ];
                    } else {
                        $item->payway_type = [
                            'id' => 0,
                            'name' => '未知类型'
                        ];
                    }
                }
                // 隐藏上游通道订单号
                if ($shouldHideSupplierNumber) {
                    unset($item->supplier_number);
                }
                $item->mch = $MchList[$item->mch_id] ?? ['name' => '未知商户', 'id' => $item->mch_id, 'daili_id' => 0];
                return $item;
            })
            ->toArray();

        $countInfo = [];
        $countInfo['total'] = $orderList['total'];
        $countInfo['sum_cost'] = 0;
        $countInfo['total_fee'] = 0;
        $orderList['count'] = $countInfo;
        $orderList['data'] = array_values($orderList['data']);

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
            // 金额区间查询
            'min_amount'          => $this->request->param('min_amount', null),
            'max_amount'          => $this->request->param('max_amount', null),
        ];

        $params = array_filter($params);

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
//
//
        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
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
        if ($this->role === 'daili') {
            $mchIds = Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }


        // 生成统计查询缓存键
        $statsCacheKey = 'pay_order_stats:' . md5(serialize($params) . $this->role . $this->mch_id);
        
        // 判断是否需要实时数据
        $needRealTime = $this->needRealTimeData($params);
        $cacheTime = $needRealTime ? 60 : 600; // 实时需求缓存1分钟，其他缓存10分钟
        
        // 尝试从缓存获取统计结果
        $cachedStats = \think\facade\Cache::get($statsCacheKey);
        if (!empty($cachedStats) && !$needRealTime) {
            $resData = [];
            $resData['count'] = $cachedStats;
            return json(makeSuccessData($resData));
        }

        // 使用原生SQL查询，性能更好
        try {
            $sql = $this->model->buildSql();
            $statsResult = \think\facade\Db::query("SELECT COUNT(*) as total, SUM(mch_cost) as sum_cost, SUM(order_fee) as total_fee FROM ({$sql}) as t")[0] ?? [];
        } catch (\Exception $e) {
            // 如果查询超时或出错，返回默认值
            \think\facade\Log::error('PayOrder统计查询超时: ' . $e->getMessage());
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
            \app\model\PayOrder::paySuccess($params['id'], $params['remark']);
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

        $res = \app\model\PayOrder::doNotice($params['id']);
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

            \app\model\PayOrder::ToFailWithMoney($params['id']);

            AdminActionLog::addLog($info->mch_id, $this->admin_id, "代付订单退回:" . $info->total_fee, json_encode([
                $info,
                $params
            ]));
            // 提交事务
            Db::commit();
            
            // 同步通知商户（失败订单需要立即通知）
            try {
                $noticeResult = \app\model\PayOrder::doNotice($info->id);
                Log::write("postToFail - 同步通知完成 - 订单ID: {$info->id}, 通知结果: " . ($noticeResult ? 'success' : 'failed'), 'info');
                if (!$noticeResult) {
                    // 通知失败，加入队列重试
                    Queue::push(PayNotice::class, ['id' => $info->id], 'PayNotice');
                    Log::write("postToFail - 同步通知失败，加入队列重试 - 订单ID: {$info->id}", 'warning');
                }
            } catch (\Exception $noticeException) {
                // 通知异常，加入队列重试
                Log::write("postToFail - 同步通知异常 - 订单ID: {$info->id}, 错误: " . $noticeException->getMessage(), 'error');
                Queue::push(PayNotice::class, ['id' => $info->id], 'PayNotice');
            }
            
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

        $this->model = new \app\model\PayOrder();
    }

    public function handIntercept()
    {        $actionUser = "客服手动确认";
                if ($this->role === 'mch') {
                            $actionUser = "商户手动确认";
                }

        
        $a = input('action');
        $b = input('id');
        $c = input('intercept_token');
        $messageString = PayOrderIntercept::tgMessageAction($a, $b , $c, $actionUser);
        $tempInfo = $this->model->where('id', $b)->findOrEmpty();
//        $messageString = PayOrderIntercept::tgMessageAction($list[0], $list[1], $list[2], $actionUser);
        $messageString = $messageString . '拦截操作执行用户:' . $actionUser;

        $chatIds = TgGroup::where('mch_id', $tempInfo['mch_id'])->column('chat_id');
        foreach ($chatIds as $chatId) {
            $replyToMessageId = null;
            try {
                Action::sendMessage($messageString, $chatId, null, null, Action::ERROR_TIP);
            } catch (Exception $e) {
                Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
            }
        }
        return json(makeSuccessData([], $messageString));

    }

    /**
     * 补退检查接口 - 查找失败但未退款的订单
     * @return Json
     */
    public function checkUnrefundedOrders()
    {
        $params = [
            'order_num_string' => $this->request->param('order_num_string', null),
            'out_trade_no_string' => $this->request->param('out_trade_no_string', null),
            'mch_id' => $this->request->param('mch_id', null),
            'bank_number' => $this->request->param('bank_number', null),
            'supplier_number' => $this->request->param('supplier_number', null),
            'initCreateAt' => $this->request->param('initCreateAt', null),
            'order_num' => $this->request->param('order_num', null),
            'out_trade_no' => $this->request->param('out_trade_no', null),
            'created_at' => $this->request->param('created_at', null),
            'pay_at' => $this->request->param('pay_at', null),
            'status' => $this->request->param('status', '-1'),
            'page' => $this->request->param('page', 1),
            'limit' => $this->request->param('limit', 20),
            'min_amount' => $this->request->param('min_amount', null),
            'max_amount' => $this->request->param('max_amount', null),
        ];

        $params = array_filter($params);

        try {
            $result = $this->getUnrefundedOrders($params);
            return json(makeSuccessData($result));
        } catch (\Exception $e) {
            return json(makeErrorData([], '查询失败: ' . $e->getMessage()));
        }
    }

    /**
     * 批量补退接口 - 批量处理失败但未退款的订单
     * @return Json
     */
    public function batchRefund()
    {
        $params = [
            'ids' => $this->request->param('ids', null),
            'password' => $this->request->param('password', null),
            'google_code' => $this->request->param('google_code', null),
            'reason' => $this->request->param('reason', '批量补退'),
        ];

        $rule = [
            'ids' => 'require',
            'password' => 'require',
            'google_code' => 'require',
            'reason' => 'require',
        ];

        $message = [
            'ids.require' => '订单ID不能为空',
            'password.require' => '密码不能为空',
            'google_code.require' => '谷歌验证码不能为空',
            'reason.require' => '操作原因不能为空',
        ];

        $params = array_filter($params);
        $this->validate($params, $rule, $message);

        // 1. 验证敏感操作管理员权限
        $this->checkSuperAdmin();

        // 2. 验证管理员密码
        if (Config::getValueByKey('admin_order_to_fail_verify')) {
            $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
            if (!$resPassword) {
                return json(makeErrorData([], '密码错误'));
            }
        }

        // 3. 验证谷歌验证码
        if (Config::getValueByKey('admin_google_verify')) {
            $googleVerify = Admin::checkGoogleCode($this->admin_id, $params['google_code']);
            if (!$googleVerify) {
                return json(makeErrorData([], '谷歌验证码错误'));
            }
        }

        // 4. 解析订单ID
        $orderIds = explode(',', $params['ids']);
        $orderIds = array_filter($orderIds);

        if (empty($orderIds)) {
            return json(makeErrorData([], '订单ID不能为空'));
        }

        try {
            $result = $this->processBatchRefund($orderIds, $params['reason']);
            return json(makeSuccessData($result, '批量补退完成'));
        } catch (\Exception $e) {
            return json(makeErrorData([], '批量补退失败: ' . $e->getMessage()));
        }
    }

    /**
     * 获取失败但未退款的订单
     * @param array $params
     * @return array
     */
    private function getUnrefundedOrders($params)
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;
        $offset = ($page - 1) * $limit;

        // 构建基础查询条件
        $where = [
            ['po.status', '=', '-1'],  // 失败状态
        ];

        // 时间范围
        if (!empty($params['created_at']) && is_array($params['created_at'])) {
            $where[] = ['po.created_at', '>=', $params['created_at'][0]];
            $where[] = ['po.created_at', '<=', $params['created_at'][1]];
        }

        // 其他筛选条件
        if (!empty($params['mch_id'])) {
            $where[] = ['po.mch_id', '=', $params['mch_id']];
        }
        if (!empty($params['out_trade_no'])) {
            $where[] = ['po.out_trade_no', '=', $params['out_trade_no']];
        }
        if (!empty($params['order_num'])) {
            $where[] = ['po.order_num', '=', $params['order_num']];
        }
        if (!empty($params['bank_number'])) {
            $where[] = ['po.bank_number', '=', $params['bank_number']];
        }
        if (!empty($params['supplier_number'])) {
            $where[] = ['po.supplier_number', '=', $params['supplier_number']];
        }

        // 金额区间查询
        if (!empty($params['min_amount'])) {
            $where[] = ['po.total_fee', '>=', $params['min_amount']];
        }
        if (!empty($params['max_amount'])) {
            $where[] = ['po.total_fee', '<=', $params['max_amount']];
        }

        // 处理多订单号查询
        if (!empty($params['out_trade_no_string'])) {
            $out_trade_no_string = str_replace("\r\n", ",", trim($params['out_trade_no_string']));
            $out_trade_no_string = str_replace("\n", ",", trim($out_trade_no_string));
            $outTradeNoArray = explode(',', $out_trade_no_string);
            if (!empty($outTradeNoArray)) {
                $where[] = ['po.out_trade_no', 'in', $outTradeNoArray];
            }
        }

        if (!empty($params['order_num_string'])) {
            $order_num_string = str_replace("\n", ",", trim($params['order_num_string']));
            $orderNumArray = explode(',', $order_num_string);
            if (!empty($orderNumArray)) {
                $where[] = ['po.order_num', 'in', $orderNumArray];
            }
        }

        // 使用原生SQL查询，确保性能
        $sql = "
            SELECT po.*, pw.name as payway_name
            FROM pay_order po
            LEFT JOIN pay_way pw ON po.pay_way_id = pw.id
            WHERE po.status = '-1'
        ";

        $bindings = [];

        // 添加时间条件
        if (!empty($params['created_at']) && is_array($params['created_at'])) {
            $sql .= " AND po.created_at >= ? AND po.created_at <= ?";
            $bindings[] = $params['created_at'][0];
            $bindings[] = $params['created_at'][1];
        }

        // 添加其他条件
        if (!empty($params['mch_id'])) {
            $sql .= " AND po.mch_id = ?";
            $bindings[] = $params['mch_id'];
        }
        if (!empty($params['out_trade_no'])) {
            $sql .= " AND po.out_trade_no = ?";
            $bindings[] = $params['out_trade_no'];
        }
        if (!empty($params['order_num'])) {
            $sql .= " AND po.order_num = ?";
            $bindings[] = $params['order_num'];
        }
        if (!empty($params['bank_number'])) {
            $sql .= " AND po.bank_number = ?";
            $bindings[] = $params['bank_number'];
        }
        if (!empty($params['supplier_number'])) {
            $sql .= " AND po.supplier_number = ?";
            $bindings[] = $params['supplier_number'];
        }

        // 金额区间查询
        if (!empty($params['min_amount'])) {
            $sql .= " AND po.total_fee >= ?";
            $bindings[] = $params['min_amount'];
        }
        if (!empty($params['max_amount'])) {
            $sql .= " AND po.total_fee <= ?";
            $bindings[] = $params['max_amount'];
        }

        // 关键：添加未退款条件
        $sql .= "
            AND EXISTS (
                SELECT 1 FROM money_log ml1 
                WHERE ml1.out_trade_no = po.out_trade_no 
                AND ml1.type = 103 
                AND ml1.action_money < 0
            )
            AND NOT EXISTS (
                SELECT 1 FROM money_log ml2 
                WHERE ml2.out_trade_no = po.out_trade_no 
                AND ml2.type = 4 
                AND ml2.action_money > 0
            )
            /* 已人工补回（通过手动调整增加并在备注里包含订单号与“手动补回”）的订单需要排除 */
            AND NOT EXISTS (
                SELECT 1 FROM money_log ml3
                WHERE ml3.mch_id = po.mch_id
                  AND ml3.action_money > 0
                  AND (
                        (ml3.out_trade_no = po.out_trade_no AND ml3.type IN (1))
                        OR (ml3.remark LIKE CONCAT('%', po.out_trade_no, '%'))
                  )
                  AND ml3.remark LIKE '%手动补回%'
            )
            ORDER BY po.created_at DESC
            LIMIT ? OFFSET ?
        ";

        $bindings[] = $limit;
        $bindings[] = $offset;

        // 执行查询
        $orders = Db::query($sql, $bindings);

        // 查询总数
        $countSql = "
            SELECT COUNT(*) as total
            FROM pay_order po
            WHERE po.status = '-1'
        ";

        $countBindings = [];

        // 添加相同的筛选条件
        if (!empty($params['created_at']) && is_array($params['created_at'])) {
            $countSql .= " AND po.created_at >= ? AND po.created_at <= ?";
            $countBindings[] = $params['created_at'][0];
            $countBindings[] = $params['created_at'][1];
        }

        if (!empty($params['mch_id'])) {
            $countSql .= " AND po.mch_id = ?";
            $countBindings[] = $params['mch_id'];
        }
        if (!empty($params['out_trade_no'])) {
            $countSql .= " AND po.out_trade_no = ?";
            $countBindings[] = $params['out_trade_no'];
        }
        if (!empty($params['order_num'])) {
            $countSql .= " AND po.order_num = ?";
            $countBindings[] = $params['order_num'];
        }
        if (!empty($params['bank_number'])) {
            $countSql .= " AND po.bank_number = ?";
            $countBindings[] = $params['bank_number'];
        }
        if (!empty($params['supplier_number'])) {
            $countSql .= " AND po.supplier_number = ?";
            $countBindings[] = $params['supplier_number'];
        }

        // 金额区间查询
        if (!empty($params['min_amount'])) {
            $countSql .= " AND po.total_fee >= ?";
            $countBindings[] = $params['min_amount'];
        }
        if (!empty($params['max_amount'])) {
            $countSql .= " AND po.total_fee <= ?";
            $countBindings[] = $params['max_amount'];
        }

        $countSql .= "
            AND EXISTS (
                SELECT 1 FROM money_log ml1 
                WHERE ml1.out_trade_no = po.out_trade_no 
                AND ml1.type = 103 
                AND ml1.action_money < 0
            )
            AND NOT EXISTS (
                SELECT 1 FROM money_log ml2 
                WHERE ml2.out_trade_no = po.out_trade_no 
                AND ml2.type = 4 
                AND ml2.action_money > 0
            )
            AND NOT EXISTS (
                SELECT 1 FROM money_log ml3
                WHERE ml3.mch_id = po.mch_id
                  AND ml3.action_money > 0
                  AND (
                        (ml3.out_trade_no = po.out_trade_no AND ml3.type IN (1))
                        OR (ml3.remark LIKE CONCAT('%', po.out_trade_no, '%'))
                  )
                  AND ml3.remark LIKE '%手动补回%'
            )
        ";

        $totalResult = Db::query($countSql, $countBindings);
        $total = $totalResult[0]['total'] ?? 0;

        // 获取商户信息缓存
        $MchList = Cache::get("OrderMchList:" . date('YmdH'));
        if (empty($MchList)) {
            $MchList = Mch::column('id,name,daili_id', 'id');
            Cache::set("OrderMchList:" . date('YmdH'), $MchList, 1800);
        }

        // 判断是否需要隐藏 payway 和上游通道订单号（商户、子商户、代理不返回）
        $shouldHidePayway = in_array($this->role, ['mch', 'mch_child', 'daili']);
        $shouldHideSupplierNumber = in_array($this->role, ['mch', 'mch_child', 'daili']);

        // 格式化返回数据，完全按照现有格式
        $result = [];
        foreach ($orders as $order) {
            $orderData = [
                'id' => $order['id'],
                'mch_id' => $order['mch_id'],
                'evidence' => $order['evidence'],
                'bank_number' => $order['bank_number'],
                'supplier_resp_error' => $order['supplier_resp_error'],
                'supplier_notice_status' => $order['supplier_notice_status'],
                'order_num' => $order['order_num'],
                'out_trade_no' => $order['out_trade_no'],
                'pay_way_id' => $order['pay_way_id'],
                'status' => $order['status'],
                'created_at' => $order['created_at'],
                'order_at' => $order['order_at'],
                'pay_at' => $order['pay_at'],
                'notice_at' => $order['notice_at'],
                'order_fee' => $order['order_fee'],
                'total_fee' => $order['total_fee'],
                'mch_outcome' => $order['mch_outcome'],
                'intercept_at' => $order['intercept_at'],
                'notice_times' => $order['notice_times'],
                'mch' => $MchList[$order['mch_id']] ?? ['name' => '未知商户', 'id' => $order['mch_id'], 'daili_id' => 0]
            ];
            
            // 根据角色决定是否包含 supplier_number
            if (!$shouldHideSupplierNumber) {
                $orderData['supplier_number'] = $order['supplier_number'];
            }
            
            // 根据角色决定是否包含 payway
            if (!$shouldHidePayway) {
                $orderData['payway'] = [
                    'name' => $order['payway_name'],
                    'id' => $order['pay_way_id']
                ];
            }
            
            $result[] = $orderData;
        }

        return [
            'total' => $total,
            'per_page' => $limit,
            'current_page' => $page,
            'last_page' => ceil($total / $limit),
            'data' => $result,
            'count' => [
                'total' => $total,
                'sum_cost' => 0,
                'total_fee' => 0
            ]
        ];
    }

    /**
     * 处理批量补退
     * @param array $orderIds
     * @param string $reason
     * @return array
     */
    private function processBatchRefund($orderIds, $reason)
    {
        $result = [
            'total' => count($orderIds),
            'success' => 0,
            'failed' => 0,
            'details' => []
        ];

        // 开启事务
        Db::startTrans();

        try {
            foreach ($orderIds as $orderId) {
                $refundResult = $this->processSingleRefund($orderId, $reason);
                $result['details'][] = $refundResult;

                if ($refundResult['status'] === 'success') {
                    $result['success']++;
                } else {
                    $result['failed']++;
                }
            }

            // 提交事务
            Db::commit();

            // 记录操作日志
            $this->logBatchRefundOperation($orderIds, $reason, $result);

            return $result;

        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 处理单个订单退款
     * @param int $orderId
     * @param string $reason
     * @return array
     */
    private function processSingleRefund($orderId, $reason)
    {
        try {
            // 1. 查询订单信息
            $order = $this->model->where('id', $orderId)->find();
            if (!$order) {
                return [
                    'order_id' => $orderId,
                    'out_trade_no' => '',
                    'status' => 'failed',
                    'message' => '订单不存在'
                ];
            }

            // 2. 检查订单状态
            if ($order['status'] != '-1') {
                return [
                    'order_id' => $orderId,
                    'out_trade_no' => $order['out_trade_no'],
                    'status' => 'failed',
                    'message' => '订单状态不是失败，当前状态: ' . $order['status']
                ];
            }

            // 3. 检查是否已退款
            $hasRefund = Db::name('money_log')
                ->where('out_trade_no', $order['out_trade_no'])
                ->where('type', 4)  // 代付退款类型
                ->where('action_money', '>', 0)  // 退款（正数）
                ->find();

            if ($hasRefund) {
                return [
                    'order_id' => $orderId,
                    'out_trade_no' => $order['out_trade_no'],
                    'status' => 'failed',
                    'message' => '订单已退款，无需重复退款'
                ];
            }

            // 4. 检查是否有扣款记录
            $hasDeduction = Db::name('money_log')
                ->where('out_trade_no', $order['out_trade_no'])
                ->where('type', 103)  // 代付扣款类型
                ->where('action_money', '<', 0)  // 扣款（负数）
                ->find();

            if (!$hasDeduction) {
                return [
                    'order_id' => $orderId,
                    'out_trade_no' => $order['out_trade_no'],
                    'status' => 'failed',
                    'message' => '没有扣款记录，无需退款'
                ];
            }

            // 5. 执行退款
            $refundAmount = $order['mch_outcome'];  // 使用商户实际扣款金额

            // 对于已经是失败状态的订单，直接执行退款而不改变状态
            if ($order['status'] == '-1') {
                // 直接执行退款逻辑
                $refundResult = $this->executeRefundForFailedOrder($order, $refundAmount);
            } else {
                // 调用原有的退款方法（会改变订单状态）
                $refundResult = \app\model\PayOrder::ToFailWithMoney($orderId);
            }

            if ($refundResult) {
                // 6. 更新订单信息
                $this->model->where('id', $orderId)->update([
                    'supplier_resp_error' => 2,  // 标记为已处理
                    'res_msg' => '批量补退: ' . $reason,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

                // 7. 记录退款日志
                $this->logRefundOperation($order, $refundAmount, $reason);

                return [
                    'order_id' => $orderId,
                    'out_trade_no' => $order['out_trade_no'],
                    'status' => 'success',
                    'message' => '退款成功，金额: ' . $refundAmount
                ];
            } else {
                return [
                    'order_id' => $orderId,
                    'out_trade_no' => $order['out_trade_no'],
                    'status' => 'failed',
                    'message' => '退款执行失败'
                ];
            }

        } catch (\Exception $e) {
            return [
                'order_id' => $orderId,
                'out_trade_no' => $order['out_trade_no'] ?? '',
                'status' => 'failed',
                'message' => '处理异常: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 为失败订单执行退款（不改变订单状态）
     * @param array $order
     * @param string $refundAmount
     * @return bool
     */
    private function executeRefundForFailedOrder($order, $refundAmount)
    {
        try {
            Log::info('开始执行失败订单退款: order_id=' . $order['id'] . ', out_trade_no=' . $order['out_trade_no'] . ', refundAmount=' . $refundAmount);
            
            // 检查所有资金记录（用于调试）
            $allMoneyLogs = Db::name('money_log')
                ->where('out_trade_no', $order['out_trade_no'])
                ->select();
            Log::info('订单所有资金记录: out_trade_no=' . $order['out_trade_no'] . ', count=' . count($allMoneyLogs));
            foreach ($allMoneyLogs as $log) {
                Log::info('资金记录: id=' . $log['id'] . ', type=' . $log['type'] . ', action_money=' . $log['action_money'] . ', remark=' . $log['remark']);
            }

            // 检查是否已存在退款记录
            $hasRefund = Db::name('money_log')
                ->where('out_trade_no', $order['out_trade_no'])
                ->where('type', 4)
                ->where('action_money', '>', 0)
                ->find();

            if ($hasRefund) {
                Log::info('订单已存在退款记录，跳过: out_trade_no=' . $order['out_trade_no'] . ', refund_id=' . $hasRefund['id'] . ', amount=' . $hasRefund['action_money']);
                return true; // 已退款，返回true表示成功
            }

            // 执行退款
            $logExtend = [];
            $logExtend['order_num'] = $order['order_num'];
            $logExtend['out_trade_no'] = $order['out_trade_no'];

            Log::info('准备执行商户退款: mch_id=' . $order['mch_id'] . ', amount=' . $refundAmount);
            
            try {
                // 给用户账户加回金额
                \app\model\Mch::MoneyAction((int)$order['mch_id'], (float)$refundAmount, 4, "代付订单补退", (int)$order['id'], $logExtend);
                Log::info('商户退款执行成功: mch_id=' . $order['mch_id']);
            } catch (\Exception $e) {
                Log::error('商户退款执行失败: mch_id=' . $order['mch_id'] . ', 错误=' . $e->getMessage());
                throw $e; // 重新抛出异常
            }

            // 如果有代理，扣回代理的钱
            $dailiId = $order['daili_id'] ?? 0;
            $dailiIncome = $order['daili_income'] ?? 0;
            if ($dailiId > 0 && bccomp($dailiIncome, '0', 4) > 0) {
                Log::info('准备执行代理退款: daili_id=' . $dailiId . ', amount=' . $dailiIncome);
                \app\model\Mch::MoneyAction((int)$dailiId, -(float)$dailiIncome, 105, "代付失败，代理分成退回", (int)$order['id'], $logExtend);
                Log::info('代理退款执行成功: daili_id=' . $dailiId);
            }

            Log::info('失败订单退款完成: order_id=' . $order['id']);
            return true;
        } catch (\Exception $e) {
            Log::error('失败订单退款异常: order_id=' . $order['id'] . ', 错误=' . $e->getMessage());
            return false;
        }
    }

    /**
     * 记录批量补退操作日志
     * @param array $orderIds
     * @param string $reason
     * @param array $result
     */
    private function logBatchRefundOperation($orderIds, $reason, $result)
    {
        $logData = [
            'operation' => 'batch_refund',
            'operator' => $this->admin_id,
            'reason' => $reason,
            'total_orders' => $result['total'],
            'success_count' => $result['success'],
            'failed_count' => $result['failed'],
            'order_ids' => implode(',', $orderIds),
            'details' => json_encode($result['details'], JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
            'ip' => request()->ip()
        ];

        // 记录到操作日志表
        AdminActionLog::addLog(0, $this->admin_id, '批量补退操作', json_encode($logData, JSON_UNESCAPED_UNICODE));

        // 记录到系统日志
        Log::info('批量补退操作: ' . json_encode($logData, JSON_UNESCAPED_UNICODE));
    }

    /**
     * 记录单个退款操作日志
     * @param array $order
     * @param string $refundAmount
     * @param string $reason
     */
    private function logRefundOperation($order, $refundAmount, $reason)
    {
        $logData = [
            'operation' => 'single_refund',
            'operator' => $this->admin_id,
            'order_id' => $order['id'],
            'out_trade_no' => $order['out_trade_no'],
            'mch_id' => $order['mch_id'],
            'refund_amount' => $refundAmount,
            'reason' => $reason,
            'created_at' => date('Y-m-d H:i:s'),
            'ip' => request()->ip()
        ];

        // 记录到操作日志表
        AdminActionLog::addLog($order['mch_id'], $this->admin_id, '补退操作', json_encode($logData, JSON_UNESCAPED_UNICODE));

        // 记录到系统日志
        Log::info('补退操作: ' . json_encode($logData, JSON_UNESCAPED_UNICODE));
    }


}
