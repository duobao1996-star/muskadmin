<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\OwenImpl;
use app\supplier\common\Owen3DESUtil;
use Exception;
use think\facade\Log;

class OwenPayImpl implements PayInterface
{

    /**
     * @var OwenImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 OwenImpl 处理
        }
        $this->getModel = new OwenImpl();
    }

    public function create($orderData, $passageWayDevConfig = [])
    {
        $header = [
            'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->apiBaseUrl . 'cashOutVp/apply.shtml'; // 免审地址
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        // 获取银行编码
        $bankCode = $this->getBankCode($orderData['bank_number'] ?? '');
        
        // 构建代付参数
        $cashOutParams = [
            "appID" => $this->getModel->appID,
            "currencyCode" => "IDR", // 印尼卢比
            "reqTime" => (string)(time() * 1000), // UTC时间戳（毫秒）
            "randomNo" => $this->getModel->generateRandomNo(),
            "outTradeNo" => $orderData['out_trade_no'],
            "bankCode" => $bankCode,
            "bankAcctName" => Owen3DESUtil::encrypt($orderData['account_name'], $this->getModel->desKey),
            "bankAcctNo" => Owen3DESUtil::encrypt($orderData['account_no'], $this->getModel->desKey),
            "totalAmount" => Owen3DESUtil::encrypt(yuanzhuanfen($orderData['order_fee']), $this->getModel->desKey),
            "accPhone" => Owen3DESUtil::encrypt($this->formatPhoneNumber($orderData['account_no']), $this->getModel->desKey),
            "notifyUrl" => $appApiDomain . "/supplier/Owenpay/paynotifyUrl",
            "identityNo" => $orderData['account_no'], // 证件号码
            "identityType" => $this->getIdentityType($bankCode),
            "sign" => ''
        ];

        // 根据银行类型设置特殊参数
        $this->setSpecialParams($cashOutParams, $orderData, $bankCode);

        // 生成签名
        $cashOutParams['sign'] = $this->getModel->makeSign($cashOutParams);

        // 构建最终请求数据
        $data = [
            'CashOutParams' => json_encode($cashOutParams)
        ];

        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => json_encode($data),
            'supplier_key'     => $this->getModel->key
        ]);

        // 🔧 修复重复订单号问题：检查订单是否已有上游订单号（幂等性检查）
        $existingOrder = PayOrder::where('id', $orderData['id'])->field('supplier_number')->findOrEmpty();
        if (!empty($existingOrder->supplier_number)) {
            Log::info('Owen代付订单已有上游订单号，跳过创建请求: supplier_number=' . $existingOrder->supplier_number);
            // 如果已有上游订单号，尝试查询订单状态
            try {
                $queryResult = $this->query(['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')], $passageWayDevConfig);
                if ($queryResult && isset($queryResult['status'])) {
                    Log::info('Owen代付查询已有订单状态: status=' . $queryResult['status']);
                    // 订单已存在，返回空数据（幂等处理）
                    return [];
                }
            } catch (Exception $e) {
                Log::warning('Owen代付查询已有订单状态失败: ' . $e->getMessage());
            }
            // 如果查询失败，返回空数据，避免重复提交
            return [];
        }

        try {
            $client = SupplierFactory::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'form_params'     => $data,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => SupplierFactory::TIMEOUT_SECOND
            ]);
            
            $resString = $res->getBody()->getContents();
            PayOrder::updateResp($orderData['id'], $resString);
            
            Log::write(get_class($this) . json_encode($data, JSON_UNESCAPED_UNICODE), 'notice');
            Log::write(get_class($this) . json_encode($resString, JSON_UNESCAPED_UNICODE), 'notice');

            $array = json_decode($resString, true);

            if (empty($array)) {
                // 修复：空响应时，只记录响应内容，不改变订单状态
                Log::warning('Owen代付空响应，保持原订单状态: ' . $orderData['out_trade_no']);
                PayOrder::updateResq($orderData['id'], [
                    'supplier_resp' => $resString,
                    'res_msg' => '上游返回空响应' // 保存错误信息
                    // 注意：不更新status字段，保持订单原状态
                ]);
                
                // 修复：返回成功状态，避免上层做失败处理
                return [
                    'status' => 'success',
                    'message' => '订单已提交，但上游返回空响应，等待回调确认',
                    'uncertain' => true,
                    'need_query' => true
                ];
            } else {
                if ($array['resultCode'] != '0000') {
                    $errorMsg = $array['resultMsg'] ?? '未知错误';
                    
                    // 🔧 修复：检查是否是订单号重复错误，如果是则先查询订单状态
                    if (stripos($errorMsg, 'outTradeNo') !== false || 
                        stripos($errorMsg, 'duplicate') !== false || 
                        stripos($errorMsg, '重复') !== false ||
                        stripos($errorMsg, 'already') !== false ||
                        stripos($errorMsg, '已存在') !== false) {
                        Log::warning('Owen代付订单号重复，查询上游订单状态: out_trade_no=' . $orderData['out_trade_no']);
                        
                        // 先查询上游订单状态
                        try {
                            $queryParam = ['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')];
                            $queryResult = $this->query($queryParam, $passageWayDevConfig);
                            
                            if ($queryResult && isset($queryResult['status'])) {
                                Log::info('Owen代付订单号重复后查询成功: orderNum=' . $orderData['out_trade_no'] . 
                                         ', queryStatus=' . $queryResult['status']);
                                
                                // 保存上游订单号（从错误响应中获取，如果有的话）
                                if (!empty($array['outTradeNo'])) {
                                    PayOrder::where('id', '=', $orderData['id'])->update(['supplier_number' => $array['outTradeNo']]);
                                    Log::info('Owen代付保存重复订单的上游订单号: supplier_number=' . $array['outTradeNo']);
                                }
                                
                                // 订单已存在，返回空数据（幂等处理）
                                return [];
                            }
                        } catch (Exception $queryException) {
                            Log::error('Owen代付查询重复订单状态失败: ' . $queryException->getMessage());
                        }
                        
                        // 如果查询失败，继续正常错误处理流程
                        Log::warning('Owen代付订单号重复但查询失败，继续正常错误处理');
                    }
                    
                    // 检查是否可以自动退款
                    if ($this->checkCanAutoRefund($array, $errorMsg)) {
                        Log::info('Owen代付明确失败，触发自动退款: ' . $orderData['out_trade_no'] . ', 原因: ' . $errorMsg);
                        
                        // 先保存错误信息和上游订单号（如果存在）
                        $updateData = ['res_msg' => substr($errorMsg, 0, 255)];
                        if (!empty($array['outTradeNo'])) {
                            $updateData['supplier_number'] = $array['outTradeNo'];
                        }
                        PayOrder::where('id', '=', $orderData['id'])->update($updateData);
                        
                        // 执行退款
                        PayOrder::toToFail($orderData['out_trade_no']);
                    } else {
                        // 修复：不确定失败时，只记录响应内容，不改变订单状态
                        Log::warning('Owen代付不确定失败，保持原订单状态: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
                        
                        // 保存错误信息和上游订单号（如果存在），但不改变状态
                        $updateData = ['res_msg' => substr($errorMsg, 0, 255)];
                        if (!empty($array['outTradeNo'])) {
                            $updateData['supplier_number'] = $array['outTradeNo'];
                        }
                        PayOrder::where('id', '=', $orderData['id'])->update($updateData);
                        
                        PayOrder::markSupplierRespError($orderData['id'], $resString);
                        
                        // 修复：不确定失败时，返回成功状态，避免上层做失败处理
                        return [
                            'status' => 'success',
                            'message' => '订单已提交，但上游返回不确定错误，等待回调确认',
                            'uncertain' => true,
                            'need_query' => true
                        ];
                    }
                }
                if ($array['resultCode'] == '0000') {
                    // 保存上游订单号
                    if (!empty($array['outTradeNo'])) {
                        PayOrder::where('id', '=', $orderData['id'])->update(['supplier_number' => $array['outTradeNo']]);
                    }
                    $resData = [];
                    return $resData;
                } else {
                    // 即使创建失败，也要尝试保存上游订单号（如果存在）
                    if (!empty($array['outTradeNo'])) {
                        PayOrder::where('id', '=', $orderData['id'])->update(['supplier_number' => $array['outTradeNo']]);
                    }
                }
            }
        } catch (Exception $exception) {
            $errorMsg = $exception->getMessage();
            
            // 🔧 修复：检查HTTP异常响应中是否包含订单号重复错误
            if ($exception instanceof \GuzzleHttp\Exception\RequestException && $exception->hasResponse()) {
                try {
                    $errorResponse = $exception->getResponse()->getBody()->getContents();
                    $errorArray = json_decode($errorResponse, true);
                    
                    // 如果是订单号重复错误，尝试查询订单状态
                    if (!empty($errorArray['resultMsg'])) {
                        $errorMsgDetail = $errorArray['resultMsg'];
                        if (stripos($errorMsgDetail, 'outTradeNo') !== false || 
                            stripos($errorMsgDetail, 'duplicate') !== false || 
                            stripos($errorMsgDetail, '重复') !== false ||
                            stripos($errorMsgDetail, 'already') !== false ||
                            stripos($errorMsgDetail, '已存在') !== false) {
                            Log::warning('Owen代付HTTP异常中发现订单号重复，查询订单状态');
                            try {
                                $queryParam = ['out_trade_no' => $orderData['out_trade_no'], 'created_at' => $orderData['created_at'] ?? date('Y-m-d H:i:s')];
                                $queryResult = $this->query($queryParam, $passageWayDevConfig);
                                if ($queryResult && isset($queryResult['status'])) {
                                    Log::info('Owen代付查询订单状态成功，订单已存在: status=' . $queryResult['status']);
                                    // 保存上游订单号（如果有）
                                    if (!empty($errorArray['outTradeNo'])) {
                                        PayOrder::where('id', '=', $orderData['id'])->update(['supplier_number' => $errorArray['outTradeNo']]);
                                    }
                                    // 订单已存在，返回空数据
                                    return [];
                                }
                            } catch (Exception $queryException) {
                                Log::error('Owen代付查询订单状态失败: ' . $queryException->getMessage());
                            }
                        }
                    }
                    PayOrder::markSupplierRespError($orderData['id'], $errorResponse);
                } catch (Exception $responseException) {
                    Log::error('无法获取异常响应内容: ' . $responseException->getMessage());
                }
            }
            
            // 检查是否为超时错误
            if ($this->isTimeoutError($errorMsg, $exception)) {
                // 超时：不标记为错误，保持支付中状态
                Log::warning('Owen代付上游超时，保持支付中状态: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg);
                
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
            
            // 非超时错误：只记录错误信息，不改变订单状态
            Log::warning('Owen代付非超时异常，保持原订单状态: ' . $orderData['out_trade_no'] . ', 错误: ' . $errorMsg);
            PayOrder::updateResq($orderData['id'], [
                'supplier_resp' => $errorMsg,
                'res_msg' => substr($errorMsg, 0, 255) // 保存错误信息
                // 注意：不更新status字段，保持订单原状态
            ]);
            throw $exception;
        }
    }

    public function query($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->queryBaseUrl . 'remitQuery/apply.shtml';
        
        $queryParams = [
            "appID" => $this->getModel->appID,
            "outTradeNo" => $orderData['out_trade_no'],
            "remitDate" => date('Y-m-d', strtotime($orderData['created_at'] ?? 'now')),
            "sign" => ''
        ];

        // 生成签名
        $queryParams['sign'] = $this->getModel->makeSign($queryParams);

        $data = [
            'QueryParams' => json_encode($queryParams)
        ];

        try {
            $client = SupplierFactory::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'form_params'     => $data,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => 5
            ]);
            
            $resString = $res->getBody()->getContents();
            $array = json_decode($resString, true);
            
            $resData = [];
            if ($array && $array['resultCode'] == '0000') {
                $data = $array;
                if (!empty($data['remitResult'])) {
                    $resData['status'] = $this->convertRemitResult($data['remitResult']);
                }
                if (!empty($data['totalAmount'])) {
                    $resData['amount'] = $data['totalAmount'];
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
            Log::info('Owen代付notice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 检查代付状态
            $remitResult = $param['remitResult'] ?? '';
            if ($remitResult !== '00') {
                Log::info('Owen代付状态非成功: remitResult=' . $remitResult);
                
                // 修复：代付回调失败时需要查询确认后再处理，避免误退款
                $failureStatuses = ['02', '12', '13', '50', '1000']; // 失败、驳回、取消、提交失败、失败并退款
                if (in_array($remitResult, $failureStatuses)) {
                    Log::info('Owen代付回调显示失败: remitResult=' . $remitResult . ', 开始查询上游确认');
                    
                    // 增加查询确认机制，避免误退款
                    $orderNum = $param[$this->getModel->outTradeNoKey] ?? '';
                    if (empty($orderNum)) {
                        Log::error('Owen代付回调缺少订单号，无法处理');
                        return false;
                    }
                    
                    // 查询上游订单状态
                    try {
                        // 需要传递创建时间用于查询
                        $order = PayOrder::where('out_trade_no', $orderNum)->field('id,created_at')->findOrEmpty();
                        if ($order->isEmpty()) {
                            Log::error('Owen代付订单不存在: ' . $orderNum);
                            return false;
                        }
                        
                        $queryResult = $this->query(['out_trade_no' => $orderNum, 'created_at' => $order->created_at], []);
                        
                        if ($queryResult && isset($queryResult['status'])) {
                            $queryStatus = $queryResult['status'];
                            Log::info('Owen代付查询结果: orderNum=' . $orderNum . 
                                     ', queryStatus=' . $queryStatus . 
                                     ', callbackStatus=' . $remitResult);
                            
                            // 只有查询也确认失败，才执行退款
                            if ($queryStatus === 'failed' || $queryStatus === 'cancelled') {
                                Log::info('Owen代付查询确认失败，执行自动退款: orderNum=' . $orderNum);
                                
                                // 修复：补全订单信息后再退款
                                try {
                                    $update = [];
                                    if (!empty($param['outTradeNo'])) {
                                        $update['supplier_number'] = $param['outTradeNo'];
                                    }
                                    if (isset($param['totalAmount'])) {
                                        $update['order_fee'] = $param['totalAmount'];
                                    }
                                    if (!empty($param['resultMsg'])) {
                                        $update['res_msg'] = substr((string)$param['resultMsg'], 0, 255);
                                    }
                                    if (!empty($update)) {
                                        PayOrder::where('out_trade_no', $orderNum)->update($update);
                                    }
                                } catch (\Throwable $e) {
                                    Log::warning('Owen代付回调失败写入附加信息异常: ' . $e->getMessage());
                                }
                                
                                PayOrder::toToFail($orderNum);
                            } elseif ($queryStatus === 'success') {
                                Log::warning('Owen代付回调显示失败但查询显示成功，状态不一致！保持支付中等待人工核查: orderNum=' . $orderNum);
                                // 状态矛盾：回调说失败，查询说成功 → 保持支付中，人工核查
                            } else {
                                Log::warning('Owen代付回调显示失败但查询状态不明确(' . $queryStatus . ')，保持支付中等待人工核查: orderNum=' . $orderNum);
                                // 查询状态不明确 → 保持支付中，人工核查
                            }
                        } else {
                            Log::warning('Owen代付回调失败但查询失败，保持支付中等待人工核查: orderNum=' . $orderNum);
                            // 查询失败 → 保持支付中，人工核查
                        }
                    } catch (\Exception $e) {
                        Log::error('Owen代付查询确认异常: orderNum=' . $orderNum . ', 错误: ' . $e->getMessage());
                        // 查询异常 → 保持支付中，人工核查
                    }
                }
                
                return false;
            }
            
            // 验证金额（如果存在）
            if (isset($param['totalAmount'])) {
                Log::info('Owen代付金额验证: totalAmount=' . $param['totalAmount']);
                
                // Owen代付回调金额已经是分，PayOrder::checkOrderAmount期望接收分
                $amountInFen = (int)$param['totalAmount'];
                Log::info('Owen代付金额使用: 分=' . $amountInFen);
                
                $amountRes = PayOrder::checkOrderAmount($param[$this->getModel->outTradeNoKey], $amountInFen);
                if (!$amountRes) {
                    Log::error('Owen代付金额验证失败');
                    return false;
                }
                Log::info('Owen代付金额验证通过');
            } else {
                Log::info('Owen代付回调无totalAmount字段，跳过金额验证');
            }
            
            // 处理代付成功
            $orderNum = $param[$this->getModel->outTradeNoKey];
            Log::info('Owen代付开始处理订单: orderNum=' . $orderNum);
            
            try {
                $result = PayOrder::noticePaySuccess($orderNum);
                Log::info('Owen代付notice处理结果: ' . ($result ? '成功' : '失败'));
                return $result;
            } catch (\Exception $e) {
                Log::error('Owen代付notice处理异常: ' . $e->getMessage() . ' 文件: ' . $e->getFile() . ' 行号: ' . $e->getLine());
                return false;
            }
            
        } catch (\Exception $e) {
            Log::error('Owen代付通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    public function toToFail($param)
    {
        try {
            Log::info('Owen代付toToFail开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 处理代付失败
            PayOrder::toToFail($param[$this->getModel->outTradeNoKey]);
            
            Log::info('Owen代付toToFail处理完成');
            return true;
            
        } catch (\Exception $e) {
            Log::error('Owen代付失败处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    public function balance()
    {
        $header = [
            'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->queryBaseUrl . 'balanceQuery/apply.shtml';

        $queryParams = [
            "appID" => $this->getModel->appID,
            "currencyCode" => "IDR",
            "sign" => ''
        ];

        // 生成签名
        $queryParams['sign'] = $this->getModel->makeSign($queryParams);

        $data = [
            'QueryParams' => json_encode($queryParams)
        ];

        $client = SupplierFactory::getGuzzleClient();
        $res = $client->request('POST', $url, [
            'form_params'     => $data,
            'headers'         => $header,
            'proxy'           => $this->getModel->proxy,
            'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
            'timeout'         => SupplierFactory::TIMEOUT_SECOND
        ]);
        
        $resString = $res->getBody()->getContents();
        $array = json_decode($resString, true);

        if ($array && $array['resultCode'] == '0000') {
            $data = $array;
            $resData = [];
            if (!empty($data['balance'])) {
                $resData['money'] = $data['balance'];
            }
            if (!empty($data['freeze'])) {
                $resData['freeze_money'] = $data['freeze'];
            }
            return $resData;
        }
    }

    public function pingzheng($orderData, $passageWayDevConfig)
    {
        $header = [
            'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'XiaodaoPay/1.0'
        ];
        
        $url = $this->getModel->queryBaseUrl . 'remitProofQuery/apply.shtml';
        
        $queryParams = [
            "appID" => $this->getModel->appID,
            "outTradeNo" => $orderData['out_trade_no'],
            "remitDate" => date('Y-m-d', strtotime($orderData['created_at'] ?? 'now')),
            "sign" => ''
        ];

        // 生成签名
        $queryParams['sign'] = $this->getModel->makeSign($queryParams);

        $data = [
            'QueryParams' => json_encode($queryParams)
        ];

        try {
            $client = SupplierFactory::getGuzzleClient();
            $res = $client->request('POST', $url, [
                'form_params'     => $data,
                'headers'         => $header,
                'proxy'           => $this->getModel->proxy,
                'connect_timeout' => SupplierFactory::CONNECT_TIMEOUT_SECOND,
                'timeout'         => 5
            ]);
            
            $resString = $res->getBody()->getContents();
            $array = json_decode($resString, true);
            
            $resData = [];
            if ($array && $array['resultCode'] == '0000') {
                $data = $array;
                if (!empty($data['url'])) {
                    PayOrder::UpDataEvidence($orderData['id'], $data['url']);
                    $resData['evidence'] = $data['url'];
                }
            }
            return $resData;
        } catch (Exception $exception) {
            $resString = $exception->getMessage() . $exception->getLine() . $exception->getFile();
            PayOrder::markSupplierRespError($orderData['id'], $resString);
        }
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback($params)
    {
        try {
            // 检查是否有签名参数
            if (!isset($params['sign'])) {
                Log::error('Owen代付回调缺少sign参数');
                return false;
            }
            
            $receivedSign = $params['sign'];
            unset($params['sign']); // 移除签名参数
            
            // 生成签名
            $calculatedSign = $this->getModel->makeSign($params);
            
            // 比较签名
            $isValid = strtoupper($receivedSign) === strtoupper($calculatedSign);
            
            if (!$isValid) {
                Log::error('Owen代付回调签名验证失败: 接收=' . $receivedSign . ', 计算=' . $calculatedSign);
                Log::info('Owen代付回调签名参数: ' . json_encode($params, JSON_UNESCAPED_UNICODE));
            } else {
                Log::info('Owen代付回调签名验证成功');
            }
            
            return $isValid;
            
        } catch (\Exception $e) {
            Log::error('Owen代付回调签名验证异常: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 获取银行编码
     */
    private function getBankCode($bankNumber)
    {
        // 根据银行编号返回对应的银行编码
        $bankCodeMap = [
            'OVO' => 'OVO',
            'DANA' => 'DANA',
            'GOPAY' => 'GOPAY',
            'SHOPEEPAY' => 'SHOPEEPAY',
            'LINKAJA' => 'LINKAJA',
            'MANDIRI' => 'IDRBANK001',
            'BRI' => 'IDRBANK002',
            'BNI' => 'IDRBANK003',
            'BCA' => 'IDRBANK004',
        ];
        
        return $bankCodeMap[$bankNumber] ?? 'IDRBANK001'; // 默认MANDIRI
    }

    /**
     * 获取证件类型
     */
    private function getIdentityType($bankCode)
    {
        // 根据银行编码返回对应的证件类型
        if (in_array($bankCode, ['OVO', 'DANA', 'GOPAY', 'SHOPEEPAY', 'LINKAJA'])) {
            return 'BRBANK'; // 电子钱包
        }
        
        return 'BRBANK'; // 银行卡出款
    }

    /**
     * 格式化手机号码
     */
    private function formatPhoneNumber($phone)
    {
        // 确保手机号码格式正确，加上印尼区号
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (!str_starts_with($phone, '62')) {
            $phone = '62' . ltrim($phone, '0');
        }
        return '+' . $phone;
    }

    /**
     * 设置特殊参数
     */
    private function setSpecialParams(&$params, $orderData, $bankCode)
    {
        // 根据不同的银行类型设置特殊参数
        switch ($bankCode) {
            case 'OVO':
            case 'DANA':
            case 'GOPAY':
            case 'SHOPEEPAY':
            case 'LINKAJA':
                // 电子钱包代付
                $params['bankAcctNo'] = Owen3DESUtil::encrypt($orderData['account_no'], $this->getModel->desKey);
                break;
                
            case 'IDRBANK001':
            case 'IDRBANK002':
            case 'IDRBANK003':
            case 'IDRBANK004':
                // 银行代付
                $params['bankAcctNo'] = Owen3DESUtil::encrypt($orderData['account_no'], $this->getModel->desKey);
                break;
        }
    }

    /**
     * 转换代付结果状态
     */
    private function convertRemitResult($remitResult)
    {
        $statusMap = [
            '00' => 'success',    // 代付成功
            '01' => 'processing', // 代付提交成功
            '02' => 'failed',     // 代付失败
            '04' => 'unknown',    // 代付异常
            '05' => 'unknown',    // 未知状态
            '06' => 'pending',    // 待审核
            '11' => 'unknown',    // 出款不明确
            '12' => 'failed',     // 代付驳回
            '13' => 'cancelled',  // 代付取消
            '50' => 'failed',     // 提交失败
            '99' => 'pending',    // 待提交
            '1000' => 'failed'    // 代付失败并退款
        ];
        
        return $statusMap[$remitResult] ?? 'unknown';
    }

    /**
     * 检查是否可以自动退款
     */
    private function checkCanAutoRefund($response, $errorMsg)
    {
        // 检查响应是否包含错误信息
        if (empty($response) || !is_array($response)) {
            return false;
        }
        
        // 检查响应码
        if (isset($response['resultCode']) && $response['resultCode'] != '0000') {
            $message = $response['resultMsg'] ?? '';
            
            // 优化：先检查临时性错误，绝对不能退款
            $temporaryErrorPatterns = [
                // 网络和超时相关
                'timeout', 'timed out', '超时', '网络', 'network', 'connection',
                'cURL error', 'Connection refused', 'Could not resolve',
                'Network is unreachable', 'Connection reset', 'Connection aborted',
                
                // 系统临时问题
                'system busy', '系统繁忙', 'system maintenance', '系统维护',
                'service unavailable', '服务不可用', 'try again', '再试一次',
                'busy', '繁忙', 'overload', '过载', 'maintenance', '维护',
                
                // 处理中状态
                'processing', '处理中', 'pending', '等待', 'waiting',
                'in progress', '进行中', 'checking', '验证中',
                
                // 临时性错误
                '暂时', '临时', 'temporary', 'retry', '重试', '稍后',
                'rate limit', '频率限制', 'quota exceeded', '配额超限'
            ];
            
            // 如果错误信息包含临时性错误关键词，则不自动退款
            foreach ($temporaryErrorPatterns as $pattern) {
                if (stripos($message, $pattern) !== false || stripos($errorMsg, $pattern) !== false) {
                    Log::info('Owen代付匹配到临时性错误模式: ' . $pattern . '，保持支付中状态');
                    return false;
                }
            }
            
            // 可以安全自动退款的错误类型
            $safeRefundPatterns = [
                // 商户配置问题
                'merchant not found', '商户未找到', 'appID不存在', '商户不存在',
                'merchant disabled', '商户已禁用', '商户状态异常',
                'invalid appID', 'appID无效',
                
                // 权限问题
                'accesskey无效', 'invalid api key', 'unauthorized', 'access denied',
                'signature error', '签名错误', '签名验证失败',
                
                // 余额问题
                'balance not enough', '余额不足', '可代付余额不足',
                'insufficient funds', '资金不足', '账户余额不足',
                
                // 金额限制
                'amount too small', '金额太小', '金额最小值限制',
                'amount too large', '金额太大', '金额超出限制',
                'amount limit', '金额限制', '超出单笔限额',
                
                // IP限制
                'ip not allowed', 'IP不允许', 'ip访问受限',
                'IP address is inconsistent', 'IP地址不一致',
                
                // 参数错误
                'invalid parameter', '参数错误', '参数无效',
                'missing parameter', '缺少参数', '必填参数缺失',
                
                // 业务限制
                'business code error', '业务编码错误', '不支持的业务类型',
                'currency not supported', '币种不支持', '不支持的币种',
                
                // 账户问题
                'account not found', '账户不存在', '收款账户无效',
                'account disabled', '账户已禁用', '账户状态异常',
                
                // 银行问题
                'bank not supported', '银行不支持', '不支持的银行',
                'bank maintenance', '银行维护中', '银行系统维护',
            ];
            
            foreach ($safeRefundPatterns as $pattern) {
                if (stripos($message, $pattern) !== false) {
                    Log::info('Owen代付检测到可自动退款的错误: ' . $message);
                    return true;
                }
            }
            
            // 对于不确定的情况，保持支付中状态，避免误退款
            Log::warning('Owen代付非0000状态码但无法确定失败类型，保持支付中状态: ' . $message);
            return false;
        }
        
        return false;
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
