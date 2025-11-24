<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;
use app\supplier\factory\SupplierFactory;
use app\supplier\Imples\StarpagoImpl;
use app\service\BankCodeConverter;
use Exception;
use think\facade\Log;

class StarpagoPayImpl implements PayInterface
{
    /**
     * @var StarpagoImpl
     */
    private $getModel;

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            // 代理配置由 StarpagoImpl 处理
        }
        $this->getModel = new StarpagoImpl();
    }

    /**
     * 获取Starpago银行代码
     * @param string $bankNumber 平台银行编号
     * @return string Starpago银行代码
     */
    private function getStarpagoBankCode($bankNumber)
    {
        // 银行代码映射表（根据Starpago文档）
        $bankMapping = [
            '1' => 'BCA',      // BCA
            '2' => 'BRI',      // BRI
            '3' => 'MANDIRI',  // MANDIRI
            '4' => 'BNI',      // BNI
            '5' => 'BSI',      // BSI
            '6' => 'PERMATA',  // PERMATA
            '7' => 'CIMB',     // CIMB
            '8' => 'DANAMON',  // DANAMON
            '9' => 'OCBC',     // OCBC
            '10' => 'HANA',    // HANA
        ];
        
        $bankCode = $bankMapping[$bankNumber] ?? 'BCA';
        
        Log::info("Starpago银行映射: 平台编号{$bankNumber} -> Starpago银行代码{$bankCode}");
        return $bankCode;
    }

    /**
     * 获取支付方式
     * @param string $bankNumber 银行编号
     * @return string 支付方式
     */
    private function getPayMethod($bankNumber)
    {
        // 根据银行编号确定支付方式
        // 大部分银行使用ID_VA（虚拟账户）
        return 'ID_VA';
    }

    /**
     * 格式化账户名称
     * @param string $accountName 账户名称
     * @return string 格式化后的账户名称
     */
    private function formatAccountName($accountName)
    {
        // 如果为空，返回默认值
        if (empty($accountName)) {
            return 'Default Account';
        }
        
        // 移除特殊字符，只保留字母、数字和空格
        $formatted = preg_replace('/[^a-zA-Z0-9\s]/', '', $accountName);
        $formatted = trim($formatted);
        
        // 如果过滤后为空，返回默认值
        if (empty($formatted)) {
            return 'Default Account';
        }
        
        return $formatted;
    }

    /**
     * 创建代付订单
     * @param array $orderData 订单数据
     * @param array $passageWayDevConfig 通道配置
     * @return array 创建结果
     */
    public function create($orderData, $passageWayDevConfig = [])
    {
        // 修复：检查必要的订单数据
        if (empty($orderData['id'])) {
            Log::error('Starpago代付订单数据缺少id字段: ' . json_encode($orderData, JSON_UNESCAPED_UNICODE));
            throw new Exception('订单数据异常：缺少订单ID');
        }
        
        if (empty($orderData['out_trade_no'])) {
            Log::error('Starpago代付订单数据缺少out_trade_no字段: ' . json_encode($orderData, JSON_UNESCAPED_UNICODE));
            throw new Exception('订单数据异常：缺少订单号');
        }
        
        $url = $this->getModel->baseUrl . '/api/v2/payout/order/create';
        
        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAIFU);
        
        // 构建代付参数
        $requestData = [
            'appId' => $this->getModel->appId,
            'merOrderNo' => $orderData['out_trade_no'],
            'currency' => 'IDR',
            'amount' => number_format($orderData['order_fee'], 0, '.', ''), // Starpago要求整数
            'notifyUrl' => $appApiDomain . '/supplier/Starpagopay/paynotifyUrl',
            'payMethod' => $this->getPayMethod($orderData['bank_number'] ?? '1'),
            'extra' => [
                'bankCode' => $this->getStarpagoBankCode($orderData['bank_number'] ?? '1'),
                'accountNo' => $orderData['account_no'],
                'accountName' => $this->formatAccountName($orderData['account_name'] ?? 'Default Account'),
                'mobile' => $orderData['mobile'] ?? '081234567890', // 默认手机号
                'email' => $orderData['email'] ?? 'user@example.com' // 默认邮箱
            ],
            'attach' => $orderData['out_trade_no'] // 使用订单号作为附加信息
        ];
        
        // 生成签名
        $sign = $this->getModel->generateSign($requestData, $this->getModel->appSecret);
        $requestData['sign'] = $sign;
        
        Log::info('Starpago代付请求参数: ' . json_encode($requestData, JSON_UNESCAPED_UNICODE));
        
        // 保存请求数据到数据库 - 参考其他代付通道
        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => json_encode($requestData, JSON_UNESCAPED_UNICODE),
            'supplier_key'     => 'Starpago-AppSecret' // 只存储标识，不存储完整密钥
        ]);
        
        // 修复：保存原始订单ID，避免被覆盖
        $originalOrderId = $orderData['id'];
        $originalOutTradeNo = $orderData['out_trade_no'];
        
        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 30,
                'verify' => false,
                'proxy' => $this->getModel->proxy
            ]);
            
            $response = $client->post($url, [
                'json' => $requestData,
                'headers' => [
                    'Content-Type' => 'application/json;charset=utf-8',
                    'Accept' => 'application/json',
                    'User-Agent' => 'XiaodaoPay/1.0'
                ]
            ]);
            
            $responseBody = $response->getBody()->getContents();
            $result = json_decode($responseBody, true);
            
            Log::info('Starpago代付响应结果: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
            
            // 保存响应数据到数据库 - 参考其他代付通道
            PayOrder::updateResp($originalOrderId, $responseBody);
            
            // 检查HTTP状态码
            if ($response->getStatusCode() !== 200) {
                Log::error("Starpago代付HTTP状态码异常: {$response->getStatusCode()}");
                throw new Exception("HTTP请求失败，状态码：{$response->getStatusCode()}。需要二次核验订单状态！");
            }
            
            // 验证响应签名
            if (isset($result['data']['sign'])) {
                $responseSign = $result['data']['sign'];
                unset($result['data']['sign']);
                
                $calculatedSign = $this->getModel->generateSign($result['data'], $this->getModel->appSecret);
                if ($responseSign !== $calculatedSign) {
                    Log::error('Starpago代付响应签名验证失败');
                    throw new Exception('响应签名验证失败');
                }
                
                // 恢复签名字段
                $result['data']['sign'] = $responseSign;
            }
            
            if ($result['code'] === 0) {
                $orderData = $result['data'];
                
                // 保存上游订单号 - 参考其他代付通道
                if (!empty($orderData['orderNo'])) {
                    PayOrder::where('id', '=', $originalOrderId)->update(['supplier_number' => $orderData['orderNo']]);
                }
                
                // 根据订单状态处理
                switch ($orderData['orderStatus']) {
                    case 0:
                    case 1:
                    case -4:
                        // 代付处理中
                        return [
                            'success' => true,
                            'status' => 'processing',
                            'orderNo' => $orderData['orderNo'],
                            'merOrderNo' => $orderData['merOrderNo'],
                            'amount' => $orderData['amount'],
                            'currency' => $orderData['currency'],
                            'message' => '代付处理中'
                        ];
                        
                    case 2:
                    case 3:
                        // 代付成功
                        return [
                            'success' => true,
                            'status' => 'success',
                            'orderNo' => $orderData['orderNo'],
                            'merOrderNo' => $orderData['merOrderNo'],
                            'amount' => $orderData['amount'],
                            'currency' => $orderData['currency'],
                            'message' => '代付成功'
                        ];
                        
                    case -1:
                    case -2:
                    case -3:
                        // 代付失败
                        return [
                            'success' => false,
                            'status' => 'failed',
                            'orderNo' => $orderData['orderNo'],
                            'merOrderNo' => $orderData['merOrderNo'],
                            'amount' => $orderData['amount'],
                            'currency' => $orderData['currency'],
                            'message' => $orderData['message'] ?? '代付失败'
                        ];
                        
                    default:
                        Log::warning("Starpago代付未知状态: {$orderData['orderStatus']}");
                        return [
                            'success' => false,
                            'status' => 'unknown',
                            'orderNo' => $orderData['orderNo'],
                            'merOrderNo' => $orderData['merOrderNo'],
                            'amount' => $orderData['amount'],
                            'currency' => $orderData['currency'],
                            'message' => '未知状态'
                        ];
                }
            } else {
                // 安全获取错误信息，避免 Undefined index 错误
                $errorMsg = $result['msg'] ?? $result['message'] ?? $result['error'] ?? '未知错误';
                Log::error("Starpago代付创建失败: {$errorMsg}");
                Log::error("Starpago代付完整响应: " . json_encode($result, JSON_UNESCAPED_UNICODE));
                
                // 即使创建失败，也要尝试保存上游订单号（如果存在） - 参考其他代付通道
                if (!empty($result['data']['orderNo'])) {
                    PayOrder::where('id', '=', $originalOrderId)->update(['supplier_number' => $result['data']['orderNo']]);
                }
                
                // 如果是400错误且有明确参数验证失败，可以直接判定失败
                if ($result['code'] === 400) {
                    // 注意：不需要再次调用markSupplierRespError，因为已经通过updateResp保存了响应数据
                    // PayOrder::markSupplierRespError($orderData['id'], $responseBody);
                    return [
                        'success' => false,
                        'status' => 'failed',
                        'message' => '参数验证失败: ' . $errorMsg
                    ];
                } else {
                    // 其他情况需要二次核验
                    return [
                        'success' => false,
                        'status' => 'need_verify',
                        'message' => '需要二次核验订单状态: ' . $errorMsg
                    ];
                }
            }
            
        } catch (Exception $e) {
            Log::error('Starpago代付异常: ' . $e->getMessage());
            
            // 只有在没有保存过响应数据时才标记为供应商响应错误
            // 避免重复追加错误信息
            $existingResp = PayOrder::where('id', '=', $originalOrderId)->value('supplier_resp');
            if (empty($existingResp)) {
                PayOrder::markSupplierRespError($originalOrderId, $e->getMessage());
            }
            
            // 如果是HTTP非200错误，需要二次核验
            if (strpos($e->getMessage(), 'HTTP请求失败') !== false) {
                return [
                    'success' => false,
                    'status' => 'need_verify',
                    'message' => 'HTTP请求失败，需要二次核验订单状态'
                ];
            }
            
            throw $e;
        }
    }

    /**
     * 二次核验订单状态
     * @param string $merOrderNo 商户订单号
     * @return array 核验结果
     */
    public function verifyOrderStatus($merOrderNo)
    {
        try {
            $result = $this->getModel->queryPayoutOrder($merOrderNo);
            
            if ($result['code'] === 0) {
                $orderData = $result['data'];
                
                return [
                    'success' => true,
                    'status' => $this->getStatusByOrderStatus($orderData['orderStatus']),
                    'orderNo' => $orderData['orderNo'],
                    'merOrderNo' => $orderData['merOrderNo'],
                    'amount' => $orderData['amount'],
                    'currency' => $orderData['currency'],
                    'message' => $orderData['message'] ?? ''
                ];
            } else {
                // 安全获取错误信息，避免 Undefined index 错误
                $errorMsg = $result['msg'] ?? $result['message'] ?? $result['error'] ?? '未知错误';
                return [
                    'success' => false,
                    'message' => '查询失败: ' . $errorMsg
                ];
            }
        } catch (Exception $e) {
            Log::error('Starpago二次核验异常: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => '核验异常: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 根据订单状态获取状态描述
     * @param int $orderStatus 订单状态
     * @return string 状态描述
     */
    private function getStatusByOrderStatus($orderStatus)
    {
        switch ($orderStatus) {
            case 0:
            case 1:
            case -4:
                return 'processing';
            case 2:
            case 3:
                return 'success';
            case -1:
            case -2:
            case -3:
                return 'failed';
            default:
                return 'unknown';
        }
    }

    /**
     * 实现PayInterface接口 - 查询订单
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
            $result = $this->verifyOrderStatus($merOrderNo);
            return $result;
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 实现PayInterface接口 - 处理通知
     * @param array $param 通知参数
     * @return array|bool 处理结果
     */
    public function notice($param)
    {
        try {
            Log::info('Starpago代付notice开始处理: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            
            // 处理回调通知
            $result = $this->getModel->handlePayoutCallback($param);
            
            if (!$result['success']) {
                Log::error('Starpago代付回调处理失败: ' . $result['message']);
                return false;
            }
            
            $merOrderNo = $result['merOrderNo'];
            $status = $result['status'];
            
        Log::info('Starpago代付回调处理结果: orderNo=' . $merOrderNo . ', status=' . $status);
        
        // 根据状态处理业务逻辑
        if ($status === 'success') {
            // 代付成功 - 通知下游商户
            Log::info('Starpago代付成功，开始处理订单: orderNum=' . $merOrderNo);
            
            // 修复：先更新订单信息，再调用 noticePaySuccess（参考Cashy实现）
            try {
                $update = [];
                if (!empty($result['orderNo'])) {
                    $update['supplier_number'] = $result['orderNo'];
                }
                if (isset($result['amount'])) {
                    $update['order_fee'] = $result['amount'];
                }
                if (!empty($result['receiptUrl'])) {
                    $update['evidence'] = $result['receiptUrl'];
                }
                if (!empty($update)) {
                    PayOrder::where('out_trade_no', $merOrderNo)->update($update);
                }
            } catch (\Throwable $e) {
                Log::warning('Starpago代付回调成功写入附加信息异常: ' . $e->getMessage());
            }
            
            try {
                $res = PayOrder::noticePaySuccess($merOrderNo);
                Log::info('Starpago代付notice处理结果: ' . ($res ? '成功' : '失败'));
                return $res;
            } catch (\Exception $e) {
                Log::error('Starpago代付notice处理异常: ' . $e->getMessage() . ' 文件: ' . $e->getFile() . ' 行号: ' . $e->getLine());
                return false;
            }
        } elseif ($status === 'failed') {
            // 修复：代付回调失败时需要查询确认后再处理，避免误退款
            Log::info('Starpago代付回调显示失败: status=failed, 开始查询上游确认: orderNum=' . $merOrderNo);
            
            if (empty($merOrderNo)) {
                Log::error('Starpago代付回调缺少订单号，无法处理');
                return false;
            }
            
            // 查询上游订单状态
            try {
                $queryResult = $this->query(['out_trade_no' => $merOrderNo], []);
                
                if ($queryResult && $queryResult['success']) {
                    $queryStatus = $queryResult['status'] ?? '';
                    Log::info('Starpago代付查询结果: orderNum=' . $merOrderNo . 
                             ', queryStatus=' . $queryStatus . 
                             ', callbackStatus=failed');
                    
                    // 只有查询也确认失败，才执行退款
                    if ($queryStatus === 'failed') {
                        Log::info('Starpago代付查询确认失败，执行自动退款: orderNum=' . $merOrderNo);
                        
                        // 修复：补全订单信息后再退款
                        try {
                            $update = [];
                            if (!empty($result['orderNo'])) {
                                $update['supplier_number'] = $result['orderNo'];
                            }
                            if (isset($result['amount'])) {
                                $update['order_fee'] = $result['amount'];
                            }
                            // 保存上游错误原因到 res_msg（截断以防过长）
                            if (!empty($result['message'])) {
                                $msg = (string)$result['message'];
                                $update['res_msg'] = substr($msg, 0, 255);
                            }
                            if (!empty($update)) {
                                PayOrder::where('out_trade_no', $merOrderNo)->update($update);
                            }
                        } catch (\Throwable $e) {
                            Log::warning('Starpago代付回调失败写入附加信息异常: ' . $e->getMessage());
                        }
                        
                        PayOrder::toToFail($merOrderNo);
                    } elseif ($queryStatus === 'success') {
                        Log::warning('Starpago代付回调显示失败但查询显示成功，状态不一致！保持支付中等待人工核查: orderNum=' . $merOrderNo);
                        // 状态矛盾：回调说失败，查询说成功 → 保持支付中，人工核查
                    } else {
                        Log::warning('Starpago代付回调显示失败但查询状态不明确(' . $queryStatus . ')，保持支付中等待人工核查: orderNum=' . $merOrderNo);
                        // 查询状态不明确 → 保持支付中，人工核查
                    }
                } else {
                    Log::warning('Starpago代付回调失败但查询失败，保持支付中等待人工核查: orderNum=' . $merOrderNo);
                    // 查询失败 → 保持支付中，人工核查
                }
            } catch (\Exception $e) {
                Log::error('Starpago代付查询确认异常: orderNum=' . $merOrderNo . ', 错误: ' . $e->getMessage());
                // 查询异常 → 保持支付中，人工核查
            }
            
            return true;
        } else {
            // 其他状态（如processing）返回数据但不处理业务逻辑
            Log::info('Starpago代付状态为: ' . $status . ', 不处理业务逻辑');
            return [
                'out_trade_no' => $merOrderNo,
                'supplier_number' => $result['orderNo'] ?? '',
                'total_fee' => $result['amount'] ?? 0,
                'status' => $status,
                'currency' => $result['currency'] ?? 'IDR'
            ];
        }
            
        } catch (Exception $e) {
            Log::error('Starpago代付通知处理异常: ' . $e->getMessage() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }

    /**
     * 实现PayInterface接口 - 转为失败
     * @param array $param 参数
     * @return array 处理结果
     */
    public function toToFail($param)
    {
        // Starpago不支持手动转为失败
        return [
            'success' => false,
            'message' => 'Starpago不支持手动转为失败'
        ];
    }

    /**
     * 实现PayInterface接口 - 查询余额
     * @return array 余额查询结果
     */
    public function balance()
    {
        try {
            $result = $this->getModel->queryBalance();
            
            // 检查响应格式
            if (isset($result['code']) && $result['code'] === 0 && isset($result['data'])) {
                $data = $result['data'];
                
                // 转换为 Balance.php 兼容的直接格式: {"money": ..., "freeze_money": ...}
                // 代付通道使用 payoutValue（代付余额）作为主要余额
                return [
                    'money' => $data['payoutValue'] ?? 0,           // 代付余额
                    'freeze_money' => $data['disableValue'] ?? 0,    // 冻结金额
                    // 保留原始数据用于参考
                    'payinValue' => $data['payinValue'] ?? 0,         // 代收余额（保留用于参考）
                    'currency' => $data['currency'] ?? 'IDR'
                ];
            } else {
                // 查询失败的情况
                $errorMsg = $result['msg'] ?? $result['message'] ?? '查询失败';
                Log::error('Starpago余额查询失败: ' . $errorMsg);
                // 返回空余额，避免更新失败
                return [
                    'money' => 0,
                    'freeze_money' => 0,
                    'error' => $errorMsg
                ];
            }
        } catch (Exception $e) {
            Log::error('Starpago余额查询异常: ' . $e->getMessage());
            // 返回空余额，避免更新失败
            return [
                'money' => 0,
                'freeze_money' => 0,
                'error' => $e->getMessage()
            ];
        }
    }
}
