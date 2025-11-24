<?php

namespace app\supplier\Imples;

use app\supplier\factory\SupplierFactory;
use app\model\Order;
use app\supplier\face\OrderInterface;
use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

class CashyImpl implements OrderInterface
{
    // Cashy支付配置信息
    public $outTradeNoKey = 'mchOrderNo';
    public $proxy         = [];
    public $baseUrl       = "https://client.idcashypay.com/prod-api/"; // Cashy代付地址

    public $merchantId = "3002148"; // 商户号
    public $apiKey = "K-eOW4BF7d4SF8F6RI14m1iT3mTsLUmt1Eq616zZ1fh6c10IW6TPyUCoWw6Pl3z0"; // 商户密钥
    
    // 🔧 修复：根据环境使用不同的配置
    private $isProduction = false;

    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    public function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 从数据库获取Cashy通道的回调IP白名单，使用5分钟缓存平衡性能和实时性
            $this->ip_white_list = \app\model\PassagewayDev::getPassagewayBackIp('Cashypay', false);
            
            // 如果数据库中没有配置，记录警告日志
            if (empty($this->ip_white_list)) {
                Log::warning('Cashy通道IP白名单未在数据库中配置');
            } else {
                Log::info('Cashy通道从数据库获取IP白名单: ' . implode(', ', $this->ip_white_list));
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
     * 根据way_code映射到Cashy的payType
     * @param string $wayCode 通道编码
     * @return string Cashy支付类型
     */
    private function getPayTypeByWayCode($wayCode)
    {
        // 根据way_code映射到Cashy payType
        $wayCode = strtoupper(trim($wayCode));
        
        $payTypeMap = [
            'DANA' => '43',        // Dana
            'ID_DANA' => '43',     // Dana (带前缀)
            'OVO' => '47',         // OVO_PUSH
            'ID_OVO' => '47',      // OVO_PUSH (带前缀)
            'SHOPEEPAY' => '44',   // ShopeeJumpApps
            'ID_SHOPEEPAY' => '44', // ShopeeJumpApps (带前缀)
            'QRIS' => '41',        // QRIS
            'ID_QRIS' => '41',     // QRIS (带前缀)
            'BCAVA' => '21',       // BCAVA
            'BRIVA' => '22',       // BRIVA
            'BERSAMAVA' => '23',   // BersamaVA
            'PERMATAVA' => '24',   // PermataVA
            'MANDIRIVA' => '25',   // MandiriVA
            'BNIVA' => '26',       // BNIVA
            'CIMBVA' => '27',      // CIMBVA
            'BNCVA' => '28',       // BNCVA
            'ALFAGROUPVA' => '31', // AlfaGroupVA
            'BSSVA' => '38',       // BSSVA
            'LinkAja' => '45',     // LinkAja
            'LINKAJA' => '45',     // LinkAja
            'GOPAY'=>'42',         // GOPAY
            ];
        
        $payType = $payTypeMap[$wayCode] ?? '41'; // 默认QRIS
        
        Log::info("Cashy way_code映射: {$wayCode} -> payType {$payType}");
        
        return $payType;
    }

    /**
     * 生成签名
     * @param string $content 请求内容
     * @param string $secretKey 商户密钥
     * @return string 签名
     */
    public function generateSign($content, $secretKey)
    {
        $signStr = $content . $secretKey;
        return md5($signStr); // 修复：使用小写MD5，与Cashy实际发送的格式一致
    }

    /**
     * 验证签名
     * @param string $sign 收到的签名
     * @param string $content 请求内容
     * @param string $secretKey 商户密钥
     * @return bool 验证结果
     */
    public function verifySign($sign, $content, $secretKey)
    {
        $calculatedSign = $this->generateSign($content, $secretKey);
        return $sign === $calculatedSign; // 修复：直接比较小写MD5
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

    /**
     * 获取真实交易IP
     */
    private function getRealTradeIP($ip)
    {
        if (empty($ip) || $ip === '127.0.0.1' || $ip === 'localhost') {
            return '8.8.8.8'; // 默认IP
        }
        return $ip;
    }

    public function create($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0',
            'MerchantId' => $this->merchantId
        ];

        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
        $url = $this->baseUrl . 'api/payIn';
        
        // 获取支付类型 - 优先使用way_code映射，兼容payType字段
        $wayCode = $passageWayDevConfig['way_code'] ?? '';
        $payType = $passageWayDevConfig['payType'] ?? '';
        
        // 优先使用way_code映射
        if (!empty($wayCode)) {
            $payType = $this->getPayTypeByWayCode($wayCode);
        } elseif (!empty($payType)) {
            // 兼容直接配置payType的情况
            Log::info('Cashy使用直接配置的payType: ' . $payType);
        } else {
            $payType = '41'; // 默认QRIS
        }
        
        // 验证支付类型是否有效（移除文档中标注为"暂不支持"的类型）
        $validPayTypes = ['21', '22', '23', '24', '25', '26', '27', '28', '31', '38', '41','42' ,'43', '44', '47','45'];
        if (!in_array($payType, $validPayTypes)) {
            Log::warning('Cashy代收支付类型无效: ' . $payType . ', 使用默认类型 41');
            $payType = '41'; // 默认使用QRIS
        }
        
        // 特殊检查：BCAVA只支持游戏商户
        if ($payType === '21') {
            Log::warning('BCAVA支付类型只支持游戏商户开通，当前商户可能无法使用');
        }
        
        Log::info('Cashy代收支付类型配置: passageWayDevConfig=' . json_encode($passageWayDevConfig) . ', payType=' . $payType);
        
        // 构建请求参数（按照文档示例顺序）
        $requestData = [
            "realName" => $orderData['user_name'] ?? 'Customer',
            "amount" => number_format($orderData['total_fee'], 0, '.', ''), // Cashy要求整数
            "reusableStatus" => false,
            "payType" => $payType,
            "expireTime" => 3600, // 默认1小时过期
            "mchOrderNo" => $orderData['out_trade_no'],
            "notifyUrl" => $appApiDomain . "/supplier/Cashypay/notifyUrl",
            "currency" => "IDR",
            "remark" => $orderData['subject'] ?? '商品支付',
            "nonceStr" => $this->generateNonceStr()
        ];

        // 添加可选参数（根据文档，只添加phone和email）
        if (!empty($orderData['user_phone'])) {
            $requestData["phone"] = $orderData['user_phone'];
        }
        if (!empty($orderData['user_email'])) {
            $requestData["email"] = $orderData['user_email'];
        }

        // 注意：文档示例中没有callbackUrl参数，因此不添加

        // 生成签名 - 使用与Guzzle相同的JSON格式
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sign = $this->generateSign($requestBody, $this->apiKey);
        $header['Sign'] = $sign;

        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => $requestBody,
            'supplier_key'     => $this->apiKey
        ]);

        $client = SupplierFactory::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                Log::info('Cashy代收请求: ' . $url . ', 数据: ' . $requestBody);
                
                $res = $client->request('POST', $url, [
                    'body'            => $requestBody, // 使用body而不是json，确保格式一致
                    'headers'         => $header,
                    'proxy'           => $this->proxy,
                    'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                    'timeout'         => SupplierFactory::TIMEOUT_SECOND
                ]);
                
                $responseBody = $res->getBody()->getContents();
                Log::info('Cashy代收响应: ' . $responseBody);
                
                $responseData = json_decode($responseBody, true);
                
                if ($responseData && $responseData['code'] == 200) {
                    $data = $responseData['data'];
                    
                    // 更新订单信息
                    Order::updateResq($orderData['id'], [
                        'supplier_resp' => $responseBody,
                        'supplier_number' => $data['orderNo'] ?? '',
                        'pay_params' => json_encode([
                            'payUrl' => $data['payUrl'] ?? '',
                            'payCode' => $data['payCode'] ?? '',
                            'payDeskUrl' => $data['payDeskUrl'] ?? '',
                            'qrisUrl' => $data['qrisUrl'] ?? '' // 添加qrisUrl字段
                        ], JSON_UNESCAPED_UNICODE)
                    ]);
                    
                    return [
                        'status' => 'success',
                        'data' => [
                            'pay_url' => $data['payUrl'] ?? '',
                            'pay_code' => $data['payCode'] ?? '',
                            'pay_desk_url' => $data['payDeskUrl'] ?? '',
                            'qris_url' => $data['qrisUrl'] ?? '', // 添加qris_url字段
                            'order_no' => $data['orderNo'] ?? '',
                            'amount' => $data['amount'] ?? '',
                            'fee' => $data['orderFee'] ?? ''
                        ]
                    ];
                } else {
                    $errorMsg = $responseData['msg'] ?? '未知错误';
                    Log::error('Cashy代收失败: ' . $errorMsg);
                    
                    // 🔧 修复：代收失败时通知下游商户
                    Order::toToFail($orderData['out_trade_no']);
                    
                    // 标记为上游错误，触发Telegram通知
                    Order::markSupplierRespError($orderData['id'], $responseBody);
                    
                    throw new Exception('Cashy代收失败: ' . $errorMsg);
                }
                
            } catch (Exception $e) {
                Log::error('Cashy代收请求异常: ' . $e->getMessage());
                
                // 只记录上游的原始响应，不添加额外文字
                if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
                    try {
                        $errorResponse = $e->getResponse()->getBody()->getContents();
                        Log::error('Cashy代收异常响应: ' . $errorResponse);
                        
                        // 标记为上游错误，触发Telegram通知
                        Order::markSupplierRespError($orderData['id'], $errorResponse);
                    } catch (Exception $responseException) {
                        Log::error('无法获取异常响应内容: ' . $responseException->getMessage());
                    }
                } else {
                    // 对于没有响应的异常，也标记为上游错误
                    $errorResponse = $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine();
                    Order::markSupplierRespError($orderData['id'], $errorResponse);
                }
                // 对于没有响应的异常（如网络错误），不记录任何内容到数据库
                
                if ($i == $maxRetries - 1) {
                    throw $e;
                }
                sleep(1); // 重试前等待1秒
            }
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0',
            'MerchantId' => $this->merchantId
        ];

        $url = $this->baseUrl . 'api/payInQuery';
        
        // 构建查询参数
        $requestData = [
            "nonceStr" => $this->generateNonceStr()
        ];

        // 优先使用平台订单号
        if (!empty($param['supplier_order_no'])) {
            $requestData["orderNo"] = $param['supplier_order_no'];
        } else {
            $requestData["mchOrderNo"] = $param['out_trade_no'];
        }

        // 生成签名 - 使用与Guzzle相同的JSON格式
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sign = $this->generateSign($requestBody, $this->apiKey);
        $header['Sign'] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Cashy代收查询请求: ' . $url . ', 数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody, // 使用body而不是json，确保格式一致
                'headers'         => $header,
                'proxy'           => $this->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Cashy代收查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == 200) {
                $data = $responseData['data'];
                
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $data['orderStatus'] ?? '',
                        'amount' => $data['amount'] ?? '',
                        'fee' => $data['fee'] ?? '',
                        'completion_time' => $data['completionTime'] ?? '',
                        'pay_type' => $data['payType'] ?? '',
                        'pay_code' => $data['payCode'] ?? '',
                        'pay_url' => $data['payUrl'] ?? '',
                        'pay_desk_url' => $data['payDeskUrl'] ?? '',
                        'qris_url' => $data['qrisUrl'] ?? '' // 添加qris_url字段
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Cashy代收查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Cashy代收查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($requestBody)
    {
        // 获取请求头中的签名 - 修复字段名大小写
        $headers = request()->header();
        $sign = $headers['Sign'] ?? $headers['sign'] ?? ''; // 兼容大小写
        
        Log::info('Cashy代收回调开始处理，收到签名: ' . $sign);
        
        if (empty($sign)) {
            Log::error('Cashy代收回调签名为空');
            return false;
        }

        // 如果传入的是数组，转换为JSON字符串
        if (is_array($requestBody)) {
            $requestBody = json_encode($requestBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        Log::info('Cashy代收回调请求体: ' . $requestBody);
        
        // 验证签名 - 重新解析JSON并计算签名
        $callbackData = json_decode($requestBody, true);
        if (!$callbackData) {
            Log::error('Cashy代收回调数据解析失败');
            return false;
        }
        
        // 固定规范化规则：amount 保留2位、fee 保留4位
        $normalizedBody = $this->normalizeBodyForSign($requestBody);
        $calculatedSign = $this->generateSign($normalizedBody, $this->apiKey);
        Log::info('Cashy代收回调签名验证 - 收到签名: ' . $sign . ', 计算签名: ' . $calculatedSign);
        Log::info('Cashy原始请求体长度: ' . strlen($requestBody) . ' 内容: ' . $requestBody);
        Log::info('Cashy规范化后请求体长度: ' . strlen($normalizedBody) . ' 内容: ' . $normalizedBody);
        if (!$this->verifySign($sign, $normalizedBody, $this->apiKey)) {
            Log::error('Cashy代收回调签名验证失败 - 收到: ' . $sign . ', 计算: ' . $calculatedSign);
            return false;
        }

        Log::info('Cashy代收回调数据: ' . $requestBody);

        // 检查IP白名单
        $clientIp = request()->ip();
        $ipWhiteList = $this->getIpWhiteList();
        if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
            Log::error('Cashy代收回调IP不在白名单中: ' . $clientIp);
            return false;
        }

        // 🔧 修复：根据状态决定处理方式
        $status = $this->convertOrderStatus($callbackData['orderStatus'] ?? '');
        $orderNum = $callbackData['mchOrderNo'] ?? '';
        
        if ($status === 'fail') {
            // 代收回调失败时通知下游商户
            Log::info('Cashy代收回调失败，通知下游商户: orderStatus=' . ($callbackData['orderStatus'] ?? ''));
            Order::toToFail($orderNum);
            return false; // 返回false表示回调处理失败
        } elseif ($status === 'success') {
            // 🔧 修复：代收回调成功时处理完整的业务逻辑
            Log::info('Cashy代收回调成功，开始处理订单: orderNum=' . $orderNum);
            Order::noticePaySuccess($orderNum);
            Log::info('Cashy代收回调成功处理完成: orderNum=' . $orderNum);
            return true; // 返回true表示回调处理成功
        }

        // 其他状态（如paying）返回数据但不处理业务逻辑
        return [
            'out_trade_no' => $callbackData['mchOrderNo'] ?? '',
            'supplier_number' => $callbackData['orderNo'] ?? '',
            'total_fee' => $callbackData['amount'] ?? 0,
            'status' => $status,
            'pay_type' => $callbackData['payType'] ?? '',
            'pay_code' => $callbackData['payCode'] ?? '',
            'pay_url' => $callbackData['payUrl'] ?? '',
            'pay_desk_url' => $callbackData['payDeskUrl'] ?? '',
            'qris_url' => $callbackData['qrisUrl'] ?? ''
        ];
    }

    /**
     * 转换订单状态
     */
    private function convertOrderStatus($status)
    {
        switch ($status) {
            case 'SUCCESS':
                return 'success';
            case 'FAIL':
                return 'fail';
            case 'PAYING':
                return 'paying';
            default:
                return 'unknown';
        }
    }

    /**
     * 修复数字格式问题：将整数格式恢复为带小数点的格式
     * @param string $requestBody 原始请求体
     * @return string 修复后的请求体
     */
    private function fixNumberFormat($requestBody)
    {
        // 兼容旧方法（保留以防他处调用）
        return $this->normalizeBodyForSign($requestBody);
    }

    /**
     * 规范化回调包体用于签名：amount 保留2位小数，fee 保留4位小数
     * 仅对数值进行最小化就地替换，不改变字段顺序与其它字符
     */
    private function normalizeBodyForSign(string $requestBody): string
    {
        // amount: 整数或小数都转为2位小数
        $normalized = preg_replace_callback('/("amount"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            $num = (float)$m[2];
            return $m[1] . number_format($num, 2, '.', '');
        }, $requestBody);

        // fee: 整数或小数都转为4位小数
        $normalized = preg_replace_callback('/("fee"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            $num = (float)$m[2];
            return $m[1] . number_format($num, 4, '.', '');
        }, $normalized);

        return $normalized;
    }

    /**
     * 生成用于验签的多种规范化变体
     */
    private function normalizeBodyForSignVariants(string $requestBody): array
    {
        $variants = [];
        // 原始
        $variants['raw'] = $requestBody;
        // amount(2), fee(4)
        $variants['amt2_fee4'] = $this->normalizeBodyForSign($requestBody);
        // amount(2), fee(2)
        $v = preg_replace_callback('/("amount"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . number_format((float)$m[2], 2, '.', '');
        }, $requestBody);
        $v = preg_replace_callback('/("fee"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . number_format((float)$m[2], 2, '.', '');
        }, $v);
        $variants['amt2_fee2'] = $v;
        // amount(int), fee(4)
        $v = preg_replace_callback('/("amount"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . number_format((float)$m[2], 0, '.', '');
        }, $requestBody);
        $v = preg_replace_callback('/("fee"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . number_format((float)$m[2], 4, '.', '');
        }, $v);
        $variants['amt0_fee4'] = $v;
        // amount(int), fee(2)
        $v = preg_replace_callback('/("amount"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . number_format((float)$m[2], 0, '.', '');
        }, $requestBody);
        $v = preg_replace_callback('/("fee"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . number_format((float)$m[2], 2, '.', '');
        }, $v);
        $variants['amt0_fee2'] = $v;

        // 引号变体：仅给 amount/fee 加引号，保持其它不变
        $q = preg_replace_callback('/("amount"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . '"' . $m[2] . '"';
        }, $requestBody);
        $q = preg_replace_callback('/("fee"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . '"' . $m[2] . '"';
        }, $q);
        $variants['raw_qstr_amt_fee'] = $q;

        // 引号+规范化：amount(2) fee(4) 后加引号
        $q = preg_replace_callback('/("amount"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . '"' . number_format((float)$m[2], 2, '.', '') . '"';
        }, $requestBody);
        $q = preg_replace_callback('/("fee"\s*:\s*)(-?\d+(?:\.\d+)?)\b/', function ($m) {
            return $m[1] . '"' . number_format((float)$m[2], 4, '.', '') . '"';
        }, $q);
        $variants['amt2_fee4_qstr'] = $q;

        // 末尾换行变体（部分上游可能包含换行）
        $variants['raw_nl'] = $requestBody . "\n";
        $variants['amt2_fee4_nl'] = $variants['amt2_fee4'] . "\n";

        return $variants;
    }

    /**
     * 验证是否为有效的公网URL
     */
    private function isValidPublicUrl($url)
    {
        if (empty($url)) {
            return false;
        }
        
        // 检查是否为有效的URL格式
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // 检查是否为公网地址（非localhost、127.0.0.1等）
        $host = parse_url($url, PHP_URL_HOST);
        if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'])) {
            return false;
        }
        
        return true;
    }
}
