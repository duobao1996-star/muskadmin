<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\CashyImpl;
use app\supplier\payImples\CashyPayImpl;
use app\exception\NoticeErrorException;
use think\facade\Log;

class Cashypay extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'mchOrderNo';
    
    /**
     * @var CashyImpl
     */
    public $model;
    
    /**
     * @var CashyPayImpl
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
        
        $this->model = new CashyImpl();
        $this->payModel = new CashyPayImpl();
        
        // 只在回调接口中检查IP白名单，测试接口不需要
        $action = request()->action();
        if (in_array($action, ['notifyUrl', 'notifyUrlV2', 'returnUrl', 'paynotifyUrl'])) {
            $this->checkIp();
        }
    }

    /**
     * 代收回调通知
     */
    public function notifyUrl()
    {
        // 获取JSON数据并解析为数组
        $requestBody = request()->getContent();
        $param = json_decode($requestBody, true) ?: [];
        
        try {
            // 直接传递原始请求体给notice方法，让它自己解析
            $noticeData = $this->model->notice($requestBody);
            
            if ($noticeData === false) {
                Log::error('Cashy代收回调验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return json(['status' => 'FAIL', 'message' => '验证失败']);
            }

            Log::info('Cashy代收回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 🔧 修复：如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Cashy代收回调已处理完成');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return json(['status' => 'SUCCESS']);
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daishou');
            if ($handleResult === false) {
                Log::error('Cashy代收回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return json(['status' => 'FAIL', 'message' => '订单不存在']);
            }

            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            return json(['status' => 'SUCCESS']);
            
        } catch (\Exception $e) {
            Log::error('Cashy代收回调处理异常: ' . $e->getMessage());
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return json(['status' => 'FAIL', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 代付回调通知
     */
    public function paynotifyUrl()
    {
        // 获取JSON数据并解析为数组
        $requestBody = request()->getContent();
        $param = json_decode($requestBody, true) ?: [];
        
        try {
            // 直接传递原始请求体给notice方法，让它自己解析
            $noticeData = $this->payModel->notice($requestBody);
            
            if ($noticeData === false) {
                Log::error('Cashy代付回调验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return json(['status' => 'FAIL', 'message' => '验证失败']);
            }

            Log::info('Cashy代付回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 🔧 修复：如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Cashy代付回调已处理完成');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return json(['status' => 'SUCCESS']);
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daifu');
            if ($handleResult === false) {
                Log::error('Cashy代付回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return json(['status' => 'FAIL', 'message' => '订单不存在']);
            }

            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            return json(['status' => 'SUCCESS']);
            
        } catch (\Exception $e) {
            Log::error('Cashy代付回调处理异常: ' . $e->getMessage());
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return json(['status' => 'FAIL', 'message' => $e->getMessage()]);
        }
    }

    /**
     * 处理订单通知
     */
    private function handleOrderNotice($noticeData, $type)
    {
        $outTradeNo = $noticeData['out_trade_no'];
        // 修复：兼容两种字段名，避免字段缺失错误
        if ($type === 'daishou') {
            $supplierOrderNo = $noticeData['supplier_number'] ?? '';
        } else {
            $supplierOrderNo = $noticeData['supplier_order_no'] ?? $noticeData['supplier_number'] ?? '';
        }
        $status = $noticeData['status'];
        // 修复：兼容两种金额字段名
        $totalFee = $noticeData['total_fee'] ?? $noticeData['order_fee'] ?? 0;

        if ($type === 'daishou') {
            // 代收订单处理
            $order = Order::where('out_trade_no', $outTradeNo)->find();
            if (!$order) {
                Log::error('Cashy代收订单不存在: ' . $outTradeNo);
                // 🔧 修复：订单不存在时返回false，让控制器返回FAIL响应
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_number' => $supplierOrderNo, // 修复字段名
                'total_fee' => $totalFee,
                'status' => $status
            ];

            Order::where('id', $order['id'])->update($updateData);
            
            Log::info('Cashy代收订单状态更新: ' . $outTradeNo . ' -> ' . $status);

        } else {
            // 代付订单处理
            $payOrder = PayOrder::where('out_trade_no', $outTradeNo)->find();
            if (!$payOrder) {
                Log::error('Cashy代付订单不存在: ' . $outTradeNo);
                // 🔧 修复：订单不存在时返回false，让控制器返回FAIL响应
                return false;
            }

            // 更新订单状态
            // 修复：pay_order 表实际使用的是 supplier_number 字段
            $updateData = [
                'supplier_number' => $supplierOrderNo,  // 修复：使用数据库实际字段名
                'order_fee' => $totalFee,
                'status' => $status
            ];

            PayOrder::where('id', $payOrder['id'])->update($updateData);
            
            Log::info('Cashy代付订单状态更新: ' . $outTradeNo . ' -> ' . $status);
        }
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
                'supplier_number' => $order['supplier_number'] // 修复字段名
            ], []);

            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Cashy代收查询测试异常: ' . $e->getMessage());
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
                'supplier_order_no' => $payOrder['supplier_order_no'] // 代付字段名
            ], []);

            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Cashy代付查询测试异常: ' . $e->getMessage());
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
            Log::error('Cashy余额查询测试异常: ' . $e->getMessage());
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
                'user_name' => $param['user_name'] ?? 'Test User',
                'user_phone' => $param['user_phone'] ?? '1234567890',
                'user_email' => $param['user_email'] ?? 'test@example.com',
                'return_url' => $param['return_url'] ?? '',
                'spbill_create_ip' => request()->ip()
            ];

            $passageWayDevConfig = [
                'payType' => $param['pay_type'] ?? '41'
            ];

            $result = $this->model->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Cashy代收创建测试异常: ' . $e->getMessage());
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
                'accountType' => $param['account_type'] ?? '3'
            ];

            $result = $this->payModel->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Cashy代付创建测试异常: ' . $e->getMessage());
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
            
            // Cashy特定的IP白名单验证
            $clientIp = getRealIp();
            $ipWhiteList = $this->model->getIpWhiteList();
            
            if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
                $param = request()->param();
                Log::write('Cashy IP验证失败: ' . $clientIp . ' 白名单: ' . implode(',', $ipWhiteList) . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_ILLEGAL_IP, $this->outTradeNoKey);
                throw new NoticeErrorException('IP不在白名单中');
            }
            
            Log::write('Cashy IP验证通过: ' . $clientIp, 'notice');
        }
    }
}
