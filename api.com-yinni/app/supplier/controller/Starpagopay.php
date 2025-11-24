<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\StarpagoImpl;
use app\supplier\payImples\StarpagoPayImpl;
use app\exception\NoticeErrorException;
use think\facade\Log;
use Exception;

class Starpagopay extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'merOrderNo';
    
    /**
     * @var StarpagoImpl
     */
    public $model;
    
    /**
     * @var StarpagoPayImpl
     */
    private $payModel;

    public function initialize()
    {
        // 🔧 修复：正确获取 JSON POST 数据
        $requestBody = request()->getContent();
        $param = [];
        
        // 如果是 JSON 数据，解析 JSON
        if (!empty($requestBody) && request()->contentType() === 'application/json') {
            $param = json_decode($requestBody, true) ?: [];
        } else {
            // 否则使用 param() 获取表单数据
            $param = request()->param();
        }
        
        $header = request()->header();
        
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($header, JSON_UNESCAPED_UNICODE), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 记录通知日志
        SupplierNotice::addLog($param, $header, $this->outTradeNoKey);
        
        $this->model = new StarpagoImpl();
        $this->payModel = new StarpagoPayImpl();
        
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
        try {
            // 获取POST数据
            $input = file_get_contents('php://input');
            $params = json_decode($input, true);
            
            if (!$params) {
                Log::error('Starpago代收回调数据解析失败');
                http_response_code(400);
                echo 'Invalid JSON';
                return;
            }
            
            Log::info('Starpago代收回调通知: ' . $input);
            
            // 处理回调通知 - 参考Cashy的处理方式
            $noticeData = $this->model->notice($params);
            
            if ($noticeData === false) {
                Log::error('Starpago代收回调验证失败');
                SupplierNotice::updateRes($params, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                http_response_code(400);
                echo '验证失败';
                return;
            }

            Log::info('Starpago代收回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Starpago代收回调已处理完成');
                SupplierNotice::updateRes($params, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                http_response_code(200);
                echo 'success';
                return;
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daishou');
            if ($handleResult === false) {
                Log::error('Starpago代收回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($params, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                http_response_code(200);
                echo 'success';
                return;
            }

            SupplierNotice::updateRes($params, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            
            // 必须返回success
            http_response_code(200);
            echo 'success';
            
        } catch (Exception $e) {
            Log::error('Starpago代收回调异常: ' . $e->getMessage());
            SupplierNotice::updateRes($params ?? [], SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            http_response_code(500);
            echo 'error';
        }
    }

    /**
     * 处理订单通知 - 参考Cashy的处理方式
     */
    private function handleOrderNotice($noticeData, $type)
    {
        $outTradeNo = $noticeData['out_trade_no'];
        $supplierOrderNo = $noticeData['supplier_number'] ?? '';
        $status = $noticeData['status'];
        $totalFee = $noticeData['total_fee'] ?? 0;

        if ($type === 'daishou') {
            // 代收订单处理
            $order = Order::where('out_trade_no', $outTradeNo)->find();
            if (!$order) {
                Log::error('Starpago代收订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_number' => $supplierOrderNo,
                'total_fee' => $totalFee,
                'status' => $status
            ];

            Order::where('id', $order['id'])->update($updateData);
            
            Log::info('Starpago代收订单状态更新: ' . $outTradeNo . ' -> ' . $status);

        } else {
            // 代付订单处理
            $payOrder = PayOrder::where('out_trade_no', $outTradeNo)->find();
            if (!$payOrder) {
                Log::error('Starpago代付订单不存在: ' . $outTradeNo);
                return false;
            }

            // 更新订单状态
            $updateData = [
                'supplier_order_no' => $supplierOrderNo,
                'order_fee' => $totalFee,
                'status' => $status
            ];

            PayOrder::where('id', $payOrder['id'])->update($updateData);
            
            Log::info('Starpago代付订单状态更新: ' . $outTradeNo . ' -> ' . $status);
        }
        
        return true;
    }

    /**
     * 代付回调通知 - 参考Cashy的处理方式
     */
    public function paynotifyUrl()
    {
        // 获取JSON数据并解析为数组
        $requestBody = request()->getContent();
        $param = json_decode($requestBody, true) ?: [];
        
        try {
            Log::info('Starpago代付回调通知: ' . $requestBody);
            
            // 处理回调通知 - 参考Cashy的处理方式
            $noticeData = $this->payModel->notice($param);
            
            if ($noticeData === false) {
                Log::error('Starpago代付回调验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                http_response_code(400);
                echo '验证失败';
                return;
            }

            Log::info('Starpago代付回调数据: ' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));

            // 如果notice方法返回true，说明已经处理完成，直接返回成功
            if ($noticeData === true) {
                Log::info('Starpago代付回调已处理完成');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                http_response_code(200);
                echo 'success';
                return;
            }

            // 处理订单状态更新（仅当notice返回数组数据时）
            $handleResult = $this->handleOrderNotice($noticeData, 'daifu');
            if ($handleResult === false) {
                Log::error('Starpago代付回调处理失败: 订单不存在或处理异常');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                http_response_code(200);
                echo 'success'; // 即使处理失败，也返回success给上游，避免重复通知
                return;
            }

            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
            
            // 必须返回success
            http_response_code(200);
            echo 'success';
            
        } catch (Exception $e) {
            Log::error('Starpago代付回调异常: ' . $e->getMessage());
            SupplierNotice::updateRes($param ?? [], SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            http_response_code(500);
            echo 'error';
        }
    }

    /**
     * 处理支付成功
     * @param Order $order 订单对象
     * @param array $result 回调结果
     */
    private function handlePaymentSuccess($order, $result)
    {
        try {
            Log::info("Starpago代收支付成功处理: {$order->out_trade_no}");
            
            // 更新订单状态
            $order->status = 1; // 成功
            $order->upstream_order_no = $result['orderNo'];
            $order->real_amount = $result['realAmount'] ?? $result['amount']; // 使用realAmount字段
            $order->save();
            
            // 处理上分逻辑
            $this->processUserCredit($order, $result);
            
            // 发送成功通知
            $this->sendPaymentSuccessNotification($order);
            
            Log::info("Starpago代收支付成功处理完成: {$order->out_trade_no}");
            
        } catch (Exception $e) {
            Log::error("Starpago代收支付成功处理异常: {$order->out_trade_no}, " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理支付失败
     * @param Order $order 订单对象
     * @param array $result 回调结果
     */
    private function handlePaymentFailed($order, $result)
    {
        try {
            Log::info("Starpago代收支付失败处理: {$order->out_trade_no}");
            
            // 更新订单状态
            $order->status = 2; // 失败
            $order->upstream_order_no = $result['orderNo'];
            $order->fail_reason = $result['message'];
            $order->save();
            
            // 发送失败通知
            $this->sendPaymentFailedNotification($order, $result['message']);
            
            Log::info("Starpago代收支付失败处理完成: {$order->out_trade_no}");
            
        } catch (Exception $e) {
            Log::error("Starpago代收支付失败处理异常: {$order->out_trade_no}, " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理支付中
     * @param Order $order 订单对象
     * @param array $result 回调结果
     */
    private function handlePaymentProcessing($order, $result)
    {
        try {
            Log::info("Starpago代收支付中处理: {$order->out_trade_no}");
            
            // 更新订单状态
            $order->status = 0; // 处理中
            $order->upstream_order_no = $result['orderNo'];
            $order->save();
            
            Log::info("Starpago代收支付中处理完成: {$order->out_trade_no}");
            
        } catch (Exception $e) {
            Log::error("Starpago代收支付中处理异常: {$order->out_trade_no}, " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理代付成功
     * @param PayOrder $payOrder 代付订单对象
     * @param array $result 回调结果
     */
    private function handlePayoutSuccess($payOrder, $result)
    {
        try {
            Log::info("Starpago代付成功处理: {$payOrder->out_trade_no}");
            
            // 更新订单状态
            $payOrder->status = 1; // 成功
            $payOrder->upstream_order_no = $result['orderNo'];
            $payOrder->receipt_url = $result['receiptUrl'] ?? '';
            $payOrder->save();
            
            // 发送成功通知
            $this->sendPayoutSuccessNotification($payOrder);
            
            Log::info("Starpago代付成功处理完成: {$payOrder->out_trade_no}");
            
        } catch (Exception $e) {
            Log::error("Starpago代付成功处理异常: {$payOrder->out_trade_no}, " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理代付失败
     * @param PayOrder $payOrder 代付订单对象
     * @param array $result 回调结果
     */
    private function handlePayoutFailed($payOrder, $result)
    {
        try {
            Log::info("Starpago代付失败处理: {$payOrder->out_trade_no}");
            
            // 更新订单状态
            $payOrder->status = 2; // 失败
            $payOrder->upstream_order_no = $result['orderNo'];
            $payOrder->fail_reason = $result['message'];
            $payOrder->save();
            
            // 处理退款逻辑
            $this->processPayoutRefund($payOrder, $result);
            
            // 发送失败通知
            $this->sendPayoutFailedNotification($payOrder, $result['message']);
            
            Log::info("Starpago代付失败处理完成: {$payOrder->out_trade_no}");
            
        } catch (Exception $e) {
            Log::error("Starpago代付失败处理异常: {$payOrder->out_trade_no}, " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理代付中
     * @param PayOrder $payOrder 代付订单对象
     * @param array $result 回调结果
     */
    private function handlePayoutProcessing($payOrder, $result)
    {
        try {
            Log::info("Starpago代付中处理: {$payOrder->out_trade_no}");
            
            // 更新订单状态
            $payOrder->status = 0; // 处理中
            $payOrder->upstream_order_no = $result['orderNo'];
            $payOrder->save();
            
            Log::info("Starpago代付中处理完成: {$payOrder->out_trade_no}");
            
        } catch (Exception $e) {
            Log::error("Starpago代付中处理异常: {$payOrder->out_trade_no}, " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理用户上分逻辑
     * @param Order $order 订单对象
     * @param array $result 回调结果
     */
    private function processUserCredit($order, $result)
    {
        // 重要：使用realAmount字段进行上分
        $realAmount = $result['realAmount'] ?? $result['amount'];
        
        Log::info("Starpago用户上分: {$order->out_trade_no}, 金额: {$realAmount} {$result['currency']}");
        
        // 这里实现具体的上分逻辑
        // 1. 根据订单号查找用户
        // 2. 更新用户余额
        // 3. 记录上分流水
        // 4. 发送上分通知
        
        // 示例实现（需要根据实际业务调整）
        try {
            // 这里实现具体的上分逻辑
            // 1. 根据订单号查找用户
            // 2. 更新用户余额
            // 3. 记录上分流水
            // 4. 发送上分通知
            
            Log::info("Starpago用户上分处理: 订单{$order->out_trade_no}, 金额{$realAmount} {$result['currency']}");
            
            // 实际项目中需要根据具体的用户模型和业务逻辑来实现
            // 这里只是示例，实际使用时需要替换为真实的业务逻辑
            
        } catch (Exception $e) {
            Log::error("Starpago用户上分异常: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 处理代付退款
     * @param PayOrder $payOrder 代付订单对象
     * @param array $result 回调结果
     */
    private function processPayoutRefund($payOrder, $result)
    {
        Log::info("Starpago代付退款处理: {$payOrder->out_trade_no}");
        
        try {
            // 这里实现具体的退款逻辑
            // 1. 根据订单号查找用户
            // 2. 恢复用户余额
            // 3. 记录退款流水
            // 4. 发送退款通知
            
            Log::info("Starpago代付退款处理: 订单{$payOrder->out_trade_no}, 金额{$payOrder->order_fee}");
            
            // 实际项目中需要根据具体的用户模型和业务逻辑来实现
            // 这里只是示例，实际使用时需要替换为真实的业务逻辑
            
        } catch (Exception $e) {
            Log::error("Starpago代付退款异常: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 货币转换
     * @param float $amount 金额
     * @param string $fromCurrency 源货币
     * @param string $toCurrency 目标货币
     * @return float 转换后的金额
     */
    private function convertCurrency($amount, $fromCurrency, $toCurrency)
    {
        // 这里实现货币转换逻辑
        // 示例：简单的汇率转换
        $rates = [
            'IDR' => 0.00045, // 1 IDR = 0.00045 CNY
            'USD' => 7.2,     // 1 USD = 7.2 CNY
            'CNY' => 1        // 1 CNY = 1 CNY
        ];
        
        $rate = $rates[$fromCurrency] ?? 1;
        return $amount * $rate;
    }

    /**
     * 发送支付成功通知
     * @param Order $order 订单对象
     */
    private function sendPaymentSuccessNotification($order)
    {
        // 实现支付成功通知逻辑
        Log::info("发送Starpago代收支付成功通知: {$order->out_trade_no}");
    }

    /**
     * 发送支付失败通知
     * @param Order $order 订单对象
     * @param string $message 失败原因
     */
    private function sendPaymentFailedNotification($order, $message)
    {
        // 实现支付失败通知逻辑
        Log::info("发送Starpago代收支付失败通知: {$order->out_trade_no}, 原因: {$message}");
    }

    /**
     * 发送代付成功通知
     * @param PayOrder $payOrder 代付订单对象
     */
    private function sendPayoutSuccessNotification($payOrder)
    {
        // 实现代付成功通知逻辑
        Log::info("发送Starpago代付成功通知: {$payOrder->out_trade_no}");
    }

    /**
     * 发送代付失败通知
     * @param PayOrder $payOrder 代付订单对象
     * @param string $message 失败原因
     */
    private function sendPayoutFailedNotification($payOrder, $message)
    {
        // 实现代付失败通知逻辑
        Log::info("发送Starpago代付失败通知: {$payOrder->out_trade_no}, 原因: {$message}");
    }

    /**
     * 测试接口
     */
    public function test()
    {
        try {
            // 测试余额查询
            $balanceResult = $this->model->queryBalance();
            
            return json([
                'code' => 0,
                'msg' => 'success',
                'data' => [
                    'balance' => $balanceResult,
                    'timestamp' => time()
                ]
            ]);
            
        } catch (Exception $e) {
            return json([
                'code' => 1,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }
}
