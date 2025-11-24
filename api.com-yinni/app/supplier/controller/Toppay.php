<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\ToppayImpl;
use app\supplier\payImples\ToppayPayImpl;
use app\exception\NoticeErrorException;
use think\facade\Log;

class Toppay extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'outTradeNo';
    
    /**
     * @var ToppayImpl
     */
    public $model;
    
    /**
     * @var ToppayPayImpl
     */
    private $payModel;
    
    /**
     * 缓存的请求体（因为request()->getContent()只能读取一次）
     */
    private $cachedRequestBody;

    public function initialize()
    {
        $header = request()->header();
        
        
        // 因为getContent()只能读取一次，后续在notifyUrl()中还需要使用
        $this->cachedRequestBody = request()->getContent();
        $requestBody = $this->cachedRequestBody;
        
        // 解析JSON请求体（如果是JSON格式）
        $param = [];
        if (!empty($requestBody)) {
            $jsonDecoded = json_decode($requestBody, true);
            if (is_array($jsonDecoded)) {
                $param = $jsonDecoded;
            }
        }
        
        // 如果JSON解析失败，回退到param()获取GET/POST参数
        if (empty($param)) {
            $param = request()->param();
        }
        
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($header, JSON_UNESCAPED_UNICODE), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 记录通知日志 - Toppay的订单号在data对象中，需要传递data对象
        // 如果是Toppay回调格式（有data字段），传递data对象；否则传递完整param
        $paramForLog = isset($param['data']) && is_array($param['data']) ? $param['data'] : $param;
        SupplierNotice::addLog($paramForLog, $header, $this->outTradeNoKey, $requestBody);
        
        // 只在回调接口中检查IP白名单，测试接口不需要
        $action = request()->action();
        if (in_array($action, ['notifyUrl', 'notifyUrlV2', 'returnUrl', 'paynotifyUrl'])) {
            // 先检查IP白名单（在checkIp内部初始化model）
            $this->checkIp();
        }
        
        // 初始化模型（在IP检查之后）
        $this->model = new ToppayImpl();
        $this->payModel = new ToppayPayImpl();
    }

    /**
     * 代收回调通知
     */
    public function notifyUrl()
    {
        // 使用缓存的请求体（在initialize中已经读取过，因为getContent()只能读取一次）
        $requestBody = $this->cachedRequestBody;
        $param = json_decode($requestBody, true) ?: [];
        
        // Toppay的订单号在data对象中，提取data用于updateRes
        $paramForUpdate = isset($param['data']) && is_array($param['data']) ? $param['data'] : $param;
        
        try {
            // 直接传递原始请求体给notice方法
            $noticeData = $this->model->notice($requestBody);
            
            if ($noticeData === false) {
                Log::error('Toppay代收回调验证失败');
                SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }

            Log::info('Toppay代收回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Toppay代收回调已处理完成');
                SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'SUCCESS';
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daishou');
            if ($handleResult === false) {
                Log::error('Toppay代收回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }

            SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            return 'SUCCESS';
            
        } catch (\Exception $e) {
            Log::error('Toppay代收回调处理异常: ' . $e->getMessage());
            SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'FAIL';
        }
    }

    /**
     * 代付回调通知
     */
    public function paynotifyUrl()
    {
        // 使用缓存的请求体（在initialize中已经读取过，因为getContent()只能读取一次）
        $requestBody = $this->cachedRequestBody;
        $param = json_decode($requestBody, true) ?: [];
        
        // Toppay的订单号在data对象中，提取data用于updateRes
        $paramForUpdate = isset($param['data']) && is_array($param['data']) ? $param['data'] : $param;
        
        try {
            // 直接传递原始请求体给notice方法
            $noticeData = $this->payModel->notice($requestBody);
            
            if ($noticeData === false) {
                Log::error('Toppay代付回调验证失败');
                SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }

            Log::info('Toppay代付回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Toppay代付回调已处理完成');
                SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'SUCCESS';
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daifu');
            if ($handleResult === false) {
                Log::error('Toppay代付回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }

            SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            return 'SUCCESS';
            
        } catch (\Exception $e) {
            Log::error('Toppay代付回调处理异常: ' . $e->getMessage());
            SupplierNotice::updateRes($paramForUpdate, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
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
                Log::error('Toppay代收订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_number' => $supplierOrderNo,
                'total_fee' => $totalFee,
                'status' => $status
            ];

            Order::where('id', $order['id'])->update($updateData);
            
            Log::info('Toppay代收订单状态更新: ' . $outTradeNo . ' -> ' . $status);

        } else {
            // 代付订单处理
            $payOrder = PayOrder::where('out_trade_no', $outTradeNo)->find();
            if (!$payOrder) {
                Log::error('Toppay代付订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_order_no' => $supplierOrderNo,
                'order_fee' => $totalFee,
                'status' => $status
            ];

            PayOrder::where('id', $payOrder['id'])->update($updateData);
            
            Log::info('Toppay代付订单状态更新: ' . $outTradeNo . ' -> ' . $status);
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
            Log::error('Toppay代收查询测试异常: ' . $e->getMessage());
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
            Log::error('Toppay代付查询测试异常: ' . $e->getMessage());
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
            Log::error('Toppay余额查询测试异常: ' . $e->getMessage());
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
                'payProductCode' => $param['pay_product_code'] ?? 'IDNQRIS'
            ];

            $result = $this->model->create($orderData, $passageWayDevConfig);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Toppay代收创建测试异常: ' . $e->getMessage());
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
                'phone' => $param['phone'] ?? '',
                'email' => $param['email'] ?? ''
            ];

            $result = $this->payModel->create($orderData, []);
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('Toppay代付创建测试异常: ' . $e->getMessage());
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
            
            // Toppay特定的IP白名单验证
            $clientIp = getRealIp();
            
            // 如果没有初始化model，临时创建一个来获取白名单
            if (!$this->model) {
                $tempModel = new \app\supplier\Imples\ToppayImpl();
                $ipWhiteList = $tempModel->getIpWhiteList();
            } else {
                $ipWhiteList = $this->model->getIpWhiteList();
            }
            
            if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
                $param = request()->param();
                Log::write('Toppay IP验证失败: ' . $clientIp . ' 白名单: ' . implode(',', $ipWhiteList) . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_ILLEGAL_IP, $this->outTradeNoKey);
                throw new NoticeErrorException('IP不在白名单中');
            }
            
            Log::write('Toppay IP验证通过: ' . $clientIp, 'notice');
        }
    }
}
