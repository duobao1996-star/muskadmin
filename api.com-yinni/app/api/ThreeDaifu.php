<?php

namespace app\api\logic;

use app\model\PayOrder;
use app\supplier\factory\SupplierFactory;
use RuntimeException;
use think\facade\Log;

class ThreeDaifu
{

    public function makeOrder($orderData, $payWayInfo)
    {
        $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $payWayInfo['controller']);
        if (empty($orderPayImpl)) {
            throw new RuntimeException('配置错误,请联系客服#empty_controller02');
        }
        
        try {
            $resData = $orderPayImpl->create($orderData);
            Log::info('代付订单上游调用成功: ' . $orderData['out_trade_no']);
            return $resData;
        } catch (\Exception $e) {
            // 上游调用失败，标记订单失败并记录错误
            $errorMsg = '代付订单创建失败，上游响应: ' . $e->getMessage();
            Log::error('代付订单上游调用失败: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg);
            
            // 标记订单为失败状态
            PayOrder::where('id', $orderData['id'])->update([
                'status' => PayOrder::STATUS_FAIL,
                'supplier_resp_error' => 2,
                'supplier_resp' => $errorMsg,
                'supplier_resp_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            
            // 🔧 处理退款逻辑：对于确定性失败立即退款
            if ($this->shouldAutoRefund($errorMsg)) {
                try {
                    PayOrder::ToFailWithMoney($orderData['id']);
                    // ⭐ 重要：退款后通知商户
                    \think\facade\Queue::push(\app\job\PayNotice::class, ['id' => $orderData['id']], 'PayNotice');
                    Log::info('上游确定性失败，已自动退款并通知商户: ' . $orderData['out_trade_no'] . ' 原因: ' . $errorMsg);
                } catch (Exception $refundException) {
                    Log::error('自动退款失败: ' . $refundException->getMessage());
                    // 退款失败，加入队列重试
                    \think\facade\Queue::push(\app\job\PayNotice::class, ['id' => $orderData['id']], 'PayNotice');
                }
            } else {
                Log::warning('上游失败但需要查询确认，暂不退款: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg);
            }
            
            // 重新抛出异常，让调用方知道失败了
            throw $e;
        }
    }
    
    /**
     * 判断是否应该自动退款（确定性失败）
     */
    private function shouldAutoRefund($errorMsg) {
        $autoRefundPatterns = [
            // 商户配置问题
            'merchant not found', '商户未找到', 'mchId不存在', '商户不存在',
            'merchant disabled', '商户已禁用', '商户状态异常',
            'invalid mchId', 'mchId无效',
            
            // 权限问题
            'accesskey无效', 'invalid api key', 'unauthorized', 'access denied',
            'signature error', '签名错误', '签名验证失败',
            'app id not found', 'appId不存在',
            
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
            'whitelist', '白名单',
            
            // 参数错误
            'invalid parameter', '参数错误', 'parameter missing',
            'format error', '格式错误', 'invalid format',
            'required field missing', '必填字段缺失',
            
            // 银行账户问题
            'invalid bank code', '银行代码错误', '银行不支持',
            'invalid account', '账户格式错误', '账号不正确',
            'account not found', '账户不存在',
            
            // 业务规则
            'duplicate order', '重复订单', 'order already exists',
            'service not available', '服务不可用',
            'service time', '服务时间', '非服务时间',
            'maintenance', '系统维护', 'under maintenance',
        ];
        
        foreach ($autoRefundPatterns as $pattern) {
            if (stripos($errorMsg, $pattern) !== false) {
                return true;
            }
        }
        
        // 网络超时等不确定性错误不自动退款
        return false;
    }
}
