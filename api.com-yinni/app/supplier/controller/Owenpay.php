<?php

namespace app\supplier\controller;

use app\model\Order;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\supplier\Imples\OwenImpl;
use app\supplier\payImples\OwenPayImpl;
use think\facade\Log;

class Owenpay extends SupplierBase
{
    // 上游通知平台对应的key
    public $outTradeNoKey = 'outTradeNo';
    
    /**
     * @var OwenImpl
     */
    public $model;
    
    /**
     * @var OwenPayImpl
     */
    private $payModel;

    public function initialize()
    {
        $param = request()->param();
        $header = request()->header();
        
        // 解析Owen回调的NoticeParams字段
        if (!empty($param['NoticeParams'])) {
            $noticeParams = json_decode($param['NoticeParams'], true);
            if ($noticeParams && is_array($noticeParams)) {
                // 使用解析后的参数替换主参数，避免参数重复
                $param = $noticeParams;
                Log::info('Owen回调解析NoticeParams成功: ' . json_encode($noticeParams, JSON_UNESCAPED_UNICODE));
            } else {
                Log::warning('Owen回调NoticeParams解析失败: ' . $param['NoticeParams']);
            }
        }
        
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($header, JSON_UNESCAPED_UNICODE), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 记录通知日志
        SupplierNotice::addLog($param, $header, $this->outTradeNoKey);
        
        $this->model = new OwenImpl();
        $this->payModel = new OwenPayImpl();
        
        // 检查IP白名单
        $this->checkIp();
    }

    /**
     * 默认首页
     */
    public function index()
    {
        return json([
            'code' => 200,
            'msg' => 'OWEN 供应商接口',
            'data' => [
                'available_endpoints' => [
                    'POST /supplier/owenpay/notifyUrl' => '代收异步回调',
                    'POST /supplier/owenpay/paynotifyUrl' => '代付异步回调',
                    'GET /supplier/owenpay/balance' => '查询余额',
                    'GET /supplier/owenpay/testDaishou' => '测试代收接口',
                    'GET /supplier/owenpay/testDaifu' => '测试代付接口'
                ]
            ]
        ]);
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
            Log::error('OWEN余额查询失败: ' . $e->getMessage());
            return json(['error' => $e->getMessage()]);
        }
    }

    /**
     * 测试代收接口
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
                'customerPhone' => $param['customerPhone'] ?? '0123456789',
                'businessCode' => $param['businessCode'] ?? 'IDR001',
                'currency' => $param['currency'] ?? 'IDR',
                'enable_create' => $param['enable_create'] ?? false,
                'orderId' => $orderId
            ];
            
            Log::info('OWEN测试代收请求: ' . json_encode($testData, JSON_UNESCAPED_UNICODE));
            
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
                    $createResult = $this->model->create($orderData, []);
                    
                    $result = [
                        'code' => 1,
                        'msg' => 'OWEN代收订单创建成功',
                        'data' => [
                            'test_data' => $testData,
                            'create_result' => $createResult
                        ]
                    ];
                } catch (\Exception $e) {
                    $result = [
                        'code' => 0,
                        'msg' => 'OWEN代收订单创建失败: ' . $e->getMessage(),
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
            Log::error('OWEN测试代收失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '测试代收失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试查询代收订单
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
            
            Log::info('OWEN测试查询代收订单: ' . $orderId);
            
            // 模拟查询结果
            $result = [
                'code' => 1,
                'msg' => '查询代收订单成功',
                'data' => [
                    'orderId' => $orderId,
                    'status' => 'success',
                    'amount' => '10.00',
                    'currency' => 'IDR',
                    'createTime' => date('Y-m-d H:i:s'),
                    'updateTime' => date('Y-m-d H:i:s')
                ]
            ];
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('OWEN测试查询代收失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '查询代收失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试代付接口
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
                'bankCode' => $param['bankCode'] ?? 'IDRBANK001',
                'enable_create' => $param['enable_create'] ?? false,
                'orderId' => $orderId
            ];
            
            Log::info('OWEN测试代付请求: ' . json_encode($testData, JSON_UNESCAPED_UNICODE));
            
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
                    $createResult = $this->payModel->create($orderData, []);
                    
                    $result = [
                        'code' => 1,
                        'msg' => 'OWEN代付订单创建成功',
                        'data' => [
                            'test_data' => $testData,
                            'create_result' => $createResult
                        ]
                    ];
                } catch (\Exception $e) {
                    $result = [
                        'code' => 0,
                        'msg' => 'OWEN代付订单创建失败: ' . $e->getMessage(),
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
            Log::error('OWEN测试代付失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '测试代付失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试查询代付订单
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
            
            Log::info('OWEN测试查询代付订单: ' . $orderId);
            
            // 模拟查询结果
            $result = [
                'code' => 1,
                'msg' => '查询代付订单成功',
                'data' => [
                    'orderId' => $orderId,
                    'status' => 'SUCCESS',
                    'amount' => '10.00',
                    'accountName' => 'TEST NAME',
                    'accountNo' => '1234567890',
                    'createTime' => date('Y-m-d H:i:s'),
                    'updateTime' => date('Y-m-d H:i:s')
                ]
            ];
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('OWEN测试查询代付失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '查询代付失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 测试查询余额
     */
    public function testBalance()
    {
        try {
            Log::info('OWEN测试查询余额请求');
            
            // 调用实际的余额查询接口
            $balance = $this->payModel->balance();
            
            $result = [
                'code' => 1,
                'msg' => '查询余额成功',
                'data' => $balance
            ];
            
            return json($result);
            
        } catch (\Exception $e) {
            Log::error('OWEN测试查询余额失败: ' . $e->getMessage());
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
        Log::write('OWEN同步回调: ' . json_encode($param), 'notice');
        
        try {
            // 记录接收到的参数
            Log::info('OWEN同步回调接收参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 如果同步回调包含完整的订单信息，也进行业务处理
            if (!empty($param['outTradeNo']) && !empty($param['appID']) && !empty($param['payCode'])) {
                Log::info('OWEN同步回调保存上游订单号: outTradeNo=' . $param['outTradeNo']);
                Order::where('out_trade_no', $param['outTradeNo'])->update([
                    'supplier_number' => $param['appID'] ?? ''
                ]);
                Log::info('OWEN同步回调上游订单号保存成功');
                
                // 如果状态为成功，也调用业务处理逻辑
                if ($param['payCode'] === '0000') {
                    Log::info('OWEN同步回调处理支付成功');
                    // 调用实现类处理回调（与异步回调相同的逻辑）
                    $result = $this->model->notice($param);
                    Log::info('OWEN同步回调业务处理结果: ' . ($result ? '成功' : '失败'));
                }
            }
            
        } catch (\Exception $e) {
            Log::error('OWEN同步回调处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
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
        // 重新获取参数（initialize中已经解析过，但这里需要重新获取原始参数）
        $param = request()->post();
        if (empty($param)) {
            $param = request()->param();
        }
        if (empty($param)) {
            $param = $_POST;
        }
        
        // 解析Owen回调的NoticeParams字段
        if (!empty($param['NoticeParams'])) {
            $noticeParams = json_decode($param['NoticeParams'], true);
            if ($noticeParams && is_array($noticeParams)) {
                // 将解析后的参数合并到主参数中，便于后续处理
                $param = array_merge($param, $noticeParams);
                Log::info('Owen代收回调解析NoticeParams成功: ' . json_encode($noticeParams, JSON_UNESCAPED_UNICODE));
            } else {
                Log::warning('Owen代收回调NoticeParams解析失败: ' . $param['NoticeParams']);
            }
        }
        
        $header = request()->header();
        
        Log::write('OWEN代收异步回调: ' . json_encode($param), 'notice');
        
        try {
            // 记录接收到的参数
            Log::info('OWEN代收回调接收参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 验证回调签名（使用解析后的参数）
            if (!$this->model->verifyCallback($param)) {
                Log::error('OWEN代收回调签名验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }
            
            // 处理代收回调
            $result = $this->dealNotice($param);
            
            if ($result) {
                // 记录成功日志
                Log::info('OWEN代收回调处理成功: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'SUCCESS'; // 必须返回大写的SUCCESS
            } else {
                // 记录失败日志
                Log::error('OWEN代收回调处理失败: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }
            
        } catch (\Exception $e) {
            Log::error('OWEN代收回调处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'fail';
        }
    }

    /**
     * 异步通知地址（代付）
     */
    public function paynotifyUrl()
    {
        // 尝试多种方式获取参数
        $param = request()->post();
        if (empty($param)) {
            $param = request()->param();
        }
        if (empty($param)) {
            $param = $_POST;
        }
        
        // Owen代付回调参数处理：优先使用NoticeParams内的参数
        if (!empty($param['NoticeParams'])) {
            $noticeParams = json_decode($param['NoticeParams'], true);
            if ($noticeParams && is_array($noticeParams)) {
                // 使用解析后的参数替换主参数，避免参数重复
                $param = $noticeParams;
                Log::info('Owen代付回调解析NoticeParams成功: ' . json_encode($noticeParams, JSON_UNESCAPED_UNICODE));
            } else {
                Log::warning('Owen代付回调NoticeParams解析失败: ' . $param['NoticeParams']);
            }
        } else {
            Log::info('Owen代付回调无NoticeParams字段，使用直接参数');
        }
        
        $header = request()->header();
        
        Log::write('OWEN代付异步回调: ' . json_encode($param), 'notice');
        
        try {
            // 记录接收到的参数
            Log::info('OWEN代付回调接收参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 详细检查参数
            if (empty($param)) {
                Log::error('OWEN代付回调失败原因: 参数为空');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            if (!isset($param['outTradeNo'])) {
                Log::error('OWEN代付回调失败原因: 缺少outTradeNo参数');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            if (!isset($param['sign'])) {
                Log::error('OWEN代付回调失败原因: 缺少sign参数');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            // 验证回调签名（使用解析后的参数）
            if (!$this->payModel->verifyCallback($param)) {
                Log::error('OWEN代付回调签名验证失败');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'fail';
            }
            
            // 处理代付回调
            $result = $this->dealPayNotice($param);
            
            if ($result) {
                // 记录成功日志
                Log::info('OWEN代付回调处理成功: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_SUCCESS, $this->outTradeNoKey);
                return 'SUCCESS'; // 必须返回大写的SUCCESS
            } else {
                // 记录失败日志
                Log::error('OWEN代付回调处理失败: dealPayNotice返回false');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
                return 'FAIL';
            }
            
        } catch (\Exception $e) {
            Log::error('OWEN代付回调处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_FAILED, $this->outTradeNoKey);
            return 'fail';
        }
    }

    /**
     * 处理代收通知
     */
    private function dealNotice(array $param)
    {
        try {
            Log::info('OWEN代收dealNotice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查必要参数是否存在
            if (!isset($param['outTradeNo'])) {
                Log::error('OWEN代收回调缺少必要参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                return false;
            }
            
            Log::info('OWEN代收参数检查通过: outTradeNo=' . $param['outTradeNo']);
            
            // 通过outTradeNo查找系统订单号
            $orderInfo = Order::where('out_trade_no', $param['outTradeNo'])->field('id')->findOrEmpty();
            if ($orderInfo->isEmpty()) {
                Log::error('OWEN代收回调未找到订单: outTradeNo=' . $param['outTradeNo']);
                return false;
            }
            
            $sysOrderId = $orderInfo->id;
            Log::info('OWEN代收找到系统订单号: SysOrderID=' . $sysOrderId);
            
            // 检查订单是否已处理
            $payed = Order::queryPayed($sysOrderId);
            Log::info('OWEN代收订单状态检查: ' . ($payed ? '已处理' : '未处理'));
            
            if ($payed) {
                Log::info('OWEN代收订单已处理: ' . $param['outTradeNo']);
                return true;
            }

            // 调用实现类处理回调
            Log::info('OWEN代收调用model->notice处理回调');
            $result = $this->model->notice($param);
            Log::info('OWEN代收model->notice处理结果: ' . ($result ? '成功' : '失败'));
            
            if ($result) {
                // 更新订单附加信息 - 使用正确的字段
                Log::info('OWEN代收更新订单附加信息');
                Order::where('out_trade_no', $param['outTradeNo'])->update([
                    'attach' => $param['appID'] ?? ''
                ]);
                
                // 保存上游订单号到supplier_number字段
                Order::where('out_trade_no', $param['outTradeNo'])->update([
                    'supplier_number' => $param['appID'] ?? ''
                ]);
                Log::info('OWEN代收上游订单号保存成功: ' . ($param['appID'] ?? ''));
            }
            
            Log::info('OWEN代收dealNotice处理完成，返回结果: ' . ($result ? 'true' : 'false'));
            return $result;
            
        } catch (\Exception $e) {
            Log::error('OWEN代收通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    /**
     * 处理代付通知
     */
    private function dealPayNotice(array $param)
    {
        try {
            Log::info('OWEN代付dealPayNotice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查必要参数是否存在
            if (!isset($param['outTradeNo'])) {
                Log::error('OWEN代付回调缺少必要参数: outTradeNo 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
                return false;
            }
            
            Log::info('OWEN代付参数检查通过: outTradeNo=' . $param['outTradeNo']);
            
            // 检查订单是否已处理
            $processed = \app\model\PayOrder::queryPayed($param['outTradeNo']);
            Log::info('OWEN代付订单状态检查: ' . ($processed ? '已处理' : '未处理'));
            
            if ($processed) {
                Log::info('OWEN代付订单已处理: ' . $param['outTradeNo']);
                return true;
            }

            // 根据状态处理回调
            $status = $param['remitResult'] ?? '';
            Log::info('OWEN代付回调状态: ' . $status);
            
            if ($status === '00') {
                // 代付成功
                Log::info('OWEN代付调用payModel->notice处理成功回调');
                $result = $this->payModel->notice($param);
                Log::info('OWEN代付payModel->notice处理结果: ' . ($result ? '成功' : '失败'));
            } else if (in_array($status, ['02', '12', '1000'])) {
                // 代付失败
                Log::info('OWEN代付调用payModel->toToFail处理失败回调');
                $result = $this->payModel->toToFail($param);
                Log::info('OWEN代付payModel->toToFail处理结果: ' . ($result ? '成功' : '失败'));
            } else {
                // 其他状态（待处理等）
                Log::info('OWEN代付回调状态为待处理: ' . $status);
                $result = true;
            }
            
            if ($result) {
                // 更新订单附加信息 - 使用正确的字段
                Log::info('OWEN代付更新订单附加信息');
                \app\model\PayOrder::where('out_trade_no', $param['outTradeNo'])->update([
                    'attach' => $param['appID'] ?? ''
                ]);
                
                // 保存上游订单号到supplier_number字段
                \app\model\PayOrder::where('out_trade_no', $param['outTradeNo'])->update([
                    'supplier_number' => $param['appID'] ?? ''
                ]);
                Log::info('OWEN代付上游订单号保存成功: ' . ($param['appID'] ?? ''));
            }
            
            Log::info('OWEN代付dealPayNotice处理完成，返回结果: ' . ($result ? 'true' : 'false'));
            return $result;
            
        } catch (\Exception $e) {
            Log::error('OWEN代付通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }
}
