<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\ToppayImpl;
use app\service\BankCodeConverter;
use Exception;
use think\facade\Log;

class ToppayPayImpl implements PayInterface
{
    /**
     * @var ToppayImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 ToppayImpl 处理
        }
        $this->getModel = new ToppayImpl();
    }

    public function create($orderData, $passageWayDevConfig = [])
    {
        // 先拉单查询，如果订单已存在则直接返回
        try {
            Log::info('Toppay代付创建前先拉单查询: out_trade_no=' . $orderData['out_trade_no']);
            $queryParam = ['out_trade_no' => $orderData['out_trade_no']];
            $queryResult = $this->query($queryParam, []);
            
            if ($queryResult && $queryResult['status'] === 'success') {
                $queryStatus = $queryResult['data']['order_status'] ?? '';
                $tradeNo = $queryResult['data']['trade_no'] ?? '';
                $payAmount = $queryResult['data']['amount'] ?? '';
                
                Log::info('Toppay代付拉单查询成功: orderNum=' . $orderData['out_trade_no'] . 
                         ', queryStatus=' . $queryStatus . ', tradeNo=' . $tradeNo);
                
                // 如果订单已存在，直接返回现有订单信息
                if (!empty($tradeNo)) {
                    // 更新本地订单的上游订单号
                    PayOrder::updateResq($orderData['id'], [
                        'supplier_number' => $tradeNo
                    ]);
                    
                    Log::info('Toppay代付订单已存在，直接返回: orderNum=' . $orderData['out_trade_no'] . 
                             ', tradeNo=' . $tradeNo);
                    
                    return [
                        'status' => 'success',
                        'data' => [
                            'order_no' => $tradeNo,
                            'amount' => $payAmount,
                            'order_status' => $queryStatus
                        ]
                    ];
                }
            }
        } catch (\Exception $e) {
            Log::warning('Toppay代付拉单查询失败，继续创建订单: ' . $e->getMessage());
            // 拉单失败不影响创建流程，继续执行
        }
        
        $header = [
            'Content-Type' => 'application/json',
            'Accept-Timezone' => 'Asia/Shanghai'
        ];
        
        $url = $this->getModel->baseUrl . 'transaction';
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        $client = SupplierFactory::getGuzzleClient();
        
        // 生成请求流水号
        $requestNo = method_exists($this->getModel, 'generateRequestNo') 
            ? $this->getModel->generateRequestNo() 
            : date('YmdHis') . mt_rand(100000, 999999);
        
        // 根据通道类型确定支付类别
        $payCategory = $this->getPayCategoryByPayWayType($orderData);
        
        // 构建代付参数
        $requestData = [
            "merchantCode"   => $this->getModel->merchantCode,
            "outTradeNo"     => $orderData['out_trade_no'],
            "requestNo"      => $requestNo,
            "version"        => "v1",
            "payAmount"      => (float)$orderData['order_fee'], // 必须是数字类型，不能是字符串
            "payType"        => "PAYMENT",
            "payCategory"    => $payCategory,
            "payProductCode" => "IDN0001", // 代付产品，根据实际情况调整
            "accountType"    => "BANK",
            "accountNo"      => $orderData['account_no'],
            "userName"       => $orderData['account_name'],
            "notifyUrl"      => $appApiDomain . "/supplier/Toppay/paynotifyUrl"
        ];

        // 添加可选参数
        if (!empty($orderData['remark'])) {
            $requestData["description"] = $orderData['remark'];
        }
        if (!empty($orderData['phone'])) {
            $requestData["mobile"] = $orderData['phone'];
        }
        if (!empty($orderData['email'])) {
            $requestData["email"] = $orderData['email'];
        }

        // 生成签名
        $sign = $this->getModel->generateSign($requestData, $this->getModel->privateKey);
        $requestData['signature'] = $sign;

        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // 只保存私钥的前后部分作为标识，避免数据库字段长度限制
        $keyIdentifier = substr($this->getModel->privateKey, 0, 50) . '...' . substr($this->getModel->privateKey, -50);
        
        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => $requestBody,
            'supplier_key'     => $keyIdentifier
        ]);
        
        try {
            Log::info('Toppay代付请求地址: ' . $url);
            Log::info('Toppay代付请求数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Toppay代付响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == '0000') {
                $data = $responseData['data'];
                $orderStatus = $this->convertOrderStatus($data['status'] ?? '');
                
                Log::info('Toppay代付创建响应code=0000: orderNum=' . $orderData['out_trade_no'] . 
                         ', orderStatus=' . ($data['status'] ?? 'null') . 
                         ', 转换后=' . $orderStatus);
                
                $updateData = [
                    'supplier_resp' => $responseBody,
                    'supplier_number' => $data['tradeNo'] ?? ''
                ];
                
                if ($orderStatus === 'success') {
                    $newStatus = PayOrder::STATUS_PAYED;
                    Log::info('Toppay代付上游直接返回成功，尝试更新为已支付状态: ' . $orderData['out_trade_no']);
                    if ($this->validateOrderStatusChange($orderData['out_trade_no'], $newStatus, 'create_success')) {
                        $updateData['status'] = $newStatus;
                        Log::info('Toppay代付创建即成功: ' . $orderData['out_trade_no']);
                    }
                } else {
                    $newStatus = PayOrder::STATUS_PAYING;
                    Log::info('Toppay代付上游返回处理中状态，尝试更新为支付中状态: orderNum=' . $orderData['out_trade_no'] . ', status=' . $orderStatus);
                    if ($this->validateOrderStatusChange($orderData['out_trade_no'], $newStatus, 'create_pending')) {
                        $updateData['status'] = $newStatus;
                        Log::info('Toppay代付创建成功，订单状态已更新为支付中: ' . $orderData['out_trade_no'] . ', orderStatus=' . $orderStatus);
                    }
                }
                
                PayOrder::updateResq($orderData['id'], $updateData);
                
                Log::info('Toppay代付创建成功，返回成功响应: orderNum=' . $orderData['out_trade_no']);
                return [
                    'status' => 'success',
                    'data' => [
                        'order_no' => $data['tradeNo'] ?? '',
                        'amount' => $data['payAmount'] ?? '',
                        'fee' => $data['feeAmount'] ?? '',
                        'order_status' => $data['status'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '未知错误';
                $errorCode = $responseData['code'] ?? '';
                
                Log::error('Toppay代付创建失败, 请求地址: ' . $url . ', 错误: ' . $errorMsg . ', code: ' . $errorCode);
                
                // 先更新响应数据
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $responseBody,
                    'res_msg' => substr($errorMsg, 0, 255)
                ]);
                
                // 检查是否是订单号重复错误
                if (stripos($errorMsg, 'outTradeNo') !== false && 
                    (stripos($errorMsg, 'already') !== false || stripos($errorMsg, 'duplicated') !== false || 
                     stripos($errorMsg, 'duplicate') !== false || stripos($errorMsg, '重复') !== false)) {
                    Log::warning('Toppay代付订单号重复，查询上游订单状态: out_trade_no=' . $orderData['out_trade_no']);
                    
                    // 先查询上游订单状态
                    try {
                        $queryParam = ['out_trade_no' => $orderData['out_trade_no']];
                        $queryResult = $this->query($queryParam, []);
                        
                        if ($queryResult && $queryResult['status'] === 'success') {
                            $queryStatus = $queryResult['data']['order_status'] ?? '';
                            $tradeNo = $queryResult['data']['trade_no'] ?? '';
                            $payAmount = $queryResult['data']['amount'] ?? '';
                            
                            Log::info('Toppay代付订单号重复后查询成功: orderNum=' . $orderData['out_trade_no'] . 
                                     ', queryStatus=' . $queryStatus . ', tradeNo=' . $tradeNo);
                            
                            // 更新本地订单的上游订单号
                            if (!empty($tradeNo)) {
                                PayOrder::updateResq($orderData['id'], [
                                    'supplier_number' => $tradeNo,
                                    'supplier_resp' => $responseBody
                                ]);
                            }
                            
                            // 订单已存在，返回成功（幂等）
                            return [
                                'status' => 'success',
                                'data' => [
                                    'order_no' => $tradeNo,
                                    'amount' => $payAmount,
                                    'order_status' => $queryStatus
                                ]
                            ];
                        }
                    } catch (\Exception $e) {
                        Log::error('Toppay代付订单号重复后查询异常: ' . $e->getMessage());
                    }
                    
                    // 查询失败，返回错误JSON格式
                    Log::error('Toppay代付订单号重复, 查询失败: out_trade_no=' . $orderData['out_trade_no']);
                    PayOrder::markSupplierRespError($orderData['id'], $responseBody);
                    
                    // 返回JSON格式的错误响应
                    return [
                        'status' => 'error',
                        'message' => $errorMsg,
                        'order_num' => $orderData['order_num'] ?? '',
                        'out_trade_no' => $orderData['out_trade_no'],
                        'order_fee' => $orderData['order_fee'],
                        'currency' => $orderData['currency'] ?? 'IDR'
                    ];
                }
                
                // 检查是否是明确失败（余额不足等）
                if ($this->checkCanAutoFail($responseData, $errorMsg)) {
                    Log::error('Toppay代付明确失败，查询上游订单状态确认: ' . $orderData['out_trade_no']);
                    
                    // 标记错误
                    try {
                        PayOrder::markSupplierRespError($orderData['id'], $responseBody);
                    } catch (\Exception $ex) {
                        Log::warning('Toppay代付失败预警写入异常: ' . $ex->getMessage());
                    }
                    
                    // 查询上游订单状态，确保订单确实失败
                    $confirmedFail = false;
                    try {
                        $queryParam = ['out_trade_no' => $orderData['out_trade_no']];
                        $queryResult = $this->query($queryParam, []);
                        
                        if ($queryResult && $queryResult['status'] === 'success') {
                            // 订单存在，检查状态
                            $queryStatus = $queryResult['data']['order_status'] ?? '';
                            Log::info('Toppay代付查询结果: orderNum=' . $orderData['out_trade_no'] . ', queryStatus=' . $queryStatus);
                            
                            // 只有确认失败时才处理
                            if ($queryStatus === 'fail' || $queryStatus === 'failed') {
                                Log::info('Toppay代付确认失败，执行退款+通知: ' . $orderData['out_trade_no']);
                                $confirmedFail = true;
                            } else {
                                Log::warning('Toppay代付查询显示订单未失败，不执行退款: ' . 
                                            $orderData['out_trade_no'] . ', queryStatus=' . $queryStatus);
                            }
                        } else {
                            // 查询不到订单：订单未创建（如余额不足），也要处理
                            Log::info('Toppay代付查询不到订单，订单未创建: ' . $orderData['out_trade_no']);
                            
                            // 对于余额不足等明确失败，查询不到也认为应该退款
                            if (stripos($errorMsg, 'balance') !== false || 
                                stripos($errorMsg, 'Insufficient') !== false ||
                                stripos($errorMsg, '余额不足') !== false ||
                                stripos($errorMsg, '资金不足') !== false) {
                                Log::info('Toppay代付余额不足，订单未创建，执行退款: ' . $orderData['out_trade_no']);
                                $confirmedFail = true;
                            }
                        }
                    } catch (\Exception $e) {
                        Log::error('Toppay代付查询确认异常: orderNum=' . $orderData['out_trade_no'] . 
                                  ', 错误: ' . $e->getMessage() . ', 不执行退款，保持支付中状态');
                        // 查询异常时，不执行退款，保持支付中状态，避免误退款
                    }
                    
                    // 执行失败处理：退款 + 通知商户
                    if ($confirmedFail) {
                        try {
                            Log::info('Toppay代付开始执行失败处理（退款+通知）: ' . $orderData['out_trade_no']);
                            
                            // 执行失败处理：状态改为失败 + 退款 + 通知商户
                            PayOrder::toToFail($orderData['out_trade_no']);
                            
                        } catch (\Exception $e) {
                            Log::error('Toppay代付失败处理异常: ' . $e->getMessage());
                        }
                    }
                    
                    // 返回JSON格式的错误响应
                    return [
                        'status' => 'error',
                        'message' => $errorMsg,
                        'order_num' => $orderData['order_num'] ?? '',
                        'out_trade_no' => $orderData['out_trade_no'],
                        'order_fee' => $orderData['order_fee'],
                        'currency' => $orderData['currency'] ?? 'IDR'
                    ];
                } else {
                    Log::warning('Toppay代付不确定失败，保持原订单状态: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
                    
                    // 不确定失败时，返回JSON格式但保持订单状态
                    return [
                        'status' => 'success',
                        'message' => $errorMsg,
                        'order_num' => $orderData['order_num'] ?? '',
                        'out_trade_no' => $orderData['out_trade_no'],
                        'order_fee' => $orderData['order_fee'],
                        'currency' => $orderData['currency'] ?? 'IDR',
                        'uncertain' => true
                    ];
                }
            }
            
        } catch (\RuntimeException $e) {
            // 业务错误（RuntimeException），返回JSON格式
            Log::error('Toppay代付业务错误: ' . $e->getMessage());
            
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'order_num' => $orderData['order_num'] ?? '',
                'out_trade_no' => $orderData['out_trade_no'],
                'order_fee' => $orderData['order_fee'],
                'currency' => $orderData['currency'] ?? 'IDR'
            ];
        } catch (Exception $e) {
            // 网络异常等其他错误
            Log::error('Toppay代付请求异常, 请求地址: ' . $url . ', 异常: ' . $e->getMessage());
            
            if ($this->isTimeoutError($e->getMessage(), $e)) {
                Log::warning('Toppay代付上游超时，保持支付中状态: ' . $orderData['out_trade_no'] . ' 错误: ' . $e->getMessage());
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $e->getMessage(),
                    'res_msg' => substr($e->getMessage(), 0, 255)
                ]);
                return [
                    'status' => 'success',
                    'message' => '订单已提交，等待上游处理',
                    'order_num' => $orderData['order_num'] ?? '',
                    'out_trade_no' => $orderData['out_trade_no'],
                    'order_fee' => $orderData['order_fee'],
                    'currency' => $orderData['currency'] ?? 'IDR',
                    'timeout' => true
                ];
            }
            
            // 记录错误并返回JSON格式
            try {
                PayOrder::markSupplierRespError($orderData['id'], $e->getMessage());
            } catch (\Exception $ex) {
                Log::warning('Toppay代付最终异常预警写入异常: ' . $ex->getMessage());
            }
            
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'order_num' => $orderData['order_num'] ?? '',
                'out_trade_no' => $orderData['out_trade_no'],
                'order_fee' => $orderData['order_fee'],
                'currency' => $orderData['currency'] ?? 'IDR'
            ];
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept-Timezone' => 'Asia/Shanghai'
        ];

        $url = "https://api.query.toppay.cc/selectMs/query";
        
        // 生成请求流水号
        $requestNo = method_exists($this->getModel, 'generateRequestNo') 
            ? $this->getModel->generateRequestNo() 
            : date('YmdHis') . mt_rand(100000, 999999);
        
        // 构建查询参数
        $requestData = [
            "merchantCode" => $this->getModel->merchantCode,
            "outTradeNo"   => $param['out_trade_no'],
            "requestNo"    => $requestNo,
            "version"      => "v1"
        ];

        // 生成签名
        $sign = $this->getModel->generateSign($requestData, $this->getModel->privateKey);
        $requestData['signature'] = $sign;

        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Toppay代付查询请求地址: ' . $url);
            Log::info('Toppay代付查询请求数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Toppay代付查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == '0000') {
                $data = $responseData['data'];
                
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $this->convertOrderStatus($data['status'] ?? ''),
                        'amount' => $data['payAmount'] ?? '',
                        'fee' => $data['feeAmount'] ?? '',
                        'trade_no' => $data['tradeNo'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Toppay代付查询失败, 请求地址: ' . $url . ', 错误: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Toppay代付查询异常, 请求地址: ' . $url . ', 异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($requestBody)
    {
        Log::info('Toppay代付回调开始处理');
        
        // 如果传入的是数组，转换为JSON字符串
        if (is_array($requestBody)) {
            $requestBody = json_encode($requestBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        Log::info('Toppay代付回调请求体: ' . $requestBody);
        
        // 解析回调数据
        $callbackData = json_decode($requestBody, true);
        if (!$callbackData) {
            Log::error('Toppay代付回调数据解析失败');
            return false;
        }
        
        // 检查code是否为0000
        if (!isset($callbackData['code']) || $callbackData['code'] != '0000') {
            Log::error('Toppay代付回调失败: code=' . ($callbackData['code'] ?? 'null') . ', msg=' . ($callbackData['msg'] ?? ''));
            return false;
        }
        
        // 提取data对象（签名在data内部）
        if (!isset($callbackData['data']) || !is_array($callbackData['data'])) {
            Log::error('Toppay代付回调data字段缺失或格式错误');
            return false;
        }
        
        $data = $callbackData['data'];
        
        // 验证签名（只验证data对象）
        if (!$this->getModel->verifySign($data, $this->getModel->publicKey)) {
            Log::error('Toppay代付回调签名验证失败');
            Log::error('Toppay代付回调data内容: ' . json_encode($data, JSON_UNESCAPED_UNICODE));
            return false;
        }

        Log::info('Toppay代付回调签名验证成功');
        
        // IP白名单已在Controller层检查，这里不需要重复验证

        // 根据状态决定处理方式（从data对象中获取）
        $status = $this->convertOrderStatus($data['status'] ?? '');
        $orderNum = $data['outTradeNo'] ?? '';
        
        Log::info('Toppay代付回调处理: orderNum=' . $orderNum . ', status=' . $status);
        
        if ($status === 'fail') {
            Log::info('Toppay代付回调失败: orderNum=' . $orderNum);
            
            // 查询上游订单状态
            try {
                $queryParam = ['out_trade_no' => $orderNum];
                $queryResult = $this->query($queryParam, []);
                
                if ($queryResult && $queryResult['status'] === 'success') {
                    $queryStatus = $queryResult['data']['order_status'] ?? '';
                    Log::info('Toppay代付查询结果: orderNum=' . $orderNum . 
                             ', queryStatus=' . $queryStatus . 
                             ', callbackStatus=fail');
                    
                    if ($queryStatus === 'fail' || $queryStatus === 'failed') {
                        Log::info('Toppay代付查询确认失败，执行自动退款: orderNum=' . $orderNum);
                        
                        try {
                            $update = [];
                            if (!empty($data['tradeNo'])) {
                                $update['supplier_number'] = $data['tradeNo'];
                            }
                            if (isset($data['payAmount'])) {
                                $update['order_fee'] = $data['payAmount'];
                            }
                            if (!empty($update)) {
                                PayOrder::where('out_trade_no', $orderNum)->update($update);
                            }
                        } catch (\Throwable $e) {
                            Log::warning('Toppay代付回调失败写入附加信息异常: ' . $e->getMessage());
                        }
                        
                        PayOrder::toToFail($orderNum);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Toppay代付查询确认异常: orderNum=' . $orderNum . ', 错误: ' . $e->getMessage());
            }
            
            return true;
        } elseif ($status === 'success') {
            Log::info('Toppay代付回调成功，开始处理订单: orderNum=' . $orderNum);
            
            // 先更新订单信息
            try {
                $update = [];
                if (!empty($data['tradeNo'])) {
                    $update['supplier_number'] = $data['tradeNo'];
                }
                if (isset($data['payAmount'])) {
                    $update['order_fee'] = $data['payAmount'];
                }
                if (!empty($update)) {
                    PayOrder::where('out_trade_no', $orderNum)->update($update);
                }
            } catch (\Throwable $e) {
                Log::warning('Toppay代付回调成功写入附加信息异常: ' . $e->getMessage());
            }
            
            try {
                $result = PayOrder::noticePaySuccess($orderNum);
                Log::info('Toppay代付notice处理结果: ' . ($result ? '成功' : '失败'));
                return $result;
            } catch (\Exception $e) {
                Log::error('Toppay代付notice处理异常: ' . $e->getMessage());
                return false;
            }
        }

        // 其他状态返回数据但不处理业务逻辑
        return [
            'out_trade_no' => $data['outTradeNo'] ?? '',
            'supplier_number' => $data['tradeNo'] ?? '',
            'order_fee' => $data['payAmount'] ?? 0,
            'status' => $status
        ];
    }

    public function toToFail($param)
    {
        Log::info('Toppay代付不支持主动失败操作');
        return false;
    }

    public function balance()
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept-Timezone' => 'Asia/Shanghai'
        ];

        $url = "https://api.v2.toppay.cc/gateway/online/queryBalance";
        
        // 生成请求流水号
        $requestNo = method_exists($this->getModel, 'generateRequestNo') 
            ? $this->getModel->generateRequestNo() 
            : date('YmdHis') . mt_rand(100000, 999999);
        
        // 构建查询参数
        $requestData = [
            "merchantCode" => $this->getModel->merchantCode,
            "countryCode"  => "IDN",
            "requestNo"    => $requestNo,
            "version"      => "v1"
        ];

        // 生成签名
        $sign = $this->getModel->generateSign($requestData, $this->getModel->privateKey);
        $requestData['signature'] = $sign;

        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Toppay余额查询请求: ' . $url . ', 数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Toppay余额查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == '0000') {
                $data = $responseData['data'];
                
                return [
                    'status' => 'success',
                    'data' => [
                        'balance' => $data['accountBalance'] ?? 0,
                        'merchant_code' => $data['merchantCode'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Toppay余额查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Toppay余额查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 转换订单状态
     * 
     * 根据 Toppay 对接文档，明确失败的状态包括：
     * - FAILED: 交易失败
     * - PAYMENT_CLOSE: 付款关闭（订单超时未支付）
     * - REJECT: 交易拒绝
     * - CLOSE: 关闭（人工或自动关闭）
     * - TRANSFER_FAILED: 转账失败
     * - ABNORMAL: 交易异常（银行方订单状态变化异常）
     */
    private function convertOrderStatus($status)
    {
        switch ($status) {
            // 成功状态
            case 'PAYMENT_DONE':
            case 'TRANSFER_SUCCESS':
                return 'success';
            
            // 明确失败状态（根据文档）
            case 'FAILED':
            case 'PAYMENT_CLOSE':
            case 'REJECT':
            case 'CLOSE':
            case 'COLOSE':  // 注意文档中的拼写是 COLOSE
            case 'TRANSFER_FAILED':
            case 'ABNORMAL':  // 交易异常，视为失败
                return 'fail';
            
            // 处理中状态
            case 'PAYMENT_PROGRESS':
            case 'BECONFIRMED':
            case 'AUDIT':
            case 'APPROVED':
            case 'TRANSFERRING':
            case 'WAIT_CONFIRMED':
            case 'TRANS_MANUAL':  // 转人工，视为处理中
                return 'paying';
            
            // 未知状态
            default:
                return 'unknown';
        }
    }

    /**
     * 验证订单状态变更的合法性
     */
    private function validateOrderStatusChange($orderNum, $newStatus, $operation = '')
    {
        try {
            $order = PayOrder::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
            if ($order->isEmpty()) {
                Log::warning("Toppay订单状态验证失败: 订单不存在 {$orderNum}");
                return false;
            }
            
            $currentStatus = (int)$order->status;
            Log::info("Toppay订单状态变更验证: {$orderNum}, 当前状态: {$currentStatus}, 新状态: {$newStatus}, 操作: {$operation}");
            
            if ($currentStatus === $newStatus) {
                Log::info("Toppay订单状态验证: 状态未变化 {$currentStatus} == {$newStatus}，验证通过（幂等）");
                return true;
            }
            
            $validTransitions = [
                PayOrder::STATUS_PENDING => [PayOrder::STATUS_PAYING, PayOrder::STATUS_FAIL],
                PayOrder::STATUS_PAYING => [PayOrder::STATUS_PAYING, PayOrder::STATUS_PAYED, PayOrder::STATUS_FAIL],
                PayOrder::STATUS_PAYED => [PayOrder::STATUS_FINISH],
                PayOrder::STATUS_FAIL => [],
                PayOrder::STATUS_FINISH => []
            ];
            
            if (!isset($validTransitions[$currentStatus])) {
                Log::warning("Toppay订单状态验证失败: 未知当前状态 {$currentStatus}");
                return false;
            }
            
            if (!in_array($newStatus, $validTransitions[$currentStatus])) {
                Log::warning("Toppay订单状态验证失败: 不允许的状态变更 {$currentStatus} -> {$newStatus}");
                return false;
            }
            
            Log::info("Toppay订单状态变更验证通过: {$orderNum}");
            return true;
            
        } catch (\Throwable $e) {
            Log::error("Toppay订单状态验证异常: {$orderNum}, 错误: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 检查是否可以自动失败
     */
    private function checkCanAutoFail($responseData, $errorMsg)
    {
        if (empty($responseData) || !is_array($responseData)) {
            Log::warning('Toppay代付空响应，不确定失败，保持支付中状态');
            return false;
        }
        
        if (!isset($responseData['code']) || $responseData['code'] == '0000') {
            Log::info('Toppay代付无响应码或响应码为0000，不做失败处理');
            return false;
        }
        
        $message = $responseData['msg'] ?? '';
        Log::info('Toppay代付失败判断: code=' . $responseData['code'] . ', message=' . $message);
        
        // 不确定失败的关键词
        $uncertainPatterns = [
            'timeout', '超时', '网络', 'system busy', '系统繁忙',
            'PROCESSING', 'WAITING', 'PAYING', '处理中', 'pending'
        ];
        
        foreach ($uncertainPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::warning('Toppay代付检测到不确定失败，保持支付中状态: ' . $message);
                return false;
            }
        }
        
        // 明确失败的关键词（根据 Toppay 文档的状态码）
        $certainFailPatterns = [
            // 通用失败关键词
            'invalid', '错误', '余额不足', 'BANK_ACCOUNT_ERROR', '账户错误',
            'FAILED', '失败', '拒绝', 'REJECT', '拒绝支付',
            'Insufficient', 'balance', 'insufficient funds', '账户余额不足',
            'account balance', '资金不足', 'BALANCE_NOT_ENOUGH',
            
            // Toppay 明确失败的状态码
            'PAYMENT_CLOSE',  // 付款关闭
            'TRANSFER_FAILED', // 转账失败
            'CLOSE', 'COLOSE',  // 关闭
            'ABNORMAL',  // 交易异常
            
            // 账户相关错误
            'account not found', '账户不存在',
            'account invalid', '账户无效',
            'account frozen', '账户冻结',
            
            // 金额相关错误
            'exceed limit', '超过限额',
            'amount too large', '金额过大',
            'minimum amount', '最小金额',
            
            // 其他明确失败
            'declined', '被拒绝',
            'blocked', '被阻止',
            'suspended', '暂停'
        ];
        
        foreach ($certainFailPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::info('Toppay代付检测到明确失败: ' . $pattern);
                return true;
            }
        }
        
        Log::warning('Toppay代付遇到未知错误，保持支付中状态');
        return false;
    }

    /**
     * 判断是否为超时错误
     */
    private function isTimeoutError($errorMsg, $exception = null)
    {
        $timeoutPatterns = [
            'timeout', 'timed out', 'connection timeout', '超时',
            'Connection refused', 'Could not resolve', 'Network'
        ];
        
        foreach ($timeoutPatterns as $pattern) {
            if (stripos($errorMsg, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * 根据通道类型确定Toppay支付类别
     * @param array $orderData 订单数据
     * @return string 支付类别
     */
    private function getPayCategoryByPayWayType($orderData)
    {
        // 从订单数据中获取通道类型ID（兼容多种可能的字段名）
        $payWayTypeId = $orderData['type_id'] ?? $orderData['typeId'] ?? $orderData['pay_way_type_id'] ?? null;
        
        // 根据通道类型确定支付类别
        switch ($payWayTypeId) {
            case 602: // DANA
                $payCategory = 'IDNDANA';
                Log::info('Toppay代付使用DANA支付类别');
                break;
            case 605: // OVO
                $payCategory = 'IDNOVO';
                Log::info('Toppay代付使用OVO支付类别');
                break;
            case 606: // GOPAY
                $payCategory = 'IDNGOPAY';
                Log::info('Toppay代付使用GOPAY支付类别');
                break;
            case 607: // LINKAJA
                $payCategory = 'IDNLINKAJA';
                Log::info('Toppay代付使用LINKAJA支付类别');
                break;
            case 608: // SHOPEEPAY
                $payCategory = 'IDNSHOPEEPAY';
                Log::info('Toppay代付使用SHOPEEPAY支付类别');
                break;
            default:
                // 默认银行转账
                $payCategory = 'BANK';
                Log::info('Toppay代付使用默认BANK支付类别, payWayTypeId=' . ($payWayTypeId ?? 'null'));
                break;
        }
        
        Log::info('Toppay代付通道类型映射: payWayTypeId=' . ($payWayTypeId ?? 'null') . ', payCategory=' . $payCategory);
        
        return $payCategory;
    }
}
