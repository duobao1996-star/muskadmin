<?php

namespace app\api\controller;

class Check
{
    public function sign(){
        $data = request()->param();
        $key = '';
        $signType = $data['sign_type'] ?? 'MD5'; // 默认MD5签名

        if (!empty($data['key'])){
            $key = $data['key'];
            unset($data['key']);
        }
        
        // 移除sign_type参数，不参与签名计算
        unset($data['sign_type']);
        
        // 添加调试信息
        $debugInfo = [
            'received_sign_type' => $signType,
            'sign_type_upper' => strtoupper($signType),
            'is_rsa' => strtoupper($signType) === 'RSA',
            'data_count' => count($data)
        ];
        
        if (strtoupper($signType) === 'RSA') {
            try {
                $resData = $this->makeRSASignCheck($data, $key);
                $resData['debug'] = $debugInfo;
            } catch (\Exception $e) {
                // RSA失败时回退到MD5
                $resData = \app\model\Order::makeSignCheck($data, $key);
                $resData['debug'] = array_merge($debugInfo, [
                    'rsa_error' => $e->getMessage(),
                    'fallback_to_md5' => true
                ]);
            }
        } else {
            $resData = \app\model\Order::makeSignCheck($data, $key);
            $resData['debug'] = $debugInfo;
        }
        
        return json(makeSuccessData($resData));
    }
    
    /**
     * RSA签名验证工具
     */
    private function makeRSASignCheck($param, $privateKey)
    {
        $signArray = $param;
        unset($signArray['sign']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray));
        
        // 格式化私钥
        $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                        chunk_split($privateKey, 64, "\n") . 
                        "-----END PRIVATE KEY-----";
        
        // 生成RSA签名
        $signature = '';
        $res = openssl_sign($beforeString, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        
        if (!$res) {
            throw new \Exception('RSA签名生成失败: ' . openssl_error_string());
        }
        
        $sign = base64_encode($signature);
        
        return [
            'key' => $privateKey,
            'beforeString' => $beforeString,
            'afterString' => $sign,
            'signType' => 'RSA',
            'signLength' => strlen($sign)
        ];
    }

}