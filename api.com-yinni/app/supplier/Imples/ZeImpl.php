<?php

namespace app\supplier\Imples;

use app\supplier\factory\SupplierFactory;
use app\model\Order;
use app\supplier\face\OrderInterface;
use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

class ZeImpl implements OrderInterface
{
    // ZEPAY支付配置信息
    public $outTradeNoKey = 'mchOrderNo';
    public $proxy         = [];
    public $baseUrl       = "https://br.pay.zepayapp.com"; // 沙盒环境网关
    public $prodBaseUrl   = "https://br.pay.zepayapp.com"; // 正式环境网关

    public $mchNo = "M1761373930"; // 商户号，从配置获取
    public $appId = "68fc6eeae4b0aa31400d7aa6"; // 
    public $apiKey = "o4kuqo7rzy84989h4rhmoc3fdv0fl17rt4ijb4kw7os7lp2uqbvalnsjoixyw5odae7odmwso3p61kaib8rmsriz0k8xmrnw7qdybn5y7lx7i0uu1vjqcjudxhh2u0wc"; // 商户密钥，从配置获取
    
    private $ip_white_list = [];
    
    /**
     * 获取IP白名单
     */
    public function getIpWhiteList()
    {
        if (empty($this->ip_white_list)) {
            // 从数据库获取ZEPAY通道的回调IP白名单
            $this->ip_white_list = \app\model\PassagewayDev::getPassagewayBackIp('Zepay', false);
            
            // 如果数据库中没有配置，使用文档中的默认IP
            if (empty($this->ip_white_list)) {
                // 文档中的回调IP：测试 44.217.188.146，正式 54.183.12.231   54.183.12.231,52.9.32.52
                $this->ip_white_list = ['54.183.12.231', '52.9.32.52'];
                Log::warning('ZEPAY通道IP白名单未在数据库中配置，使用默认IP白名单');
            } else {
                Log::info('ZEPAY通道从数据库获取IP白名单: ' . implode(', ', $this->ip_white_list));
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
        
        // 从配置获取商户信息（需要根据实际情况配置）
        // $this->mchNo = "M1711422446"; // 测试商户号
        // $this->appId = "66023bef4c74d123d7a24c54"; // 测试应用ID
        // $this->apiKey = "xvUN3mFh5vz5dXN8TrdHkFkoNS4OTsH8x3r2u3uieyEUS4LB6KKmTqdK3M1UKhP9RWcZGVtrOI3HCkin1LKtUHJsVHzoaSxBkmFRBoMvj5ei1vdUMTMcvD8YbcdKQVHj"; // 测试密钥
        
        // 判断是否使用正式环境
        $isProduction = env('app.ZEPAY_PRODUCTION', false);
        if ($isProduction) {
            $this->baseUrl = $this->prodBaseUrl;
        }
    }

    /**
     * 生成签名
     * @param array $params 请求参数
     * @param string $key 商户密钥
     * @return string 签名值（大写MD5）
     */
    public function generateSign($params, $key)
    {
        // 移除空值和sign字段
        $filteredParams = [];
        foreach ($params as $k => $v) {
            if ($v !== '' && $v !== null && $k !== 'sign') {
                $filteredParams[$k] = $v;
            }
        }
        
        // 按字母顺序排序（不区分大小写）
        ksort($filteredParams);
        
        // 拼接字符串
        $stringA = '';
        foreach ($filteredParams as $k => $v) {
            $stringA .= $k . '=' . $v . '&';
        }
        
        // 拼接key
        $stringSignTemp = $stringA . 'key=' . $key;
        
        // MD5加密并转大写
        $sign = strtoupper(md5($stringSignTemp));
        
        Log::info('ZEPAY签名生成: stringSignTemp=' . $stringSignTemp . ', sign=' . $sign);
        
        return $sign;
    }

    /**
     * 验证签名
     */
    public function verifySign($sign, $params, $key)
    {
        $calculatedSign = $this->generateSign($params, $key);
        return $sign === $calculatedSign;
    }

    /**
     * 获取13位毫秒时间戳
     */
    private function getReqTime()
    {
        return (int)(microtime(true) * 1000);
    }

    /**
     * 根据way_code映射到ZEPAY的payMethod
     * @param string $wayCode 通道编码
     * @return string ZEPAY支付方式
     */
    private function getPayMethodByWayCode($wayCode)
    {
        // 如果way_code为空，返回默认值
        if (empty($wayCode)) {
            return 'cashier';
        }
        
        // way_code转小写并去除空格
        $wayCode = strtolower(trim($wayCode));
        
        // ZEPAY支持的payMethod值映射
        // 如果way_code本身就是有效的payMethod，直接使用
        // 否则根据way_code映射到对应的payMethod
        $payMethodMap = [
            'indoscan' => 'indoscan',
            'qris' => 'qris',
            'dana' => 'dana',
            'ovo' => 'ovo',
            'gopay' => 'gopay',
            'linkaja' => 'linkaja',
            'shopeepay' => 'shopeepay',
        ];
        
        // 优先使用映射表，如果映射表中没有，则直接使用way_code（假设way_code本身就是payMethod）
        $payMethod = $payMethodMap[$wayCode] ?? $wayCode;
        
        Log::info("ZEPAY way_code映射: {$wayCode} -> payMethod {$payMethod}");
        
        return $payMethod;
    }

    public function create($orderData, $passageWayDevConfig)
    {
        // 从配置获取商户信息
        $mchNo = $this->mchNo ?: $passageWayDevConfig['mchNo'] ?? '';
        $appId = $this->appId ?: $passageWayDevConfig['appId'] ?? '';
        $apiKey = $this->apiKey ?: $passageWayDevConfig['apiKey'] ?? '';
        
        if (empty($mchNo) || empty($appId) || empty($apiKey)) {
            throw new Exception('ZEPAY商户配置不完整：mchNo、appId、apiKey不能为空');
        }
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
        $url = $this->baseUrl . '/api/pay/unifiedOrder';
        
        // 获取payMethod - 优先使用way_code映射，兼容直接配置payMethod字段
        $wayCode = $passageWayDevConfig['way_code'] ?? '';
        $payMethod = $passageWayDevConfig['payMethod'] ?? '';
        
        // 优先使用way_code映射
        if (!empty($wayCode)) {
            $payMethod = $this->getPayMethodByWayCode($wayCode);
        } elseif (empty($payMethod)) {
            // 如果既没有way_code也没有payMethod，使用默认值
            $payMethod = 'cashier';
        }
        
        // 构建请求参数
        $requestData = [
            'mchNo' => $mchNo,
            'appId' => $appId,
            'mchOrderNo' => $orderData['out_trade_no'],
            'mchUserId' => $orderData['user_name'] ?? 'user_' . $orderData['id'],
            'amount' => (int)$orderData['total_fee'], // 单位为分，不能带小数
            'countryId' => $passageWayDevConfig['countryId'] ?? 10021,
            'payMethod' => $payMethod, // 使用映射后的payMethod
            'currency' => $passageWayDevConfig['currency'] ?? 'IDR',
            'subject' => $orderData['subject'] ?? '商品支付',
            'body' => $orderData['body'] ?? $orderData['subject'] ?? '商品描述',
            'notifyUrl' => $appApiDomain . "/supplier/Zepay/notifyUrl",
            'reqTime' => $this->getReqTime(),
            'version' => '1.0',
            'signType' => 'MD5'
        ];
        
        // 添加可选参数
        if (!empty($orderData['return_url'])) {
            $requestData['returnUrl'] = $orderData['return_url'];
        }
        if (!empty($passageWayDevConfig['extParam'])) {
            $requestData['extParam'] = $passageWayDevConfig['extParam'];
        }
        
        // 生成签名
        $requestData['sign'] = $this->generateSign($requestData, $apiKey);
        
        // 记录请求
        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => json_encode($requestData, JSON_UNESCAPED_UNICODE),
            'supplier_key'     => $apiKey
        ]);
        
        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('ZEPAY代收请求: ' . $url . ', 数据: ' . json_encode($requestData, JSON_UNESCAPED_UNICODE));
            
            // ZEPAY支持JSON和form-urlencoded，这里使用form-urlencoded
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('ZEPAY代收响应: ' . $responseBody);
            
            // ZEPAY返回可能是JSON格式
            $responseData = json_decode($responseBody, true);
            if (!$responseData) {
                // 尝试解析form格式
                parse_str($responseBody, $responseData);
            }
            
            if ($responseData && isset($responseData['code']) && $responseData['code'] == 0) {
                // 验证返回签名
                $returnSign = $responseData['sign'] ?? '';
                $returnDataStr = $responseData['data'] ?? '';
                if (!empty($returnSign) && !empty($returnDataStr)) {
                    // 验证data字段的签名
                    // 如果 $returnDataStr 是数组，直接使用；如果是字符串，先解析
                    if (is_string($returnDataStr)) {
                        $dataParams = json_decode($returnDataStr, true);
                    } else {
                        $dataParams = $returnDataStr;
                    }
                    if ($dataParams && is_array($dataParams) && !$this->verifySign($returnSign, $dataParams, $apiKey)) {
                        Log::warning('ZEPAY代收返回签名验证失败');
                    }
                }
                
                // 解析data字段
                $data = [];
                if (!empty($responseData['data'])) {
                    if (is_string($responseData['data'])) {
                        $data = json_decode($responseData['data'], true) ?: [];
                    } else {
                        $data = $responseData['data'];
                    }
                }
                
                // 更新订单信息
                Order::updateResq($orderData['id'], [
                    'supplier_resp' => $responseBody,
                    'supplier_number' => $data['payOrderId'] ?? '',
                    'pay_params' => json_encode([
                        'payUrl' => $data['payData'] ?? '',
                        'payDataType' => $data['payDataType'] ?? '',
                        'isvPayDataType' => $data['isvPayDataType'] ?? ''
                    ], JSON_UNESCAPED_UNICODE)
                ]);
                
                return [
                    'status' => 'success',
                    'data' => [
                        'pay_url' => $data['payData'] ?? '',
                        'pay_order_id' => $data['payOrderId'] ?? '',
                        'order_state' => $data['orderState'] ?? '',
                        'pay_data_type' => $data['payDataType'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '未知错误';
                Log::error('ZEPAY代收失败: ' . $errorMsg);
                
                // 代收失败时通知下游商户
                Order::toToFail($orderData['out_trade_no']);
                Order::markSupplierRespError($orderData['id'], $responseBody);
                
                throw new Exception('ZEPAY代收失败: ' . $errorMsg);
            }
            
        } catch (Exception $e) {
            Log::error('ZEPAY代收请求异常: ' . $e->getMessage());
            Order::markSupplierRespError($orderData['id'], $e->getMessage());
            throw $e;
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        // 从配置获取商户信息
        $mchNo = $this->mchNo ?: $passageWayDevConfig['mchNo'] ?? '';
        $appId = $this->appId ?: $passageWayDevConfig['appId'] ?? '';
        $apiKey = $this->apiKey ?: $passageWayDevConfig['apiKey'] ?? '';
        
        if (empty($mchNo) || empty($appId) || empty($apiKey)) {
            return [
                'status' => 'error',
                'message' => 'ZEPAY商户配置不完整'
            ];
        }
        
        $url = $this->baseUrl . '/api/pay/query';
        
        // 构建查询参数
        $requestData = [
            'mchNo' => $mchNo,
            'appId' => $appId,
            'reqTime' => $this->getReqTime(),
            'version' => '1.0',
            'signType' => 'MD5'
        ];
        
        // 优先使用支付订单号，否则使用商户订单号
        if (!empty($param['payOrderId'])) {
            $requestData['payOrderId'] = $param['payOrderId'];
        } else {
            $requestData['mchOrderNo'] = $param['out_trade_no'];
        }
        
        // 生成签名
        $requestData['sign'] = $this->generateSign($requestData, $apiKey);
        
        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('ZEPAY代收查询请求: ' . $url . ', 数据: ' . json_encode($requestData, JSON_UNESCAPED_UNICODE));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('ZEPAY代收查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            if (!$responseData) {
                parse_str($responseBody, $responseData);
            }
            
            if ($responseData && isset($responseData['code']) && $responseData['code'] == 0) {
                // 解析data字段
                $data = [];
                if (!empty($responseData['data'])) {
                    if (is_string($responseData['data'])) {
                        $data = json_decode($responseData['data'], true) ?: [];
                    } else {
                        $data = $responseData['data'];
                    }
                }
                
                // 转换订单状态
                $state = $data['state'] ?? '';
                $orderStatus = $this->convertOrderStatus($state);
                
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $orderStatus,
                        'amount' => $data['amount'] ?? '',
                        'currency' => $data['currency'] ?? '',
                        'created_at' => $data['createdAt'] ?? '',
                        'success_time' => $data['successTime'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('ZEPAY代收查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('ZEPAY代收查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($param)
    {
        // ZEPAY回调使用form-urlencoded格式
        $sign = $param['sign'] ?? '';
        
        Log::info('ZEPAY代收回调开始处理，收到签名: ' . $sign);
        
        if (empty($sign)) {
            Log::error('ZEPAY代收回调签名为空');
            return false;
        }
        
        // 直接使用硬编码的商户密钥验证签名
        $apiKey = $this->apiKey;
        
        // 验证签名
        if (!$this->verifySign($sign, $param, $apiKey)) {
            Log::error('ZEPAY代收回调签名验证失败');
            return false;
        }
        
        // 检查IP白名单
        $clientIp = request()->ip();
        $ipWhiteList = $this->getIpWhiteList();
        if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
            Log::error('ZEPAY代收回调IP不在白名单中: ' . $clientIp);
            return false;
        }
        
        // 转换订单状态
        $state = $param['state'] ?? '';
        $orderStatus = $this->convertOrderStatus($state);
        $orderNum = $param['mchOrderNo'] ?? '';
        
        if ($orderStatus === 'fail') {
            // 代收回调失败时通知下游商户
            Log::info('ZEPAY代收回调失败，通知下游商户: orderNum=' . $orderNum);
            Order::toToFail($orderNum);
            return false;
        } elseif ($orderStatus === 'success') {
            // 代收回调成功时处理完整的业务逻辑
            Log::info('ZEPAY代收回调成功，开始处理订单: orderNum=' . $orderNum);
            Order::noticePaySuccess($orderNum);
            Log::info('ZEPAY代收回调成功处理完成: orderNum=' . $orderNum);
            return true;
        }
        
        // 其他状态（如支付中）返回数据但不处理业务逻辑
        return [
            'out_trade_no' => $param['mchOrderNo'] ?? '',
            'payOrderId' => $param['payOrderId'] ?? '',
            'total_fee' => $param['amount'] ?? 0,
            'status' => $orderStatus
        ];
    }
    
    /**
     * 转换订单状态
     */
    private function convertOrderStatus($state)
    {
        // ZEPAY状态：1-支付中, 2-支付成功, 3-支付失败, 6-订单关闭
        switch ($state) {
            case 1:
            case '1':
                return 'paying';
            case 2:
            case '2':
                return 'success';
            case 3:
            case '3':
                return 'fail';
            case 6:
            case '6':
                return 'closed';
            default:
                return 'unknown';
        }
    }
}

