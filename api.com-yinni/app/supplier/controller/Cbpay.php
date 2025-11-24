<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\CbpayImpl;
use app\supplier\payImples\CbpayPayImpl;
use think\facade\Log;

class Cbpay extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'mchOrderNo';
    
    /**
     * @var CbpayImpl
     */
    public $model;
    
    /**
     * @var CbpayPayImpl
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
        
        $this->model = new CbpayImpl();
        $this->payModel = new CbpayPayImpl();
        
        // 只在回调接口中检查IP白名单，测试接口不需要
        $action = request()->action();
        if (in_array($action, ['notifyUrl', 'notifyUrlV2', 'returnUrl'])) {
            $this->checkIp();
        }
    }

    

    /**
     * 查询余额
     */
    public function balance()
    {
        try {
            $balance = $this->payModel->balance();
            return json($balance);
        } catch (\Exception $e) {
            Log::error('CBPay余额查询失败: ' . $e->getMessage());
            return json(['error' => $e->getMessage()]);
        }
    }

    /**
     * 测试代收接口
     * 注意：此测试接口使用正式商户配置
     */
    public function testDaishou()
    {
        try {
            $param = request()->param();
            
            // 生成测试订单号
            $orderId = 'DS' . date('YmdHis') . rand(1000, 9999);
            
            // 构建测试数据
            $testData = [
                'amount' => $param['amount'] ?? '10.00',
                'remark' => $param['remark'] ?? 'test',
                'customerName' => $param['customerName'] ?? 'test',
                'customerEmail' => $param['customerEmail'] ?? 'test@example.com',
                'customerPhone' => $param['customerPhone'] ?? '08123456789',
                'accountType' => $param['accountType'] ?? 'QRIS',
                'enable_create' => $param['enable_create'] ?? false,
                'orderId' => $orderId
            ];
            
            Log::info('CBPay测试代收请求: ' . json_encode($testData, JSON_UNESCAPED_UNICODE));
            
            // 如果启用创建，则调用实际的代收接口
            if ($testData['enable_create']) {
                try {
                    // 构建订单数据
                    $orderData = [
                        'id' => 999999, // 测试ID
                        'out_trade_no' => $testData['orderId'],
                        'total_fee' => floatval($testData['amount']),
                        'user_name' => $testData['customerName'],
                        'user_email' => $testData['customerEmail'],
                        'user_phone' => $testData['customerPhone']
                    ];
                    
                    // 调用实际的代收接口
                    $createResult = $this->model->create($orderData, ['accountType' => $testData['accountType']]);
                    
                    $result = [
                        'code' => 1,
                        'msg' => 'CBPay代收订单创建成功',
                        'data' => [
                            'test_data' => $testData,
                            'create_result' => $createResult
                        ]
                    ];
                } catch (\Exception $e) {
                    $result = [
                        'code' => 0,
                        'msg' => 'CBPay代收订单创建失败: ' . $e->getMessage(),
                        'data' => $testData
                    ];
                }
            } else {
                $result = [
                    'code' => 1,
                    'msg' => '测试代收接口调用成功（未创建实际订单）',
                    'data' => $testData
                ];
            }
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('CBPay测试代收失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '测试代收失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试查询代收订单
     * 注意：此测试接口使用正式商户配置
     */
    public function testQueryDaishou()
    {
        try {
            $param = request()->param();
            $orderId = $param['orderId'] ?? '';
            
            if (empty($orderId)) {
                return json([
                    'code' => 0,
                    'msg' => '请提供订单号',
                    'data' => []
                ]);
            }
            
            Log::info('CBPay测试查询代收订单: ' . $orderId);
            
            // 模拟查询结果
            $result = [
                'code' => 1,
                'msg' => '查询代收订单成功',
                'data' => [
                    'mchOrderNo' => $orderId,
                    'status' => 'PAID',
                    'amount' => '10.00',
                    'createTime' => date('Y-m-d H:i:s'),
                    'updateTime' => date('Y-m-d H:i:s')
                ]
            ];
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('CBPay测试查询代收失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '查询代收失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试代付接口
     * 注意：此测试接口使用正式商户配置
     */
    public function testDaifu()
    {
        try {
            $param = request()->param();
            
            // 生成测试订单号
            $orderId = 'DF' . date('YmdHis') . rand(1000, 9999);
            
            // 构建测试数据
            $testData = [
                'amount' => $param['amount'] ?? '10.00',
                'remark' => $param['remark'] ?? 'test',
                'accountName' => $param['accountName'] ?? 'TEST NAME',
                'accountNo' => $param['accountNo'] ?? '1234567890',
                'bankCode' => $param['bankCode'] ?? 'BANK BCA',
                'accountType' => $param['accountType'] ?? 'BANK',
                'enable_create' => $param['enable_create'] ?? false,
                'orderId' => $orderId
            ];
            
            Log::info('CBPay测试代付请求: ' . json_encode($testData, JSON_UNESCAPED_UNICODE));
            
            // 如果启用创建，则调用实际的代付接口
            if ($testData['enable_create']) {
                try {
                    // 构建订单数据
                    $orderData = [
                        'id' => 999999, // 测试ID
                        'out_trade_no' => $testData['orderId'],
                        'order_fee' => floatval($testData['amount']),
                        'account_name' => $testData['accountName'],
                        'account_no' => $testData['accountNo'],
                        'bank_number' => $testData['bankCode']
                    ];
                    
                    // 调用实际的代付接口
                    $createResult = $this->payModel->create($orderData, ['accountType' => $testData['accountType']]);
                    
                    $result = [
                        'code' => 1,
                        'msg' => 'CBPay代付订单创建成功',
                        'data' => [
                            'test_data' => $testData,
                            'create_result' => $createResult
                        ]
                    ];
                } catch (\Exception $e) {
                    $result = [
                        'code' => 0,
                        'msg' => 'CBPay代付订单创建失败: ' . $e->getMessage(),
                        'data' => $testData
                    ];
                }
            } else {
                $result = [
                    'code' => 1,
                    'msg' => '测试代付接口调用成功（未创建实际订单）',
                    'data' => $testData
                ];
            }
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('CBPay测试代付失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '测试代付失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试查询代付订单
     * 注意：此测试接口使用正式商户配置
     */
    public function testQueryDaifu()
    {
        try {
            $param = request()->param();
            $orderId = $param['orderId'] ?? '';
            
            if (empty($orderId)) {
                return json([
                    'code' => 0,
                    'msg' => '请提供订单号',
                    'data' => []
                ]);
            }
            
            Log::info('CBPay测试查询代付订单: ' . $orderId);
            
            // 模拟查询结果
            $result = [
                'code' => 1,
                'msg' => '查询代付订单成功',
                'data' => [
                    'mchOrderNo' => $orderId,
                    'status' => 'PAID',
                    'amount' => '10.00',
                    'accountName' => 'TEST NAME',
                    'accountNo' => '1234567890',
                    'createTime' => date('Y-m-d H:i:s'),
                    'updateTime' => date('Y-m-d H:i:s')
                ]
            ];
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('CBPay测试查询代付失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '查询代付失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试查询余额
     * 注意：此测试接口使用正式商户配置
     */
    public function testBalance()
    {
        try {
            Log::info('CBPay测试查询余额请求');
            
            // 调用实际的余额查询接口
            $balance = $this->payModel->balance();
            
            $result = [
                'code' => 1,
                'msg' => '查询余额成功',
                'data' => $balance
            ];
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('CBPay测试查询余额失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '查询余额失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 页面跳转地址（同步回调）
     */
    public function returnUrl()
    {
        $param = request()->param();
        Log::write('CBPay同步回调: ' . json_encode($param), 'notice');
        
        try {
            // 记录接收到的参数
            Log::info('CBPay同步回调接收参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 如果同步回调包含完整的订单信息，也进行业务处理
            if (!empty($param['mchOrderNo']) && !empty($param['orderNo'])) {
                Log::info('CBPay同步回调保存上游订单号: mchOrderNo=' . $param['mchOrderNo']);
                Order::where('out_trade_no', $param['mchOrderNo'])->update([
                    'supplier_number' => $param['orderNo'] ?? ''
                ]);
                Log::info('CBPay同步回调上游订单号保存成功');
                
                // 如果状态为成功，也调用业务处理逻辑
                if ($param['status'] === 'PAID') {
                    Log::info('CBPay同步回调处理支付成功');
                    // 调用实现类处理回调（与异步回调相同的逻辑）
                    $result = $this->model->notice($param);
                    Log::info('CBPay同步回调业务处理结果: ' . ($result ? '成功' : '失败'));
                }
            }
            
        } catch (\Exception $e) {
            Log::error('CBPay同步回调处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
        }
        
        // 同步回调主要用于页面跳转，实际业务逻辑在异步回调中处理
        // 返回一个简单的成功页面
        return '<html><body><h1>支付处理完成</h1><p>订单状态已更新，请等待异步通知处理</p></body></html>';
    }

    /**
     * 异步通知地址（代收）
     */
    public function notifyUrl()
    {
        // 获取原始请求体
        $body = file_get_contents('php://input');
        $header = request()->header();
        
        Log::write('CBPay代收异步回调: ' . $body, 'notice');
        
        try {
            // 记录接收到的参数
            Log::info('CBPay代收回调接收参数: ' . $body);
            
            // 解析JSON数据
            $param = json_decode($body, true);
            if (empty($param)) {
                Log::error('CBPay代收回调JSON解析失败');
                SupplierNotice::updateRes([], SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            // 验证回调签名
            if (!$this->model->verifyCallback($body, $header)) {
                Log::error('CBPay代收回调签名验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            // 处理代收回调
            $result = $this->dealNotice($param);
            
            if ($result) {
                // 记录成功日志
                Log::info('CBPay代收回调处理成功: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'success';
            } else {
                // 记录失败日志
                Log::error('CBPay代收回调处理失败: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
        } catch (\Exception $e) {
            Log::error('CBPay代收回调处理异常: ' . $e->getMessage() . ' 参数: ' . $body);
            SupplierNotice::updateRes([], SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'fail';
        }
    }

    /**
     * 异步通知地址（代付）
     */
    public function paynotifyUrl()
    {
        // 获取原始请求体
        $body = file_get_contents('php://input');
        $header = request()->header();
        
        Log::write('CBPay代付异步回调: ' . $body, 'notice');
        
        try {
            // 记录接收到的参数
            Log::info('CBPay代付回调接收参数: ' . $body);
            
            // 解析JSON数据
            $param = json_decode($body, true);
            if (empty($param)) {
                Log::error('CBPay代付回调JSON解析失败');
                SupplierNotice::updateRes([], SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            // 验证回调签名
            if (!$this->payModel->verifyCallback($body, $header)) {
                Log::error('CBPay代付回调签名验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            // 处理代付回调
            $result = $this->dealPayNotice($param);
            
            if ($result) {
                // 记录成功日志
                Log::info('CBPay代付回调处理成功: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'success';
            } else {
                // 记录失败日志
                Log::error('CBPay代付回调处理失败: dealPayNotice返回false');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
        } catch (\Exception $e) {
            Log::error('CBPay代付回调处理异常: ' . $e->getMessage() . ' 参数: ' . $body);
            SupplierNotice::updateRes([], SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'fail';
        }
    }

    /**
     * 处理代收通知
     */
    private function dealNotice(array $param)
    {
        try {
            Log::info('CBPay代收dealNotice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查必要参数是否存在
            if (!isset($param['mchOrderNo'])) {
                Log::error('CBPay代收回调缺少必要参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                return false;
            }
            
            Log::info('CBPay代收参数检查通过: mchOrderNo=' . $param['mchOrderNo']);
            
            // 通过mchOrderNo查找系统订单号
            $orderInfo = Order::where('out_trade_no', $param['mchOrderNo'])->field('id')->findOrEmpty();
            if ($orderInfo->isEmpty()) {
                Log::error('CBPay代收回调未找到订单: mchOrderNo=' . $param['mchOrderNo']);
                return false;
            }
            
            $sysOrderId = $orderInfo->id;
            Log::info('CBPay代收找到系统订单号: SysOrderID=' . $sysOrderId);
            
            // 检查订单是否已处理
            $payed = Order::queryPayed($sysOrderId);
            Log::info('CBPay代收订单状态检查: ' . ($payed ? '已处理' : '未处理'));
            
            if ($payed) {
                Log::info('CBPay代收订单已处理: ' . $param['mchOrderNo']);
                return true;
            }

            // 调用实现类处理回调
            Log::info('CBPay代收调用model->notice处理回调');
            $result = $this->model->notice($param);
            Log::info('CBPay代收model->notice处理结果: ' . ($result ? '成功' : '失败'));
            
            if ($result) {
                // 更新订单附加信息
                Log::info('CBPay代收更新订单附加信息');
                Order::where('out_trade_no', $param['mchOrderNo'])->update([
                    'attach' => $param['orderNo'] ?? ''
                ]);
                
                // 保存上游订单号到supplier_number字段
                Order::where('out_trade_no', $param['mchOrderNo'])->update([
                    'supplier_number' => $param['orderNo'] ?? ''
                ]);
                Log::info('CBPay代收上游订单号保存成功: ' . ($param['orderNo'] ?? ''));
            }
            
            Log::info('CBPay代收dealNotice处理完成，返回结果: ' . ($result ? 'true' : 'false'));
            return $result;
            
        } catch (\Exception $e) {
            Log::error('CBPay代收通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    /**
     * 处理代付通知
     */
    private function dealPayNotice(array $param)
    {
        try {
            Log::info('CBPay代付dealPayNotice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查必要参数是否存在
            if (!isset($param['mchOrderNo'])) {
                Log::error('CBPay代付回调缺少必要参数: mchOrderNo 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                return false;
            }
            
            Log::info('CBPay代付参数检查通过: mchOrderNo=' . $param['mchOrderNo']);
            
            // 检查订单是否已处理
            $processed = \app\model\PayOrder::queryPayed($param['mchOrderNo']);
            Log::info('CBPay代付订单状态检查: ' . ($processed ? '已处理' : '未处理'));
            
            if ($processed) {
                Log::info('CBPay代付订单已处理: ' . $param['mchOrderNo']);
                return true;
            }

            // 根据状态处理回调
            $status = $param['status'] ?? '';
            Log::info('CBPay代付回调状态: ' . $status);
            
            if ($status === 'PAID') {
                // 代付成功
                Log::info('CBPay代付调用payModel->notice处理成功回调');
                $result = $this->payModel->notice($param);
                Log::info('CBPay代付payModel->notice处理结果: ' . ($result ? '成功' : '失败'));
            } else if ($status === 'FAILED') {
                // 代付失败
                Log::info('CBPay代付调用payModel->toToFail处理失败回调');
                $result = $this->payModel->toToFail($param);
                Log::info('CBPay代付payModel->toToFail处理结果: ' . ($result ? '成功' : '失败'));
            } else {
                // 其他状态（待处理等）
                Log::info('CBPay代付回调状态为待处理: ' . $status);
                $result = true;
            }
            
            if ($result) {
                // 更新订单附加信息
                Log::info('CBPay代付更新订单附加信息');
                \app\model\PayOrder::where('out_trade_no', $param['mchOrderNo'])->update([
                    'attach' => $param['orderNo'] ?? ''
                ]);
                
                // 保存上游订单号到supplier_number字段
                \app\model\PayOrder::where('out_trade_no', $param['mchOrderNo'])->update([
                    'supplier_number' => $param['orderNo'] ?? ''
                ]);
                Log::info('CBPay代付上游订单号保存成功: ' . ($param['orderNo'] ?? ''));
            }
            
            Log::info('CBPay代付dealPayNotice处理完成，返回结果: ' . ($result ? 'true' : 'false'));
            return $result;
            
        } catch (\Exception $e) {
            Log::error('CBPay代付通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }
}
