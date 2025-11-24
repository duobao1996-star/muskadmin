<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\CbpayImpl;
use app\service\BankCodeConverter;
// use app\supplier\common\CbpayRSAUtil; // 临时注释，直接在当前类中实现
use Exception;
use think\facade\Log;

class CbpayPayImpl implements PayInterface
{

    /**
     * @var CbpayImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 CbpayImpl 处理
        }
        $this->getModel = new CbpayImpl();
    }

    public function create($orderData, $passageWayDevConfig = [])
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->baseUrl . 'out/submit';
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        // 获取支付类型
        $accountType = $passageWayDevConfig['accountType'] ?? 'BANK';
        
        // 构建代付参数
        $requestData = [
            "mchId" => (int)$this->getModel->mchId,  // 确保是数字类型
            "mchOrderNo" => $orderData['out_trade_no'],
            "amount" => number_format($orderData['order_fee'], 2, '.', ''),
            "notifyUrl" => $appApiDomain . "/supplier/Cbpay/paynotifyUrl",
            "accountType" => $accountType,
            "accountNo" => $orderData['account_no'],
            "accountName" => $orderData['account_name'],
            "extend" => $orderData['remark'] ?? '代付'
        ];

        // 如果是银行转账，需要添加银行代码
        if ($accountType === 'BANK' && !empty($orderData['bank_number'])) {
            $requestData['bankCode'] = $this->getBankCode($orderData['bank_number']);
        }

        // 生成签名
        $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE);
        $signature = $this->rsaSign($requestBody, $this->getModel->privateKey);
        
        // 添加签名到请求头
        $header['Signature'] = $signature;

        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => $requestBody,
            'supplier_key'     => 'CBPay-RSA-PrivateKey' // 只存储标识，不存储完整私钥
        ]);

        try {
            $client = SupplierFactory::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $resString = $res->getBody()->getContents();
            PayOrder::updateResp($orderData['id'], $resString);
            
            Log::write(get_class($this) . json_encode($requestData, JSON_UNESCAPED_UNICODE), 'notice');
            Log::write(get_class($this) . json_encode($resString, JSON_UNESCAPED_UNICODE), 'notice');

            $array = json_decode($resString, true);

            if (empty($array)) {
                Log::error('CBPay代付空响应: orderNum=' . $orderData['out_trade_no']);
                PayOrder::markSupplierRespError($orderData['id'], $resString);
            } else {
                if ($array['code'] != 0) {
                    $errorMsg = $array['message'] ?? '未知错误';
                    Log::error('CBPay代付创建失败: orderNum=' . $orderData['out_trade_no'] . 
                              ', code=' . $array['code'] . 
                              ', message=' . $errorMsg);
                    
                    // 检查是否可以自动退款
                    if ($this->checkCanAutoRefund($array, $errorMsg)) {
                        Log::info('CBPay代付明确失败，触发自动退款: orderNum=' . $orderData['out_trade_no'] . 
                                 ', 原因: ' . $errorMsg);
                        
                        // 优化：先保存错误信息和上游订单号（如果存在）
                        $updateData = ['res_msg' => substr($errorMsg, 0, 255)];
                        if (!empty($array['data']['orderNo'])) {
                            $updateData['supplier_number'] = $array['data']['orderNo'];
                        }
                        PayOrder::where('id', '=', $orderData['id'])->update($updateData);
                        
                        // 执行退款
                        PayOrder::toToFail($orderData['out_trade_no']);
                    } else {
                        Log::warning('CBPay代付不确定失败，保持支付中状态: orderNum=' . $orderData['out_trade_no'] . 
                                    ', 原因: ' . $errorMsg);
                        
                        // 优化：保存错误信息和上游订单号（如果存在），但不改变状态
                        $updateData = ['res_msg' => substr($errorMsg, 0, 255)];
                        if (!empty($array['data']['orderNo'])) {
                            $updateData['supplier_number'] = $array['data']['orderNo'];
                        }
                        PayOrder::where('id', '=', $orderData['id'])->update($updateData);
                        
                        PayOrder::markSupplierRespError($orderData['id'], $resString);
                        
                        // 修复：不确定失败时，返回成功状态，避免上层做失败处理
                        // 订单保持支付中状态，等待回调或人工查询
                        return [
                            'status' => 'success',
                            'message' => '订单已提交，但上游返回不确定错误，等待回调确认',
                            'uncertain' => true,
                            'need_query' => true
                        ];
                    }
                }
                if ($array['code'] == 0) {
                    Log::info('CBPay代付创建成功: orderNum=' . $orderData['out_trade_no'] . 
                             ', supplierOrderNo=' . ($array['data']['orderNo'] ?? 'null'));
                    
                    // 保存上游订单号
                    if (!empty($array['data']['orderNo'])) {
                        PayOrder::where('id', '=', $orderData['id'])->update(['supplier_number' => $array['data']['orderNo']]);
                    }
                    $resData = [];
                    return $resData;
                } else {
                    // 即使创建失败，也要尝试保存上游订单号（如果存在）
                    if (!empty($array['data']['orderNo'])) {
                        PayOrder::where('id', '=', $orderData['id'])->update(['supplier_number' => $array['data']['orderNo']]);
                    }
                }
            }
        } catch (Exception $exception) {
            $errorMsg = $exception->getMessage();
            
            // 检查是否为超时错误
            if ($this->isTimeoutError($errorMsg, $exception)) {
                // 超时：不标记为错误，保持支付中状态
                Log::warning('CBPay代付上游超时，保持支付中状态: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg);
                
                // 修复：更新订单信息但不改变状态
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $errorMsg,
                    'res_msg' => substr('超时错误：' . $errorMsg, 0, 255)
                    // 注意：不更新status字段，保持订单原状态（支付中）
                ]);
                
                // 修复：返回成功响应，避免上层ThreeDaifu做失败处理
                return [
                    'status' => 'success',
                    'message' => '订单已提交，等待上游处理',
                    'timeout' => true,
                    'need_query' => true // 标记需要定时查询
                ];
            }
            
            // 非超时错误：正常处理
            $resString = $errorMsg . $exception->getLine() . $exception->getFile();
            PayOrder::markSupplierRespError($orderData['id'], $resString);
            throw $exception;
        }
    }

    public function query($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->baseUrl . 'out/query';
        
        $queryData = [
            "mchId" => (int)$this->getModel->mchId,
            "mchOrderNo" => $orderData['out_trade_no']
        ];

        // 生成签名
        $requestBody = json_encode($queryData, JSON_UNESCAPED_UNICODE);
        $signature = $this->rsaSign($requestBody, $this->getModel->privateKey);
        
        // 添加签名到请求头
        $header['Signature'] = $signature;

        try {
            $client = SupplierFactory::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'body'            => $requestBody,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => 5
            ]);
            
            $resString = $res->getBody()->getContents();
            $array = json_decode($resString, true);
            
            $resData = [];
            if ($array && $array['code'] == 0) {
                $data = $array['data'];
                if (!empty($data['status'])) {
                    $resData['status'] = $this->convertStatus($data['status']);
                }
                if (!empty($data['amount'])) {
                    $resData['amount'] = $data['amount'];
                }
            }
            return $resData;
        } catch (Exception $exception) {
            $resString = $exception->getMessage() . $exception->getLine() . $exception->getFile();
            PayOrder::markSupplierRespError($orderData['id'], $resString);
        }
    }

    public function notice($param)
    {
        try {
            Log::info('CBPay代付notice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查代付状态
            $status = $param['status'] ?? '';
            if ($status !== 'PAID') {
                Log::info('CBPay代付状态非成功: status=' . $status);
                
                // 修复：代付回调失败时需要查询确认后再处理
                if ($status === 'FAILED' || $status === 'CANCELLED' || $status === 'EXPIRED') {
                    Log::info('CBPay代付回调显示失败: status=' . $status . ', 开始查询上游确认');
                    
                    // 增加查询确认机制，避免误退款
                    $orderNum = $param[$this->getModel->outTradeNoKey] ?? '';
                    if (empty($orderNum)) {
                        Log::error('CBPay代付回调缺少订单号，无法处理');
                        return false;
                    }
                    
                    // 查询上游订单状态
                    try {
                        $queryResult = $this->query(['out_trade_no' => $orderNum], []);
                        
                        if ($queryResult && isset($queryResult['status'])) {
                            $queryStatus = $queryResult['status'];
                            Log::info('CBPay代付查询结果: orderNum=' . $orderNum . ', queryStatus=' . $queryStatus . ', callbackStatus=' . $status);
                            
                            // 只有查询也确认失败，才执行退款
                            if ($queryStatus === 'failed' || $queryStatus === 'cancelled') {
                                Log::info('CBPay代付查询确认失败，执行自动退款: orderNum=' . $orderNum);
                                
                                //  修复：补全订单信息后再退款
                                try {
                                    $update = [];
                                    if (!empty($param['orderNo'])) {
                                        $update['supplier_number'] = $param['orderNo'];
                                    }
                                    if (isset($param['amount'])) {
                                        $update['order_fee'] = $param['amount'];
                                    }
                                    if (!empty($param['resultDesc'])) {
                                        $update['res_msg'] = substr((string)$param['resultDesc'], 0, 255);
                                    }
                                    if (!empty($update)) {
                                        PayOrder::where('out_trade_no', $orderNum)->update($update);
                                    }
                                } catch (\Throwable $e) {
                                    Log::warning('CBPay代付回调失败写入附加信息异常: ' . $e->getMessage());
                                }
                                
                                PayOrder::toToFail($orderNum);
                            } elseif ($queryStatus === 'success') {
                                Log::warning('CBPay代付回调显示失败但查询显示成功，状态不一致！保持支付中等待人工核查: orderNum=' . $orderNum);
                                // 状态矛盾：回调说失败，查询说成功 → 保持支付中，人工核查
                            } else {
                                Log::warning('CBPay代付回调显示失败但查询状态不明确(' . $queryStatus . ')，保持支付中等待人工核查: orderNum=' . $orderNum);
                                // 查询状态不明确 → 保持支付中，人工核查
                            }
                        } else {
                            Log::warning('CBPay代付回调失败但查询失败，保持支付中等待人工核查: orderNum=' . $orderNum);
                            // 查询失败 → 保持支付中，人工核查
                        }
                    } catch (\Exception $e) {
                        Log::error('CBPay代付查询确认异常: orderNum=' . $orderNum . ', 错误: ' . $e->getMessage());
                        // 查询异常 → 保持支付中，人工核查
                    }
                }
                
                return false;
            }
            
            // 验证金额（如果存在）
            if (isset($param['amount'])) {
                Log::info('CBPay代付金额验证: amount=' . $param['amount']);
                
                // CBPay代付回调金额是元，需要转换成分为PayOrder::checkOrderAmount使用
                $amountInYuan = (float)$param['amount'];
                $amountInFen = yuanzhuanfen($amountInYuan); // 元转分
                Log::info('CBPay代付金额转换: 元=' . $amountInYuan . ', 分=' . $amountInFen);
                
                $amountRes = PayOrder::checkOrderAmount($param[$this->getModel->outTradeNoKey], $amountInFen);
                if (!$amountRes) {
                    Log::error('CBPay代付金额验证失败');
                    return false;
                }
                Log::info('CBPay代付金额验证通过');
            } else {
                Log::info('CBPay代付回调无amount字段，跳过金额验证');
            }
            
            // 处理代付成功
            $orderNum = $param[$this->getModel->outTradeNoKey];
            Log::info('CBPay代付开始处理订单: orderNum=' . $orderNum);
            
            try {
                $result = PayOrder::noticePaySuccess($orderNum);
                Log::info('CBPay代付notice处理结果: ' . ($result ? '成功' : '失败'));
                return $result;
            } catch (\Exception $e) {
                Log::error('CBPay代付notice处理异常: ' . $e->getMessage() . ' 文件: ' . $e->getFile() . ' 行号: ' . $e->getLine());
                return false;
            }
            
        } catch (\Exception $e) {
            Log::error('CBPay代付通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    public function toToFail($param)
    {
        try {
            Log::info('CBPay代付toToFail开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 处理代付失败
            PayOrder::toToFail($param[$this->getModel->outTradeNoKey]);
            
            Log::info('CBPay代付toToFail处理完成');
            return true;
            
        } catch (\Exception $e) {
            Log::error('CBPay代付失败处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    public function balance()
    {
        $header = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->baseUrl . 'amount/query';

        $queryData = [
            "mchId" => (int)$this->getModel->mchId,
            "timestamp" => time()
        ];

        // 生成签名
        $requestBody = json_encode($queryData, JSON_UNESCAPED_UNICODE);
        $signature = $this->rsaSign($requestBody, $this->getModel->privateKey);
        
        // 添加签名到请求头
        $header['Signature'] = $signature;

        $client = SupplierFactory::getGuzzleClient();
        $res = $client->request('POST', $url, [
            'body'            => $requestBody,
            'headers'         => $header,
            'proxy'           => $this->getModel->proxy,
            'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
            'timeout'         => SupplierFactory::TIMEOUT_SECOND
        ]);
        
        $resString = $res->getBody()->getContents();
        $array = json_decode($resString, true);

        if ($array && $array['code'] == 0) {
            $data = $array['data'];
            $resData = [];
            if (!empty($data['available'])) {
                $resData['money'] = (float)$data['available'];
            }
            if (!empty($data['frozen'])) {
                $resData['freeze_money'] = (float)$data['frozen'];
            }
            return $resData;
        }
    }

    public function pingzheng($orderData, $passageWayDevConfig)
    {
        // CBPay暂不支持凭证查询，返回空结果
        return [];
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
                Log::error('CBPay代付回调缺少Signature参数，可用头信息: ' . json_encode($headers, JSON_UNESCAPED_UNICODE));
                return false;
            }
            
            // 验证签名
            Log::info('CBPay代付回调签名验证开始: signature=' . $signature);
            Log::info('CBPay代付回调签名验证开始: body=' . $body);
            Log::info('CBPay代付回调签名验证开始: publicKey前50字符=' . substr($this->getModel->publicKey, 0, 50));
            
            $isValid = $this->rsaVerify($body, $signature, $this->getModel->publicKey);
            
            if (!$isValid) {
                Log::error('CBPay代付回调签名验证失败');
                Log::error('CBPay代付回调签名验证失败 - 需要检查公钥是否正确');
                Log::error('CBPay代付回调签名验证失败 - 请联系CBPay获取正确的生产环境公钥');
            } else {
                Log::info('CBPay代付回调签名验证成功');
            }
            
            return $isValid;
            
        } catch (\Exception $e) {
            Log::error('CBPay代付回调签名验证异常: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 获取银行编码
     */
    private function getBankCode($bankNumber)
    {
        // 使用统一的银行代码转换器
        $cbBankCode = BankCodeConverter::convert($bankNumber, 'cb');
        
        if ($cbBankCode) {
            Log::info("CB银行映射成功: 平台编号{$bankNumber} -> CB银行代码{$cbBankCode}");
            return $cbBankCode;
        }
        
        // 如果没有映射，记录警告并使用默认值
        Log::warning("CB银行映射失败: 平台编号{$bankNumber} 未找到映射，使用默认值BANK MANDIRI");
        return 'BANK MANDIRI'; // 默认MANDIRI
    }

    /**
     * 转换代付状态
     */
    private function convertStatus($status)
    {
        $statusMap = [
            'CREATED' => 'pending',    // 订单已创建
            'PAYING' => 'processing',  // 待处理
            'PAID' => 'success',       // 已支付
            'FAILED' => 'failed',      // 失败
            'REFUND' => 'refund'       // 已退款
        ];
        
        return $statusMap[$status] ?? 'unknown';
    }

    /**
     * 检查是否可以自动退款
     */
    private function checkCanAutoRefund($response, $errorMsg)
    {
        // 检查响应是否包含错误信息
        if (empty($response) || !is_array($response)) {
            // 修复：空响应 = 不确定失败，不退款
            Log::warning('CBPay代付空响应，不确定失败，保持支付中状态');
            return false;
        }
        
        // 检查响应码
        if (!isset($response['code']) || $response['code'] == 0) {
            // 成功或无错误码，不退款
            return false;
        }
        
        $message = $response['message'] ?? '';
        
        // 黑名单：不确定失败，绝对不能退款（优先级最高）
        $uncertainPatterns = [
            // 网络和超时相关 - 绝对不能退款
            'timeout', 'timed out', '超时', '网络', 'network', 'connection',
            'cURL error', 'Connection refused', 'Could not resolve',
            'Network is unreachable', 'Connection reset', 'Connection aborted',
            'Connection lost', 'Connection dropped', 'Connection failed',
            
            // 系统临时问题 - 绝对不能退款
            'system error', '系统错误', 'system busy', '系统繁忙',
            'System_Maintenance', '系统维护', 'service unavailable', '服务不可用',
            'try again', '再试一次', 'busy', '繁忙', 'overload', '过载',
            'maintenance', '维护', 'temporarily', '暂时', '临时',
            
            // 处理中状态 - 绝对不能退款
            'processing', 'pending', '处理中', '等待', 'waiting',
            'in progress', '进行中', 'paying', 'created', '已创建',
            
            // 未知错误 - 绝对不能退款
            'unknown', '未知', 'undefined', '未定义',
            
            // 需要重试的情况 - 绝对不能退款
            'please retry', '请重试', 'please try again', '稍后重试',
            'Channel_Maintenance_time', '通道维护中'
        ];
        
        // 优先检查黑名单：不确定失败
        foreach ($uncertainPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::warning('CBPay代付检测到不确定失败，保持支付中状态: ' . $message . ' / ' . $errorMsg);
                return false; // 不退款
            }
        }
        
        // 白名单：明确失败，可以退款
        $certainFailPatterns = [
            // 商户配置问题
            'merchant not found', '商户未找到', 'mchId不存在', '商户不存在',
            'merchant disabled', '商户已禁用', '商户状态异常',
            'invalid mchId', 'mchId无效',
            'merchant not enabled', '商户未启用',
            
            // 权限问题
            'signature error', '签名错误', '签名验证失败',
            'unauthorized', 'access denied', 'Permission_denied', '权限拒绝',
            'Request_ip_notWhiteList', 'IP不在白名单',
            
            // 余额问题
            'balance not enough', '余额不足', '可代付余额不足',
            'insufficient funds', '资金不足', '账户余额不足',
            'Merchant_BALANCE_NOT_ENOUGH', '商户余额不足',
            
            // 金额限制
            'amount too small', '金额太小', '金额最小值限制',
            'amount too large', '金额太大', '金额超出限制',
            'amount limit', '金额限制', '超出单笔限额',
            'LIMIT_MIN_AMOUNT', '订单金额低于最小金额',
            'LIMIT_MAX_AMOUNT', '订单金额高于最大金额',
            
            // 参数错误
            'invalid parameter', '参数错误', '参数无效',
            'missing parameter', '缺少参数', '必填参数缺失',
            'Params_xxx_error', '参数错误',
            'Params_jsonFormat_error', '请求体json格式错误',
            
            // 业务限制
            'account type error', '账户类型错误', '不支持的账户类型',
            'bank not supported', '银行不支持', '不支持的银行',
            'BANK_NOT_SUPPORT', '银行不支持',
            'account not found', '账户不存在', '收款账户无效',
            'account disabled', '账户已禁用', '账户状态异常',
            'BANK_ACCOUNT_ERROR', '银行帐号错误',
            'BANK_ACCOUNT_ABNORMAL', '银行账户异常',
            'ACCOUNT_HOLDER_NAME_INVALID', '帐户持有人姓名无效',
            
            // 其他明确失败
            'COMMON_FAILED', '通用失败',
            'Tran_risk_intercept', '交易风控拦截',
            'BLACK_LIST_USER_LIMIT', '用户属于黑名单'
        ];
        
        // 检查白名单：明确失败
        foreach ($certainFailPatterns as $pattern) {
            if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                Log::info('CBPay代付检测到明确失败，可以自动退款: ' . $message);
                return true; // 可以退款
            }
        }
        
        // 默认：不在白名单中的错误，不确定，不退款
        Log::warning('CBPay代付遇到未知错误类型，保持支付中状态等待人工核查: code=' . $response['code'] . ', message=' . $message);
        return false;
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
            Log::info('CBPay RSA验签开始: message长度=' . strlen($message) . ', signature长度=' . strlen($signature));
            
            $publicKeyResource = openssl_pkey_get_public($publicKey);
            if (!$publicKeyResource) {
                $error = openssl_error_string();
                Log::error('CBPay RSA验签失败 - 无法获取公钥: ' . $error);
                throw new \Exception('Failed to get public key: ' . $error);
            }

            $decodedSignature = base64_decode($signature);
            if ($decodedSignature === false) {
                Log::error('CBPay RSA验签失败 - 无法解码签名');
                throw new \Exception('Failed to decode signature');
            }

            $result = openssl_verify($message, $decodedSignature, $publicKeyResource, OPENSSL_ALGO_SHA256);
            openssl_free_key($publicKeyResource);

            Log::info('CBPay RSA验签结果: ' . $result . ' (1=成功, 0=失败, -1=错误)');
            
            if ($result === -1) {
                $error = openssl_error_string();
                Log::error('CBPay RSA验签错误: ' . $error);
            }

            return $result === 1;
        } catch (\Exception $e) {
            Log::error('CBPay RSA验签失败: ' . $e->getMessage());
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
}
