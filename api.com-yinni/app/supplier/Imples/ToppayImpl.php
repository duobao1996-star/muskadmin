<?php

namespace app\supplier\Imples;

use app\supplier\factory\SupplierFactory;
use app\model\Order;
use app\supplier\face\OrderInterface;
use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

class ToppayImpl implements OrderInterface
{
    // Toppay支付配置信息
    public $outTradeNoKey = 'outTradeNo';
    public $proxy         = [];
    public $baseUrl       = "https://api.v2.toppay.cc/gateway/online/"; // Toppay地址


    public $merchantCode = "M1002500"; // 商户号
    public $privateKey = "-----BEGIN RSA PRIVATE KEY-----
MIIEvAIBADANBgkqhkiG9w0BAQEFAASCBKYwggSiAgEAAoIBAQCNbhTDDspaLxAC
rX9aQ9lafGQPNSlDl82jaQ08+6bhNcBvIM4vh72vM9gtKk3X8w0JeWjXGMeLTHaZ
0g/lGInEjHf+kN+VQWJOgDNC6uh26Z2nMBSn+7lqYJzbzvoB3hvX9gxoyhcHdBz6
58zZdQyHkcN/gj1n+J3TBp/oadE8Bfq4g4trfd22fcW3GH+9Do/EmAbhYoDygJlw
wrmsKRImRJJdXw9um/MsSvMcuBAocpG5hjPDoAw7WjNVdEhfnTl+mbJJ6Czpi2Xz
JqCCKlBI0F7TOtnFjRJJ2VzZ72RDg+sVCqsKCF2/ClzBvvvaVqbIfm9qX1YMJqS5
EGCS+efRAgMBAAECggEAO7d3XMUp+9pTUE4hr+NmKybKuQEhY0D9uznoNQ+s7vrb
PhED/l26YffqF2f9Zmlh39Y7xlbYKqEmktx3iaxKv4rwP7S8MzFgaPUIsACwF0Wd
I7LRhfxr1dblZIqIVbGK4C0sIDL0dlk4w1iMzmT13WhWu8gqVXRMb4YkjuXfSxAz
sya7mMb/G37ohtGfz35GZRDufBMb8EDVHpmjdtJWdDIChquf0cUyfPuTSPHj0cvC
eLvztR9HsYVPPfutASrO33QzPGkx55wk9Zu2WQxIcCfUmM36BGvfQG6MDa/Nnj9s
ALxbykz980bjfZHIbOoUwZCGcBabGSuLULp+SDgCgQKBgQD+t2q3JCjceKAN28p4
rU++DVupmbtcPTKckK9X7m9FXHjvJNvTaf+uD0DQzjI4k05x7kNpxWU7V/NkLOGz
7fni0vzdZLs2TOVs/3Y09fFEejsl8yWoyaS8+7GRxsBtTDJfLTotaH9lUO32vMCW
vKqm5ybv7XMjVn8RBfzEvc1q3QKBgQCOJIZzCMUOilYrQk57/Jg0otC4or6HxroR
At8vjuXcavwNRUJqcj8gT3VMOn4G6i6rCfY4xp7oHrYREh7f9o+5v6QPSIekFWBc
Z6gFON0JxIPcIpgDvegmtpqKf8tRIMqbE3oUU9FGlP7OVQYJWxOr/k4GVAXGqEV4
8UPfTfk/hQKBgG2xEUzjTpF7hPnS4EPN5xxiZkoIgU48sJIKIOjOLq8BHrdl+SD3
cftEaFZDpg8FKPAZeoCPWIQQ4SkPxvcUkdtjny+8lH7S6K5i6UXvcEJcHSK/rkUc
6UvVXGf53p5zBPJF6NrrOImqK4BpUsrXXupXe0YxzLa4JipvmKYlUtQlAoGAWCKV
qyY46XclTtViTMamqZx6xsFCWnYCUSHyuU5lgHJlruTO9am5MpOSK53pHuh931fh
7/pX9Z11TshplH0RSR9m3oMed8M5aJJtQC+t/qx3Bjv8/fT2yWpYEKCEtN0cQ2Ok
Qo5mKNmh1NYrVAnA/NhGEO5wVmloCkGuz/tNHPECgYAk9nswSQoSZpZ45eYuEMU2
NA+QsUDRDkGs20zQmnPRN7xplweRp5KUUhy1BHgYWD5+KDhnpYQ05r4x0Xa7tM5t
KffJdpXDKlwPtBCLV5G5oBerm4xUTWa+KkV2occxQeARcM0uDK6Qaxl+NUt9ofZ/
lVVzJwt765pv9icnz8KcLA==
-----END RSA PRIVATE KEY-----
"; // 商户私钥（需要配置）
    public $publicKey = "MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAgntKXkBIwCUO9+fywKj94p4yB8FXviOXhH0cEmhpWCRAbtxJvibd8BLaUH2FpNFVSQQh/WrNv4+46O0m1f7c/UDnTfAMLYOsUhkxe16f1XHK7jEfFCIHGXIbeUmcAShBy4F1W4SsFjZX4NGTpep1sRD8SnRp5rwyZd2ACw91xdJStF70uWQEs9rSZsvFVZAwXVafzLt4wSzZ4d/KrD4JALc+xrIor3hBEDN4jnr0HLtOSxNaonNy1J7cvZgQ9tLM9Z/3RR7DGnzeTSMLJxDoPOcQ3zu8Cye9ofLyxMIbJ2gTZZUj8Ghu0NoTj+7NpvQyANo0nyzP8+ylbGbiGGRJzQIDAQAB
"; // 平台公钥（需要配置）
    
    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    public function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 从数据库获取Toppay通道的回调IP白名单，使用5分钟缓存
            $this->ip_white_list = \app\model\PassagewayDev::getPassagewayBackIp('Toppay', false);
            
            // 如果数据库中没有配置，记录警告日志
            if (empty($this->ip_white_list)) {
                Log::warning('Toppay通道IP白名单未在数据库中配置');
            } else {
                Log::info('Toppay通道从数据库获取IP白名单: ' . implode(', ', $this->ip_white_list));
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
        
        // 首次运行时的配置提示
        $this->checkAndLogKeyConfig();
    }
    
    /**
     * 检查并记录密钥配置信息
     */
    private function checkAndLogKeyConfig()
    {
        if (!empty($this->privateKey) && !empty($this->publicKey)) {
            // 提取公钥的纯base64部分（用于在Toppay平台后台配置）
            $publicKeyContent = $this->publicKey;
            
            // 如果公钥包含BEGIN/END标记，提取纯base64内容
            if (strpos($publicKeyContent, '-----BEGIN') !== false) {
                $publicKeyContent = preg_replace('/-----BEGIN PUBLIC KEY-----\s*/', '', $publicKeyContent);
                $publicKeyContent = preg_replace('/\s*-----END PUBLIC KEY-----/', '', $publicKeyContent);
                $publicKeyContent = preg_replace('/\s+/', '', $publicKeyContent);
            }
            
            
            // 测试签名生成
            $this->testSignGeneration();
        }
    }
    
    /**
     * 测试签名生成
     */
    private function testSignGeneration()
    {
        try {
            $testData = [
                'merchantCode' => $this->merchantCode,
                'test' => 'test_value',
                'version' => 'v1'
            ];
            
            $sign = $this->generateSign($testData, $this->privateKey);
            Log::info('Toppay签名测试成功：签名 = ' . substr($sign, 0, 50) . '...');
            Log::info('Toppay签名测试待签名字符串: ' . $this->createStrParam($testData));
        } catch (\Exception $e) {
            Log::error('Toppay签名测试失败: ' . $e->getMessage());
        }
    }

    /**
     * 根据way_code映射到Toppay的payProductCode
     * @param string $wayCode 通道编码
     * @return string Toppay产品编码
     */
    private function getPayProductCodeByWayCode($wayCode)
    {
        // 根据way_code映射到Toppay产品编码
        $wayCode = strtoupper(trim($wayCode));
        
        $productCodeMap = [
            'DANA' => 'IDNDANA',
            'ID_DANA' => 'IDNDANA',
            'OVO' => 'IDNOVO',
            'ID_OVO' => 'IDNOVO',
            'QRIS' => 'IDNQRIS',
            'ID_QRIS' => 'IDNQRIS',
            'BRI' => 'IDNBRI',
            'IDNBRI' => 'IDNBRI',
            'MANDIRI' => 'IDNMANDIRI',
            'IDNMANDIRI' => 'IDNMANDIRI',
            'CIMB' => 'IDNCIMB',
            'IDNCIMB' => 'IDNCIMB',
            'BNI' => 'IDNBNI',
            'IDNBNI' => 'IDNBNI',
            'PERMATA' => 'IDNPERMATA',
            'IDNPERMATA' => 'IDNPERMATA',
        ];
        
        $productCode = $productCodeMap[$wayCode] ?? 'IDNQRIS'; // 默认QRIS
        
        Log::info("Toppay way_code映射: {$wayCode} -> payProductCode {$productCode}");
        
        return $productCode;
    }

    /**
     * 生成签名
     */
    public function generateSign(array $params, string $privateKey = '')
    {
        $stringToBeSigned = $this->createStrParam($params);
        
        // 格式化私钥
        if (strpos($privateKey, '-----BEGIN') === false) {
            // 纯base64内容，需要添加BEGIN/END标记
            $privateKeyFormatted = chunk_split($privateKey, 64);
            $privateKeyFormatted = "-----BEGIN RSA PRIVATE KEY-----\n$privateKeyFormatted-----END RSA PRIVATE KEY-----\n";
        } else {
            // 已包含BEGIN/END标记，需要清理并重新格式化
            // 移除BEGIN和END标记，提取纯base64内容
            $keyContent = preg_replace('/-----BEGIN RSA PRIVATE KEY-----\s*/', '', $privateKey);
            $keyContent = preg_replace('/\s*-----END RSA PRIVATE KEY-----/', '', $keyContent);
            // 清理所有空白字符
            $keyContent = preg_replace('/\s+/', '', $keyContent);
            // 重新格式化，每64字符换行
            $keyFormatted = chunk_split($keyContent, 64);
            $privateKeyFormatted = "-----BEGIN RSA PRIVATE KEY-----\n$keyFormatted-----END RSA PRIVATE KEY-----\n";
        }
        
        $privateKeyRes = openssl_pkey_get_private($privateKeyFormatted);
        if ($privateKeyRes === false) {
            $error = openssl_error_string();
            Log::error('Toppay私钥解析失败: ' . $error);
            throw new Exception('私钥格式错误: ' . $error);
        }
        
        $signResult = openssl_sign($stringToBeSigned, $sign, $privateKeyRes, OPENSSL_ALGO_SHA256);
        if ($signResult === false) {
            $error = openssl_error_string();
            Log::error('Toppay签名生成失败: ' . $error);
            throw new Exception('签名生成失败: ' . $error);
        }
        
        Log::info('Toppay签名成功，待签名字符串: ' . $stringToBeSigned);
        
        return base64_encode($sign);
    }

    /**
     * 验证签名
     */
    public function verifySign(array $data, string $publicKey)
    {
        Log::info('Toppay验签开始，数据字段数: ' . count($data));
        
        if (isset($data['signature'])) {
            $sign = base64_decode($data['signature']);
            Log::info('Toppay验签：提取到signature，长度: ' . strlen($sign));
            $dataForSign = $data;
            unset($dataForSign['signature']);
        } else {
            Log::error('Toppay验签失败：找不到signature字段');
            return false;
        }
        
        ksort($dataForSign);
        $content = $this->createStrParam($dataForSign);
        
        Log::info('Toppay验签待签名字符串: ' . $content);
        
        // 格式化公钥
        if (strpos($publicKey, '-----BEGIN') === false) {
            // 纯base64内容，需要添加BEGIN/END标记
            $publicKeyFormatted = "-----BEGIN PUBLIC KEY-----\n" . wordwrap(trim($publicKey), 64, "\n", true) . "\n-----END PUBLIC KEY-----";
        } else {
            // 已包含BEGIN/END标记，需要清理并重新格式化
            // 移除BEGIN和END标记，提取纯base64内容
            $keyContent = preg_replace('/-----BEGIN PUBLIC KEY-----\s*/', '', $publicKey);
            $keyContent = preg_replace('/\s*-----END PUBLIC KEY-----/', '', $keyContent);
            // 清理所有空白字符
            $keyContent = preg_replace('/\s+/', '', $keyContent);
            // 重新格式化，每64字符换行
            $publicKeyFormatted = "-----BEGIN PUBLIC KEY-----\n" . wordwrap($keyContent, 64, "\n", true) . "\n-----END PUBLIC KEY-----";
        }
        
        $publicKeyRes = openssl_pkey_get_public($publicKeyFormatted);
        if ($publicKeyRes === false) {
            Log::error('Toppay公钥解析失败: ' . openssl_error_string());
            return false;
        }
        
        $result = openssl_verify($content, $sign, $publicKeyRes, OPENSSL_ALGO_SHA256);
        
        Log::info('Toppay验签结果: ' . ($result === 1 ? '通过' : ($result === 0 ? '失败' : '错误')));
        
        return (bool)$result;
    }

    /**
     * 数据转url参数
     */
    public function createStrParam(array $paramArr): string
    {
        $stringToBeSigned = '';
        ksort($paramArr);
        foreach ($paramArr as $k => $v) {
            if ($v === null) {
                continue;
            }
            $stringToBeSigned .= $k . '=' . $v . '&';
        }
        return trim($stringToBeSigned, "&");
    }

    /**
     * 生成随机请求流水号
     */
    public function generateRequestNo()
    {
        return date('YmdHis') . mt_rand(100000, 999999);
    }

    public function create($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept-Timezone' => 'Asia/Shanghai'
        ];

        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
        $url = $this->baseUrl . 'transaction';
        
        // 获取支付类型
        $wayCode = $passageWayDevConfig['way_code'] ?? '';
        $payProductCode = $passageWayDevConfig['payProductCode'] ?? '';
        
        // 优先使用way_code映射
        if (!empty($wayCode)) {
            $payProductCode = $this->getPayProductCodeByWayCode($wayCode);
        } elseif (empty($payProductCode)) {
            $payProductCode = 'IDNQRIS'; // 默认QRIS
        }
        
        Log::info('Toppay代收支付类型配置: passageWayDevConfig=' . json_encode($passageWayDevConfig) . ', payProductCode=' . $payProductCode);
        
        // 构建请求参数
        $requestData = [
            "merchantCode"   => $this->merchantCode,
            "outTradeNo"     => $orderData['out_trade_no'],
            "requestNo"      => $this->generateRequestNo(),
            "payMethod"      => "PAYLINK", // 或 "ORIGINAL"
            "payType"        => "COLLECTION",
            "version"        => "v1",
            "payProductCode" => $payProductCode,
            "payCategory"    => "WALLET", // 钱包
            "userName"       => $orderData['user_name'] ?? 'Customer',
            "payAmount"      => (float)$orderData['total_fee'], // 必须是数字类型，不能是字符串
            "notifyUrl"      => $appApiDomain . "/supplier/Toppay/notifyUrl"
        ];

        // 添加可选参数
        if (!empty($orderData['subject'])) {
            $requestData["description"] = $orderData['subject'];
        }
        if (!empty($orderData['user_phone'])) {
            $requestData["mobile"] = $orderData['user_phone'];
        }
        if (!empty($orderData['user_email'])) {
            $requestData["email"] = $orderData['user_email'];
        }
        if (!empty($orderData['return_url'])) {
            $requestData["callbackUrl"] = $orderData['return_url'];
        }

        // 生成签名
        Log::info('Toppay开始生成签名，参数数量: ' . count($requestData));
        $sign = $this->generateSign($requestData, $this->privateKey);
        Log::info('Toppay签名生成成功，签名前20字符: ' . substr($sign, 0, 20));
        $requestData['signature'] = $sign;

        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // 只保存私钥的前后部分作为标识，避免数据库字段长度限制
        $keyIdentifier = substr($this->privateKey, 0, 50) . '...' . substr($this->privateKey, -50);
        
        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => $requestBody,
            'supplier_key'     => $keyIdentifier
        ]);

        $client = SupplierFactory::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                Log::info('Toppay代收请求地址: ' . $url);
                Log::info('Toppay代收请求数据: ' . $requestBody);
                
                $res = $client->request('POST', $url, [
                    'body'            => $requestBody,
                    'headers'         => $header,
                    'proxy'           => $this->proxy,
                    'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                    'timeout'         => SupplierFactory::TIMEOUT_SECOND
                ]);
                
                $responseBody = $res->getBody()->getContents();
                Log::info('Toppay代收响应: ' . $responseBody);
                
                $responseData = json_decode($responseBody, true);
                
                if ($responseData && $responseData['code'] == '0000') {
                    $data = $responseData['data'];
                    
                    // 更新订单信息
                    Order::updateResq($orderData['id'], [
                        'supplier_resp' => $responseBody,
                        'supplier_number' => $data['tradeNo'] ?? '',
                        'pay_params' => json_encode([
                            'paymentValue' => $data['paymentValue'] ?? '',
                            'paymentType' => $data['paymentType'] ?? ''
                        ], JSON_UNESCAPED_UNICODE)
                    ]);
                    
                    return [
                        'status' => 'success',
                        'data' => [
                            'pay_url' => $data['paymentValue'] ?? '',
                            'pay_code' => $data['paymentValue'] ?? '',
                            'order_no' => $data['tradeNo'] ?? '',
                            'amount' => $data['payAmount'] ?? '',
                            'fee' => $data['feeAmount'] ?? ''
                        ]
                    ];
                } else {
                    $errorMsg = $responseData['msg'] ?? '未知错误';
                    
                    // 检查是否是订单号重复错误
                    if (strpos($errorMsg, 'already been requested') !== false || strpos($errorMsg, 'cannot be duplicated') !== false) {
                        Log::error('Toppay订单号重复, 请求地址: ' . $url . ', out_trade_no=' . $orderData['out_trade_no']);
                        Order::markSupplierRespError($orderData['id'], $responseBody);
                        throw new \RuntimeException('Toppay订单号重复: ' . $errorMsg);
                    }
                    
                    Log::error('Toppay代收失败, 请求地址: ' . $url . ', 错误: ' . $errorMsg);
                    
                    Order::toToFail($orderData['out_trade_no']);
                    Order::markSupplierRespError($orderData['id'], $responseBody);
                    
                    // 业务错误不重试，直接返回异常（跳出循环）
                    throw new \RuntimeException('Toppay代收失败: ' . $errorMsg);
                }
                
            } catch (\RuntimeException $e) {
                // 业务错误（RuntimeException），不重试，直接抛出
                throw $e;
            } catch (Exception $e) {
                // 网络异常等其他错误，进行重试
                Log::error('Toppay代收请求异常: ' . $e->getMessage());
                
                if ($i == $maxRetries - 1) {
                    throw $e;
                }
                
                Log::warning('Toppay代收请求失败，1秒后进行第' . ($i + 2) . '次重试');
                sleep(1);
            }
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept-Timezone' => 'Asia/Shanghai'
        ];

        $url = "https://api.query.toppay.cc/selectMs/query";
        
        // 构建查询参数
        $requestData = [
            "merchantCode" => $this->merchantCode,
            "outTradeNo"   => $param['out_trade_no'],
            "requestNo"    => $this->generateRequestNo(),
            "version"      => "v1"
        ];

        // 生成签名
        $sign = $this->generateSign($requestData, $this->privateKey);
        $requestData['signature'] = $sign;

        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $header['Sign'] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Toppay代收查询请求地址: ' . $url);
            Log::info('Toppay代收查询请求数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Toppay代收查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == '0000') {
                $data = $responseData['data'];
                
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $this->convertOrderStatus($data['status'] ?? ''),
                        'amount' => $data['payAmount'] ?? '',
                        'fee' => $data['feeAmount'] ?? '',
                        'pay_type' => $data['payProductCode'] ?? '',
                        'trade_no' => $data['tradeNo'] ?? '',
                        'payment_value' => $data['paymentValue'] ?? '', // 支付链接
                        'payment_type' => $data['paymentType'] ?? ''  // 支付方式类型
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Toppay代收查询失败, 请求地址: ' . $url . ', 错误: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Toppay代收查询异常, 请求地址: ' . $url . ', 异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($requestBody)
    {
        Log::info('Toppay代收回调开始处理');
        
        // 如果传入的是数组，转换为JSON字符串
        if (is_array($requestBody)) {
            $requestBody = json_encode($requestBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        Log::info('Toppay代收回调请求体: ' . $requestBody);
        
        // 解析回调数据
        $callbackData = json_decode($requestBody, true);
        if (!$callbackData) {
            Log::error('Toppay代收回调数据解析失败');
            return false;
        }
        
        // 检查code是否为0000
        if (!isset($callbackData['code']) || $callbackData['code'] != '0000') {
            Log::error('Toppay代收回调失败: code=' . ($callbackData['code'] ?? 'null') . ', msg=' . ($callbackData['msg'] ?? ''));
            return false;
        }
        
        // 提取data对象（签名在data内部）
        if (!isset($callbackData['data']) || !is_array($callbackData['data'])) {
            Log::error('Toppay代收回调data字段缺失或格式错误');
            return false;
        }
        
        $data = $callbackData['data'];
        
        // 验证签名（只验证data对象）
        Log::info('Toppay代收回调开始验签，data内容: ' . json_encode($data, JSON_UNESCAPED_UNICODE));
        
        if (!$this->verifySign($data, $this->publicKey)) {
            Log::error('Toppay代收回调签名验证失败');
            Log::error('Toppay代收回调完整的data内容: ' . json_encode($data, JSON_UNESCAPED_UNICODE));
            return false;
        }

        Log::info('Toppay代收回调签名验证成功');
        
        // IP白名单已在Controller层检查，这里不需要重复验证

        // 根据状态决定处理方式（从data对象中获取）
        $status = $this->convertOrderStatus($data['status'] ?? '');
        $orderNum = $data['outTradeNo'] ?? '';
        
        if ($status === 'fail') {
            Log::info('Toppay代收回调失败，通知下游商户: orderStatus=' . ($data['status'] ?? ''));
            Order::toToFail($orderNum);
            return false;
        } elseif ($status === 'success') {
            Log::info('Toppay代收回调成功，开始处理订单: orderNum=' . $orderNum);
            Order::noticePaySuccess($orderNum);
            Log::info('Toppay代收回调成功处理完成: orderNum=' . $orderNum);
            return true;
        }

        // 其他状态返回数据但不处理业务逻辑
        return [
            'out_trade_no' => $data['outTradeNo'] ?? '',
            'supplier_number' => $data['tradeNo'] ?? '',
            'total_fee' => $data['payAmount'] ?? 0,
            'status' => $status,
            'pay_type' => $data['payCategory'] ?? ''
        ];
    }

    /**
     * 转换订单状态
     */
    private function convertOrderStatus($status)
    {
        switch ($status) {
            case 'PAYMENT_DONE':
                return 'success';
            case 'FAILED':
            case 'PAYMENT_CLOSE':
            case 'REJECT':
            case 'CLOSE':
                return 'fail';
            case 'PAYMENT_PROGRESS':
            case 'BECONFIRMED':
            case 'AUDIT':
            case 'APPROVED':
                return 'paying';
            default:
                return 'unknown';
        }
    }
}
