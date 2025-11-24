<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\TransafeImpl;
use app\supplier\payImples\TransafePayImpl;
use app\exception\NoticeErrorException;
use think\facade\Log;

class Transafe extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'orderId';
    
    /**
     * @var TransafeImpl
     */
    public $model;
    
    /**
     * @var TransafePayImpl
     */
    private $payModel;

    public function initialize()
    {
        $param = request()->param();
        $header = request()->header();
        
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($header, JSON_UNESCAPED_UNICODE), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 记录通知日志（会自己读取rawBody）
        SupplierNotice::addLog($param, $header, $this->outTradeNoKey);
        
        $this->model = new TransafeImpl();
        $this->payModel = new TransafePayImpl();
        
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
        // 获取原始请求体（form-data格式）
        // 使用file_get_contents直接读取，避免request()->getContent()只能读取一次的问题
        $requestBody = file_get_contents('php://input');
        
        // 解析form-data参数
        parse_str($requestBody, $param);
        
        try {
            // 直接传递原始请求体给notice方法（验证签名、变更订单状态、通知下游）
            $noticeData = $this->model->notice($requestBody);
            
            if ($noticeData === false) {
                Log::write('Transafe代收回调验证失败（签名或IP），返回FAIL', 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }

            Log::write('Transafe代收回调验证通过，回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE), 'notice');

            // 如果notice方法返回true，说明已经处理完成（包括变更订单状态和通知下游），直接返回成功
            if ($noticeData === true) {
                Log::write('Transafe代收回调已处理完成，返回OK给上游', 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'OK';
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daishou');
            if ($handleResult === false) {
                Log::write('Transafe代收回调处理失败: 订单不存在或处理异常', 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }

            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            Log::write('Transafe代收回调处理完成，返回OK给上游', 'notice');
            return 'OK';
            
        } catch (\Exception $e) {
            Log::write('Transafe代收回调处理异常: ' . $e->getMessage(), 'notice');
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'FAIL';
        }
    }

    /**
     * 代付回调通知
     */
    public function paynotifyUrl()
    {
        // 获取原始请求体
        $requestBody = request()->getContent();
        
        try {
            // 直接传递原始请求体给notice方法
            $noticeData = $this->payModel->notice($requestBody);
            
            if ($noticeData === false) {
                Log::error('Transafe代付回调验证失败');
                return 'FAIL';
            }

            Log::info('Transafe代付回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Transafe代付回调已处理完成');
                return 'OK';
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daifu');
            if ($handleResult === false) {
                Log::error('Transafe代付回调处理失败: 订单不存在或处理异常');
                return 'FAIL';
            }

            return 'OK';
            
        } catch (\Exception $e) {
            Log::error('Transafe代付回调处理异常: ' . $e->getMessage());
            return 'FAIL';
        }
    }

    /**
     * 处理订单通知
     */
    private function handleOrderNotice($noticeData, $type)
    {
        $outTradeNo = $noticeData['out_trade_no'];
        $supplierOrderNo = $type === 'daishou' ? $noticeData['supplier_number'] : $noticeData['supplier_order_no'];
        $status = $noticeData['status'];
        $totalFee = $noticeData['total_fee'] ?? 0;

        if ($type === 'daishou') {
            // 代收订单处理
            $order = Order::where('out_trade_no', $outTradeNo)->find();
            if (!$order) {
                Log::error('Transafe代收订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_number' => $supplierOrderNo,
                'total_fee' => $totalFee,
                'status' => $status
            ];

            Order::where('id', $order['id'])->update($updateData);
            
            Log::info('Transafe代收订单状态更新: ' . $outTradeNo . ' -> ' . $status);

        } else {
            // 代付订单处理
            $payOrder = PayOrder::where('out_trade_no', $outTradeNo)->find();
            if (!$payOrder) {
                Log::error('Transafe代付订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_order_no' => $supplierOrderNo,
                'order_fee' => $totalFee,
                'status' => $status
            ];

            PayOrder::where('id', $payOrder['id'])->update($updateData);
            
            Log::info('Transafe代付订单状态更新: ' . $outTradeNo . ' -> ' . $status);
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
                'supplier_number' => $order['supplier_number']
            ], []);

            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Transafe代收查询测试异常: ' . $e->getMessage());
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
                'supplier_order_no' => $payOrder['supplier_order_no']
            ], []);

            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Transafe代付查询测试异常: ' . $e->getMessage());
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
            Log::error('Transafe余额查询测试异常: ' . $e->getMessage());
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
                'id' => 999999,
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
                'way_code' => $param['way_code'] ?? 'QRIS'
            ];

            $result = $this->model->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Transafe代收创建测试异常: ' . $e->getMessage());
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
                'id' => 999999,
                'out_trade_no' => 'PAY_TEST_' . time(),
                'order_fee' => $param['amount'] ?? 10000,
                'account_name' => $param['account_name'] ?? 'Test Account',
                'account_no' => $param['account_no'] ?? '1234567890',
                'bank_number' => $param['bank_number'] ?? '1',
                'remark' => $param['remark'] ?? '测试代付',
                'phone' => $param['phone'] ?? '',
                'email' => $param['email'] ?? '',
                'address' => $param['address'] ?? ''
            ];

            $passageWayDevConfig = [
                'type' => $param['type'] ?? 'bankcard',
                'way_code' => $param['way_code'] ?? 'BCA'
            ];

            $result = $this->payModel->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Transafe代付创建测试异常: ' . $e->getMessage());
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
            
            // Transafe特定的IP白名单验证
            $clientIp = getRealIp();
            $ipWhiteList = $this->model->getIpWhiteList();
            
            if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
                $param = request()->param();
                Log::write('Transafe IP验证失败: ' . $clientIp . ' 白名单: ' . implode(',', $ipWhiteList) . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_ILLEGAL_IP, $this->outTradeNoKey);
                throw new NoticeErrorException('IP不在白名单中');
            }
            
            Log::write('Transafe IP验证通过: ' . $clientIp, 'notice');
        }
    }
}


