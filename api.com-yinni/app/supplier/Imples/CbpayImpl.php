<?php

namespace app\supplier\Imples;

use app\supplier\common\SupplierHelper;
use app\model\Order;
use app\supplier\face\OrderInterface;
// use app\supplier\common\CbpayRSAUtil; // 临时注释，直接在当前类中实现
use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

class CbpayImpl implements OrderInterface
{
    // CBPay支付配置信息
    public $outTradeNoKey = 'mchOrderNo';
    public $proxy         = [];
    public $baseUrl       = "https://idr.cbpay888.com/"; // 生产环境地址

    public $mchId = "20007"; // 商户号
    public $privateKey = "-----BEGIN PRIVATE KEY-----
MIIEvwIBADANBgkqhkiG9w0BAQEFAASCBKkwggSlAgEAAoIBAQDrXZcJInKnGzIm
tiewDv0SpEsWOz2dS7fpLxpM+Pysh/KzSYJkg+YClgECqex/F2LuR4z+6gvIJEer
7uSX/ed51+aVe95QuROnk1Bqr4apVnvDpcoM8v+OKnerLcghlbOK3NXMNjw8XpUu
Y/0qwLuwaZ4J+s0RW/qX/Ow02Nwfo23wra9kBw3n5ri3P+sskdNSwXgFpPPYwb33
V9kvCy0Y/MaL2KYVsAVSoi7fsY9unrL58Cc4djbDM/9LK07HEUnF2frRFUDwyIRq
JdlJiYD1A5xkyo+KTYkudB+DIj8SW5ar8eTOeP2dkBk687keQ6CX6Fxqfutzd7o9
L2+cHRJRAgMBAAECggEABMy8Zv5OfeCIH49ERyLgx7HFT3qwVeoTR1Mbj2K+OzSS
RymrtLSrzY/n1+k1fRhshGkTK7K5NZOXqSlKnNF2aDcLkRm09zAqscFCAQFLeZNy
5o1waHP8kMvQ87hlOfnwtByu6OPuqxPqHpzMGamopjHwMW+djBdO6I0FjN9thUEH
dDZANU+xYf641hZxJxlaH/b3rMcJoxjh/zU4rVeZM4f9+FJqPUZxU9NiXpjJgvZb
OubFQWdaPuXdvZYySACCAcnlD7YTIU+70fRvPvtrSpOzQJrS1N+EljiZktM7jicF
mClVjtNsVIn33UwzlBw+m8Akk1nKv+DDxPtAgtDGgQKBgQD9CICJpf9nyT7mqAqj
2h9uImvsIH7YNGvhqcfOnRjt5+11NrPuysRyf3FKW0rTaCuHD3BN29CZFYb9Zwz6
kipXmwDWz/SJh4welymO/d6Z7RoJSJ74pGi3Kap3sejKJdcqmgOzQVGd3jGRjEih
Xdxg/J5Viqxm7dei5c2KneWH0QKBgQDuIA6kigoeKRMo4Q00/Ut6552yinhRg1BA
cPkjr8drZwX8y7a4QP4gRY53ZO/9ZSLGurAnKTAHV05dNWw49fmfye+LaX3OqX2Q
D3Ek2heDgq4s8cy2qUw2TuWjDxRoOE28XIUpynwXl9I+WShNFwFEX05zJegKJWTH
X+8hdyQCgQKBgQChPGazz7w1RU64qgHFsTtv8a01lOtfF+BattZkeUSmbLCqjUYQ
9tJBZ6YoTI4csndyI8tbQaPluIsBNEZX8QXcNyBMwczASkhmQcqwnGLZUPXTTpxG
MnWrqXg/t3VwQraeJfAPrKK2ZxzM80hg0y+X+cFnHuuG1y4eVjMojj7x0QKBgQDZ
QxB5GaVfnVRo4OVe6pg6nCbq5qIepTPMiAcYg2Hs4YO6AdhFxq7WnP/+eW7qAKO5
NE5SfKbgm8zZCEwksHDAVMulpGtv6n6wuRYfbIk1qT7nrPp90nvBtTyaCMEy0eRD
LxskZSXRlOjzj/9QTuQOEPMP5o8O6s1Hh4U0QHLvgQKBgQDGhpqb5N+hd2htg55t
+T2qbAhVieTs3HaUIwUDBbzncu42hEoPX2G13HB/Y0lP8/iEyRiJUO+UPltF5DZx
qhm0WdEh6OTxaUaEAuYFOHX6EadUHHHNpf71YhNgoLjk9gBfhUE/WRdIe8VROulI
/OSujAqDEHdV0bE0t5usKgMwiQ==
-----END PRIVATE KEY-----"; // 商户私钥
    public $publicKey = "-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA4Fx8gHeushG/UDlPOLXs
Vc/OHWd/izFPTk3D81cq+Eo7WICz2tgrZ4A8BpG7Kc/CWKSiVdUN/8AjQNq7SAEQ
C9anhPtPo86hSxcSUNT8vDHItveIJSGdeJNjglfwIhvRS/eFETICXJDukc/nIUd6
Lvi1QWdTO5jum6bX9frlafsx5G2/Ym8RPctETjEi7p+8dXONrkQJF9tNt1xVeDBh
6vXICIRsUY6LOztltCwRGy2BD7toQYYIOey+9W+y7x1IbE4mk8/NaiNO8FQtAgFC
+KmPwrXiw1f/FgTbzCBNXVHA5CFHg6RP7k0VslsdcX5uJ0/jbk847347dgi5Larx
nQIDAQAB
-----END PUBLIC KEY-----"; // 平台公钥



    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    private function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 从数据库获取CBPay通道的回调IP白名单，使用5分钟缓存平衡性能和实时性
            $this->ip_white_list = \app\model\PassagewayDev::getPassagewayBackIp('cbpay', false);
            
            // 如果数据库中没有配置，记录警告日志
            if (empty($this->ip_white_list)) {
                Log::warning('CBPay通道IP白名单未在数据库中配置');
            } else {
                Log::info('CBPay通道从数据库获取IP白名单: ' . implode(', ', $this->ip_white_list));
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
        
        // 正式密钥已在类属性中配置，无需重复初始化
    }

    public function create($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];

        $appApiDomain = SupplierHelper::getBackUrl('daishou');
        $url = $this->baseUrl . 'in/submit';
        
        // 获取支付类型
        $accountType = $passageWayDevConfig['accountType'] ?? 'QRIS';
        
        // 验证支付类型是否有效
        $validAccountTypes = ['QRIS', 'OVO', 'DANA', 'LINKAJA', 'SHOPEEPAY', 'GOPAY', 'EBANK'];
        if (!in_array($accountType, $validAccountTypes)) {
            Log::warning('CBPay代收支付类型无效: ' . $accountType . ', 使用默认类型 QRIS');
            $accountType = 'QRIS';
        }
        
        Log::info('CBPay代收支付类型配置: passageWayDevConfig=' . json_encode($passageWayDevConfig) . ', accountType=' . $accountType);
        
        // 构建请求参数
        $requestData = [
            "mchId" => (int)$this->mchId,  // 确保是数字类型
            "mchOrderNo" => $orderData['out_trade_no'],
            "amount" => number_format($orderData['total_fee'], 2, '.', ''),
            "notifyUrl" => $appApiDomain . "/supplier/Cbpay/notifyUrl",
            "extend" => $orderData['subject'] ?? '商品支付',
            "accountType" => $accountType
        ];

        // 只有当callbackUrl是有效的公网地址时才添加
        if (!empty($orderData['return_url']) && $this->isValidPublicUrl($orderData['return_url'])) {
            $requestData["callbackUrl"] = $orderData['return_url'];
        }

        // 根据支付类型添加特殊参数
        if ($accountType === 'OVO' && !empty($orderData['user_phone'])) {
            $requestData['phone'] = $this->formatPhoneNumber($orderData['user_phone']);
        }
        
        if ($accountType === 'EBANK' && !empty($passageWayDevConfig['bankCode'])) {
            $requestData['bankCode'] = $passageWayDevConfig['bankCode'];
        }

        // 生成签名
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE);
        $signature = $this->rsaSign($requestBody, $this->privateKey);
        
        // 添加签名到请求头
        $header['Signature'] = $signature;

        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => $requestBody,
            'supplier_key'     => 'CBPay-RSA-PrivateKey' // 只存储标识，不存储完整私钥
        ]);

        $client = SupplierHelper::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                \think\facade\Log::write("CBPay代收下单第" . ($i + 1) . "次尝试，URL: " . $url, 'info');
                \think\facade\Log::write("CBPay代收下单请求数据: " . $requestBody, 'info');
                
                $res = $client->request('POST', $url, [
                    'body'            => $requestBody,
                    'headers'         => $header,
                    'proxy'           => $this->proxy,
                    'connect_timeout' => 10,
                    'timeout'         => 15
                ]);
                
                \think\facade\Log::write("CBPay代收下单成功，响应状态: " . $res->getStatusCode(), 'info');
                break;
            } catch (Exception $e) {
                \think\facade\Log::warning("CBPay代收下单第" . ($i + 1) . "次尝试失败: " . $e->getMessage());
                if ($i === $maxRetries - 1) {
                    throw $e;
                }
                sleep(2);
            }
        }
        
        try {
            $resString = $res->getBody()->getContents();
            Log::write(get_class() . $resString);
            Order::updateResp($orderData['id'], $resString);
            
            $array = json_decode($resString, true);
            if (empty($array)) {
                // 🔧 修复：空响应时通知下游商户
                Order::toToFail($orderData['out_trade_no']);
                Order::markSupplierRespError($orderData['id'], $resString);
            } else {
                if ($array['code'] != 0) {
                    // 🔧 修复：代收失败时通知下游商户
                    Order::toToFail($orderData['out_trade_no']);
                    Order::markSupplierRespError($orderData['id'], $resString);
                }
                if ($array['code'] == 0) {
                    // 保存上游订单号
                    if (!empty($array['data']['orderNo'])) {
                        Order::saveDataToRedis($orderData['id'], ['supplier_number' => $array['data']['orderNo']]);
                    }
                    
                    $resData = [];
                    if (!empty($array['data']['url'])) {
                        $resData['pay_url'] = $array['data']['url'];
                    }
                    return $resData;
                } else {
                    // 即使创建失败，也要尝试保存上游订单号（如果存在）
                    if (!empty($array['data']['orderNo'])) {
                        Order::saveDataToRedis($orderData['id'], ['supplier_number' => $array['data']['orderNo']]);
                    }
                }
            }

        } catch (Exception $exception) {
            $resString = $exception->getMessage() . $exception->getLine() . $exception->getFile();
            Order::markSupplierRespError($orderData['id'], $resString);
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];

        $url = $this->baseUrl . 'in/query';
        
        $queryData = [
            "mchId" => (int)$this->mchId,
            "mchOrderNo" => $param['out_trade_no']
        ];

        // 生成签名
        $requestBody = json_encode($queryData, JSON_UNESCAPED_UNICODE);
        $signature = $this->rsaSign($requestBody, $this->privateKey);
        
        // 添加签名到请求头
        $header['Signature'] = $signature;

        try {
            $client = SupplierHelper::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->proxy,
                'connect_timeout' => SupplierHelper::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierHelper::TIMEOUT_SECOND
            ]);
            
            $resString = $res->getBody()->getContents();
            $array = json_decode($resString, true);
            
            if ($array && $array['code'] == 0) {
                return [
                    'status' => $this->convertStatus($array['data']['status'] ?? ''),
                    'amount' => $array['data']['amount'] ?? '',
                    'payTime' => $array['data']['performedAt'] ?? ''
                ];
            }
            
            return null;
            
        } catch (Exception $exception) {
            Log::error('CBPay查询订单失败: ' . $exception->getMessage());
            return null;
        }
    }

    public function notice($param)
    {
        try {
            // CBPay代收回调处理
            Log::info('CBPay代收notice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查支付状态
            $status = $param['status'] ?? '';
            if ($status !== 'PAID') {
                Log::info('CBPay代收支付状态非成功: status=' . $status);
                return false;
            }
            
            // 验证金额
            $amountToCheck = $param['amount'] ?? '';
            Log::info('CBPay代收金额验证: amount=' . $amountToCheck);
            
            $amountRes = Order::checkOrderAmount($param[$this->outTradeNoKey], (float)$amountToCheck);
            if ($amountRes) {
                Order::noticePaySuccess($param[$this->outTradeNoKey]);
                Log::info('CBPay代收处理成功: ' . $param[$this->outTradeNoKey]);
                return true;
            } else {
                Log::error('CBPay代收金额验证失败');
                return false;
            }
        } catch (\Exception $e) {
            Log::error('CBPay代收通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    public function checkIp()
    {
        $ip = getRealIp();
        $ipWhiteList = $this->getIpWhiteList();
        if (in_array($ip, $ipWhiteList)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback($body, $headers)
    {
        try {
            // 检查是否有签名参数 - 支持多种获取方式
            $signature = $headers['signature'] ?? $headers['Signature'] ?? $_SERVER['HTTP_SIGNATURE'] ?? '';
            if (empty($signature)) {
                \think\facade\Log::error('CBPay代收回调缺少Signature参数，可用头信息: ' . json_encode($headers, JSON_UNESCAPED_UNICODE));
                return false;
            }
            
            // 验证签名
            $isValid = $this->rsaVerify($body, $signature, $this->publicKey);
            
            if (!$isValid) {
                \think\facade\Log::error('CBPay代收回调签名验证失败');
            } else {
                \think\facade\Log::info('CBPay代收回调签名验证成功');
            }
            
            return $isValid;
            
        } catch (\Exception $e) {
            \think\facade\Log::error('CBPay代收回调签名验证异常: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 格式化手机号码
     */
    private function formatPhoneNumber($phone)
    {
        // 确保手机号码格式正确，印尼手机号码格式：^08\d{9,11}$
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // 如果已经是08开头，直接返回
        if (preg_match('/^08\d{9,11}$/', $phone)) {
            return $phone;
        }
        
        // 如果以62开头，转换为08格式
        if (str_starts_with($phone, '62')) {
            return '0' . substr($phone, 2);
        }
        
        // 如果以+62开头，转换为08格式
        if (str_starts_with($phone, '+62')) {
            return '0' . substr($phone, 3);
        }
        
        // 默认返回原号码
        return $phone;
    }

    /**
     * 转换支付状态码
     */
    private function convertStatus($status)
    {
        $statusMap = [
            'CREATED' => 'pending',  // 已创建
            'PAYING' => 'pending',   // 待支付
            'PAID' => 'success',     // 已支付
            'FAILED' => 'failed'     // 失败
        ];
        
        return $statusMap[$status] ?? 'unknown';
    }

    /**
     * 检查URL是否为有效的公网地址
     */
    private function isValidPublicUrl($url)
    {
        // 检查URL格式
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parsedUrl = parse_url($url);
        
        // 检查主机名
        $host = $parsedUrl['host'] ?? '';
        
        // 排除本地地址
        $localHosts = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];
        if (in_array($host, $localHosts)) {
            return false;
        }
        
        // 排除内网地址
        if (preg_match('/^(10\.|172\.(1[6-9]|2[0-9]|3[01])\.|192\.168\.)/', $host)) {
            return false;
        }
        
        // 必须是HTTPS或HTTP协议
        $scheme = $parsedUrl['scheme'] ?? '';
        if (!in_array($scheme, ['http', 'https'])) {
            return false;
        }
        
        return true;
    }

    /**
     * RSA签名（临时方法，替代CbpayRSAUtil）
     * @param string $message 待签名内容
     * @param string $privateKey 私钥(PEM格式)
     * @return string 签名结果(base64编码)
     */
    private function rsaSign($message, $privateKey)
    {
        try {
            $privateKeyResource = openssl_pkey_get_private($privateKey);
            if (!$privateKeyResource) {
                throw new \Exception('Failed to get private key');
            }

            $signature = '';
            $result = openssl_sign($message, $signature, $privateKeyResource, OPENSSL_ALGO_SHA256);
            openssl_free_key($privateKeyResource);

            if (!$result) {
                throw new \Exception('Failed to sign message');
            }

            return base64_encode($signature);
        } catch (\Exception $e) {
            Log::error('CBPay RSA签名失败: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * RSA验签（临时方法，替代CbpayRSAUtil）
     * @param string $message 原始内容
     * @param string $signature 签名(base64编码)
     * @param string $publicKey 公钥(PEM格式)
     * @return bool 验签结果
     */
    private function rsaVerify($message, $signature, $publicKey)
    {
        try {
            \think\facade\Log::info('CBPay RSA验签开始: message长度=' . strlen($message) . ', signature长度=' . strlen($signature));
            
            $publicKeyResource = openssl_pkey_get_public($publicKey);
            if (!$publicKeyResource) {
                $error = openssl_error_string();
                \think\facade\Log::error('CBPay RSA验签失败 - 无法获取公钥: ' . $error);
                throw new \Exception('Failed to get public key: ' . $error);
            }

            $decodedSignature = base64_decode($signature);
            if ($decodedSignature === false) {
                \think\facade\Log::error('CBPay RSA验签失败 - 无法解码签名');
                throw new \Exception('Failed to decode signature');
            }

            $result = openssl_verify($message, $decodedSignature, $publicKeyResource, OPENSSL_ALGO_SHA256);
            openssl_free_key($publicKeyResource);

            \think\facade\Log::info('CBPay RSA验签结果: ' . $result . ' (1=成功, 0=失败, -1=错误)');
            
            if ($result === -1) {
                $error = openssl_error_string();
                \think\facade\Log::error('CBPay RSA验签错误: ' . $error);
            }

            return $result === 1;
        } catch (\Exception $e) {
            Log::error('CBPay RSA验签失败: ' . $e->getMessage());
            return false;
        }
    }
}
