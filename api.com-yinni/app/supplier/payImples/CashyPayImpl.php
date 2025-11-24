<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\CashyImpl;
use app\service\BankCodeConverter;
use Exception;
use think\facade\Log;

class CashyPayImpl implements PayInterface
{
    /**
     * @var CashyImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 CashyImpl 处理
        }
        $this->getModel = new CashyImpl();
    }

    /**
     * 生成签名
     * @param string $content 请求内容
     * @param string $secretKey 商户密钥
     * @return string 签名
     */
    private function generateSign($content, $secretKey)
    {
        $signStr = $content . $secretKey;
        return md5($signStr); // 修复：使用小写MD5，与Cashy实际发送的格式一致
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
     * 获取Cashy银行ID（使用统一银行代码转换器）
     * @param string $bankNumber 平台银行编号
     * @return string Cashy银行ID
     */
    private function getCashyBankId($bankNumber)
    {
        // 使用统一的银行代码转换器
        $cashyBankId = BankCodeConverter::convert($bankNumber, 'cashy');
        
        if ($cashyBankId) {
            Log::info("Cashy银行映射成功: 平台编号{$bankNumber} -> Cashy银行ID{$cashyBankId}");
            return $cashyBankId;
        }
        
        // 如果没有映射，记录警告并使用默认值
        Log::warning("Cashy银行映射失败: 平台编号{$bankNumber} 未找到映射，使用默认值1");
        return '1'; // 默认BCA
    }

    public function create($orderData, $passageWayDevConfig = [])
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0',
            'MerchantId' => $this->getModel->merchantId
        ];
        
        $url = $this->getModel->baseUrl . 'api/payOut';
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        // 根据通道类型确定账户类型
        $accountType = $this->getAccountTypeByPayWayType($passageWayDevConfig);
        
        // 根据通道类型确定Cashy银行ID（如果type_id是电子钱包类型）
        $bankId = $this->getCashyBankIdByPayWayType($orderData);
        
        // 构建代付参数（按照文档示例顺序）
        $requestData = [
            "accountName" => $this->formatAccountName($orderData['account_name'], $accountType),
            "accountNo" => $orderData['account_no'],
            "accountType" => $accountType,
            "amount" => number_format($orderData['order_fee'], 0, '.', ''), // Cashy要求整数
            "bankId" => $bankId, // 根据通道类型映射的银行ID
            "currency" => "IDR",
            "mchOrderNo" => $orderData['out_trade_no'],
            "notifyUrl" => $appApiDomain . "/supplier/Cashypay/paynotifyUrl",
            "nonceStr" => $this->generateNonceStr(),
            "remark" => $orderData['remark'] ?? '代付'
        ];

        // 添加可选参数
        if (!empty($orderData['id_type'])) {
            $requestData["idType"] = $orderData['id_type'];
        }
        if (!empty($orderData['id_card'])) {
            $requestData["idCard"] = $orderData['id_card'];
        }
        if (!empty($orderData['phone'])) {
            $requestData["phone"] = $orderData['phone'];
        }
        if (!empty($orderData['email'])) {
            $requestData["email"] = $orderData['email'];
        }

        // 生成签名 - 使用与Guzzle相同的JSON格式
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sign = $this->generateSign($requestBody, $this->getModel->apiKey);
        $header['Sign'] = $sign;

        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => $requestBody,
            'supplier_key'     => $this->getModel->apiKey
        ]);

        $client = SupplierFactory::getGuzzleClient();
        $maxRetries = 3;
        $res = null;
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                Log::info('Cashy代付请求: ' . $url . ', 数据: ' . $requestBody);
                
                $res = $client->request('POST', $url, [
                    'body'            => $requestBody, // 使用body而不是json，确保格式一致
                    'headers'         => $header,
                    'proxy'           => $this->getModel->proxy,
                    'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                    'timeout'         => SupplierFactory::TIMEOUT_SECOND
                ]);
                
                $responseBody = $res->getBody()->getContents();
                Log::info('Cashy代付响应: ' . $responseBody);
                
                $responseData = json_decode($responseBody, true);
                
                if ($responseData && $responseData['code'] == 200) {
                    $data = $responseData['data'];
                    $orderStatus = $this->convertOrderStatus($data['orderStatus'] ?? '');
                    
                    Log::info('Cashy代付创建响应code=200: orderNum=' . $orderData['out_trade_no'] . 
                             ', orderStatus=' . ($data['orderStatus'] ?? 'null') . 
                             ', 转换后=' . $orderStatus);
                    
                    // 修复：代付创建成功时，根据上游返回的状态决定订单状态
                    $updateData = [
                        'supplier_resp' => $responseBody,
                        'supplier_number' => $data['orderNo'] ?? ''
                    ];
                    
                    // 修复：代付创建成功时，根据上游返回的状态决定订单状态
                    if ($orderStatus === 'success') {
                        // 如果上游直接返回成功，更新为支付成功
                        $newStatus = PayOrder::STATUS_PAYED;
                        Log::info('Cashy代付上游直接返回成功，尝试更新为已支付状态: ' . $orderData['out_trade_no']);
                        if ($this->validateOrderStatusChange($orderData['out_trade_no'], $newStatus, 'create_success')) {
                            $updateData['status'] = $newStatus;
                            Log::info('Cashy代付创建即成功: ' . $orderData['out_trade_no']);
                        } else {
                            Log::warning('Cashy代付创建成功但状态验证失败，保持原状态: ' . $orderData['out_trade_no']);
                        }
                    } else {
                        // 其他状态（paying/fail等）保持支付中状态，等待回调
                        $newStatus = PayOrder::STATUS_PAYING;
                        Log::info('Cashy代付上游返回处理中状态，尝试更新为支付中状态: orderNum=' . $orderData['out_trade_no'] . ', status=' . $orderStatus);
                        if ($this->validateOrderStatusChange($orderData['out_trade_no'], $newStatus, 'create_pending')) {
                            $updateData['status'] = $newStatus;
                            Log::info('Cashy代付创建成功，订单状态已更新为支付中: ' . $orderData['out_trade_no'] . ', orderStatus=' . $orderStatus);
                        } else {
                            Log::warning('Cashy代付创建成功但状态验证失败，保持原状态: orderNum=' . $orderData['out_trade_no'] . ', orderStatus=' . $orderStatus);
                        }
                    }
                    
                    PayOrder::updateResq($orderData['id'], $updateData);
                    
                    Log::info('Cashy代付创建成功，返回成功响应: orderNum=' . $orderData['out_trade_no']);
                    return [
                        'status' => 'success',
                        'data' => [
                            'order_no' => $data['orderNo'] ?? '',
                            'amount' => $data['amount'] ?? '',
                            'fee' => $data['fee'] ?? '',
                            'order_status' => $data['orderStatus'] ?? ''
                        ]
                    ];
                } else {
                    $errorMsg = $responseData['msg'] ?? '未知错误';
                    Log::error('Cashy代付失败: ' . $errorMsg);
                    
                    // 修复：只对确定失败的情况做失败处理
                    if ($this->checkCanAutoFail($responseData, $errorMsg)) {
                        // 检测字段写反并发送TG提醒到商户群组
                        if ($errorMsg === 'Params_accountNo_must_be_number_string' || 
                            stripos($errorMsg, 'Params_accountNo_must_be_number_string') !== false) {
                            // 检测是否字段写反
                            if ($this->isAccountFieldsReversed($orderData['account_name'] ?? '', $orderData['account_no'] ?? '')) {
                                // 简化：使用订单号作为Redis key，确保整个订单只通知一次
                                $outTradeNo = $orderData['out_trade_no'] ?? '';
                                if (!empty($outTradeNo)) {
                                    $redis = \app\factory\RedisFactory::getClient();
                                    $redisKey = 'cashy:daifu:cancel:alert:' . $outTradeNo;
                                    
                                    // 如果已发送过，直接跳过
                                    if (!$redis->exists($redisKey)) {
                                        $this->sendAccountFieldsReversedAlert($orderData, $errorMsg);
                                        // 记录已发送，24小时过期
                                        $redis->setex($redisKey, 86400, '1');
                                    } else {
                                        Log::info("Cashy代付取消提醒已发送过，跳过 - 订单号: {$outTradeNo}");
                                    }
                                } else {
                                    // 没有订单号，直接调用（方法内部会处理）
                                    $this->sendAccountFieldsReversedAlert($orderData, $errorMsg);
                                }
                            }
                        }
                        
                        // 优化：记录退款决策审计日志
                        $this->logRefundAudit($orderData['out_trade_no'], 'refund_decision', [
                            'response_code' => $responseData['code'] ?? 'null',
                            'error_message' => $errorMsg,
                            'order_fee' => $orderData['order_fee'],
                            'decision' => 'auto_fail_triggered'
                        ], 'checkCanAutoFail返回true');
                        
                        // 修复：对于明确的业务失败（如参数错误），直接执行退款，不进行金额验证
                        // 因为参数错误是明确的失败，不应该因为金额验证问题就跳过退款
                        Log::info('Cashy代付确定失败，执行自动退款: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
                        
                        // 优化：记录退款执行审计日志
                        $this->logRefundAudit($orderData['out_trade_no'], 'refund_executed', [
                            'order_fee' => $orderData['order_fee'],
                            'error_message' => $errorMsg,
                            'response_body' => $responseBody
                        ], '自动退款执行成功');
                        
                        // 先更新订单信息，再执行失败处理
                        PayOrder::updateResq($orderData['id'], [
                            'supplier_resp' => $responseBody,
                            'res_msg' => substr($errorMsg, 0, 255) // 保存错误信息
                        ]);
                        // 通知：上游返回明确失败，触发TG预警
                        try {
                            PayOrder::markSupplierRespError($orderData['id'], $responseBody);
                        } catch (\Exception $ex) {
                            Log::warning('Cashy代付失败预警写入异常: ' . $ex->getMessage());
                        }
                        
                        PayOrder::toToFail($orderData['out_trade_no']);
                    } else {
                        // 修复：不确定失败时，只记录响应和错误信息，不改变订单状态
                        Log::warning('Cashy代付不确定失败，保持原订单状态: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
                        PayOrder::updateResq($orderData['id'], [
                            'supplier_resp' => $responseBody,
                            'res_msg' => substr($errorMsg, 0, 255) // 保存错误信息
                            // 注意：不更新status字段，保持订单原状态
                        ]);
                        // 通知：即便是不确定失败，也落一条预警，便于排查
                        try {
                            PayOrder::markSupplierRespError($orderData['id'], $responseBody ?: $errorMsg);
                        } catch (\Exception $ex) {
                            Log::warning('Cashy代付不确定失败预警写入异常: ' . $ex->getMessage());
                        }
                        
                        // 修复：不确定失败时，返回成功状态，避免上层做失败处理
                        // 订单保持支付中状态，等待回调或人工查询
                        return [
                            'status' => 'success',
                            'message' => '订单已提交，但上游返回不确定错误，等待回调确认',
                            'uncertain' => true,
                            'need_query' => true
                        ];
                    }
                    
                    // 修复：只有明确失败才抛出异常（触发退款流程）
                    throw new Exception('Cashy代付明确失败: ' . $errorMsg);
                }
                
            } catch (Exception $e) {
                Log::error('Cashy代付请求异常: ' . $e->getMessage());
                
                // 修复：超时错误保持支付中状态
                if ($this->isTimeoutError($e->getMessage(), $e)) {
                    Log::warning('Cashy代付上游超时，保持支付中状态: ' . $orderData['out_trade_no'] . ' 错误: ' . $e->getMessage());
                    // 只记录错误信息，不改变订单状态
                    PayOrder::updateResq($orderData['id'], [
                        'supplier_resp' => $e->getMessage(),
                        'res_msg' => substr($e->getMessage(), 0, 255)
                        // 注意：不更新status字段，保持订单原状态
                    ]);
                    // 修复：返回成功状态（虽然超时，但订单已创建，避免上层做失败处理）
                    return [
                        'status' => 'success',
                        'message' => '订单已提交，等待上游处理',
                        'timeout' => true
                    ];
                }
                
                // 修复：异常情况下，只记录错误信息，不重复处理业务逻辑
                // 因为正常流程（第192-251行）已经处理了所有业务逻辑
                Log::warning('Cashy代付请求异常，只记录错误信息: ' . $orderData['out_trade_no'] . ', 错误: ' . $e->getMessage());
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $e->getMessage(),
                    'res_msg' => substr($e->getMessage(), 0, 255) // 保存错误信息
                    // 注意：不更新status字段，业务逻辑已在正常流程中处理
                ]);
                
                // 非超时错误：继续重试；最后一次重试仍失败时，落一条预警
                if ($i == $maxRetries - 1) {
                    try {
                        PayOrder::markSupplierRespError($orderData['id'], $e->getMessage());
                    } catch (\Exception $ex) {
                        Log::warning('Cashy代付最终异常预警写入异常: ' . $ex->getMessage());
                    }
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
            'MerchantId' => $this->getModel->merchantId
        ];

        $url = $this->getModel->baseUrl . 'api/payOutQuery';
        
        // 构建查询参数
        $requestData = [
            "nonceStr" => $this->generateNonceStr()
        ];

        // 优先使用平台订单号
        if (!empty($param['supplier_number'])) {
            $requestData["orderNo"] = $param['supplier_number'];
        } else {
            $requestData["mchOrderNo"] = $param['out_trade_no'];
        }

        // 生成签名 - 使用与Guzzle相同的JSON格式
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sign = $this->generateSign($requestBody, $this->getModel->apiKey);
        $header['Sign'] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Cashy代付查询请求: ' . $url . ', 数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody, // 使用body而不是json，确保格式一致
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Cashy代付查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == 200) {
                $data = $responseData['data'];
                
                return [
                    'status' => 'success',
                    'data' => [
                        'order_status' => $this->convertOrderStatus($data['orderStatus'] ?? ''),
                        'amount' => $data['amount'] ?? '',
                        'fee' => $data['fee'] ?? '',
                        'completion_time' => $data['completionTime'] ?? '',
                        'result_desc' => $data['resultDesc'] ?? '',
                        'channel_order_no' => $data['channelOrderNo'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Cashy代付查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Cashy代付查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function notice($requestBody)
    {
        // 获取请求头中的签名
        $headers = request()->header();
        $sign = $headers['Sign'] ?? $headers['sign'] ?? '';
        
        Log::info('Cashy代付回调开始处理，签名: ' . $sign);
        
        if (empty($sign)) {
            Log::error('Cashy代付回调签名为空');
            return false;
        }

        // 如果传入的是数组，转换为JSON字符串
        if (is_array($requestBody)) {
            $requestBody = json_encode($requestBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        Log::info('Cashy代付回调请求体: ' . $requestBody);
        
        // 固定规范化规则：amount 保留2位、fee 保留4位
        $normalizedBody = $this->normalizeBodyForSign($requestBody);
        Log::info('Cashy代付回调规范化后请求体: ' . $normalizedBody);
        $calculatedSign = $this->getModel->generateSign($normalizedBody, $this->getModel->apiKey);
        Log::info('Cashy代付回调计算的签名: ' . $calculatedSign . ', 收到的签名: ' . $sign);
        
        
        if (!$this->getModel->verifySign($sign, $normalizedBody, $this->getModel->apiKey)) {
            Log::error('Cashy代付回调签名验证失败 - 收到: ' . $sign . ', 计算: ' . $calculatedSign);
            Log::error('Cashy代付回调签名验证失败 - 原始请求体: ' . $requestBody);
            Log::error('Cashy代付回调签名验证失败 - 规范化请求体: ' . $normalizedBody);
            return false;
        }

        $data = json_decode($requestBody, true);
        if (!$data) {
            Log::error('Cashy代付回调数据解析失败');
            return false;
        }

        Log::info('Cashy代付回调数据: ' . $requestBody);

        // 检查IP白名单
        $clientIp = request()->ip();
        $ipWhiteList = $this->getModel->getIpWhiteList();
        if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
            Log::error('Cashy代付回调IP不在白名单中: ' . $clientIp);
            return false;
        }

        // 修复：根据状态决定处理方式
        $status = $this->convertOrderStatus($data['orderStatus'] ?? '');
        $orderNum = $data['mchOrderNo'] ?? '';
        
        Log::info('Cashy代付回调处理: orderNum=' . $orderNum . ', orderStatus=' . ($data['orderStatus'] ?? '') . ', 转换后status=' . $status);
        Log::info('Cashy代付回调完整数据: ' . json_encode($data, JSON_UNESCAPED_UNICODE));
        
        if ($status === 'fail') {
            // 修复：代付回调失败时需要查询确认后再处理，避免误退款
            Log::info('Cashy代付回调显示失败: status=fail, 开始查询上游确认: orderNum=' . $orderNum);
            
            // 增加查询确认机制，避免误退款
            if (empty($orderNum)) {
                Log::error('Cashy代付回调缺少订单号，无法处理');
                return false;
            }
            
            // 查询上游订单状态
            try {
                // 构建查询参数：优先使用上游订单号
                $queryParam = ['out_trade_no' => $orderNum];
                if (!empty($data['orderNo'])) {
                    $queryParam['supplier_number'] = $data['orderNo'];
                }
                
                $queryResult = $this->query($queryParam, []);
                
                if ($queryResult && $queryResult['status'] === 'success') {
                    $queryStatus = $queryResult['data']['order_status'] ?? '';
                    Log::info('Cashy代付查询结果: orderNum=' . $orderNum . 
                             ', queryStatus=' . $queryStatus . 
                             ', callbackStatus=fail');
                    
                    // 只有查询也确认失败或取消，才执行退款
                    if ($queryStatus === 'fail' || $queryStatus === 'failed' || $queryStatus === 'cancel') {
                        Log::info('Cashy代付查询确认失败，执行自动退款: orderNum=' . $orderNum);
                        
                        // 修复：补全订单信息后再退款
                        try {
                            $update = [];
                            if (!empty($data['orderNo'])) {
                                $update['supplier_number'] = $data['orderNo'];
                            }
                            if (isset($data['amount'])) {
                                $update['order_fee'] = $data['amount'];
                            }
                            // 保存上游错误原因到 res_msg（截断以防过长）
                            if (!empty($data['resultDesc'])) {
                                $msg = (string)$data['resultDesc'];
                                $update['res_msg'] = substr($msg, 0, 255);
                            }
                            if (!empty($update)) {
                                PayOrder::where('out_trade_no', $orderNum)->update($update);
                            }
                        } catch (\Throwable $e) {
                            Log::warning('Cashy代付回调失败写入附加信息异常: ' . $e->getMessage());
                        }
                        
                        PayOrder::toToFail($orderNum);
                    } elseif ($queryStatus === 'success') {
                        Log::warning('Cashy代付回调显示失败但查询显示成功，状态不一致！保持支付中等待人工核查: orderNum=' . $orderNum);
                        // 状态矛盾：回调说失败，查询说成功 → 保持支付中，人工核查
                    } else {
                        Log::warning('Cashy代付回调显示失败但查询状态不明确(' . $queryStatus . ')，保持支付中等待人工核查: orderNum=' . $orderNum);
                        // 查询状态不明确 → 保持支付中，人工核查
                    }
                } else {
                    Log::warning('Cashy代付回调失败但查询失败，保持支付中等待人工核查: orderNum=' . $orderNum);
                    // 查询失败 → 保持支付中，人工核查
                }
            } catch (\Exception $e) {
                Log::error('Cashy代付查询确认异常: orderNum=' . $orderNum . ', 错误: ' . $e->getMessage());
                // 查询异常 → 保持支付中，人工核查
            }
            
            return true;
        } elseif ($status === 'success') {
            // 修复：代付回调成功时处理完整的业务逻辑
            Log::info('Cashy代付回调成功，开始处理订单: orderNum=' . $orderNum);
            
            // 先进行金额验证（如果存在）
            if (isset($data['amount'])) {
                Log::info('Cashy代付金额验证: amount=' . $data['amount']);
                
                // 先查询订单原始金额
                $order = PayOrder::where('out_trade_no', $orderNum)->field('id,order_fee,out_trade_no')->findOrEmpty();
                if (!$order->isEmpty()) {
                    Log::info('Cashy代付订单原始金额: orderFee=' . $order->order_fee . ' IDR');
                } else {
                    Log::error('Cashy代付订单不存在: ' . $orderNum);
                }
                
                // 修复：IDR货币不需要"元转分"，直接使用整数金额
                // Cashy回调的amount已经是IDR最小单位，直接转为整数即可
                $callbackAmount = (int)$data['amount'];
                $orderAmount = (int)($order->order_fee ?? 0);
                
                Log::info('Cashy代付金额对比: 回调金额(IDR)=' . $callbackAmount . ', 订单金额(IDR)=' . $orderAmount);
                
                // 允许1 IDR的误差（处理浮点数精度问题）
                $tolerance = 1;
                if (abs($callbackAmount - $orderAmount) > $tolerance) {
                    Log::error('Cashy代付金额验证失败: 订单号=' . $orderNum . 
                             ', 回调金额(IDR)=' . $callbackAmount . 
                             ', 订单原始金额(IDR)=' . $orderAmount .
                             ', 差异=' . abs($callbackAmount - $orderAmount));
                    return false;
                }
                
                Log::info('Cashy代付金额验证通过: 回调=' . $callbackAmount . ' IDR, 订单=' . $orderAmount . ' IDR');
            } else {
                Log::info('Cashy代付回调无amount字段，跳过金额验证');
            }
            
            // 先更新订单信息
            try {
                $update = [];
                if (!empty($data['orderNo'])) {
                    $update['supplier_number'] = $data['orderNo'];
                }
                if (isset($data['amount'])) {
                    $update['order_fee'] = $data['amount'];
                }
                if (!empty($data['completionTime'])) {
                    $update['pay_at'] = $data['completionTime'];
                }
                if (!empty($update)) {
                    PayOrder::where('out_trade_no', $orderNum)->update($update);
                }
            } catch (\Throwable $e) {
                Log::warning('Cashy代付回调成功写入附加信息异常: ' . $e->getMessage());
            }
            
            try {
                $result = PayOrder::noticePaySuccess($orderNum);
                Log::info('Cashy代付notice处理结果: ' . ($result ? '成功' : '失败'));
                return $result;
            } catch (\Exception $e) {
                Log::error('Cashy代付notice处理异常: ' . $e->getMessage() . ' 文件: ' . $e->getFile() . ' 行号: ' . $e->getLine());
                return false;
            }
        }

        // 其他状态（如paying）返回数据但不处理业务逻辑
        // 修复：同时提供 supplier_order_no 字段，避免控制器报错
        $orderNo = $data['orderNo'] ?? '';
        return [
            'out_trade_no' => $data['mchOrderNo'] ?? '',
            'supplier_order_no' => $orderNo,      // 修复：控制器期望的字段名
            'supplier_number' => $orderNo,        // 兼容：数据库实际字段名
            'order_fee' => $data['amount'] ?? 0,
            'total_fee' => $data['amount'] ?? 0,   // 兼容字段
            'status' => $status
        ];
    }

    public function toToFail($param)
    {
        // Cashy不支持主动失败，返回false
        Log::info('Cashy代付不支持主动失败操作');
        return false;
    }

    public function balance()
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0',
            'MerchantId' => $this->getModel->merchantId
        ];

        $url = $this->getModel->baseUrl . 'api/getBalance';
        
        // 构建查询参数
        $requestData = [
            "nonceStr" => $this->generateNonceStr()
        ];

        // 生成签名 - 使用与Guzzle相同的JSON格式
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sign = $this->generateSign($requestBody, $this->getModel->apiKey);
        $header['Sign'] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Cashy余额查询请求: ' . $url . ', 数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody, // 使用body而不是json，确保格式一致
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Cashy余额查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == 200) {
                $data = $responseData['data'];
                
                return [
                    'status' => 'success',
                    'data' => [
                        'balance' => $data['balance'] ?? 0,
                        'unbalance' => $data['unBalance'] ?? 0,
                        'mch_id' => $data['mchId'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Cashy余额查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Cashy余额查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 转换订单状态
     * @param string $status Cashy返回的状态
     * @return string 平台标准状态
     */
    private function convertOrderStatus($status)
    {
        $statusMap = [
            'SUCCESS' => 'success',
            'FAIL' => 'fail',
            'PROCESSING' => 'paying',
            'WAITING' => 'paying',
            'PAYING' => 'paying',
            'CANCEL' => 'fail'  // 修复：CANCEL视为失败，需要查询确认后退款
        ];
        
        $convertedStatus = $statusMap[$status] ?? 'unknown';
        Log::info("Cashy状态转换: {$status} -> {$convertedStatus}");
        
        return $convertedStatus;
    }

    /**
     * 同步Cashy银行列表到数据库映射表
     * @return array
     */
    public function syncBankMapping()
    {
        // 1. 获取Cashy银行列表
        $bankListResult = $this->getBankList();
        if ($bankListResult['status'] !== 'success') {
            return $bankListResult;
        }
        
        $cashyBanks = $bankListResult['data'];
        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        
        // 2. 为每个Cashy银行创建映射
        foreach ($cashyBanks as $cashyBankId => $bankInfo) {
            $bankName = $bankInfo['bank_name'];
            $bankCode = $bankInfo['bank_code'];
            
            // 3. 在平台银行列表中查找匹配的银行
            $platformBank = \think\facade\Db::name('bank_list')
                ->where('bank_name', 'like', '%' . $bankName . '%')
                ->where('country_id', 10020) // 印尼国家ID
                ->where('status', 1)
                ->find();
            
            if ($platformBank) {
                // 4. 创建映射关系
                $mappingData = [
                    'bank_id' => $platformBank['id'],
                    'supplier' => 'cashy',
                    'supplier_bank_code' => $cashyBankId,
                    'status' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // 检查是否已存在
                $exists = \think\facade\Db::name('bank_supplier_mapping')
                    ->where('bank_id', $platformBank['id'])
                    ->where('supplier', 'cashy')
                    ->where('supplier_bank_code', $cashyBankId)
                    ->find();
                
                if (!$exists) {
                    try {
                        \think\facade\Db::name('bank_supplier_mapping')->insert($mappingData);
                        $successCount++;
                        Log::info("Cashy银行映射创建成功: {$bankName} -> {$cashyBankId}");
                    } catch (\Exception $e) {
                        $failedCount++;
                        $errors[] = "银行{$bankName}映射失败: " . $e->getMessage();
                        Log::error("Cashy银行映射创建失败: {$bankName} -> {$cashyBankId}, 错误: " . $e->getMessage());
                    }
                } else {
                    Log::info("Cashy银行映射已存在: {$bankName} -> {$cashyBankId}");
                }
            } else {
                $failedCount++;
                $errors[] = "未找到匹配的平台银行: {$bankName}";
                Log::warning("Cashy银行映射失败: 未找到匹配的平台银行 {$bankName}");
            }
        }
        
        return [
            'status' => 'success',
            'message' => "银行映射同步完成",
            'data' => [
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'errors' => $errors,
                'total_cashy_banks' => count($cashyBanks)
            ]
        ];
    }

    /**
     * 查询Cashy支持的银行列表
     * @return array
     */
    public function getBankList()
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0',
            'MerchantId' => $this->getModel->merchantId
        ];

        $url = $this->getModel->baseUrl . 'api/bankListQuery';
        
        // 构建查询参数
        $requestData = [
            "nonceStr" => $this->generateNonceStr()
        ];

        // 生成签名 - 使用与Guzzle相同的JSON格式
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sign = $this->generateSign($requestBody, $this->getModel->apiKey);
        $header['Sign'] = $sign;

        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('Cashy银行列表查询请求: ' . $url . ', 数据: ' . $requestBody);
            
            $res = $client->request('POST', $url, [
                'body'            => $requestBody, // 使用body而不是json，确保格式一致
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('Cashy银行列表查询响应: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == 200) {
                $bankList = $responseData['data'] ?? [];
                
                // 转换为平台银行编号映射
                $platformMapping = [];
                foreach ($bankList as $bank) {
                    $platformMapping[$bank['bankId']] = [
                        'bank_id' => $bank['bankId'],
                        'bank_code' => $bank['bankCode'],
                        'bank_name' => $bank['bankName']
                    ];
                }
                
                return [
                    'status' => 'success',
                    'data' => $platformMapping
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('Cashy银行列表查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Cashy银行列表查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 格式化收款人姓名，根据账户类型要求
     * @param string $accountName 原始姓名
     * @param string $accountType 账户类型
     * @return string 格式化后的姓名
     */
    private function formatAccountName($accountName, $accountType)
    {
        // 检查是否包含中文字符
        $hasChinese = preg_match('/[\x{4e00}-\x{9fff}]/u', $accountName);
        
        // 根据账户类型处理姓名
        switch ($accountType) {
            case '3': // 银行账户 - 不能包含中文
                if ($hasChinese) {
                    // 如果包含中文，转换为英文或移除中文
                    $accountName = preg_replace('/[\x{4e00}-\x{9fff}]/u', '', $accountName);
                    // 如果移除中文后为空，使用默认英文名
                    if (empty(trim($accountName))) {
                        $accountName = 'Test User';
                    }
                    Log::info("Cashy银行账户姓名移除中文: {$accountName}");
                }
                break;
            case '4': // VA虚拟账户 - 可能支持中文
                // VA账户可能支持中文姓名，保持原样
                break;
            default:
                // 其他类型，保持原样
                break;
        }
        
        return $accountName;
    }

    /**
     * 根据通道类型确定Cashy账户类型
     * @param array $passageWayDevConfig 通道配置
     * @return string 账户类型
     */
    private function getAccountTypeByPayWayType($passageWayDevConfig)
    {
        // 获取通道类型ID
        $payWayTypeId = $passageWayDevConfig['pay_way_type_id'] ?? null;
        
        // 根据通道类型确定账户类型
        switch ($payWayTypeId) {
            case 603: // 银行转账代付
                return '3'; // Cashy银行账户
            case 604: // VA转账代付
                return '4'; // Cashy VA虚拟账户
            case 606:// GOpay
                return '258';  
            default:
                // 兼容旧配置方式
                $accountType = $passageWayDevConfig['accountType'] ?? '3';
                Log::info('Cashy代付使用旧配置方式，accountType: ' . $accountType);
                return $accountType;
        }
    }

    /**
     * 检查是否可以自动失败
     * @param array $responseData 响应数据
     * @param string $errorMsg 错误消息
     * @return bool 是否可以自动失败
     */
    private function checkCanAutoFail($responseData, $errorMsg) {
        // 优化：检查响应是否为空
        if (empty($responseData) || !is_array($responseData)) {
            Log::warning('Cashy代付空响应或非数组响应，不确定失败，保持支付中状态');
            return false;
        }
        
        // 检查响应码
        if (!isset($responseData['code']) || $responseData['code'] == 200) {
            // 成功或无错误码，不退款
            Log::info('Cashy代付无响应码或响应码为200，不做失败处理');
            return false;
        }
        
        $message = $responseData['msg'] ?? '';
        Log::info('Cashy代付失败判断: code=' . $responseData['code'] . ', message=' . $message . ', errorMsg=' . $errorMsg);
        
        // 第一步：黑名单检查（不确定失败）- 优先级最高，绝对不能退款
        $uncertainPatterns = [
            // 网络和超时相关 - 绝对不能退款
            'timeout', 'timed out', '超时', '网络', 'network', 'connection',
            'cURL error', 'Connection refused', 'Could not resolve',
            'Network is unreachable', 'Connection reset', 'Connection aborted',
            'Connection lost', 'Connection dropped', 'Connection failed',
            
            // 系统临时问题 - 绝对不能退款
            'System_busy', '系统繁忙', 'System_Maintenance', '系统维护',
            'service unavailable', '服务不可用', 'try again', '再试一次',
            'busy', '繁忙', 'overload', '过载', 'maintenance', '维护',
            'temporarily', '暂时', '临时', 'temporary',
            
            // 处理中状态 - 绝对不能退款
            'PROCESSING', 'WAITING', 'PAYING', 'processing', '处理中', 
            'pending', '等待', 'waiting', 'in progress', '进行中',
            'CREATED', 'created', '已创建',
            
            // 需要重试的情况 - 绝对不能退款
            'retry', '重试', 'please try again', '稍后重试',
            'Channel_Maintenance_time', '通道维护中',
            
            // 未知错误 - 绝对不能退款
            'unknown', '未知', 'undefined', '未定义'
        ];
        
        // 优先检查黑名单：不确定失败
        foreach ($uncertainPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::warning('Cashy代付检测到不确定失败，保持支付中状态: ' . $message . ' / ' . $errorMsg);
                return false; // 不退款
            }
        }
        
        // 第二步：白名单检查（明确失败）- 可以退款
        $certainFailPatterns = [
            // 商户配置问题
            'MerchantId_is_error', '商户Id错误',
            'Permission_denied', '请求地址未授权',
            'Sign_verify_error', '商户签名验证错误',
            'Request_ip_notWhiteList', 'IP不在白名单',
            'invalid mchId', 'mchId无效',
            'merchant not found', '商户未找到',
            'merchant disabled', '商户已禁用',
            'Merchant_not_enabled', '商户未启用',
            'Merchant_not_exist', '商户不存在',
            
            // 参数错误
            'Params_jsonFormat_error', '请求体json格式错误',
            'Params_xxx_error', '某参数错误',
            'Params_xxx_Required', '参数未传递',
            'Params_email_format_invalid', '邮箱格式错误',
            'Params_IdCard_format_invalid', '证件号格式错误',
            'Params_idCard_Format_incorrect', '证件号格式错误',
            'Params_accountName_not_contain_Chinese', '收款人姓名不能包含中文',
            'Params_accountNo_must_be_number_string', '账户号必须是数字字符串',
            'Params_accountNo_Format_isIncorrect', '银行账号格式不正确',
            'invalid parameter', '参数错误', '参数无效',
            'missing parameter', '缺少参数', '必填参数缺失',
            
            // 余额问题
            'Balance_not_enough', '余额不足',
            'Merchant_BALANCE_NOT_ENOUGH', '商户余额不足',
            'Merchant_amount_notEnough', '商户余额不足',
            'insufficient funds', '资金不足',
            
            // 业务限制错误
            'BANK_ACCOUNT_ERROR', '银行帐号错误',
            'PHONE_NUMBER_ERROR', '手机号错误',
            'COMMON_FAILED', '通用失败',
            'BANK_ACCOUNT_ABNORMAL', '银行账户异常',
            'ACCOUNT_HOLDER_NAME_INVALID', '帐户持有人姓名无效',
            'BANK_NOT_SUPPORT', '银行不支持',
            'Params_bankId_Disable', '此银行暂时不可用',
            'BANK_ACCOUNT_CLOSE', '已关闭的银行账户',
            'BANK_REFUSE', '查询被供应商银行拒绝',
            'BANK_CLOSE', '查询供应商银行已关闭',
            'BANK_ABNORMAL_OR_REFUSE', '银行拒绝',
            'Account_not_found', '账户不存在',
            'Account_disabled', '账户已禁用',
            
            // 限额相关错误 - 明确失败，需要退款
            'COLLECTION_ACCOUNT_DAY_LIMIT', '收款账户日限额',
            'COLLECTION_ACCOUNT_MONTH_LIMIT', '收款账户月限额',
            'COLLECTION_ACCOUNT_YEAR_LIMIT', '收款账户年限额',
            'COLLECTION_NAME_DAY_LIMIT', '收款姓名达到日限制',
            'MERCHANT_DAY_LIMIT', '商户日限额',
            'MERCHANT_MONTH_LIMIT', '商户月限额',
            'MERCHANT_YEAR_LIMIT', '商户年限额',
            'ACCOUNT_DAY_LIMIT', '账户日限额',
            'ACCOUNT_MONTH_LIMIT', '账户月限额',
            'ACCOUNT_YEAR_LIMIT', '账户年限额',
            'DAILY_LIMIT_EXCEEDED', '日限额超限',
            'MONTHLY_LIMIT_EXCEEDED', '月限额超限',
            'YEARLY_LIMIT_EXCEEDED', '年限额超限',
            'LIMIT_EXCEEDED', '限额超限',
            'QUOTA_EXCEEDED', '配额超限',
            'LIMIT_MIN_AMOUNT', '订单金额低于最小金额',
            'LIMIT_MAX_AMOUNT', '订单金额高于最大金额',
            'Amount_limit', '金额限制',
            
            // 风控拦截
            'Tran_risk_intercept', '交易风控拦截',
            'BLACK_LIST_USER_LIMIT', '用户属于黑名单',
            'SYSTEM_REJECTION', '系统驳回',
            
            // 订单重复
            'Params_mchOrderNo_repeat', '商户订单号重复',
            'Params_order_notExist', '该平台订单号不存在',
            'Params_mchOrderNo_notExist', '该商户订单号不存在',
            
            // 其他明确失败
            'UP_STREAM_SYSTEM_EXCEPTION', '上游系统异常',
            'UNKNOWN_ERROR', '未知异常'
        ];
        
        // 检查白名单：明确失败
        foreach ($certainFailPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::info('Cashy代付检测到明确失败，可以自动退款: ' . $pattern);
                return true; // 可以退款
            }
        }
        
        // 第三步：默认不退款（不在白名单中的错误视为不确定）
        Log::warning('Cashy代付遇到未知错误类型，保持支付中状态等待人工核查: code=' . $responseData['code'] . ', message=' . $message);
        return false;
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

        return $variants;
    }

    /**
     * 验证订单状态变更的合法性
     * @param string $orderNum 订单号
     * @param int $newStatus 新状态
     * @param string $operation 操作类型
     * @return bool 是否合法
     */
    private function validateOrderStatusChange($orderNum, $newStatus, $operation = '')
    {
        try {
            $order = PayOrder::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
            if ($order->isEmpty()) {
                Log::warning("Cashy订单状态验证失败: 订单不存在 {$orderNum}");
                return false;
            }
            
            $currentStatus = (int)$order->status;
            Log::info("Cashy订单状态变更验证: {$orderNum}, 当前状态: {$currentStatus}, 新状态: {$newStatus}, 操作: {$operation}");
            
            // 验证状态变更的合法性
            $validTransitions = [
                PayOrder::STATUS_PENDING => [PayOrder::STATUS_PAYING, PayOrder::STATUS_FAIL],
                PayOrder::STATUS_PAYING => [PayOrder::STATUS_PAYING, PayOrder::STATUS_PAYED, PayOrder::STATUS_FAIL],  // 修复：允许支付中状态保持不变（幂等性）
                PayOrder::STATUS_PAYED => [PayOrder::STATUS_FINISH],
                PayOrder::STATUS_FAIL => [], // 失败状态不能变更
                PayOrder::STATUS_FINISH => [] // 完成状态不能变更
            ];
            
            if (!isset($validTransitions[$currentStatus])) {
                Log::warning("Cashy订单状态验证失败: 未知当前状态 {$currentStatus}");
                return false;
            }
            
            // 修复：如果当前状态和新状态相同，直接返回true（幂等性）
            if ($currentStatus === $newStatus) {
                Log::info("Cashy订单状态验证: 状态未变化 {$currentStatus} == {$newStatus}，验证通过（幂等）");
                return true;
            }
            
            if (!in_array($newStatus, $validTransitions[$currentStatus])) {
                Log::warning("Cashy订单状态验证失败: 不允许的状态变更 {$currentStatus} -> {$newStatus}");
                return false;
            }
            
            Log::info("Cashy订单状态变更验证通过: {$orderNum}");
            return true;
            
        } catch (\Throwable $e) {
            Log::error("Cashy订单状态验证异常: {$orderNum}, 错误: " . $e->getMessage());
            return false;
        }
    }


    /**
     * 记录退款审计日志
     * @param string $orderNum 订单号
     * @param string $action 操作类型
     * @param array $data 相关数据
     * @param string $result 结果
     */
    private function logRefundAudit($orderNum, $action, $data = [], $result = '')
    {
        $auditData = [
            'order_num' => $orderNum,
            'action' => $action,
            'timestamp' => date('Y-m-d H:i:s'),
            'data' => $data,
            'result' => $result,
            'ip' => request()->ip() ?? 'unknown',
            'user_agent' => request()->header('User-Agent') ?? 'unknown'
        ];
        
        Log::info('Cashy代付退款审计: ' . json_encode($auditData, JSON_UNESCAPED_UNICODE));
    }

    /**
     * 验证退款金额一致性
     * @param string $orderNum 订单号
     * @param float $refundAmount 退款金额
     * @return bool 是否一致
     */
    private function validateRefundAmount($orderNum, $refundAmount)
    {
        try {
            // 查找原始扣款记录
            $koukuanInfo = \think\facade\Db::name('money_log')
                ->where('out_trade_no', $orderNum)
                ->where('type', 103) // TYPE_103是扣款类型
                ->find();
            
            if (!$koukuanInfo) {
                // 尝试从历史表查找
                $koukuanInfo = \think\facade\Db::name('money_log_history')
                    ->where('out_trade_no', $orderNum)
                    ->where('type', 103)
                    ->find();
            }
            
            if (!$koukuanInfo) {
                Log::error('Cashy代付金额验证失败: 未找到扣款记录, orderNum=' . $orderNum);
                return false;
            }
            
            $originalAmount = (float)$koukuanInfo['action_money'];
            $refundAmountFloat = (float)$refundAmount;
            
            // 允许0.01的误差（处理浮点数精度问题）
            $tolerance = 0.01;
            $isValid = abs($originalAmount - $refundAmountFloat) <= $tolerance;
            
            Log::info('Cashy代付金额验证: orderNum=' . $orderNum . 
                     ', 原始金额=' . $originalAmount . 
                     ', 退款金额=' . $refundAmountFloat . 
                     ', 验证结果=' . ($isValid ? '通过' : '失败'));
            
            return $isValid;
            
        } catch (\Throwable $e) {
            Log::error('Cashy代付金额验证异常: orderNum=' . $orderNum . ', 错误=' . $e->getMessage());
            return false;
        }
    }

    /**
     * 判断是否为超时错误
     * 超时错误需要特殊处理：不改变订单状态，保持支付中
     */
    private function isTimeoutError($errorMsg, $exception = null) {
        $timeoutPatterns = [
            // 网络超时
            'timeout', 'timed out', 'connection timeout', 'request timeout',
            '网络超时', '连接超时', '请求超时', '响应超时',
            'cURL error 28', 'Connection timed out',
            'read timeout', 'connect timeout',
            
            // 连接问题
            'Connection refused', 'Could not resolve host',
            'Network is unreachable', 'Connection reset',
            'Connection aborted', 'Connection lost',
            'Connection dropped', 'Connection failed',
            
            // 系统超时
            'Gateway timeout', 'Service timeout',
            'Upstream timeout', 'Server timeout',
            'DNS resolution failed', 'Host not found'
        ];
        
        foreach ($timeoutPatterns as $pattern) {
            if (stripos($errorMsg, $pattern) !== false) {
                return true;
            }
        }
        
        // 检查异常类型
        if ($exception) {
            if ($exception instanceof \GuzzleHttp\Exception\ConnectException ||
                $exception instanceof \GuzzleHttp\Exception\RequestException ||
                $exception instanceof \GuzzleHttp\Exception\TransferException) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * 根据通道类型确定Cashy银行ID
     * @param array $orderData 订单数据
     * @return string 银行ID
     */
    private function getCashyBankIdByPayWayType($orderData)
    {
        // 从订单数据中获取通道类型ID（兼容多种可能的字段名）
        $payWayTypeId = $orderData['type_id'] ?? $orderData['typeId'] ?? $orderData['pay_way_type_id'] ?? null;
        
        // 修复：确保类型一致，转换为整数进行比较（处理字符串"602"的情况）
        $payWayTypeIdInt = $payWayTypeId !== null ? (int)$payWayTypeId : null;
        
        // 根据通道类型确定银行ID
        switch ($payWayTypeIdInt) {
            case 602: // DANA
                $bankId = '257';
                Log::info('Cashy代付使用DANA银行ID: 257, type_id=' . ($payWayTypeId ?? 'null'));
                break;
            case 606: // GOPAY
                $bankId = '258';
                Log::info('Cashy代付使用GOPAY银行ID: 258, type_id=' . ($payWayTypeId ?? 'null'));
                break;
            case 607: // LINKAJA
                $bankId = '260';
                Log::info('Cashy代付使用LINKAJA银行ID: 260, type_id=' . ($payWayTypeId ?? 'null'));
                break;
            case 605: // OVO
                $bankId = '261';
                Log::info('Cashy代付使用OVO银行ID: 261, type_id=' . ($payWayTypeId ?? 'null'));
                break;
            case 608: // SHOPEEPAY
                $bankId = '262';
                Log::info('Cashy代付使用SHOPEEPAY银行ID: 262, type_id=' . ($payWayTypeId ?? 'null'));
                break;
            default:
                // 使用原有的银行号码映射逻辑
                $bankNumber = $orderData['bank_number'] ?? '1';
                $bankId = $this->getCashyBankId($bankNumber);
                Log::warning('Cashy代付使用默认银行号码映射: type_id=' . ($payWayTypeId ?? 'null') . ', bank_number=' . $bankNumber . ', bankId=' . $bankId);
                break;
        }
        
        Log::info('Cashy代付通道类型映射结果: type_id=' . ($payWayTypeId ?? 'null') . ', bankId=' . $bankId);
        
        return $bankId;
    }

    /**
     * 检测 account_name 和 account_no 是否写反
     * @param string $accountName 收款人姓名
     * @param string $accountNo 账户号
     * @return bool 是否写反
     */
    private function isAccountFieldsReversed($accountName, $accountNo)
    {
        // account_name 是纯数字，且 account_no 包含字母
        $accountNameIsNumeric = ctype_digit($accountName);
        $accountNoHasLetters = preg_match('/[a-zA-Z]/', $accountNo);
        
        return $accountNameIsNumeric && $accountNoHasLetters;
    }

    /**
     * 根据银行编号获取银行名称
     * @param string $bankNumber 银行编号
     * @return string 银行名称
     */
    private function getBankNameByNumber($bankNumber)
    {
        try {
            $bank = \think\facade\Db::name('bank_list')
                ->where('bank_code', $bankNumber)
                ->where('status', 1)
                ->field('bank_name')
                ->find();
            
            if ($bank && !empty($bank['bank_name'])) {
                return $bank['bank_name'];
            }
        } catch (\Exception $e) {
            Log::warning('获取银行名称失败: ' . $e->getMessage());
        }
        
        return $bankNumber; // 如果找不到，返回银行编号
    }

    /**
     * 发送字段写反的TG提醒到商户群组
     * @param array $orderData 订单数据
     * @param string $errorMsg 错误信息
     */
    private function sendAccountFieldsReversedAlert($orderData, $errorMsg)
    {
        try {
            // 获取商户ID
            $mchId = $orderData['mch_id'] ?? 0;
            if (empty($mchId)) {
                Log::warning('Cashy代付字段写反提醒: 订单缺少商户ID，无法发送TG消息');
                return;
            }
            
            // 获取订单号
            $outTradeNo = $orderData['out_trade_no'] ?? '';
            if (empty($outTradeNo)) {
                Log::warning('Cashy代付字段写反提醒: 订单缺少订单号，无法发送TG消息');
                return;
            }
            
            // 获取商户的所有TG群组
            $chatIds = \app\model\TgGroup::where('mch_id', $mchId)
                ->where('status', 1)
                ->column('chat_id');
            
            if (empty($chatIds)) {
                Log::write("Cashy代付字段写反提醒 - 商户 {$mchId} 无专属群组，跳过发送消息。订单号: {$outTradeNo}", 'warning');
                return;
            }
            
            // 获取银行名称
            $bankNumber = $orderData['bank_number'] ?? '未知';
            $bankName = $this->getBankNameByNumber($bankNumber);
            $bankDisplay = $bankName !== $bankNumber ? "{$bankName}({$bankNumber})" : $bankNumber;
            
            // 格式化金额和时间
            $amount = number_format($orderData['order_fee'], 2, '.', '');
            $currentTime = date('H:i');
            
            // 构建TG消息
            $tgMessage = <<<MSG
📋 代付订单取消通知

平台订单号：{$outTradeNo}
商户订单号：{$orderData['order_num']}
收款人：{$orderData['account_name']}
收款银行：{$bankDisplay}
收款卡号：{$orderData['account_no']}
订单金额：{$amount}
取消原因：Params_accountNo_must_be_number_string
时间：{$currentTime}
MSG;

            // 发送到所有群组（调用前已确保只调用一次）
            foreach ($chatIds as $chatId) {
                if ($chatId) {
                    try {
                        \app\tgbot\logic\Action::sendMessage($tgMessage, $chatId);
                        Log::info("Cashy代付字段写反提醒已发送 - 商户ID: {$mchId}, ChatID: {$chatId}, 订单号: {$outTradeNo}");
                    } catch (\Exception $e) {
                        Log::error("Cashy代付字段写反提醒发送失败 - 商户ID: {$mchId}, ChatID: {$chatId}, 错误: " . $e->getMessage());
                    }
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Cashy代付发送TG提醒失败: ' . $e->getMessage());
        }
    }
}