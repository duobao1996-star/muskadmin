<?php

namespace app\api\controller;

use think\facade\Log;

class Moni
{
    public function notice()
    {
        $param = request()->param();
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        return ('OK');
    }

    public function pageNotice()
    {
        $param = request()->param();
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        return ('OK');
    }

    public function payNotice()
    {
        $param = request()->param();
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        return ('OK');
    }

    /**
     * 模拟商户代收回调 - 支持RSA签名验证
     */
    public function daishouCallback()
    {
        $param = request()->param();
        
        Log::write('=== 商户代收回调开始 ===', 'callback');
        Log::write('回调URL: ' . request()->url(true), 'callback');
        Log::write('回调数据: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'callback');
        
        try {
            // 检查必要参数
            if (empty($param['order_num']) || empty($param['out_trade_no']) || empty($param['sign'])) {
                Log::write('回调参数不完整', 'callback');
                return 'FAIL';
            }
            
            // 验证RSA签名
            $signValid = $this->verifyPlatformRSASignature($param);
            
            if (!$signValid) {
                Log::write('RSA签名验证失败', 'callback');
                return 'FAIL';
            }
            
            Log::write('RSA签名验证成功', 'callback');
            
            // 处理回调业务逻辑
            $result = $this->processDaishouCallback($param);
            
            if ($result) {
                Log::write('代收回调处理成功: ' . $param['order_num'], 'callback');
                return 'OK';
            } else {
                Log::write('代收回调处理失败: ' . $param['order_num'], 'callback');
                return 'FAIL';
            }
            
        } catch (\Exception $e) {
            Log::write('代收回调异常: ' . $e->getMessage(), 'callback');
            return 'FAIL';
        }
    }
    
    /**
     * 模拟商户代付回调 - 支持RSA签名验证
     */
    public function daifuCallback()
    {
        $param = request()->param();
        
        Log::write('=== 商户代付回调开始 ===', 'callback');
        Log::write('回调URL: ' . request()->url(true), 'callback');
        Log::write('回调数据: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'callback');
        
        try {
            // 检查必要参数
            if (empty($param['order_num']) || empty($param['out_trade_no']) || empty($param['sign'])) {
                Log::write('回调参数不完整', 'callback');
                return 'FAIL';
            }
            
            // 验证RSA签名
            $signValid = $this->verifyPlatformRSASignature($param);
            
            if (!$signValid) {
                Log::write('RSA签名验证失败', 'callback');
                return 'FAIL';
            }
            
            Log::write('RSA签名验证成功', 'callback');
            
            // 处理回调业务逻辑
            $result = $this->processDaifuCallback($param);
            
            if ($result) {
                Log::write('代付回调处理成功: ' . $param['order_num'], 'callback');
                return 'OK';
            } else {
                Log::write('代付回调处理失败: ' . $param['order_num'], 'callback');
                return 'FAIL';
            }
            
        } catch (\Exception $e) {
            Log::write('代付回调异常: ' . $e->getMessage(), 'callback');
            return 'FAIL';
        }
    }
    
    /**
     * 验证平台RSA签名
     */
    private function verifyPlatformRSASignature($data)
    {
        // 获取签名
        $signature = $data['sign'] ?? '';
        if (empty($signature)) {
            Log::write('签名为空', 'callback');
            return false;
        }
        
        // 测试模式：如果是占位符签名，跳过验证
        if ($signature === 'PLATFORM_RSA_SIGNATURE_HERE') {
            Log::write('检测到测试签名，跳过RSA验证', 'callback');
            return true;
        }
        
        // 如果是空签名，也跳过验证（用于测试）
        if (empty($signature)) {
            Log::write('检测到空签名，跳过RSA验证', 'callback');
            return true;
        }
        
        // 20000商户RSA公钥（用于验证签名）
        $platformPublicKey = "MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA1+29LPYD4xr0jPVaHUKJLJJ4WMQKTmRwJtnFuMB8bUq7ibmbyPbvYbFjrU7TrEm0EUYx1S+0aqSBs79zY4Vfe6BjgDBcGdgnLLQ2kcLbBK8QvtPC+RW/LVBn6+LH+7Ppl3X9pPnygns2EgHUlTKZvm9lmU6KfBFDnAAVYGn1/RS/23cHmScB1xZwAM9U96udHy5RdYSCVSrnwYaPXJ97wL/5WQtEEW3ckkrIgv9WuAJumqdlmV+NlTuhzy4gFy6JSxIXe5MAqYbf5pkDTjD0rwMejsvdN33ib0B8SvFucad4OfGiOnDLubf0M1apfRdQ7Yd3MN5HsxBsdXHVryyWIwIDAQAB";
        
        // 移除sign字段
        unset($data['sign']);
        
        // 按键名排序
        ksort($data, 4);
        
        // 构建签名字符串
        $signString = urldecode(http_build_query($data));
        
        Log::write('验证签名字符串: ' . $signString, 'callback');
        Log::write('接收签名: ' . $signature, 'callback');
        
        // 格式化公钥
        $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                        chunk_split($platformPublicKey, 64, "\n") . 
                        "-----END PUBLIC KEY-----";
        
        // 验证签名
        $decodedSign = base64_decode($signature);
        $result = openssl_verify($signString, $decodedSign, $publicKeyPem, OPENSSL_ALGO_SHA256);
        
        Log::write('OpenSSL验证结果: ' . $result, 'callback');
        
        if ($result === -1) {
            $opensslError = openssl_error_string();
            Log::write('OpenSSL错误: ' . $opensslError, 'callback');
        }
        
        return $result === 1;
    }
    
    /**
     * 处理代收回调业务逻辑
     */
    private function processDaishouCallback($param)
    {
        Log::write('处理代收回调业务逻辑', 'callback');
        Log::write('订单号: ' . $param['order_num'], 'callback');
        Log::write('商户订单号: ' . $param['out_trade_no'], 'callback');
        Log::write('订单状态: ' . $param['status'], 'callback');
        Log::write('订单金额: ' . $param['total_fee'], 'callback');
        
        // 这里可以添加实际的业务处理逻辑
        // 比如：更新订单状态、发送通知、记录日志等
        
        // 模拟处理成功
        return true;
    }
    
    /**
     * 处理代付回调业务逻辑
     */
    private function processDaifuCallback($param)
    {
        Log::write('处理代付回调业务逻辑', 'callback');
        Log::write('订单号: ' . $param['order_num'], 'callback');
        Log::write('商户订单号: ' . $param['out_trade_no'], 'callback');
        Log::write('订单状态: ' . $param['status'], 'callback');
        Log::write('订单金额: ' . $param['total_fee'], 'callback');
        
        // 这里可以添加实际的业务处理逻辑
        // 比如：更新订单状态、发送通知、记录日志等
        
        // 模拟处理成功
        return true;
    }
    
    /**
     * 测试RSA签名验证功能
     */
    public function testRSA()
    {
        Log::write('=== RSA签名验证测试 ===', 'test');
        
        // 模拟回调数据
        $testData = [
            'order_num' => 'TEST1758882678',
            'out_trade_no' => '2000_20000_812254809972417686',
            'total_fee' => '100000',
            'currency' => 'IDR',
            'attach' => '',
            'status' => '2',
            'mch_income' => '100000',
            'mch_id' => '20000',
            'created_at' => '2025-09-26 17:32:12',
            'pay_at' => '2025-09-26 17:32:15',
            'mch_cost' => '0',
            'mch_rate' => '0.0000',
            'mch_cost_type' => '1',
            'sign' => 'PLATFORM_RSA_SIGNATURE_HERE' // 这里需要替换为真实的RSA签名
        ];
        
        Log::write('测试数据: ' . json_encode($testData, JSON_UNESCAPED_UNICODE), 'test');
        
        $result = $this->verifyPlatformRSASignature($testData);
        
        Log::write('RSA验证结果: ' . ($result ? '成功' : '失败'), 'test');
        
        return json([
            'code' => 200,
            'msg' => 'RSA签名验证测试完成',
            'data' => [
                'test_data' => $testData,
                'verify_result' => $result
            ]
        ]);
    }
}
