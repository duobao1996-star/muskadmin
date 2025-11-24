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
            // 上游调用失败，记录错误
            $exceptionMessage = $e->getMessage();
            
            // 检查异常消息是否是原始响应（JSON格式或看起来像原始响应）
            // 如果是原始响应，直接保存，不做任何修改
            $isRawResponse = $this->isRawResponse($exceptionMessage);
            
            if ($isRawResponse) {
                // 直接保存原始响应，不做任何修改
                $errorMsg = $exceptionMessage;
                Log::error('代付订单上游调用失败（原始响应）: ' . $orderData['out_trade_no'] . ' 完整响应: ' . $errorMsg);
            } else {
                // 非原始响应，添加前缀（兼容其他供应商）
                $errorMsg = '代付订单创建失败，上游响应: ' . $exceptionMessage;
                Log::error('代付订单上游调用失败（非原始响应）: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg . ' 原始异常消息: ' . $exceptionMessage);
            }
            
            // 检查是否为超时错误
            if ($this->isTimeoutError($errorMsg, $e)) {
                // 超时错误：不改变订单状态，保持支付中，只记录错误信息
                PayOrder::where('id', $orderData['id'])->update([
                    'supplier_resp_error' => 1, // 标记为需要查询
                    'supplier_resp' => $errorMsg,
                    'supplier_resp_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                    // 注意：不更新status，保持原状态（支付中）
                ]);
                
                Log::warning('上游请求超时，订单保持支付中状态，需要人工处理: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg);
                
                // 重新抛出异常，让调用方知道失败了
                throw $e;
            }
            
            // 🔧 修复：信任上游实现的判断，不再重复处理
            // 上游实现（如CashyPayImpl）已经处理了错误判断和退款逻辑
            // ThreeDaifu只需要记录错误信息，不重复处理业务逻辑
            PayOrder::where('id', $orderData['id'])->update([
                'supplier_resp_error' => 2, // 标记为上游已处理
                'supplier_resp' => $errorMsg,
                'supplier_resp_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
                // 注意：不更新status，让上游实现自己决定订单状态
            ]);
            
            Log::info('上游实现已处理错误和退款逻辑: ' . $orderData['out_trade_no'] . ' 错误: ' . $errorMsg);
            
            // 重新抛出异常，让调用方知道失败了
            throw $e;
        }
    }
    
    /**
     * 判断异常消息是否是原始响应（不做任何修改）
     * 原始响应通常是JSON格式或包含上游的完整响应数据
     */
    private function isRawResponse($message) {
        if (empty($message)) {
            return false;
        }
        
        // 检查是否是JSON格式（包含花括号）
        if (preg_match('/\{.*\}/s', $message) || preg_match('/\[.*\]/s', $message)) {
            $decoded = json_decode($message, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                // 如果是有效的JSON，且包含code、msg、message、tc等字段，可能是原始响应
                if (isset($decoded['code']) || isset($decoded['msg']) || isset($decoded['message']) || isset($decoded['tc'])) {
                    return true;
                }
            }
            // 即使JSON解析失败，但如果包含花括号，也可能是原始响应的一部分
            if (strpos($message, '{') !== false && strpos($message, '}') !== false) {
                return true;
            }
        }
        
        // 检查是否包含URL编码的参数格式（form-urlencoded格式）
        // 例如：code=9999&msg=fields not exists:[supplier_order_no]&tc=1762253158570
        if (strpos($message, '=') !== false && (strpos($message, '&') !== false || preg_match('/^(code|msg|message|tc|data)=/', $message))) {
            return true;
        }
        
        // 检查是否是ZEPAY的响应格式（包含code和msg字段的文本）
        // ZEPAY错误响应通常是：{"code":9999,"msg":"错误信息","tc":时间戳}
        if (preg_match('/"code"\s*:/', $message) && preg_match('/"msg"\s*:/', $message)) {
            return true;
        }
        
        // 检查是否包含ZEPAY特有的错误消息格式（如：fields not exists:[字段名]）
        // 这种格式通常是从ZEPAY直接返回的错误消息
        if (preg_match('/fields not exists|The merchant order already exists|请输入正确的银行code/i', $message)) {
            // 如果消息看起来像是ZEPAY的错误消息，且不是以"代付订单创建失败"开头，可能是原始响应
            if (!preg_match('/^代付订单创建失败/', $message)) {
                return true;
            }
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
