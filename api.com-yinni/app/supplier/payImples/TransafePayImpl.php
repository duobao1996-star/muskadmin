<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\service\BankCodeConverter;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\TransafeImpl;
use Exception;
use think\facade\Log;

class TransafePayImpl implements PayInterface
{
    /**
     * @var TransafeImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 TransafeImpl 处理
        }
        $this->getModel = new TransafeImpl();
    }

    /**
     * 生成签名
     * @param array $data 请求数据
     * @param string $secretKey 商户密钥
     * @return string 签名
     */
    private function generateSign($data, $secretKey)
    {
        return $this->getModel->generateSign($data, $secretKey);
    }

    /**
     * 根据通道类型确定代付方式
     * @param array $passageWayDevConfig 通道配置
     * @return string 代付类型
     */
    private function getPayType($passageWayDevConfig)
    {
        // 根据配置判断是银行卡还是电子钱包
        $type = $passageWayDevConfig['type'] ?? 'bankcard';
        return $type; // bankcard 或 ewallet
    }

    /**
     * 根据type_id映射到Transafe的dstCode
     * @param array $orderData 订单数据
     * @param array $passageWayDevConfig 通道配置
     * @return string Transafe支付类型
     */
    private function getDstCodeByTypeId($orderData, $passageWayDevConfig)
    {
        // 从订单数据中获取通道类型ID（兼容多种可能的字段名）
        $payWayTypeId = $orderData['type_id'] ?? $orderData['typeId'] ?? $orderData['pay_way_type_id'] ?? null;
        
        // 根据通道类型确定dstCode
        switch ($payWayTypeId) {
            case 602: // DANA
                $dstCode = 'DANA';
                Log::info('Transafe代付使用DANA: type_id=602 -> dstCode=DANA');
                break;
            case 605: // OVO
                $dstCode = 'OVO';
                Log::info('Transafe代付使用OVO: type_id=605 -> dstCode=OVO');
                break;
            case 606: // GOPAY
                $dstCode = 'GOPAY';
                Log::info('Transafe代付使用GOPAY: type_id=606 -> dstCode=GOPAY');
                break;
            case 607: // LINKAJA
                $dstCode = 'LINKAJA';
                Log::info('Transafe代付使用LINKAJA: type_id=607 -> dstCode=LINKAJA');
                break;
            case 608: // SHOPEEPAY
                $dstCode = 'SHOPEEPAY';
                Log::info('Transafe代付使用SHOPEEPAY: type_id=608 -> dstCode=SHOPEEPAY');
                break;
            case 603: // 银行转账，使用way_code映射
                $wayCode = $passageWayDevConfig['way_code'] ?? '';
                if (!empty($wayCode)) {
                    $dstCode = $this->getDstCodeByWayCode($wayCode);
                    Log::info('Transafe代付使用银行映射: type_id=603, way_code=' . $wayCode . ' -> dstCode=' . $dstCode);
                } else {
                    $dstCode = 'BCA'; // 默认BCA
                    Log::warning('Transafe代付type_id=603但未提供way_code，使用默认BCA');
                }
                break;
            default:
                // 兼容旧配置方式，使用way_code映射
                $wayCode = $passageWayDevConfig['way_code'] ?? '';
                if (!empty($wayCode)) {
                    $dstCode = $this->getDstCodeByWayCode($wayCode);
                    Log::info('Transafe代付使用默认way_code映射: way_code=' . $wayCode . ' -> dstCode=' . $dstCode);
                } else {
                    $dstCode = 'BCA'; // 默认BCA
                    Log::warning('Transafe代付未提供type_id和way_code，使用默认BCA');
                }
                break;
        }
        
        Log::info('Transafe代付通道类型映射: type_id=' . ($payWayTypeId ?? 'null') . ', dstCode=' . $dstCode);
        
        return $dstCode;
    }

    /**
     * 根据way_code映射到Transafe的dstCode（用于银行转账）
     * @param string $wayCode 通道编码（平台银行编码）
     * @return string Transafe支付类型（dstCode）
     */
    private function getDstCodeByWayCode($wayCode)
    {
        // 清理way_code（去除ID_前缀，转大写）
        $wayCode = strtoupper(trim($wayCode));
        $wayCode = preg_replace('/^ID_/', '', $wayCode); // 移除ID_前缀
        
        // 优先使用BankCodeConverter的transafe映射
        try {
            $transafeDstCode = BankCodeConverter::convert($wayCode, 'transafe');
            if ($transafeDstCode !== null && !empty($transafeDstCode)) {
                Log::info("Transafe代付使用BankCodeConverter映射: {$wayCode} -> dstCode {$transafeDstCode}");
                return $transafeDstCode;
            }
        } catch (\Exception $e) {
            Log::warning("Transafe代付从BankCodeConverter获取映射失败: {$wayCode}, 异常: " . $e->getMessage());
        }
        
        // 如果没有transafe映射，检查银行是否存在
        $bankExists = false;
        $testSuppliers = ['cashy', 'owen', 'cb'];
        foreach ($testSuppliers as $supplier) {
            try {
                $testMapping = BankCodeConverter::convert($wayCode, $supplier);
                if ($testMapping !== null) {
                    $bankExists = true;
                    break;
                }
            } catch (\Exception $e) {
                // 忽略异常，继续尝试下一个供应商
            }
        }
        
        // Transafe支持的常用银行列表（如果way_code正好是Transafe支持的格式，直接使用）
        $transafeSupportedBanks = [
            'BCA', 'BNI', 'MANDIRI', 'BRI', 'CIMB', 'PERMATA', 'BUKOPIN', 'DANAMON',
            'OVO', 'DANA', 'GOPAY', 'SHOPEEPAY', 'LINKAJA'
        ];
        
        // 如果way_code在Transafe支持列表中，直接使用
        if (in_array($wayCode, $transafeSupportedBanks)) {
            Log::info("Transafe代付直接映射: {$wayCode} -> dstCode {$wayCode}");
            return $wayCode;
        }
        
        // 如果银行存在但没有transafe映射，使用降级映射
        if ($bankExists) {
            // 某些银行可能需要映射到Transafe支持的银行
            $fallbackMapping = [
                'HANA' => 'KEB_HANA',
                'MEGA' => 'MEGA',
                'BTN' => 'BTN',
                'PANIN' => 'PANIN',
                'COMMONWEALTH' => 'COMMONWEALTH',
            ];
            
            if (isset($fallbackMapping[$wayCode])) {
                $dstCode = $fallbackMapping[$wayCode];
                Log::warning("Transafe代付银行{$wayCode}使用降级映射: {$dstCode}");
                return $dstCode;
            }
        }
        
        // 默认使用BCA
        Log::warning("Transafe代付未找到银行映射: {$wayCode}，使用默认BCA");
        return 'BCA';
    }

    public function create($orderData, $passageWayDevConfig = [])
    {
        $url = $this->getModel->baseUrl . 'Payment_Dfpay_add.html';
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        // 获取代付类型
        $type = $this->getPayType($passageWayDevConfig);
        
        // 根据type_id获取dstCode（优先根据type_id映射，兼容way_code）
        $dstCode = $this->getDstCodeByTypeId($orderData, $passageWayDevConfig);
        
        // 构建代付参数（根据文档）
        $requestData = [
            "memberId" => $this->getModel->merchantId,
            "orderId" => $orderData['out_trade_no'],
            "type" => $type, // bankcard 或 ewallet
            "dstCode" => $dstCode,
            "amount" => (int)$orderData['order_fee'], // Transafe要求整数（印尼盾）
            "account" => $orderData['account_no'],
            "name" => $orderData['account_name'],
            "phone" => $orderData['phone'] ?? $orderData['account_phone'] ?? '',
            "email" => $orderData['email'] ?? $orderData['account_email'] ?? '',
            "address" => $orderData['address'] ?? '',
            "notifyUrl" => $appApiDomain . "/supplier/Transafe/paynotifyUrl",
        ];

        // 生成签名
        $sign = $this->generateSign($requestData, $this->getModel->apiKey);
        $requestData["sign"] = $sign;

        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq' => json_encode($requestData),
            'supplier_key' => $this->getModel->apiKey
        ]);

        $client = SupplierFactory::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                Log::info('Transafe代付请求: ' . $url . ', 数据: ' . json_encode($requestData));
                
                $res = $client->request('POST', $url, [
                    'form_params' => $requestData,
                    'proxy' => $this->getModel->proxy,
                    'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                    'timeout' => SupplierFactory::TIMEOUT_SECOND
                ]);
                
                $responseBody = $res->getBody()->getContents();
                Log::info('Transafe代付响应: ' . $responseBody);
                
                $responseData = json_decode($responseBody, true);
                
                if ($responseData && $responseData['status'] == 'success') {
                    $platOrderId = $responseData['platOrderId'] ?? '';
                    
                    Log::info('Transafe代付创建成功: orderNum=' . $orderData['out_trade_no'] . ', platOrderId=' . $platOrderId);
                    
                    $updateData = [
                        'supplier_resp' => $responseBody,
                        'supplier_number' => $platOrderId,
                        'status' => PayOrder::STATUS_PAYING
                    ];
                    
                    PayOrder::updateResq($orderData['id'], $updateData);
                    
                    Log::info('Transafe代付创建成功，返回成功响应: orderNum=' . $orderData['out_trade_no']);
                    return [
                        'status' => 'success',
                        'data' => [
                            'order_no' => $platOrderId,
                            'order_status' => 'PAYING'
                        ]
                    ];
                } else {
                    $errorMsg = $responseData['msg'] ?? '未知错误';
                    Log::error('Transafe代付失败: ' . $errorMsg);
                    
                    PayOrder::markSupplierRespError($orderData['id'], $responseBody);
                    
                    PayOrder::toToFail($orderData['out_trade_no']);
                    
                    throw new Exception('Transafe代付失败: ' . $errorMsg);
                }
                
            } catch (Exception $e) {
                Log::error('Transafe代付请求异常: ' . $e->getMessage());
                
                if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
                    try {
                        $errorResponse = $e->getResponse()->getBody()->getContents();
                        Log::error('Transafe代付异常响应: ' . $errorResponse);
                        PayOrder::markSupplierRespError($orderData['id'], $errorResponse);
                    } catch (Exception $responseException) {
                        Log::error('无法获取异常响应内容: ' . $responseException->getMessage());
                    }
                } else {
                    $errorResponse = $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine();
                    PayOrder::markSupplierRespError($orderData['id'], $errorResponse);
                }
                
                if ($i == $maxRetries - 1) {
                    throw $e;
                }
                sleep(1);
            }
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        $url = $this->getModel->baseUrl . 'Pay_OrderQuery.html';
        
        // 构建查询参数
        $requestData = [
            "memberId" => $this->getModel->merchantId,
            "orderId" => $param['out_trade_no'],
        ];

        // 生成签名
        $sign = $this->generateSign($requestData, $this->getModel->apiKey);
        $requestData["sign"] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Transafe代付查询请求: ' . $url . ', 数据: ' . json_encode($requestData));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Transafe代付查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['status'] == 'success') {
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $this->convertOrderStatus($responseData['refCode'] ?? 3),
                        'amount' => $responseData['amount'] ?? '',
                        'cost' => $responseData['cost'] ?? '',
                        'success_time' => $responseData['successTime'] ?? '',
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Transafe代付查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Transafe代付查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($requestBody)
    {
        Log::write('Transafe代付回调开始处理', 'notice');
        Log::write('Transafe代付回调请求体(原始URL编码): ' . $requestBody, 'notice');
        
        // 解析请求参数
        parse_str($requestBody, $data);
        
        if (empty($data)) {
            Log::write('Transafe代付回调数据为空', 'notice');
            return false;
        }
        
        Log::write('Transafe代付回调数据(已解码，中文正常显示): ' . json_encode($data, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 验证签名
        $sign = $data['sign'] ?? '';
        $signData = $data;
        unset($signData['sign']); // 移除sign字段
        
        $calculatedSign = $this->getModel->generateSign($signData, $this->getModel->apiKey);
        Log::write('Transafe代付签名验证: 收到=' . $sign . ', 计算=' . $calculatedSign, 'notice');
        
        if ($sign !== $calculatedSign) {
            Log::write('Transafe代付回调签名验证失败', 'notice');
            return false;
        }
        
        Log::write('Transafe代付回调签名验证成功', 'notice');

        // 根据状态决定处理方式
        $refCode = $data['refCode'] ?? 0;
        $orderNum = $data['orderId'] ?? '';
        $refMsg = $data['refMsg'] ?? '';
        
        Log::write("Transafe代付回调状态: refCode={$refCode}, orderNum={$orderNum}, refMsg={$refMsg}", 'notice');
        
        if ($refCode == 2) {
            // 代付回调失败
            Log::write('Transafe代付回调失败，通知下游商户: orderId=' . $orderNum, 'notice');
            
            if (empty($orderNum)) {
                Log::write('Transafe代付回调缺少订单号，无法处理', 'notice');
                return false;
            }
            
            try {
                $queryParam = ['out_trade_no' => $orderNum];
                if (!empty($data['platOrderId'])) {
                    $queryParam['supplier_number'] = $data['platOrderId'];
                }
                
                $queryResult = $this->query($queryParam, []);
                
                if ($queryResult && $queryResult['status'] === 'success') {
                    $queryStatus = $queryResult['data']['order_status'] ?? '';
                    Log::write('Transafe代付查询结果: orderId=' . $orderNum . ', queryStatus=' . $queryStatus, 'notice');
                    
                    if ($queryStatus === 'fail' || $queryStatus === 'failed') {
                        Log::write('Transafe代付查询确认失败，执行自动退款: orderId=' . $orderNum, 'notice');
                        PayOrder::toToFail($orderNum);
                    }
                }
            } catch (Exception $e) {
                Log::write('Transafe代付查询确认异常: ' . $e->getMessage(), 'notice');
            }
            
            return true;
            
        } elseif ($refCode == 1) {
            // 代付回调成功，变更订单状态并通知下游
            Log::write('Transafe代付回调成功，开始处理订单: orderId=' . $orderNum, 'notice');
            
            // 金额验证
            if (isset($data['amount'])) {
                $order = PayOrder::where('out_trade_no', $orderNum)->field('id,order_fee,out_trade_no')->findOrEmpty();
                if (!$order->isEmpty()) {
                    $callbackAmount = (int)$data['amount'];
                    $orderAmount = (int)($order->order_fee ?? 0);
                    
                    Log::write('Transafe代付金额对比: 回调金额(IDR)=' . $callbackAmount . ', 订单金额(IDR)=' . $orderAmount, 'notice');
                    
                    $tolerance = 1;
                    if (abs($callbackAmount - $orderAmount) > $tolerance) {
                        Log::write('Transafe代付金额验证失败: orderId=' . $orderNum, 'notice');
                        return false;
                    }
                }
            }
            
            try {
                $update = [];
                if (!empty($data['platOrderId'])) {
                    $update['supplier_number'] = $data['platOrderId'];
                }
                if (isset($data['amount'])) {
                    $update['order_fee'] = $data['amount'];
                }
                if (!empty($data['successTime'])) {
                    $update['pay_at'] = $data['successTime'];
                }
                if (!empty($update)) {
                    PayOrder::where('out_trade_no', $orderNum)->update($update);
                }
            } catch (\Throwable $e) {
                Log::write('Transafe代付回调成功写入附加信息异常: ' . $e->getMessage(), 'notice');
            }
            
            try {
                $result = PayOrder::noticePaySuccess($orderNum);
                Log::write('Transafe代付回调成功处理完成: orderId=' . $orderNum, 'notice');
                return $result;
            } catch (Exception $e) {
                Log::write('Transafe代付notice处理异常: ' . $e->getMessage(), 'notice');
                return false;
            }
        }
        
        // 其他状态（如处理中）返回空，不处理
        Log::write('Transafe代付回调状态为处理中: refCode=' . $refCode, 'notice');
        return true;
    }

    public function toToFail($param)
    {
        Log::info('Transafe代付不支持主动失败操作');
        return false;
    }

    public function balance()
    {
        // 根据 OpenAPI 文档，正确的接口路径是 payment_dfpay_balance.html
        $url = $this->getModel->baseUrl . 'payment_dfpay_balance.html';
        
        // 构建查询参数
        $requestData = [
            "memberId" => $this->getModel->merchantId,
        ];

        // 生成签名
        $sign = $this->generateSign($requestData, $this->getModel->apiKey);
        $requestData["sign"] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Transafe余额查询请求: ' . $url . ', 数据: ' . json_encode($requestData));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Transafe余额查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['status'] == 'success') {
                $data = $responseData['data'];
                
                // 转换为 Balance.php 兼容的直接格式: {"money": ..., "freeze_money": ...}
                return [
                    'money' => $data['balance'] ?? 0,           // 可提现余额
                    'freeze_money' => $data['frozen'] ?? 0,     // 冻结余额
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Transafe余额查询失败: ' . $errorMsg);
                // 返回空余额，避免更新失败
                return [
                    'money' => 0,
                    'freeze_money' => 0,
                    'error' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Transafe余额查询异常: ' . $e->getMessage());
            // 返回空余额，避免更新失败
            return [
                'money' => 0,
                'freeze_money' => 0,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * 转换订单状态
     * @param int $refCode refCode值
     * @return string 平台标准状态
     */
    private function convertOrderStatus($refCode)
    {
        switch ($refCode) {
            case 1:
                return 'success';
            case 2:
                return 'fail';
            case 3:
                return 'paying';
            default:
                return 'unknown';
        }
    }
}


