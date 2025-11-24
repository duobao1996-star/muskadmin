<?php

namespace app\supplier\Imples;

use app\supplier\factory\SupplierFactory;
use app\model\Order;
use app\supplier\face\OrderInterface;
use Exception;
use think\facade\Log;

class TransafeImpl implements OrderInterface
{
    // Transafe支付配置信息
    public $outTradeNoKey = 'orderId';
    public $proxy = [];
    public $baseUrl = "https://pay-test.targeted.work/"; // Transafe测试环境地址
    
    public $merchantId = "10036"; // 测试商户号
    public $apiKey = "150kz9esh1s2f793abb8l0e4mjot3r2c"; // 测试商户key
    
    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    public function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 从数据库获取Transafe通道的回调IP白名单
            $this->ip_white_list = \app\model\PassagewayDev::getPassagewayBackIp('Transafe', false);
            
            if (empty($this->ip_white_list)) {
                Log::warning('Transafe通道IP白名单未在数据库中配置');
            } else {
                Log::info('Transafe通道从数据库获取IP白名单: ' . implode(', ', $this->ip_white_list));
            }
        }
        return $this->ip_white_list;
    }

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            $this->proxy = getProxy();
        }
    }

    /**
     * 根据way_code映射到Transafe的dstCode
     * @param string $wayCode 通道编码
     * @return string Transafe支付类型
     */
    private function getDstCodeByWayCode($wayCode)
    {
        // 根据way_code映射到Transafe dstCode
        $wayCode = strtoupper(trim($wayCode));
        
        $dstCodeMap = [
            'PERMATA' => 'PERMATA',
            'BNI' => 'BNI',
            'CIMB' => 'CIMB',
            'BRI' => 'BRI',
            'MANDIRI' => 'MANDIRI',
            'DANA' => 'DANA',
            'OVO' => 'OVO',
            'LINKAJA' => 'LINKAJA',
            'QRIS' => 'QRIS',
            'ID_PERMATA' => 'PERMATA',
            'ID_BNI' => 'BNI',
            'ID_CIMB' => 'CIMB',
            'ID_BRI' => 'BRI',
            'ID_MANDIRI' => 'MANDIRI',
            'ID_DANA' => 'DANA',
            'ID_OVO' => 'OVO',
            'ID_LINKAJA' => 'LINKAJA',
            'ID_QRIS' => 'QRIS',
        ];
        
        $dstCode = $dstCodeMap[$wayCode] ?? 'QRIS'; // 默认QRIS
        
        Log::info("Transafe way_code映射: {$wayCode} -> dstCode {$dstCode}");
        
        return $dstCode;
    }

    /**
     * 生成签名
     * @param array $data 请求数据
     * @param string $secretKey 商户密钥
     * @return string 签名
     */
    public function generateSign($data, $secretKey)
    {
        // 按ASCII码排序
        ksort($data);
        $md5str = "";
        
        // 拼接字符串，空值不参与签名
        foreach ($data as $key => $val) {
            if (!empty($val)) {
                $md5str .= $key . "=" . $val . "&";
            }
        }
        
        // 拼接key并计算MD5，转大写
        $signStr = $md5str . "key=" . $secretKey;
        return strtoupper(md5($signStr));
    }

    /**
     * 验证签名
     * @param string $sign 收到的签名
     * @param array $data 请求数据
     * @param string $secretKey 商户密钥
     * @return bool 验证结果
     */
    public function verifySign($sign, $data, $secretKey)
    {
        $calculatedSign = $this->generateSign($data, $secretKey);
        Log::info('Transafe签名验证: 收到=' . $sign . ', 计算=' . $calculatedSign);
        return $sign === $calculatedSign;
    }

    /**
     * 生成随机字符串
     */
    private function generateNonceStr($length = 32)
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $str = '';
        for ($i = 0; $i < $length; $i++) {
            $str .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        return $str;
    }

    public function create($orderData, $passageWayDevConfig)
    {
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
        
        // 判断使用收银台还是非收银台接口
        $useCashier = $passageWayDevConfig['use_cashier'] ?? true; // 默认使用收银台接口
        $url = $useCashier 
            ? $this->baseUrl . 'pay_counter.html'  // 收银台接口
            : $this->baseUrl . 'Pay_Index.html';      // 非收银台代收接口
        
        Log::info('Transafe接口类型: ' . ($useCashier ? '收银台' : '非收银台'));
        
        // 获取支付类型 - 优先使用way_code映射
        $wayCode = $passageWayDevConfig['way_code'] ?? '';
        if (!empty($wayCode)) {
            $dstCode = $this->getDstCodeByWayCode($wayCode);
        } else {
            $dstCode = 'QRIS'; // 默认QRIS
        }
        
        Log::info('Transafe代收支付类型配置: passageWayDevConfig=' . json_encode($passageWayDevConfig) . ', dstCode=' . $dstCode);
        
        // 构建请求参数（根据接口类型选择不同参数）
        if ($useCashier) {
            // 收银台接口参数
            $requestData = [
                "memberId" => $this->merchantId,
                "orderId" => $orderData['out_trade_no'],
                "amount" => (int)$orderData['total_fee'],
                "dateTime" => date("Y-m-d H:i:s"),
                "notifyUrl" => $appApiDomain . "/supplier/Transafe/notifyUrl",
                "name" => $orderData['user_name'] ?? 'Customer',
                "phone" => $orderData['user_phone'] ?? '088888888887',
                "email" => $orderData['user_email'] ?? 'customer@example.com',
                "productInfo" => $orderData['product_info'] ?? 'Recharge',
            ];
            
            // 收银台：dstCode可选，lang可选
            if (!empty($dstCode)) {
                $requestData["dstCode"] = $dstCode;
            }
            if (isset($passageWayDevConfig['lang'])) {
                $requestData['lang'] = $passageWayDevConfig['lang'];
            }
            if (isset($orderData['callback_url'])) {
                $requestData['callbackUrl'] = $orderData['callback_url'];
            }
        } else {
            // 非收银台接口参数（dstCode必填）
            $requestData = [
                "memberId" => $this->merchantId,
                "orderId" => $orderData['out_trade_no'],
                "dstCode" => $dstCode,
                "amount" => (int)$orderData['total_fee'], // Transafe要求整数（印尼盾）
                "dateTime" => date("Y-m-d H:i:s"),
                "notifyUrl" => $appApiDomain . "/supplier/Transafe/notifyUrl",
                "name" => $orderData['user_name'] ?? 'Customer',
                "phone" => $orderData['user_phone'] ?? '088888888888',
                "email" => $orderData['user_email'] ?? 'customer@example.com',
            ];
        }
        
        // 添加可选参数version
        if (isset($passageWayDevConfig['version'])) {
            $requestData['version'] = $passageWayDevConfig['version'];
        }

        // 生成签名
        $sign = $this->generateSign($requestData, $this->apiKey);
        $requestData["sign"] = $sign;

        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq' => json_encode($requestData),
            'supplier_key' => $this->apiKey
        ]);

        $client = SupplierFactory::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                Log::info('Transafe代收请求: ' . $url . ', 数据: ' . json_encode($requestData));
                
                $res = $client->request('POST', $url, [
                    'form_params' => $requestData, // 使用form_params发送form-data格式
                    'proxy' => $this->proxy,
                    'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                    'timeout' => SupplierFactory::TIMEOUT_SECOND
                ]);
                
                $responseBody = $res->getBody()->getContents();
                Log::info('Transafe代收响应: ' . $responseBody);
                
                $responseData = json_decode($responseBody, true);
                
                // 如果是QRIS类型，单独记录qrCode信息
                if (!empty($responseData['qrCode'])) {
                    Log::info('Transafe返回QRIS二维码数据长度: ' . strlen($responseData['qrCode']) . ' 字符');
                    Log::info('Transafe QRIS二维码完整内容: ' . $responseData['qrCode']);
                    // 如果是测试环境返回的占位符，记录警告
                    if ($responseData['qrCode'] == 'some-random-qr-string') {
                        Log::warning('Transafe返回的是测试占位符，非真实二维码数据');
                    } else if (substr($responseData['qrCode'], 0, 7) == '0002010') {
                        Log::info('Transafe返回真实的QRIS二维码数据');
                    }
                }
                
                if ($responseData && $responseData['status'] == 'success') {
                    // 根据返回的支付方式确定支付链接
                    $payUrl = '';
                    
                    // 收银台接口主要返回 payUrl
                    if ($useCashier && !empty($responseData['payUrl'])) {
                        $payUrl = $responseData['payUrl'];
                        Log::info('Transafe收银台模式返回payUrl: ' . $payUrl);
                    }
                    // 非收银台接口返回 qrCode/vaNumber/payUrl
                    elseif (!empty($responseData['payUrl'])) {
                        $payUrl = $responseData['payUrl'];
                        Log::info('Transafe非收银台模式返回payUrl: ' . $payUrl);
                    }
                    // 如果有qrCode但没有payUrl，说明是QRIS类型
                    elseif (!empty($responseData['qrCode'])) {
                        // QRIS类型：qrCode是二维码数据字符串，需要前端生成二维码图片
                        // 注意：qrCode不是URL，不能直接跳转
                        $payUrl = ''; // QRIS类型不提供支付URL，使用qr_code字段
                        Log::info('Transafe返回QRIS类型，qrCode: ' . substr($responseData['qrCode'], 0, 50) . '...');
                    }
                    // 如果有vaNumber但没有payUrl，说明是银行VA类型
                    elseif (!empty($responseData['vaNumber'])) {
                        // VA类型：返回VA号，用户需转账到该账户
                        $payUrl = '';
                        Log::info('Transafe返回VA类型，vaNumber: ' . $responseData['vaNumber']);
                    }
                    
                    // 更新订单信息
                    Order::updateResq($orderData['id'], [
                        'supplier_resp' => $responseBody,
                        'supplier_number' => $responseData['platOrderId'] ?? '',
                        'pay_params' => json_encode([
                            'vaNumber' => $responseData['vaNumber'] ?? null,
                            'payUrl' => $responseData['payUrl'] ?? null,
                            'qrCode' => $responseData['qrCode'] ?? null,
                        ], JSON_UNESCAPED_UNICODE)
                    ]);
                    
                    return [
                        'status' => 'success',
                        'data' => [
                            'pay_url' => $payUrl,
                            'qr_code' => $responseData['qrCode'] ?? '',
                            'va_number' => $responseData['vaNumber'] ?? '',
                            'order_no' => $responseData['platOrderId'] ?? '',
                            'amount' => $responseData['amount'] ?? '',
                            'expire_date' => $responseData['expireDate'] ?? '',
                        ]
                    ];
                } else {
                    $errorMsg = $responseData['msg'] ?? '未知错误';
                    Log::error('Transafe代收失败: ' . $errorMsg);
                    
                    Order::toToFail($orderData['out_trade_no']);
                    
                    Order::markSupplierRespError($orderData['id'], $responseBody);
                    
                    throw new Exception('Transafe代收失败: ' . $errorMsg);
                }
                
            } catch (Exception $e) {
                Log::error('Transafe代收请求异常: ' . $e->getMessage());
                
                if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
                    try {
                        $errorResponse = $e->getResponse()->getBody()->getContents();
                        Log::error('Transafe代收异常响应: ' . $errorResponse);
                        Order::markSupplierRespError($orderData['id'], $errorResponse);
                    } catch (Exception $responseException) {
                        Log::error('无法获取异常响应内容: ' . $responseException->getMessage());
                    }
                } else {
                    $errorResponse = $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine();
                    Order::markSupplierRespError($orderData['id'], $errorResponse);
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
        $url = $this->baseUrl . 'Pay_OrderQuery.html';
        
        // 构建查询参数
        $requestData = [
            "memberId" => $this->merchantId,
            "orderId" => $param['out_trade_no'],
        ];

        // 生成签名
        $sign = $this->generateSign($requestData, $this->apiKey);
        $requestData["sign"] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Transafe代收查询请求: ' . $url . ', 数据: ' . json_encode($requestData));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Transafe代收查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['status'] == 'success') {
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $this->convertOrderStatus($responseData['refCode'] ?? 3),
                        'amount' => $responseData['amount'] ?? '',
                        'cost' => $responseData['cost'] ?? '',
                        'time_end' => $responseData['timeEnd'] ?? '',
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Transafe代收查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Transafe代收查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($requestBody)
    {
        Log::write('Transafe代收回调开始处理', 'notice');
        Log::write('Transafe代收回调请求体(原始URL编码): ' . $requestBody, 'notice');
        
        // 解析form-data参数
        parse_str($requestBody, $data);
        
        if (empty($data)) {
            Log::write('Transafe代收回调数据为空', 'notice');
            return false;
        }
        
        Log::write('Transafe代收回调数据(已解码，中文正常显示): ' . json_encode($data, JSON_UNESCAPED_UNICODE), 'notice');
        
        // 验证签名
        $sign = $data['sign'] ?? '';
        $signData = $data;
        unset($signData['sign']); // 移除sign字段
        
        $calculatedSign = $this->generateSign($signData, $this->apiKey);
        Log::write('Transafe签名验证: 收到=' . $sign . ', 计算=' . $calculatedSign, 'notice');
        
        if ($sign !== $calculatedSign) {
            Log::write('Transafe代收回调签名验证失败', 'notice');
            return false;
        }
        
        Log::write('Transafe代收回调签名验证成功', 'notice');

        // 根据状态决定处理方式
        $refCode = $data['refCode'] ?? 0;
        $orderNum = $data['orderId'] ?? '';
        $refMsg = $data['refMsg'] ?? '';
        
        Log::write("Transafe代收回调状态: refCode={$refCode}, orderNum={$orderNum}, refMsg={$refMsg}", 'notice');
        
        if ($refCode == 2) {
            // 代收回调失败时通知下游商户
            Log::write('Transafe代收回调失败，通知下游商户: orderId=' . $orderNum, 'notice');
            Order::toToFail($orderNum);
            return true; // 返回true表示已处理
        } elseif ($refCode == 1) {
            // 代收回调成功，变更订单状态并通知下游
            Log::write('Transafe代收回调成功，开始处理订单: orderId=' . $orderNum, 'notice');
            Order::noticePaySuccess($orderNum);
            Log::write('Transafe代收回调成功处理完成: orderId=' . $orderNum, 'notice');
            return true; // 返回true表示已处理
        }

        // 其他状态（如处理中）返回空，不处理
        Log::write('Transafe代收回调状态为处理中: refCode=' . $refCode, 'notice');
        return true;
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


