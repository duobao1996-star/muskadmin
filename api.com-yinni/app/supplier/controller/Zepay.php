<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\ZeImpl;
use app\supplier\payImples\ZePayImpl;
use app\exception\NoticeErrorException;
use think\facade\Log;

class Zepay extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'mchOrderNo';
    
    /**
     * @var ZeImpl
     */
    public $model;
    
    /**
     * @var ZePayImpl
     */
    private $payModel;

    public function initialize()
    {
        $param = request()->param();
        $header = request()->header();
        
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($header, JSON_UNESCAPED_UNICODE), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 记录通知日志
        SupplierNotice::addLog($param, $header, $this->outTradeNoKey);
        
        $this->model = new ZeImpl();
        $this->payModel = new ZePayImpl();
        
        // 只在回调接口中检查IP白名单，测试接口不需要
        $action = request()->action();
        if (in_array($action, ['notifyUrl', 'returnUrl', 'paynotifyUrl'])) {
            $this->checkIp();
        }
    }

    /**
     * 代收回调通知
     */
    public function notifyUrl()
    {
        // ZEPAY回调使用 form-urlencoded 格式，不是JSON
        $param = request()->param();
        
        try {
            // 传递参数给notice方法处理
            $noticeData = $this->model->notice($param);
            
            if ($noticeData === false) {
                Log::error('ZEPAY代收回调验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                // ZEPAY要求返回success字符串
                return 'fail';
            }

            Log::info('ZEPAY代收回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('ZEPAY代收回调已处理完成');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'success';
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daishou');
            if ($handleResult === false) {
                Log::error('ZEPAY代收回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }

            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            return 'success';
            
        } catch (\Exception $e) {
            Log::error('ZEPAY代收回调处理异常: ' . $e->getMessage());
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'fail';
        }
    }

    /**
     * 代付回调通知
     */
    public function paynotifyUrl()
    {
        // ZEPAY回调使用 form-urlencoded 格式，不是JSON
        $param = request()->param();
        
        try {
            // 传递参数给notice方法处理
            $noticeData = $this->payModel->notice($param);
            
            if ($noticeData === false) {
                Log::error('ZEPAY代付回调验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }

            Log::info('ZEPAY代付回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('ZEPAY代付回调已处理完成');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'success';
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daifu');
            if ($handleResult === false) {
                Log::error('ZEPAY代付回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }

            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            return 'success';
            
        } catch (\Exception $e) {
            Log::error('ZEPAY代付回调处理异常: ' . $e->getMessage());
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'fail';
        }
    }

    /**
     * 处理订单通知
     */
    private function handleOrderNotice($noticeData, $type)
    {
        $outTradeNo = $noticeData['out_trade_no'];
        $supplierOrderNo = $type === 'daishou' ? $noticeData['payOrderId'] : $noticeData['transferId'];
        $status = $noticeData['status'];
        $totalFee = $noticeData['total_fee'] ?? 0;

        if ($type === 'daishou') {
            // 代收订单处理
            $order = Order::where('out_trade_no', $outTradeNo)->find();
            if (!$order) {
                Log::error('ZEPAY代收订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_number' => $supplierOrderNo,
                'total_fee' => $totalFee,
                'status' => $status
            ];

            Order::where('id', $order['id'])->update($updateData);
            
            Log::info('ZEPAY代收订单状态更新: ' . $outTradeNo . ' -> ' . $status);

        } else {
            // 代付订单处理
            $payOrder = PayOrder::where('out_trade_no', $outTradeNo)->find();
            if (!$payOrder) {
                Log::error('ZEPAY代付订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_order_no' => $supplierOrderNo,
                'order_fee' => $totalFee,
                'status' => $status
            ];

            PayOrder::where('id', $payOrder['id'])->update($updateData);
            
            Log::info('ZEPAY代付订单状态更新: ' . $outTradeNo . ' -> ' . $status);
        }
        
        return true;
    }

    /**
     * 代收查询测试
     */
    public function queryTest()
    {
        try {
            $outTradeNo = request()->param('out_trade_no');
            if (empty($outTradeNo)) {
                return json(['status' => 'error', 'message' => '订单号不能为空']);
            }

            $order = Order::where('out_trade_no', $outTradeNo)->find();
            if (!$order) {
                return json(['status' => 'error', 'message' => '订单不存在']);
            }

            $result = $this->model->query([
                'out_trade_no' => $outTradeNo,
                'payOrderId' => $order['supplier_number']
            ], []);

            return json($result);
            
        } catch (\Exception $e) {
            Log::error('ZEPAY代收查询测试异常: ' . $e->getMessage());
            return json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 代付查询测试
     */
    public function payQueryTest()
    {
        try {
            $outTradeNo = request()->param('out_trade_no');
            if (empty($outTradeNo)) {
                return json(['status' => 'error', 'message' => '订单号不能为空']);
            }

            $payOrder = PayOrder::where('out_trade_no', $outTradeNo)->find();
            if (!$payOrder) {
                return json(['status' => 'error', 'message' => '订单不存在']);
            }

            $result = $this->payModel->query([
                'out_trade_no' => $outTradeNo,
                'transferId' => $payOrder['supplier_order_no']
            ], []);

            return json($result);
            
        } catch (\Exception $e) {
            Log::error('ZEPAY代付查询测试异常: ' . $e->getMessage());
            return json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 余额查询测试
     */
    public function balanceTest()
    {
        try {
            $result = $this->payModel->balance();
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('ZEPAY余额查询测试异常: ' . $e->getMessage());
            return json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 代收创建测试
     */
    public function createTest()
    {
        try {
            $param = request()->param();
            
            // 构建测试订单数据
            $orderData = [
                'id' => 999999, // 测试ID
                'out_trade_no' => 'TEST_' . time(),
                'total_fee' => $param['amount'] ?? 10000,
                'subject' => $param['subject'] ?? '测试订单',
                'body' => $param['body'] ?? '测试订单描述',
                'user_name' => $param['user_name'] ?? 'Test User',
                'user_phone' => $param['user_phone'] ?? '1234567890',
                'user_email' => $param['user_email'] ?? 'test@example.com',
                'return_url' => $param['return_url'] ?? '',
                'spbill_create_ip' => request()->ip()
            ];

            $passageWayDevConfig = [
                'payMethod' => $param['pay_method'] ?? 'cashier',
                'countryId' => $param['country_id'] ?? 10021,
                'currency' => $param['currency'] ?? 'IDR'
            ];

            $result = $this->model->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('ZEPAY代收创建测试异常: ' . $e->getMessage());
            return json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 代付创建测试
     */
    public function payCreateTest()
    {
        try {
            $param = request()->param();
            
            // 构建测试订单数据
            $orderData = [
                'id' => 999999, // 测试ID
                'out_trade_no' => 'PAY_TEST_' . time(),
                'order_fee' => $param['amount'] ?? 10000,
                'account_name' => $param['account_name'] ?? 'Test Account',
                'account_no' => $param['account_no'] ?? '1234567890',
                'bank_number' => $param['bank_number'] ?? '1',
                'remark' => $param['remark'] ?? '测试代付',
                'id_type' => $param['id_type'] ?? '',
                'id_card' => $param['id_card'] ?? '',
                'phone' => $param['phone'] ?? '',
                'email' => $param['email'] ?? ''
            ];

            $passageWayDevConfig = [
                'accountType' => $param['account_type'] ?? '00000',
                'bankName' => $param['bank_name'] ?? '',
                'countryId' => $param['country_id'] ?? 10021,
                'currency' => $param['currency'] ?? 'IDR'
            ];

            $result = $this->payModel->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('ZEPAY代付创建测试异常: ' . $e->getMessage());
            return json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 检查IP白名单
     */
    public function checkIp()
    {
        $debug = $this->request->header('devdebugip123', 0);
        Log::write($this->request->url(true) . '请求ip:' . getRealIp(), 'notice');
        
        // 只在开发环境允许调试头绕过
        $isDev = env('app.app_debug', false) && env('app.LOCAL_DEV', 0);
        
        if ($debug && $isDev) {
            Log::write('开发环境调试请求ip:' . getRealIp(), 'notice');
        } else {
            // 内部服务器IP白名单
            if(in_array(getRealIp(),['15.229.60.43','177.71.149.205'])){
                Log::write('内部服务器IP通过验证:' . getRealIp(), 'notice');
                return true;
            }
            
            // ZEPAY特定的IP白名单验证
            $clientIp = getRealIp();
            $ipWhiteList = $this->model->getIpWhiteList();
            
            if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
                $param = request()->param();
                Log::write('ZEPAY IP验证失败: ' . $clientIp . ' 白名单: ' . implode(',', $ipWhiteList) . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_ILLEGAL_IP, $this->outTradeNoKey);
                throw new NoticeErrorException('IP不在白名单中');
            }
            
            Log::write('ZEPAY IP验证通过: ' . $clientIp, 'notice');
        }
    }
}

