<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\ZeImpl;
use app\service\BankCodeConverter;
use Exception;
use think\facade\Log;

class ZePayImpl implements PayInterface
{
    /**
     * @var ZeImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 ZeImpl 处理
        }
        $this->getModel = new ZeImpl();
    }

    /**
     * 获取13位毫秒时间戳
     */
    private function getReqTime()
    {
        return (int)(microtime(true) * 1000);
    }

    /**
     * 获取ZEPAY银行代码（accountType）
     * @param string $bankNumber 平台银行编号
     * @return string|null ZEPAY银行代码，如果未找到映射则返回null
     */
    private function getZepayBankCode($bankNumber)
    {
        if (empty($bankNumber)) {
            return null;
        }
        
        // 使用统一的银行代码转换器
        $zepayBankCode = BankCodeConverter::convert($bankNumber, 'zepay');
        
        if ($zepayBankCode) {
            Log::info("ZEPAY银行映射成功: 平台编号{$bankNumber} -> ZEPAY银行代码{$zepayBankCode}");
            return $zepayBankCode;
        }
        
        // 如果没有映射，记录警告
        Log::warning("ZEPAY银行映射失败: 平台编号{$bankNumber} 未找到映射");
        return null;
    }

    /**
     * 根据type_id获取ZEPAY账户类型（accountType）
     * @param int|null $typeId 通道类型ID
     * @param string $bankNumber 平台银行编号（用于银行转账时获取具体银行代码）
     * @return string ZEPAY账户类型（钱包类型返回code，银行类型返回code）
     */
    private function getAccountTypeByTypeId($typeId, $bankNumber = '')
    {
        // 电子钱包类型：返回钱包的code作为accountType
        $walletTypeIds = [602, 605, 606, 607, 608]; // DANA, OVO, GOPAY, LINKAJA, SHOPEEPAY
        
        if ($typeId !== null && in_array((int)$typeId, $walletTypeIds)) {
            $walletCode = $this->getZepayWalletCode($typeId);
            if (!empty($walletCode)) {
                Log::info("ZEPAY代付电子钱包类型: type_id={$typeId} -> accountType={$walletCode}");
                return $walletCode;
            }
        }
        
        // 银行转账类型：使用BankCodeConverter获取具体银行代码
        // 注意：typeId可能是字符串"603"或整数603，需要类型转换比较
        if ((int)$typeId === 603) {
            if (!empty($bankNumber)) {
                $zepayBankCode = $this->getZepayBankCode($bankNumber);
                if ($zepayBankCode) {
                    Log::info("ZEPAY代付银行转账类型: type_id={$typeId}, bank_number={$bankNumber} -> accountType={$zepayBankCode}");
                    return $zepayBankCode;
                } else {
                    // 记录详细的调试信息
                    Log::warning("ZEPAY代付银行转账类型但getZepayBankCode返回null: type_id={$typeId}, bank_number={$bankNumber}");
                }
            } else {
                Log::warning("ZEPAY代付银行转账类型但bankNumber为空: type_id={$typeId}");
            }
            // 如果没有找到银行映射，抛出异常而不是返回无效值
            $errorMsg = "ZEPAY代付银行转账类型但未找到银行映射: type_id={$typeId}, bank_number={$bankNumber}";
            Log::error($errorMsg);
            throw new Exception($errorMsg);
        }
        
        // 其他类型或未指定：尝试从bankNumber获取银行代码
        if (!empty($bankNumber)) {
            $zepayBankCode = $this->getZepayBankCode($bankNumber);
            if ($zepayBankCode) {
                Log::info("ZEPAY代付通过bank_number获取账户类型: bank_number={$bankNumber} -> accountType={$zepayBankCode}");
                return $zepayBankCode;
            }
        }
        
        // 默认值
        Log::warning("ZEPAY代付未确定账户类型: type_id=" . ($typeId ?? 'null') . ", bank_number={$bankNumber}, 使用默认值00000");
        return '00000';
    }

    /**
     * 根据type_id获取ZEPAY钱包code（用于accountType）
     * @param int|null $typeId 通道类型ID
     * @return string ZEPAY钱包code
     */
    private function getZepayWalletCode($typeId)
    {
        if ($typeId === null) {
            return '';
        }
        
        // 电子钱包类型ID到ZEPAY钱包code的映射
        $walletCodeMap = [
            602 => '1002106',  // DANA
            605 => '1002107',  // OVO
            606 => '1002105',  // GOPAY
            607 => '1002102',  // LINKAJA
            608 => '1002103',  // SHOPEEPAY
        ];
        
        $typeIdInt = (int)$typeId;
        if (isset($walletCodeMap[$typeIdInt])) {
            $walletCode = $walletCodeMap[$typeIdInt];
            Log::info("ZEPAY代付电子钱包code映射: type_id={$typeId} -> code={$walletCode}");
            return $walletCode;
        }
        
        return '';
    }

    /**
     * 根据type_id获取ZEPAY钱包name（用于bankName）
     * @param int|null $typeId 通道类型ID
     * @return string ZEPAY钱包name
     */
    private function getZepayWalletName($typeId)
    {
        if ($typeId === null) {
            return '';
        }
        
        // 电子钱包类型ID到ZEPAY钱包name的映射
        $walletNameMap = [
            602 => 'DANA',      // DANA
            605 => 'OVO',       // OVO
            606 => 'GOPAY',     // GOPAY
            607 => 'LINKAJA',   // LINKAJA
            608 => 'SHOPEEPAY', // SHOPEEPAY
        ];
        
        $typeIdInt = (int)$typeId;
        if (isset($walletNameMap[$typeIdInt])) {
            $walletName = $walletNameMap[$typeIdInt];
            Log::info("ZEPAY代付电子钱包name映射: type_id={$typeId} -> name={$walletName}");
            return $walletName;
        }
        
        return '';
    }

    /**
     * 获取ZEPAY银行名称（bankName）
     * @param string $bankNumber 平台银行编号
     * @return string ZEPAY银行名称
     */
    private function getZepayBankName($bankNumber)
    {
        if (empty($bankNumber)) {
            return '';
        }
        
        // 根据平台银行编号获取ZEPAY银行名称
        // 使用BankCodeConverter中的cb字段（通常包含银行名称）
        // 或者根据bankNumber映射到ZEPAY银行列表中的name值
        
        $bankNameMap = [
            'BRI' => 'BANK BRI',
            'BNI' => 'BANK BNI',
            'BCA' => 'BANK BCA',
            'MANDIRI' => 'MANDIRI',
            'CIMB' => 'BANK CIMB NIAGA',
            'DANAMON' => 'BANK DANAMON',
            'PERMATA' => 'PERMATA BANK',
            'MAYBANK' => 'BANK MAYBANK',
            'PANIN' => 'BANK PANIN',
            'UOB' => 'BANK UOB INDONESIA',
            'BSM' => 'BANK SYARIAH MANDIRI',
            'NISP' => 'BANK NISP',
            'CITIBANK' => 'CITIBANK',
            'DBS' => 'BANK DBS INDONESIA',
            'MAYAPADA' => 'BANK MAYAPADA',
            'MEGA' => 'BANK MEGA',
            'BUKOPIN' => 'BANK BUKOPIN',
            // 可以根据需要添加更多映射
        ];
        
        // 转换为大写以便匹配
        $bankNumberUpper = strtoupper(trim($bankNumber));
        
        if (isset($bankNameMap[$bankNumberUpper])) {
            $bankName = $bankNameMap[$bankNumberUpper];
            Log::info("ZEPAY银行名称映射: bank_number={$bankNumber} -> bankName={$bankName}");
            return $bankName;
        }
        
        // 如果找不到映射，记录警告
        Log::warning("ZEPAY银行名称映射失败: bank_number={$bankNumber} 未找到映射");
        return '';
    }

    public function create($orderData, $passageWayDevConfig = [])
    {
        // 从配置获取商户信息
        $mchNo = $this->getModel->mchNo ?: $passageWayDevConfig['mchNo'] ?? '';
        $appId = $this->getModel->appId ?: $passageWayDevConfig['appId'] ?? '';
        $apiKey = $this->getModel->apiKey ?: $passageWayDevConfig['apiKey'] ?? '';
        
        if (empty($mchNo) || empty($appId) || empty($apiKey)) {
            throw new Exception('ZEPAY商户配置不完整：mchNo、appId、apiKey不能为空');
        }
        
        $url = $this->getModel->baseUrl . '/api/transferOrder';
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        // 获取通道类型ID（从订单数据或配置中）
        $typeId = $orderData['type_id'] ?? $orderData['typeId'] ?? $passageWayDevConfig['type_id'] ?? $passageWayDevConfig['pay_way_type_id'] ?? null;
        
        // 获取银行编号（从订单数据或配置中）
        $bankNumber = $orderData['bank_number'] ?? $passageWayDevConfig['bank_number'] ?? '';
        
        // 记录调试信息
        Log::info("ZEPAY代付参数获取: type_id=" . ($typeId ?? 'null') . ", bank_number={$bankNumber}");
        
        // 根据type_id获取账户类型
        $accountType = $this->getAccountTypeByTypeId($typeId, $bankNumber);
        Log::info("ZEPAY代付账户类型获取: type_id=" . ($typeId ?? 'null') . ", bank_number={$bankNumber} -> accountType={$accountType}");
        
        // 如果配置中明确指定了accountType，优先使用配置中的值
        if (!empty($passageWayDevConfig['accountType'])) {
            $originalAccountType = $accountType;
            $accountType = $passageWayDevConfig['accountType'];
            Log::info("ZEPAY代付使用配置中的accountType: 原值={$originalAccountType}, 配置值={$accountType}");
        }
        
        // 获取bankName：如果是钱包类型，根据type_id自动获取钱包name；否则从配置或bankNumber获取
        $bankName = '';
        // 判断是否为钱包类型（通过检查accountType是否为钱包code）
        $isWalletType = in_array((int)$typeId, [602, 605, 606, 607, 608]);
        if ($isWalletType) {
            // 电子钱包类型：根据type_id自动获取钱包name（作为bankName）
            $bankName = $this->getZepayWalletName($typeId);
            Log::info("ZEPAY代付电子钱包自动获取bankName: type_id={$typeId} -> bankName={$bankName}");
        } else {
            // 银行转账类型：优先使用配置中的值，否则根据bankNumber自动获取
            $bankName = $passageWayDevConfig['bankName'] ?? '';
            if (empty($bankName) && !empty($bankNumber)) {
                $bankName = $this->getZepayBankName($bankNumber);
                Log::info("ZEPAY代付银行转账自动获取bankName: bank_number={$bankNumber} -> bankName={$bankName}");
            }
        }
        
        // 验证accountType和bankName（在请求发送前验证）
        if ($accountType === '00000' || $accountType === 'bank') {
            $errorMsg = "ZEPAY代付账户类型无效: type_id=" . ($typeId ?? 'null') . ", bank_number={$bankNumber}, accountType={$accountType}";
            Log::error($errorMsg);
            // 记录请求参数以便调试
            Log::error("ZEPAY代付验证失败时的请求参数: " . json_encode([
                'type_id' => $typeId,
                'bank_number' => $bankNumber,
                'accountType' => $accountType,
                'bankName' => $bankName,
                'passageWayDevConfig' => $passageWayDevConfig
            ], JSON_UNESCAPED_UNICODE));
            throw new Exception($errorMsg);
        }
        
        if (empty($bankName) && !$isWalletType) {
            $errorMsg = "ZEPAY代付银行名称未提供: accountType={$accountType}, bank_number={$bankNumber}";
            Log::error($errorMsg);
            // 记录请求参数以便调试
            Log::error("ZEPAY代付验证失败时的请求参数: " . json_encode([
                'type_id' => $typeId,
                'bank_number' => $bankNumber,
                'accountType' => $accountType,
                'bankName' => $bankName,
                'passageWayDevConfig' => $passageWayDevConfig
            ], JSON_UNESCAPED_UNICODE));
            throw new Exception($errorMsg);
        }
        
        // 记录最终使用的参数
        Log::info("ZEPAY代付最终参数: accountType={$accountType}, bankName={$bankName}");
        
        // 构建代付参数
        $requestData = [
            'mchNo' => $mchNo,
            'appId' => $appId,
            'mchOrderNo' => $orderData['out_trade_no'],
            'amount' => (int)$orderData['order_fee'], // 单位为分，不能带小数
            'currency' => $passageWayDevConfig['currency'] ?? 'IDR',
            'countryId' => $passageWayDevConfig['countryId'] ?? 10021,
            'payMethod' => 'ALL', // 固定写ALL
            'accountNo' => $orderData['account_no'],
            'accountType' => $accountType, // ZEPAY银行代码（从BankCodeConverter获取或配置提供）
            'accountName' => $orderData['account_name'],
            'bankName' => $bankName, // ZEPAY银行名称（从配置提供）
            'transferDesc' => $orderData['remark'] ?? '代付', // 不支持中文，同一账号连续转相同金额需要备注不一样
            'reqTime' => $this->getReqTime(),
            'version' => '1.0',
            'signType' => 'MD5'
        ];
        
        // 添加可选参数
        if (!empty($appApiDomain)) {
            $requestData['notifyUrl'] = $appApiDomain . "/supplier/Zepay/paynotifyUrl";
        }
        if (!empty($passageWayDevConfig['extParam'])) {
            $requestData['extParam'] = $passageWayDevConfig['extParam'];
        }
        
        // 生成签名
        $requestData['sign'] = $this->getModel->generateSign($requestData, $apiKey);
        
        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => json_encode($requestData, JSON_UNESCAPED_UNICODE),
            'supplier_key'     => $apiKey
        ]);
        
        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('ZEPAY代付请求: ' . $url . ', 数据: ' . json_encode($requestData, JSON_UNESCAPED_UNICODE));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('ZEPAY代付响应: ' . $responseBody);
            
            // 保存原始响应体，用于后续抛出异常时保持完整性
            $rawResponseBody = $responseBody;
            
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
                
                $orderStatus = $this->convertOrderStatus($data['state'] ?? '');
                
                // 更新订单信息
                $updateData = [
                    'supplier_resp' => $responseBody,
                    'supplier_number' => $data['transferId'] ?? '' // 使用正确的数据库字段名
                ];
                
                // 根据状态更新订单
                if ($orderStatus === 'success') {
                    $updateData['status'] = PayOrder::STATUS_PAYED;
                } else {
                    $updateData['status'] = PayOrder::STATUS_PAYING;
                }
                
                PayOrder::updateResq($orderData['id'], $updateData);
                
                Log::info('ZEPAY代付创建成功，返回成功响应: orderNum=' . $orderData['out_trade_no']);
                return [
                    'status' => 'success',
                    'data' => [
                        'transfer_id' => $data['transferId'] ?? '',
                        'order_status' => $orderStatus,
                        'amount' => $data['amount'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '未知错误';
                Log::error('ZEPAY代付失败: ' . $errorMsg . ' 完整响应: ' . $rawResponseBody);
                
                // 确保保存完整的原始响应体（无论是JSON还是form-urlencoded格式）
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $rawResponseBody, // 保存完整的原始响应
                    'res_msg' => substr($errorMsg, 0, 255)
                ]);
                
                // 检查是否为明确失败
                if ($this->checkCanAutoFail($responseData, $errorMsg)) {
                    // 明确失败：先查询订单状态确认失败，再执行失败处理
                    Log::info('ZEPAY代付明确失败，先查询订单状态确认: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
                    
                    try {
                        // 调用查询接口确认订单状态
                        $queryResult = $this->query([
                            'out_trade_no' => $orderData['out_trade_no']
                        ], $passageWayDevConfig);
                        
                        // 查询成功的情况
                        if (isset($queryResult['status']) && $queryResult['status'] === 'success') {
                            // 如果查询成功且订单状态为失败，执行失败处理
                            if (isset($queryResult['data']['order_status']) && $queryResult['data']['order_status'] === 'fail') {
                                Log::info('ZEPAY代付查询确认失败，执行失败处理: ' . $orderData['out_trade_no']);
                                PayOrder::markSupplierRespError($orderData['id'], $rawResponseBody);
                                PayOrder::toToFail($orderData['out_trade_no']);
                                throw new Exception('ZEPAY代付明确失败: ' . $errorMsg);
                            } else {
                                // 查询结果不是失败，可能是处理中或其他状态，保持支付中
                                Log::warning('ZEPAY代付查询结果不是失败状态，保持支付中: ' . $orderData['out_trade_no'] . ', 状态: ' . ($queryResult['data']['order_status'] ?? 'unknown'));
                                PayOrder::markSupplierRespError($orderData['id'], $rawResponseBody);
                                return [
                                    'status' => 'success',
                                    'message' => '订单已提交，等待上游处理',
                                    'uncertain' => true
                                ];
                            }
                        } else {
                            // 查询返回错误（可能是订单不存在），对于明确的参数错误，直接执行失败处理
                            $queryErrorMsg = $queryResult['message'] ?? '查询失败';
                            Log::info('ZEPAY代付查询返回错误（可能订单不存在），对于明确失败直接处理: ' . $orderData['out_trade_no'] . ', 查询错误: ' . $queryErrorMsg);
                            PayOrder::markSupplierRespError($orderData['id'], $rawResponseBody);
                            PayOrder::toToFail($orderData['out_trade_no']);
                            throw new Exception('ZEPAY代付明确失败: ' . $errorMsg);
                        }
                    } catch (Exception $queryEx) {
                        // 查询失败，如果查询异常不是业务异常，需要判断
                        if (stripos($queryEx->getMessage(), '明确失败') !== false) {
                            // 已经执行了失败处理，直接抛出
                            throw $queryEx;
                        }
                        
                        // 查询接口异常（网络问题等），保持支付中状态
                        Log::warning('ZEPAY代付查询接口异常（可能是网络问题），保持支付中状态: ' . $orderData['out_trade_no'] . ', 错误: ' . $queryEx->getMessage());
                        PayOrder::markSupplierRespError($orderData['id'], $rawResponseBody);
                        return [
                            'status' => 'success',
                            'message' => '订单已提交，查询异常，等待回调确认',
                            'uncertain' => true
                        ];
                    }
                } else {
                    // 不确定失败：保持支付中状态，等待回调或人工处理
                    Log::warning('ZEPAY代付不确定失败，保持支付中状态: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
                    PayOrder::markSupplierRespError($orderData['id'], $rawResponseBody);
                    return [
                        'status' => 'success',
                        'message' => '订单已提交，但上游返回不确定错误，等待回调确认',
                        'uncertain' => true,
                        'need_query' => true
                    ];
                }
            }
            
        } catch (Exception $e) {
            Log::error('ZEPAY代付请求异常: ' . $e->getMessage());
            
            // 特别注意：超时错误不能当做失败
            if ($this->isTimeoutError($e->getMessage(), $e)) {
                Log::warning('ZEPAY代付上游超时，请联系客服确认订单是否提交到银行: ' . $orderData['out_trade_no'] . ' 错误: ' . $e->getMessage());
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $e->getMessage(),
                    'res_msg' => '代付接口超时，需联系客服确认订单状态'
                ]);
                
                // 返回成功状态（虽然超时，但订单可能已创建）
                return [
                    'status' => 'success',
                    'message' => '订单已提交，等待上游处理',
                    'timeout' => true
                ];
            }
            
            PayOrder::markSupplierRespError($orderData['id'], $e->getMessage());
            throw $e;
        }
    }

    public function query($param, $passageWayDevConfig)
    {
        // 从配置获取商户信息
        $mchNo = $this->getModel->mchNo ?: $passageWayDevConfig['mchNo'] ?? '';
        $appId = $this->getModel->appId ?: $passageWayDevConfig['appId'] ?? '';
        $apiKey = $this->getModel->apiKey ?: $passageWayDevConfig['apiKey'] ?? '';
        
        if (empty($mchNo) || empty($appId) || empty($apiKey)) {
            return [
                'status' => 'error',
                'message' => 'ZEPAY商户配置不完整'
            ];
        }
        
        $url = $this->getModel->baseUrl . '/api/transfer/query';
        
        // 构建查询参数
        $requestData = [
            'mchNo' => $mchNo,
            'appId' => $appId,
            'reqTime' => $this->getReqTime(),
            'version' => '1.0',
            'signType' => 'MD5'
        ];
        
        // 优先使用转账订单号，否则使用商户订单号
        if (!empty($param['transferId'])) {
            $requestData['transferId'] = $param['transferId'];
        } else {
            $requestData['mchOrderNo'] = $param['out_trade_no'];
        }
        
        // 生成签名
        $requestData['sign'] = $this->getModel->generateSign($requestData, $apiKey);
        
        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('ZEPAY代付查询请求: ' . $url . ', 数据: ' . json_encode($requestData, JSON_UNESCAPED_UNICODE));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('ZEPAY代付查询响应: ' . $responseBody);
            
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
                        'success_time' => $data['successTime'] ?? '',
                        'channel_order_no' => $data['channelOrderNo'] ?? ''
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('ZEPAY代付查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('ZEPAY代付查询异常: ' . $e->getMessage());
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
        
        Log::info('ZEPAY代付回调开始处理，收到签名: ' . $sign);
        
        if (empty($sign)) {
            Log::error('ZEPAY代付回调签名为空');
            return false;
        }
        
        // 验证签名
        $apiKey = $this->getModel->apiKey;
        if (!$this->getModel->verifySign($sign, $param, $apiKey)) {
            Log::error('ZEPAY代付回调签名验证失败');
            return false;
        }
        
        // 检查IP白名单
        $clientIp = request()->ip();
        $ipWhiteList = $this->getModel->getIpWhiteList();
        if (!empty($ipWhiteList) && !in_array($clientIp, $ipWhiteList)) {
            Log::error('ZEPAY代付回调IP不在白名单中: ' . $clientIp);
            return false;
        }
        
        // 转换订单状态
        $state = $param['state'] ?? '';
        $orderStatus = $this->convertOrderStatus($state);
        $orderNum = $param['mchOrderNo'] ?? '';
        
        if ($orderStatus === 'fail') {
            // 代付回调失败
            Log::info('ZEPAY代付回调失败，开始查询上游确认: orderNum=' . $orderNum);
            
            // 查询上游订单状态确认
            try {
                $queryParam = ['out_trade_no' => $orderNum];
                if (!empty($param['transferId'])) {
                    $queryParam['transferId'] = $param['transferId'];
                }
                
                $queryResult = $this->query($queryParam, []);
                
                if ($queryResult && $queryResult['status'] === 'success') {
                    $queryStatus = $queryResult['data']['order_status'] ?? '';
                    
                    // 只有查询也确认失败，才执行退款
                    if ($queryStatus === 'fail') {
                        Log::info('ZEPAY代付查询确认失败，执行自动退款: orderNum=' . $orderNum);
                        
                        // 更新订单信息
                        try {
                            $update = [];
                            if (!empty($param['transferId'])) {
                                $update['supplier_number'] = $param['transferId']; // 使用正确的数据库字段名
                            }
                            if (isset($param['amount'])) {
                                $update['order_fee'] = $param['amount'];
                            }
                            if (!empty($param['errMsg'])) {
                                $update['res_msg'] = substr($param['errMsg'], 0, 255);
                            }
                            if (!empty($update)) {
                                PayOrder::where('out_trade_no', $orderNum)->update($update);
                            }
                        } catch (\Throwable $e) {
                            Log::warning('ZEPAY代付回调失败写入附加信息异常: ' . $e->getMessage());
                        }
                        
                        PayOrder::toToFail($orderNum);
                    }
                }
            } catch (\Exception $e) {
                Log::error('ZEPAY代付查询确认异常: orderNum=' . $orderNum . ', 错误: ' . $e->getMessage());
            }
            
            return true;
        } elseif ($orderStatus === 'success') {
            // 代付回调成功
            Log::info('ZEPAY代付回调成功，开始处理订单: orderNum=' . $orderNum);
            
            // 金额验证
            if (isset($param['amount'])) {
                $order = PayOrder::where('out_trade_no', $orderNum)->field('id,order_fee,out_trade_no')->findOrEmpty();
                if (!$order->isEmpty()) {
                    $callbackAmount = (int)$param['amount'];
                    $orderAmount = (int)($order->order_fee ?? 0);
                    
                    if (abs($callbackAmount - $orderAmount) > 1) {
                        Log::error('ZEPAY代付金额验证失败: 订单号=' . $orderNum . 
                                 ', 回调金额=' . $callbackAmount . 
                                 ', 订单原始金额=' . $orderAmount);
                        return false;
                    }
                }
            }
            
            // 更新订单信息
            try {
                $update = [];
                if (!empty($param['transferId'])) {
                    $update['supplier_number'] = $param['transferId']; // 使用正确的数据库字段名
                }
                if (isset($param['amount'])) {
                    $update['order_fee'] = $param['amount'];
                }
                if (!empty($param['successTime'])) {
                    $update['pay_at'] = date('Y-m-d H:i:s', $param['successTime'] / 1000);
                }
                if (!empty($update)) {
                    PayOrder::where('out_trade_no', $orderNum)->update($update);
                }
            } catch (\Throwable $e) {
                Log::warning('ZEPAY代付回调成功写入附加信息异常: ' . $e->getMessage());
            }
            
            try {
                $result = PayOrder::noticePaySuccess($orderNum);
                Log::info('ZEPAY代付notice处理结果: ' . ($result ? '成功' : '失败'));
                return $result;
            } catch (\Exception $e) {
                Log::error('ZEPAY代付notice处理异常: ' . $e->getMessage());
                return false;
            }
        }
        
        // 其他状态返回数据
        return [
            'out_trade_no' => $param['mchOrderNo'] ?? '',
            'transferId' => $param['transferId'] ?? '',
            'order_fee' => $param['amount'] ?? 0,
            'status' => $orderStatus
        ];
    }

    public function toToFail($param)
    {
        // ZEPAY不支持主动失败，返回false
        Log::info('ZEPAY代付不支持主动失败操作');
        return false;
    }

    public function balance()
    {
        // 从配置获取商户信息
        $mchNo = $this->getModel->mchNo ?? '';
        $appId = $this->getModel->appId ?? '';
        $apiKey = $this->getModel->apiKey ?? '';
        
        if (empty($mchNo) || empty($appId) || empty($apiKey)) {
            return [
                'status' => 'error',
                'message' => 'ZEPAY商户配置不完整'
            ];
        }
        
        $url = $this->getModel->baseUrl . '/api/all/queryBalance';
        
        // 构建查询参数
        $requestData = [
            'mchNo' => $mchNo,
            'appId' => $appId,
            'reqTime' => $this->getReqTime(),
            'version' => '1.0',
            'signType' => 'MD5'
        ];
        
        // countryId可选
        if (!empty($requestData['countryId'])) {
            $requestData['countryId'] = $requestData['countryId'];
        }
        
        // 生成签名
        $requestData['sign'] = $this->getModel->generateSign($requestData, $apiKey);
        
        $client = SupplierFactory::getGuzzleClient();
        
        try {
            Log::info('ZEPAY余额查询请求: ' . $url . ', 数据: ' . json_encode($requestData, JSON_UNESCAPED_UNICODE));
            
            $res = $client->request('POST', $url, [
                'form_params' => $requestData,
                'proxy' => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout' => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $responseBody = $res->getBody()->getContents();
            Log::info('ZEPAY余额查询响应: ' . $responseBody);
            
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
                
                // data.balance[]是数组格式
                $balanceList = $data['balance'] ?? [];
                $balanceData = [];
                if (is_array($balanceList)) {
                    foreach ($balanceList as $balance) {
                        $balanceData[] = [
                            'available_balance' => $balance['availableBalance'] ?? 0,
                            'unavailable_balance' => $balance['unAvailableBalance'] ?? 0,
                            'country_code' => $balance['countryCode'] ?? '',
                            'currency' => $balance['currency'] ?? ''
                        ];
                    }
                }
                
                return [
                    'status' => 'success',
                    'data' => [
                        'balance_list' => $balanceData
                    ]
                ];
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                Log::error('ZEPAY余额查询失败: ' . $errorMsg);
                return [
                    'status' => 'error',
                    'message' => $errorMsg
                ];
            }
            
        } catch (Exception $e) {
            Log::error('ZEPAY余额查询异常: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 检查是否可以自动失败处理
     * 参考Cashy的实现，针对ZEPAY的错误消息格式
     */
    private function checkCanAutoFail($responseData, $errorMsg)
    {
        // 检查响应是否为空
        if (empty($responseData) || !is_array($responseData)) {
            Log::warning('ZEPAY代付空响应或非数组响应，不确定失败，保持支付中状态');
            return false;
        }
        
        // 检查响应码
        if (!isset($responseData['code']) || $responseData['code'] == 0) {
            // 成功或无错误码，不退款
            Log::info('ZEPAY代付无响应码或响应码为0，不做失败处理');
            return false;
        }
        
        $message = $responseData['msg'] ?? '';
        Log::info('ZEPAY代付失败判断: code=' . $responseData['code'] . ', message=' . $message . ', errorMsg=' . $errorMsg);
        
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
                Log::warning('ZEPAY代付检测到不确定失败，保持支付中状态: ' . $message . ' / ' . $errorMsg);
                return false; // 不退款
            }
        }
        
        // 第二步：白名单检查（明确失败）- 可以退款
        $certainFailPatterns = [
            // 商户配置问题
            'MerchantId_is_error', '商户Id错误', '商户号错误', '商户不存在',
            'Permission_denied', '请求地址未授权', '未授权',
            'Sign_verify_error', '商户签名验证错误', '签名错误', '签名失败',
            'Request_ip_notWhiteList', 'IP不在白名单', 'IP白名单',
            'invalid mchId', 'mchId无效', 'invalid appId', 'appId无效',
            'merchant not found', '商户未找到', 'merchant disabled', '商户已禁用',
            
            // 参数错误 - ZEPAY特有
            '请输入正确的银行code', '请输入正确的银行', '银行code错误',
            'fields not exists', '字段不存在', '参数缺失',
            'Params_jsonFormat_error', '请求体json格式错误',
            'Params_xxx_error', '某参数错误', 'Params_xxx_Required', '参数未传递',
            'invalid parameter', '参数错误', '参数无效',
            'missing parameter', '缺少参数', '必填参数缺失',
            'accountType', 'bankName', 'accountNo', 'accountName',
            
            // 余额问题
            'Balance_not_enough', '余额不足', 'insufficient funds', '资金不足',
            
            // 业务限制错误
            'BANK_ACCOUNT_ERROR', '银行帐号错误', 'PHONE_NUMBER_ERROR', '手机号错误',
            'COMMON_FAILED', '通用失败', 'BANK_ACCOUNT_ABNORMAL', '银行账户异常',
            'ACCOUNT_HOLDER_NAME_INVALID', '帐户持有人姓名无效',
            'BANK_NOT_SUPPORT', '银行不支持', 'Account_not_found', '账户不存在',
            'Account_disabled', '账户已禁用',
            
            // 订单重复
            'The merchant order already exists', '商户订单已存在', '订单号重复',
            'mchOrderNo', '订单号', 'order already exists'
        ];
        
        // 检查白名单：明确失败
        foreach ($certainFailPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::info('ZEPAY代付检测到明确失败，可以退款: ' . $message . ' / ' . $errorMsg);
                return true; // 可以退款
            }
        }
        
        // 默认：不确定失败，不退款
        Log::warning('ZEPAY代付未匹配到明确失败模式，不确定失败，保持支付中状态: ' . $message . ' / ' . $errorMsg);
        return false;
    }

    /**
     * 转换订单状态
     */
    private function convertOrderStatus($state)
    {
        // ZEPAY状态：1-转账中, 2-转账成功, 3-转账失败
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
            default:
                return 'unknown';
        }
    }

    /**
     * 判断是否为超时错误
     */
    private function isTimeoutError($errorMsg, $exception = null)
    {
        $timeoutPatterns = [
            'timeout', 'timed out', 'connection timeout', 'request timeout',
            '网络超时', '连接超时', '请求超时', '响应超时',
            'cURL error 28', 'Connection timed out'
        ];
        
        foreach ($timeoutPatterns as $pattern) {
            if (stripos($errorMsg, $pattern) !== false) {
                return true;
            }
        }
        
        if ($exception) {
            if ($exception instanceof \GuzzleHttp\Exception\ConnectException ||
                $exception instanceof \GuzzleHttp\Exception\RequestException) {
                return true;
            }
        }
        
        return false;
    }
}

