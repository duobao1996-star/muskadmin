<?php

namespace app\supplier\Imples;

use app\supplier\factory\SupplierFactory;
use app\model\Order;
use app\supplier\face\OrderInterface;
use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

class OwenImpl implements OrderInterface
{
    // Owen支付配置信息
    public $outTradeNoKey = 'outTradeNo';
    public $proxy         = [];
    public $apiBaseUrl    = "https://api.helloowen.cc/"; // API域名（用于下单）
    public $queryBaseUrl  = "https://query.helloowen.cc/"; // 查询域名（用于查询）

    public $appID  = "OW250210162608977"; // 商户号
    public $key = "1440F1B93F6A6DA6B69A5099D29D924E"; // 商户密钥
    public $desKey = "527285058404424162883108"; // 代付参数加密密钥

    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    private function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 从数据库获取Owen通道的回调IP白名单，使用5分钟缓存平衡性能和实时性
            $this->ip_white_list = \app\model\PassagewayDev::getPassagewayBackIp('owenpay', false);
            
            // 如果数据库中没有配置，记录警告日志
            if (empty($this->ip_white_list)) {
                Log::warning('Owen通道IP白名单未在数据库中配置');
            } else {
                Log::info('Owen通道从数据库获取IP白名单: ' . implode(', ', $this->ip_white_list));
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

    public function create($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];

        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
        $url = $this->apiBaseUrl . 'pay/apply.shtml';
        
        // 直接使用硬编码的商户信息
        $memberid = $this->appID;
        $apiKey = $this->key;
        
        Log::info('Owen使用商户信息: memberid=' . $memberid . ', apiKey=' . $apiKey);
        
        // 获取支付类型编码
        $tradeCode = $passageWayDevConfig['way_code'] ?? 'IDR001';
        
        // 验证支付类型编码是否有效
        $validTradeCodes = ['IDR001', 'IDR002', 'IDR003', 'IDR004', 'IDR005', 'IDR006', 'IDR007'];
        if (!in_array($tradeCode, $validTradeCodes)) {
            Log::warning('Owen代收支付类型编码无效: ' . $tradeCode . ', 使用默认编码 IDR001');
            $tradeCode = 'IDR001'; // 默认使用印尼OVO电子钱包
        }
        
        Log::info('Owen代收支付类型编码配置: passageWayDevConfig=' . json_encode($passageWayDevConfig) . ', tradeCode=' . $tradeCode);
        
        // 构建请求参数
        $applyParams = [
            "appID" => $memberid,
            "currencyCode" => "IDR", // 印尼卢比
            "tradeCode" => $tradeCode,
            "randomNo" => $this->generateRandomNo(),
            "outTradeNo" => $orderData['out_trade_no'],
            "totalAmount" => (string)yuanzhuanfen($orderData['total_fee']), // 转换为分，确保是字符串类型
            "productTitle" => $orderData['subject'] ?? '商品支付',
            "notifyUrl" => $appApiDomain . "/supplier/Owenpay/notifyUrl",
            "tradeIP" => $this->getRealTradeIP($orderData['spbill_create_ip'] ?? ''),
            "payName" => $orderData['user_name'] ?? 'Customer',
            "payEmail" => $orderData['user_email'] ?? 'customer@example.com',
            "payPhone" => $orderData['user_phone'] ?? '1234567890',
            "payBankCard" => $orderData['user_info_no'] ?? '123456',
            "payBankCode" => $tradeCode,  // 代收接口直接使用通道编码
            "payViewUrl" => $orderData['return_url'] ?? null
        ];

        // 生成签名
        $applyParams['sign'] = $this->makeSign($applyParams, $apiKey);

        // 构建最终请求数据
        $data = [
            'ApplyParams' => json_encode($applyParams)
        ];

        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => json_encode($data),
            'supplier_key'     => $this->key
        ]);

        // 🔧 修复重复订单号问题：重试前检查订单是否已有上游订单号（幂等性检查）
        $redisOrderData = Order::getDataFromRedis($orderData['id']);
        if (!empty($redisOrderData['supplier_number'])) {
            Log::info('Owen代收订单已有上游订单号，跳过创建请求: supplier_number=' . $redisOrderData['supplier_number']);
            // 如果已有上游订单号，尝试查询订单状态获取支付URL
            try {
                $queryParam = ['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')];
                $queryResult = $this->query($queryParam, $passageWayDevConfig);
                if ($queryResult && isset($queryResult['status']) && $queryResult['status'] === 'success') {
                    // 订单已成功，返回空数据让系统继续处理
                    return [];
                }
            } catch (Exception $e) {
                Log::warning('Owen代收查询已有订单状态失败: ' . $e->getMessage());
            }
            // 如果查询失败，继续执行创建流程
        }

        $client = \app\supplier\factory\SupplierFactory::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        $lastException = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                // 🔧 修复：每次重试前再次检查是否已有上游订单号，避免重复提交
                $redisOrderData = Order::getDataFromRedis($orderData['id']);
                if (!empty($redisOrderData['supplier_number'])) {
                    Log::info('Owen代收重试前发现订单已有上游订单号，停止重试: supplier_number=' . $redisOrderData['supplier_number']);
                    // 尝试查询订单获取支付URL
                    try {
                        $queryParam = ['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')];
                        $queryResult = $this->query($queryParam, $passageWayDevConfig);
                        if ($queryResult) {
                            return [];
                        }
                    } catch (Exception $e) {
                        Log::warning('Owen代收查询订单状态失败: ' . $e->getMessage());
                    }
                    // 如果查询失败，返回空数据
                    return [];
                }
                
                \think\facade\Log::write("Owen代收下单第" . ($i + 1) . "次尝试，URL: " . $url, 'info');
                \think\facade\Log::write("Owen代收下单请求数据: " . json_encode($data), 'info');
                
                $res = $client->request('POST', $url, [
                    'form_params'     => $data,
                    'headers'         => $header,
                    'proxy'           => $this->proxy,
                    'connect_timeout' => 10,  // 减少连接超时时间
                    'timeout'         => 15   // 减少总超时时间
                ]);
                
                \think\facade\Log::write("Owen代收下单成功，响应状态: " . $res->getStatusCode(), 'info');
                
                // 🔧 修复：将响应处理移到重试循环内部，成功则立即返回，避免重复提交
                $resString = $res->getBody()->getContents();
                Log::write(get_class() . $resString, 'info');
                Order::updateResp($orderData['id'], $resString);
                
                $array = json_decode($resString, true);
                
                if (empty($array)) {
                    // 🔧 修复：空响应时通知下游商户
                    Log::error('Owen代收响应为空，订单号: ' . $orderData['out_trade_no']);
                    Order::toToFail($orderData['out_trade_no']);
                    Order::markSupplierRespError($orderData['id'], $resString);
                    
                    // 空响应可能是网络问题，继续重试
                    if ($i < $maxRetries - 1) {
                        sleep(2);
                        continue;
                    }
                    throw new Exception('Owen代收响应为空');
                }
                
                // 🔧 修复：检查是否是订单号重复错误，如果是则先查询订单状态
                if ($array['resultCode'] != '0000') {
                    $resultMsg = $array['resultMsg'] ?? $array['message'] ?? '';
                    // 检查是否是订单号重复相关的错误
                    if (stripos($resultMsg, 'outTradeNo') !== false || 
                        stripos($resultMsg, 'duplicate') !== false || 
                        stripos($resultMsg, '重复') !== false ||
                        stripos($resultMsg, 'already') !== false) {
                        Log::warning('Owen代收订单号重复，查询上游订单状态: out_trade_no=' . $orderData['out_trade_no']);
                        
                        // 先查询上游订单状态
                        try {
                            $queryParam = ['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')];
                            $queryResult = $this->query($queryParam, $passageWayDevConfig);
                            
                            if ($queryResult && isset($queryResult['status'])) {
                                Log::info('Owen代收订单号重复后查询成功: orderNum=' . $orderData['out_trade_no'] . ', status=' . $queryResult['status']);
                                
                                // 保存上游订单号（从查询结果或错误响应中获取）
                                if (!empty($array['outTradeNo'])) {
                                    Order::saveDataToRedis($orderData['id'], ['supplier_number' => $array['outTradeNo']]);
                                }
                                
                                // 订单已存在，返回空数据（幂等处理）
                                return [];
                            }
                        } catch (Exception $queryException) {
                            Log::error('Owen代收查询重复订单状态失败: ' . $queryException->getMessage());
                        }
                    }
                    
                    // 🔧 修复：代收失败时通知下游商户
                    Log::error('Owen代收失败: resultCode=' . $array['resultCode'] . ', resultMsg=' . $resultMsg);
                    Order::toToFail($orderData['out_trade_no']);
                    Order::markSupplierRespError($orderData['id'], $resString);
                    
                    // 如果不是最后一次重试，继续重试
                    if ($i < $maxRetries - 1) {
                        sleep(2);
                        continue;
                    }
                    
                    throw new Exception('Owen代收失败: ' . $resultMsg);
                }
                
                // resultCode == '0000' 成功
                Log::info('Owen代收创建成功: out_trade_no=' . $orderData['out_trade_no'] . ', resultCode=' . $array['resultCode']);
                
                // 保存上游订单号
                if (!empty($array['outTradeNo'])) {
                    Order::saveDataToRedis($orderData['id'], ['supplier_number' => $array['outTradeNo']]);
                    Log::info('Owen代收保存上游订单号: supplier_number=' . $array['outTradeNo']);
                }
                
                $resData = [];
                if (!empty($array['payURL'])) {
                    $resData['pay_url'] = $array['payURL'];
                    // qrcode也使用payURL生成二维码
                    $qrcodeImage = $this->generateQRCodeImage($array['payURL']);
                    if ($qrcodeImage) {
                        $resData['qrcode'] = $qrcodeImage;
                    } else {
                        $resData['qrcode'] = $array['payURL'];
                    }
                }
                return $resData;
                
            } catch (Exception $e) {
                $lastException = $e;
                \think\facade\Log::warning("Owen代收下单第" . ($i + 1) . "次尝试失败: " . $e->getMessage());
                
                // 检查是否是网络超时等可重试的错误
                $isRetryable = true;
                if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
                    try {
                        $errorResponse = $e->getResponse()->getBody()->getContents();
                        $errorArray = json_decode($errorResponse, true);
                        
                        // 如果是订单号重复错误，尝试查询订单状态
                        if (!empty($errorArray['resultMsg'])) {
                            $errorMsg = $errorArray['resultMsg'];
                            if (stripos($errorMsg, 'outTradeNo') !== false || 
                                stripos($errorMsg, 'duplicate') !== false || 
                                stripos($errorMsg, '重复') !== false) {
                                Log::warning('Owen代收HTTP异常中发现订单号重复，查询订单状态');
                                try {
                                    $queryParam = ['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')];
                                    $queryResult = $this->query($queryParam, $passageWayDevConfig);
                                    if ($queryResult) {
                                        // 订单已存在，返回空数据
                                        return [];
                                    }
                                } catch (Exception $queryException) {
                                    Log::error('Owen代收查询订单状态失败: ' . $queryException->getMessage());
                                }
                                // 订单号重复不是可重试的错误
                                $isRetryable = false;
                            }
                        }
                        Order::markSupplierRespError($orderData['id'], $errorResponse);
                    } catch (Exception $responseException) {
                        Log::error('无法获取异常响应内容: ' . $responseException->getMessage());
                    }
                } else {
                    Order::markSupplierRespError($orderData['id'], $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine());
                }
                
                if ($i === $maxRetries - 1 || !$isRetryable) {
                    throw $e; // 最后一次重试失败或不可重试的错误，抛出异常
                }
                sleep(2); // 等待2秒后重试
            }
        }
        
        // 如果所有重试都失败，抛出最后一次异常
        if ($lastException) {
            throw $lastException;
        }
        
        throw new Exception('Owen代收创建订单失败，未知错误');
    }

    public function makeSign($data, $key = null)
    {
        // Owen支付签名规则：参数按ASCII码升序排序，组成JSON字符串，拼接密钥，MD5加密并转大写
        // 先移除sign参数，避免签名时包含自身
        unset($data['sign']);
        
        $data = sign_filter($data);
        ksort($data, SORT_STRING);
        
        $jsonString = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signKey = $key ?? $this->key;
        $beforeString = $jsonString . $signKey;
        
        Log::info('Owen签名原始字符串: ' . $beforeString);
        Log::info('Owen签名参数排序后: ' . json_encode($data, JSON_UNESCAPED_UNICODE));
        Log::info('Owen签名密钥: ' . $signKey);
        
        return strtoupper(md5($beforeString));
    }

    public function generateRandomNo()
    {
        // 生成14位随机数
        return str_pad(mt_rand(0, 99999999999999), 14, '0', STR_PAD_LEFT);
    }


    /**
     * 获取代付银行编码映射
     * 代付接口使用完整的IDRBANK编码
     */
    public function getDaifuBankCode($platformBankCode)
    {
        // 平台银行编码 => Owen代付银行编码映射
        $daifuBankCodeMap = [
            // 主要银行
            'MANDIRI' => 'IDRBANK001',  // MANDIRI
            'BRI' => 'IDRBANK002',     // BANK BRI
            'BNI' => 'IDRBANK003',      // BANK BNI
            'BCA' => 'IDRBANK004',      // BANK BCA
            'UOB' => 'IDRBANK005',      // BANK UOB INDONESIA
            'BRIS' => 'IDRBANK006',     // BANK BRI SYARIAH
            'DANAMON' => 'IDRBANK007',  // BANK DANAMON
            'SYARIAH_MANDIRI' => 'IDRBANK008', // BANK SYARIAH MANDIRI
            'PERMATA' => 'IDRBANK009',  // PERMATA BANK
            'MAYBANK' => 'IDRBANK010',  // BANK MAYBANK
            'PANIN' => 'IDRBANK011',    // BANK PANIN
            'CIMB' => 'IDRBANK012',     // BANK CIMB NIAGA
            
            // 电子钱包（代付时使用对应银行）
            'OVO' => 'IDRBANK001',      // OVO钱包对应MANDIRI银行
            'DANA' => 'IDRBANK002',     // DANA钱包对应BRI银行
            'LINKAJA' => 'IDRBANK003',  // LINKAJA钱包对应BNI银行
            'SHOPEEPAY' => 'IDRBANK004', // SHOPEEPAY钱包对应BCA银行
            'GOPAY' => 'IDRBANK005',    // GOPAY钱包对应UOB银行
            'QRIS' => 'IDRBANK001',     // QRIS对应MANDIRI银行
        ];
        
        return $daifuBankCodeMap[$platformBankCode] ?? 'IDRBANK001'; // 默认使用MANDIRI
    }

    public function query($param, $passageWayDevConfig)
    {
        // 查询订单状态接口
        $header = [
            'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];

        $url = $this->queryBaseUrl . 'payQuery/apply.shtml';
        
        $queryParams = [
            "appID" => $this->appID,
            "outTradeNo" => $param['out_trade_no'],
            "payDate" => date('Y-m-d', strtotime($param['created_at'] ?? 'now')),
            "sign" => ''
        ];

        // 生成签名
        $queryParams['sign'] = $this->makeSign($queryParams);

        $data = [
            'QueryParams' => json_encode($queryParams)
        ];

        try {
            $client = SupplierFactory::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'form_params'     => $data,
                'headers'         => $header,
                'proxy'           => $this->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $resString = $res->getBody()->getContents();
            $array = json_decode($resString, true);
            
            if ($array && $array['resultCode'] == '0000') {
                return [
                    'status' => $this->convertPayStateCode($array['payStateCode'] ?? ''),
                    'amount' => $array['totalAmount'] ?? '',
                    'payTime' => $array['payDatetime'] ?? ''
                ];
            }
            
            return null;
            
        } catch (Exception $exception) {
            Log::error('Owen查询订单失败: ' . $exception->getMessage());
            return null;
        }
    }

    public function notice($param)
    {
        try {
            // Owen代收回调处理
            Log::info('Owen代收notice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查支付状态
            $payCode = $param['payCode'] ?? '';
            if ($payCode !== '0000') {
                Log::info('Owen代收支付状态非成功: payCode=' . $payCode);
                return false;
            }
            
            // 验证金额（Owen回调金额是分，需要转换为元）
            $amountToCheck = $param['totalAmount'] ?? '';
            Log::info('Owen代收金额验证: totalAmount=' . $amountToCheck);
            
            // Owen回调金额是分，转换为元进行比较
            $amountInYuan = (float)$amountToCheck / 100;
            Log::info('Owen代收金额转换: 分=' . $amountToCheck . ', 元=' . $amountInYuan);
            
            $amountRes = Order::checkOrderAmount($param[$this->outTradeNoKey], $amountInYuan);
            if ($amountRes) {
                Order::noticePaySuccess($param[$this->outTradeNoKey]);
                Log::info('Owen代收处理成功: ' . $param[$this->outTradeNoKey]);
                return true;
            } else {
                Log::error('Owen代收金额验证失败');
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Owen代收通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    public function checkIp()
    {
        $ip = getRealIp();
        $ipWhiteList = $this->getIpWhiteList(); // 调用方法获取IP白名单
        if (in_array($ip, $ipWhiteList)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 生成二维码图片
     * @param string $qrData QRIS数据
     * @return string|null 返回base64编码的图片或null
     */
    private function generateQRCodeImage($qrData)
    {
        try {
            // 使用在线API生成二维码
            $apiUrl = 'https://api.qrserver.com/v1/create-qr-code/';
            $params = [
                'size' => '300x300',
                'data' => $qrData,
                'format' => 'png',
                'charset' => 'UTF-8',
                'ecc' => 'M' // 中等纠错级别
            ];
            
            $url = $apiUrl . '?' . http_build_query($params);
            
            $client = SupplierFactory::getGuzzleClient();
            $response = $client->request('GET', $url, [
                'timeout' => 10,
                'proxy' => $this->proxy
            ]);
            
            if ($response->getStatusCode() === 200) {
                $imageData = $response->getBody()->getContents();
                // 转换为base64
                $base64 = 'data:image/png;base64,' . base64_encode($imageData);
                Log::info('Owen二维码生成成功');
                return $base64;
            }
            
        } catch (Exception $e) {
            Log::error('Owen二维码生成失败: ' . $e->getMessage());
        }
        
        return null;
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback($params)
    {
        try {
            // 检查是否有签名参数
            if (!isset($params['sign'])) {
                \think\facade\Log::error('Owen代收回调缺少sign参数');
                return false;
            }
            
            $receivedSign = $params['sign'];
            unset($params['sign']); // 移除签名参数
            
            // 移除NoticeParams字段，Owen签名只使用解析后的参数
            unset($params['NoticeParams']);
            
            // 生成签名
            $calculatedSign = $this->makeSign($params);
            
            // 比较签名
            $isValid = strtoupper($receivedSign) === strtoupper($calculatedSign);
            
            if (!$isValid) {
                \think\facade\Log::error('Owen代收回调签名验证失败: 接收=' . $receivedSign . ', 计算=' . $calculatedSign);
            } else {
                \think\facade\Log::info('Owen代收回调签名验证成功');
            }
            
            return $isValid;
            
        } catch (\Exception $e) {
            \think\facade\Log::error('Owen代收回调签名验证异常: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 获取真实的交易IP地址
     */
    private function getRealTradeIP($clientIP = '')
    {
        // Owen支付不允许使用本地IP，需要使用真实的公网IP
        $invalidIPs = ['127.0.0.1', 'localhost', '::1', '0.0.0.0'];
        
        // 如果客户端IP有效且不是本地IP，则使用客户端IP
        if (!empty($clientIP) && !in_array($clientIP, $invalidIPs) && filter_var($clientIP, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $clientIP;
        }
        
        // 尝试获取真实公网IP
        $realIP = $this->getPublicIP();
        if ($realIP && !in_array($realIP, $invalidIPs)) {
            return $realIP;
        }
        
        // 如果无法获取真实IP，使用一个有效的公网IP（需要根据实际情况配置）
        // 注意：这个IP需要添加到Owen支付的白名单中
        return '8.8.8.8'; // 使用Google DNS作为默认IP
    }
    
    /**
     * 获取公网IP地址
     */
    private function getPublicIP()
    {
        try {
            // 尝试多个IP查询服务
            $ipServices = [
                'https://api.ipify.org',
                'https://ipv4.icanhazip.com',
                'https://checkip.amazonaws.com'
            ];
            
            foreach ($ipServices as $service) {
                $ip = @file_get_contents($service, false, stream_context_create([
                    'http' => [
                        'timeout' => 3,
                        'method' => 'GET'
                    ]
                ]));
                
                if ($ip && filter_var(trim($ip), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return trim($ip);
                }
            }
        } catch (Exception $e) {
            Log::warning('获取公网IP失败: ' . $e->getMessage());
        }
        
        return null;
    }

    /**
     * 转换支付状态码
     */
    private function convertPayStateCode($payStateCode)
    {
        $statusMap = [
            '00' => 'success',  // 支付成功
            '01' => 'failed',  // 支付失败
            '99' => 'pending', // 待支付
            '04' => 'unknown'  // 未知错误
        ];
        
        return $statusMap[$payStateCode] ?? 'unknown';
    }
}
