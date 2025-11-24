<?php

namespace app\supplier\Imples;

use app\supplier\factory\SupplierFactory;
use app\model\Order;
use app\supplier\face\OrderInterface;
use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

class StarpagoImpl implements OrderInterface
{
    // Starpago支付配置信息
    public $outTradeNoKey = 'merOrderNo';
    public $proxy         = [];
    public $baseUrl       = "https://id.api.starpago.com"; // Starpago API地址

    public $appId = "c73c9c847c16c5883b761893d1898d72"; // 应用号
    public $appSecret = "736795fbc24d10354b39a1f4bcd59c96"; // 应用密钥
    
    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    public function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 🔧 修复：写死IP白名单，不从数据库获取
            $this->ip_white_list = [
                '167.179.49.12',  // Starpago服务器IP
                '16.78.182.62'    // Starpago服务器IP
            ];
            Log::info('Starpago通道使用写死的IP白名单: ' . implode(', ', $this->ip_white_list));
        }
        
        return $this->ip_white_list;
    }

    /**
     * 检查IP是否在白名单中
     */
    public function checkIp()
    {
        // 🔧 修复：确保IP白名单获取的稳定性
        $ipWhiteList = $this->getIpWhiteList();
        
        // 详细调试日志
        Log::info('=== Starpago IP验证调试信息 ===');
        
        // 检查所有可能的IP头
        $headers = request()->header();
        Log::info('所有请求头: ' . json_encode($headers, JSON_UNESCAPED_UNICODE));
        
        // 检查各个IP字段
        $cfConnectingIp = $headers['cf-connecting-ip'] ?? '';
        $xForwardedFor = $headers['x-forwarded-for'] ?? '';
        $xRealIp = $headers['x-real-ip'] ?? '';
        $remoteAddr = request()->ip();
        $getRealIp = getRealIp();
        
        Log::info('CF-Connecting-IP: ' . $cfConnectingIp);
        Log::info('X-Forwarded-For: ' . $xForwardedFor);
        Log::info('X-Real-IP: ' . $xRealIp);
        Log::info('Remote-Addr: ' . $remoteAddr);
        Log::info('getRealIp(): ' . $getRealIp);
        
        // 🔧 修复：确保IP白名单正确显示
        if (empty($ipWhiteList)) {
            Log::warning('IP白名单为空，重新获取');
            // 强制重新获取IP白名单
            $this->ip_white_list = []; // 清空缓存
            $ipWhiteList = $this->getIpWhiteList();
        }
        
        Log::info('IP白名单: ' . implode(', ', $ipWhiteList));
        
        // 检查所有可能的IP是否在白名单中
        $allIps = array_filter([
            $cfConnectingIp,
            $xForwardedFor,
            $xRealIp,
            $remoteAddr,
            $getRealIp
        ]);
        
        Log::info('所有检测到的IP: ' . implode(', ', $allIps));
        
        foreach ($allIps as $ip) {
            // 处理多个IP的情况（逗号分隔）
            $ips = explode(',', $ip);
            foreach ($ips as $singleIp) {
                $singleIp = trim($singleIp);
                if (in_array($singleIp, $ipWhiteList)) {
                    Log::info('Starpago回调IP验证通过: ' . $singleIp);
                    return true;
                }
            }
        }
        
        Log::warning('Starpago回调IP验证失败，所有IP都不在白名单中');
        Log::warning('检测到的IP: ' . implode(', ', $allIps));
        Log::warning('白名单: ' . implode(', ', $ipWhiteList));
        
        return false;
    }

    public function __construct()
    {
        $dev = \think\facade\Env::get('app.LOCAL_DEV', 0);
        if ($dev) {
            $this->proxy = getProxy();
        }
    }

    /**
     * 生成Starpago签名
     * @param array $params 请求参数
     * @param string $appSecret 应用密钥
     * @return string 签名
     */
    public function generateSign($params, $appSecret)
    {
        // 移除sign字段
        unset($params['sign']);
        
        // 过滤空值参数
        $filteredParams = array_filter($params, function($value) {
            return $value !== '' && $value !== null;
        });
        
        // 处理extra字段
        if (isset($filteredParams['extra']) && is_array($filteredParams['extra'])) {
            ksort($filteredParams['extra']);
            $extraStr = '';
            foreach ($filteredParams['extra'] as $key => $value) {
                $extraStr .= $key . '=' . $value . '&';
            }
            $filteredParams['extra'] = rtrim($extraStr, '&');
        }
        
        // 处理对象参数
        foreach ($filteredParams as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $filteredParams[$key] = json_encode($value);
            }
        }
        
        // 按key排序
        ksort($filteredParams);
        
        // 拼接参数字符串
        $signStr = '';
        foreach ($filteredParams as $key => $value) {
            $signStr .= $key . '=' . $value . '&';
        }
        
        // 添加密钥
        $signStr .= 'key=' . $appSecret;
        
        // 生成SHA256签名
        return hash('sha256', $signStr);
    }

    /**
     * 验证Starpago签名
     * @param array $params 回调参数
     * @param string $appSecret 应用密钥
     * @return bool 验证结果
     */
    public function verifySign($params, $appSecret)
    {
        if (!isset($params['sign'])) {
            return false;
        }
        
        $receivedSign = $params['sign'];
        $calculatedSign = $this->generateSign($params, $appSecret);
        
        return $receivedSign === $calculatedSign;
    }

    /**
     * 查询订单状态
     * @param string $merOrderNo 商户订单号
     * @return array 查询结果
     */
    public function queryOrder($merOrderNo)
    {
        $url = $this->baseUrl . '/api/v2/payment/order/query';
        
        // 构建查询参数
        $params = [
            'appId' => $this->appId,
            'merOrderNo' => $merOrderNo
        ];
        
        // 生成签名
        $sign = $this->generateSign($params, $this->appSecret);
        $params['sign'] = $sign;
        
        // 构建请求URL
        $queryString = http_build_query($params);
        $requestUrl = $url . '?' . $queryString;
        
        try {
            $client = new Client([
                'timeout' => 30,
                'verify' => false,
                'proxy' => $this->proxy
            ]);
            
            $response = $client->get($requestUrl);
            $result = json_decode($response->getBody()->getContents(), true);
            
            Log::info('Starpago订单查询结果: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
            
            return $result;
        } catch (Exception $e) {
            Log::error('Starpago订单查询异常: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 查询代付订单状态
     * @param string $merOrderNo 商户订单号
     * @return array 查询结果
     */
    public function queryPayoutOrder($merOrderNo)
    {
        $url = $this->baseUrl . '/api/v2/payout/order/query';
        
        // 构建查询参数
        $params = [
            'appId' => $this->appId,
            'merOrderNo' => $merOrderNo
        ];
        
        // 生成签名
        $sign = $this->generateSign($params, $this->appSecret);
        $params['sign'] = $sign;
        
        // 构建请求URL
        $queryString = http_build_query($params);
        $requestUrl = $url . '?' . $queryString;
        
        try {
            $client = new Client([
                'timeout' => 30,
                'verify' => false,
                'proxy' => $this->proxy
            ]);
            
            $response = $client->get($requestUrl);
            $result = json_decode($response->getBody()->getContents(), true);
            
            Log::info('Starpago代付订单查询结果: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
            
            return $result;
        } catch (Exception $e) {
            Log::error('Starpago代付订单查询异常: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 查询余额
     * @return array 查询结果
     */
    public function queryBalance()
    {
        $url = $this->baseUrl . '/api/v2/merchant/balance';
        
        // 构建查询参数
        $params = [
            'appId' => $this->appId
        ];
        
        // 生成签名
        $sign = $this->generateSign($params, $this->appSecret);
        $params['sign'] = $sign;
        
        // 详细日志记录
        Log::info('Starpago余额查询请求参数: ' . json_encode($params, JSON_UNESCAPED_UNICODE));
        Log::info('Starpago余额查询请求URL: ' . $url);
        Log::info('Starpago余额查询appId: ' . $this->appId);
        Log::info('Starpago余额查询appSecret: ' . substr($this->appSecret, 0, 8) . '...');
        
        // 构建请求URL
        $queryString = http_build_query($params);
        $requestUrl = $url . '?' . $queryString;
        
        Log::info('Starpago余额查询完整请求URL: ' . $requestUrl);
        
        try {
            $client = new Client([
                'timeout' => 30,
                'verify' => false,
                'proxy' => $this->proxy
            ]);
            
            $response = $client->get($requestUrl);
            $responseBody = $response->getBody()->getContents();
            $result = json_decode($responseBody, true);
            
            Log::info('Starpago余额查询响应状态码: ' . $response->getStatusCode());
            Log::info('Starpago余额查询响应内容: ' . $responseBody);
            Log::info('Starpago余额查询解析结果: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
            
            return $result;
        } catch (Exception $e) {
            Log::error('Starpago余额查询异常: ' . $e->getMessage());
            Log::error('Starpago余额查询异常详情: ' . $e->getTraceAsString());
            throw $e;
        }
    }

    /**
     * 处理代收回调通知
     * @param array $params 回调参数
     * @return array 处理结果
     */
    public function handlePayinCallback($params)
    {
        // 验证签名
        if (!$this->verifySign($params, $this->appSecret)) {
            Log::error('Starpago代收回调签名验证失败: ' . json_encode($params, JSON_UNESCAPED_UNICODE));
            return ['success' => false, 'message' => 'Invalid signature'];
        }
        
        $orderStatus = $params['orderStatus'];
        $merOrderNo = $params['merOrderNo'];
        $orderNo = $params['orderNo'];
        $amount = $params['amount'];
        $realAmount = $params['realAmount'] ?? $amount; // 孟加拉字段
        $currency = $params['currency'];
        $message = $params['message'] ?? '';
        
        Log::info("Starpago代收回调处理: {$merOrderNo}, 状态: {$orderStatus}, 金额: {$amount} {$currency}");
        
        // 根据订单状态处理业务逻辑
        switch ($orderStatus) {
            case 2:
            case 3:
                // 支付成功
                return [
                    'success' => true,
                    'status' => 'success',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'realAmount' => $realAmount,
                    'currency' => $currency,
                    'message' => '支付成功'
                ];
                
            case -1:
            case -2:
            case -3:
                // 支付失败
                return [
                    'success' => true,
                    'status' => 'failed',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'message' => $message ?: '支付失败'
                ];
                
            case 0:
            case 1:
            case -4:
                // 支付中
                return [
                    'success' => true,
                    'status' => 'processing',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'message' => '支付中'
                ];
                
            default:
                Log::warning("Starpago代收回调未知状态: {$orderStatus}, 订单号: {$orderNo}");
                return [
                    'success' => true,
                    'status' => 'unknown',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'message' => '未知状态'
                ];
        }
    }

    /**
     * 处理代付回调通知
     * @param array $params 回调参数
     * @return array 处理结果
     */
    public function handlePayoutCallback($params)
    {
        // 验证签名
        if (!$this->verifySign($params, $this->appSecret)) {
            Log::error('Starpago代付回调签名验证失败: ' . json_encode($params, JSON_UNESCAPED_UNICODE));
            return ['success' => false, 'message' => 'Invalid signature'];
        }
        
        $orderStatus = $params['orderStatus'];
        $merOrderNo = $params['merOrderNo'];
        $orderNo = $params['orderNo'];
        $amount = $params['amount'];
        $currency = $params['currency'];
        $receiptUrl = $params['receiptUrl'] ?? '';
        $message = $params['message'] ?? '';
        
        Log::info("Starpago代付回调处理: {$merOrderNo}, 状态: {$orderStatus}, 金额: {$amount} {$currency}");
        
        // 根据订单状态处理业务逻辑
        switch ($orderStatus) {
            case 2:
            case 3:
                // 代付成功
                return [
                    'success' => true,
                    'status' => 'success',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'receiptUrl' => $receiptUrl,
                    'message' => '代付成功'
                ];
                
            case -1:
            case -2:
            case -3:
                // 代付失败
                return [
                    'success' => true,
                    'status' => 'failed',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'message' => $message ?: '代付失败'
                ];
                
            case 0:
            case 1:
            case -4:
                // 代付中
                return [
                    'success' => true,
                    'status' => 'processing',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'message' => '代付中'
                ];
                
            default:
                Log::warning("Starpago代付回调未知状态: {$orderStatus}, 订单号: {$orderNo}");
                return [
                    'success' => true,
                    'status' => 'unknown',
                    'merOrderNo' => $merOrderNo,
                    'orderNo' => $orderNo,
                    'amount' => $amount,
                    'currency' => $currency,
                    'message' => '未知状态'
                ];
        }
    }

    /**
     * 实现OrderInterface接口 - 创建订单
     * @param array $param 订单参数
     * @param array $passageWayDevConfig 通道配置
     * @return array 创建结果
     */
    public function create($param, $passageWayDevConfig)
    {
        try {
            Log::info('Starpago代收订单创建开始: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 构建请求参数
            $requestData = [
                'appId' => $this->appId,
                'merOrderNo' => $param['out_trade_no'],
                'notifyUrl' => $this->getNotifyUrl(),
                'currency' => 'IDR',
                'amount' => number_format($param['total_fee'], 2, '.', ''),
                'payMethod' => $this->getPayMethod($passageWayDevConfig),
                'extra' => $this->buildExtraParams($param, $passageWayDevConfig),
                'attach' => $param['attach'] ?? '',
                'returnUrl' => $param['return_url'] ?? ''
            ];
            
            // 生成签名
            $sign = $this->generateSign($requestData, $this->appSecret);
            $requestData['sign'] = $sign;
            
            // 记录请求数据
            Order::updateResq($param['id'], [
                'supplier_add_url' => $this->baseUrl . '/api/v2/payment/order/create',
                'supplier_resq' => json_encode($requestData, JSON_UNESCAPED_UNICODE),
                'supplier_key' => 'Starpago-AppSecret'
            ]);
            
            // 发送请求到上游
            $response = $this->sendRequest('/api/v2/payment/order/create', $requestData);
            
            // 记录响应数据
            Order::updateResp($param['id'], $response);
            
            // 解析响应
            $result = json_decode($response, true);
            
            if (empty($result) || $result['code'] !== 0) {
                Log::error('Starpago代收订单创建失败: ' . $response);
                Order::toToFail($param['out_trade_no']);
                return [
                    'success' => false,
                    'message' => $result['msg'] ?? 'Starpago代收订单创建失败'
                ];
            }
            
            // 处理成功响应
            $data = $result['data'];
            $params = $data['params'] ?? [];
            
            Log::info('Starpago上游返回的params: ' . json_encode($params, JSON_UNESCAPED_UNICODE));
            
            $payParams = [
                'pay_method' => $this->getPayMethodFromResponse($params),
                'qrcode' => $this->getQrCodeFromResponse($params),
                'pay_url' => $this->getPayUrlFromResponse($params),
                'order_no' => $data['orderNo'] ?? '',
                'order_status' => $data['orderStatus'] ?? 0,
                'payment_link' => $params['paymentLink'] ?? '',
                'content' => $params['content'] ?? ''
            ];
            
            Log::info('Starpago代收订单创建成功: ' . json_encode($payParams, JSON_UNESCAPED_UNICODE));
            
            return [
                'success' => true,
                'data' => $payParams,
                'message' => 'Starpago代收订单创建成功'
            ];
            
        } catch (Exception $e) {
            Log::error('Starpago代收订单创建异常: ' . $e->getMessage());
            Order::toToFail($param['out_trade_no']);
            return [
                'success' => false,
                'message' => 'Starpago代收订单创建异常: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * 获取支付方式
     */
    private function getPayMethod($passageWayDevConfig)
    {
        // 根据通道配置获取支付方式
        $payMethod = $passageWayDevConfig['payMethod'] ?? 'ID_QRIS';
        
        // 验证支付方式
        $validPayMethods = ['ID_VA', 'ID_QRIS', 'ID_DANA', 'ID_OVO', 'ID_GOPAY', 'ID_LINKAJA', 'ID_SHOPEEPAY'];
        if (!in_array($payMethod, $validPayMethods)) {
            Log::warning('Starpago支付方式无效: ' . $payMethod . ', 使用默认方式 ID_QRIS');
            $payMethod = 'ID_QRIS';
        }
        
        Log::info('Starpago使用支付方式: ' . $payMethod);
        return $payMethod;
    }
    
    /**
     * 构建扩展参数
     */
    private function buildExtraParams($param, $passageWayDevConfig)
    {
        $extra = [];
        
        // 根据支付方式添加必要参数
        $payMethod = $this->getPayMethod($passageWayDevConfig);
        
        // mobile字段为必填（所有支付方式都需要）
        $extra['mobile'] = $param['user_phone'] ?? $param['mobile'] ?? '081234567890';
        
        // email字段为必填（根据API错误信息）
        $extra['email'] = $param['user_email'] ?? $param['email'] ?? 'test@example.com';
        
        // accountName字段为必填（根据API错误信息）
        $extra['accountName'] = $param['user_info_name'] ?? $param['accountName'] ?? 'Test User';
        
        // bankCode字段为必填（所有支付方式都需要）
        $extra['bankCode'] = $passageWayDevConfig['bankCode'] ?? 'QRIS';
        
        if ($payMethod === 'ID_VA') {
            // 虚拟账户支付 - 需要accountNo
            $extra['accountNo'] = $param['user_info_no'] ?? $param['accountNo'] ?? '1234567890';
        }
        
        Log::info('Starpago构建的extra参数: ' . json_encode($extra, JSON_UNESCAPED_UNICODE));
        
        return $extra;
    }
    
    /**
     * 获取回调地址
     */
    private function getNotifyUrl()
    {
        return \app\supplier\common\SupplierHelper::getBackUrl('daishou') . '/supplier/Starpagopay/notifyUrl';
    }
    
    /**
     * 从响应中获取支付方式
     */
    private function getPayMethodFromResponse($params)
    {
        // 根据content字段判断支付方式
        if (!empty($params['content'])) {
            // 如果content字段包含QRIS二维码内容，判断为二维码支付
            if (strpos($params['content'], 'ID.CO.QRIS.WWW') !== false) {
                return 'qrcode';
            }
        }
        
        // 如果有paymentLink，判断为跳转支付
        if (!empty($params['paymentLink'])) {
            return 'formJump';
        }
        
        // 默认返回跳转支付
        return 'formJump';
    }
    
    /**
     * 从响应中获取二维码
     */
    private function getQrCodeFromResponse($params)
    {
        // 如果content字段包含QRIS二维码内容，返回content
        if (!empty($params['content']) && strpos($params['content'], 'ID.CO.QRIS.WWW') !== false) {
            return $params['content'];
        }
        return '';
    }
    
    /**
     * 从响应中获取支付链接
     */
    private function getPayUrlFromResponse($params)
    {
        // 优先返回paymentLink，然后是url
        return $params['paymentLink'] ?? $params['url'] ?? '';
    }
    
    /**
     * 发送HTTP请求
     */
    private function sendRequest($endpoint, $data)
    {
        $url = $this->baseUrl . $endpoint;
        
        $client = new Client([
            'timeout' => 30,
            'verify' => false,
            'proxy' => $this->proxy
        ]);
        
        $response = $client->post($url, [
            'json' => $data,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ]
        ]);
        
        return $response->getBody()->getContents();
    }

    /**
     * 实现OrderInterface接口 - 查询订单
     * @param array $param 查询参数
     * @param array $passageWayDevConfig 通道配置
     * @return array 查询结果
     */
    public function query($param, $passageWayDevConfig)
    {
        $merOrderNo = $param['out_trade_no'] ?? '';
        if (empty($merOrderNo)) {
            return [
                'success' => false,
                'message' => '订单号不能为空'
            ];
        }
        
        try {
            $result = $this->queryOrder($merOrderNo);
            return $result;
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 实现OrderInterface接口 - 处理通知
     * @param array $param 通知参数
     * @return array 处理结果
     */
    public function notice($param)
    {
        try {
            Log::info('Starpago代收notice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 处理回调数据
            $result = $this->handlePayinCallback($param);
            
            if (!$result['success']) {
                Log::error('Starpago代收回调处理失败: ' . $result['message']);
                return false;
            }
            
            $merOrderNo = $result['merOrderNo'];
            $status = $result['status'];
            
            Log::info('Starpago代收回调处理结果: orderNo=' . $merOrderNo . ', status=' . $status);
            
            // 根据状态处理业务逻辑
            if ($status === 'success') {
                // 支付成功 - 通知下游商户
                Log::info('Starpago代收支付成功，通知下游商户: ' . $merOrderNo);
                Order::noticePaySuccess($merOrderNo);
                Log::info('Starpago代收处理成功: ' . $merOrderNo);
                return true;
            } elseif ($status === 'failed') {
                // 支付失败 - 通知下游商户
                Log::info('Starpago代收支付失败，通知下游商户: ' . $merOrderNo);
                Order::toToFail($merOrderNo);
                return false;
            } else {
                // 其他状态（如processing）返回数据但不处理业务逻辑
                Log::info('Starpago代收状态为: ' . $status . ', 不处理业务逻辑');
                return [
                    'out_trade_no' => $merOrderNo,
                    'supplier_number' => $result['orderNo'] ?? '',
                    'total_fee' => $result['amount'] ?? 0,
                    'status' => $status,
                    'currency' => $result['currency'] ?? 'IDR'
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Starpago代收通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }
}
