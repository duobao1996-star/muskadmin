<?php

namespace app\supplier\common;

/**
 * Owen支付3DES加密工具类
 * 基于Owen支付接口文档中的Java代码实现
 */
class Owen3DESUtil
{
    private static $algorithm = "DESede"; // 3DES算法

    /**
     * 3DES加密
     * @param string $value 待加密字符串
     * @param string $key 原始密钥字符串
     * @return string 加密后的Base64字符串
     * @throws \Exception
     */
    public static function encrypt($value, $key)
    {
        try {
            // 确保密钥长度为24字节（3DES要求）
            $key = self::prepareKey($key);
            
            // 使用3DES加密
            $encrypted = openssl_encrypt($value, 'DES-EDE3', $key, OPENSSL_RAW_DATA);
            
            if ($encrypted === false) {
                throw new \Exception('3DES加密失败: ' . openssl_error_string());
            }
            
            // 转换为Base64编码
            return base64_encode($encrypted);
            
        } catch (\Exception $e) {
            \think\facade\Log::error('Owen 3DES加密异常: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 3DES解密
     * @param string $encryptedValue 加密的Base64字符串
     * @param string $key 原始密钥字符串
     * @return string 解密后的字符串
     * @throws \Exception
     */
    public static function decrypt($encryptedValue, $key)
    {
        try {
            // 确保密钥长度为24字节（3DES要求）
            $key = self::prepareKey($key);
            
            // Base64解码
            $encrypted = base64_decode($encryptedValue);
            
            if ($encrypted === false) {
                throw new \Exception('Base64解码失败');
            }
            
            // 使用3DES解密
            $decrypted = openssl_decrypt($encrypted, 'DES-EDE3', $key, OPENSSL_RAW_DATA);
            
            if ($decrypted === false) {
                throw new \Exception('3DES解密失败: ' . openssl_error_string());
            }
            
            return $decrypted;
            
        } catch (\Exception $e) {
            \think\facade\Log::error('Owen 3DES解密异常: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 准备3DES密钥
     * 确保密钥长度为24字节
     * @param string $key 原始密钥
     * @return string 处理后的密钥
     */
    private static function prepareKey($key)
    {
        // 如果密钥长度不足24字节，重复填充
        if (strlen($key) < 24) {
            $key = str_repeat($key, ceil(24 / strlen($key)));
        }
        
        // 截取前24字节
        return substr($key, 0, 24);
    }

    /**
     * 字节数组转Base64编码
     * @param array $bytes 字节数组
     * @return string Base64字符串
     */
    public static function byte2Base64($bytes)
    {
        return base64_encode(implode('', array_map('chr', $bytes)));
    }

    /**
     * Base64转字节数组
     * @param string $base64 Base64字符串
     * @return array 字节数组
     */
    public static function base642Byte($base64)
    {
        $binary = base64_decode($base64);
        return array_map('ord', str_split($binary));
    }

    /**
     * 测试3DES加密解密
     * @param string $testValue 测试值
     * @param string $testKey 测试密钥
     * @return bool 测试结果
     */
    public static function test($testValue = 'test123', $testKey = 'testkey123')
    {
        try {
            \think\facade\Log::info('Owen 3DES测试开始: value=' . $testValue . ', key=' . $testKey);
            
            // 加密
            $encrypted = self::encrypt($testValue, $testKey);
            \think\facade\Log::info('Owen 3DES加密结果: ' . $encrypted);
            
            // 解密
            $decrypted = self::decrypt($encrypted, $testKey);
            \think\facade\Log::info('Owen 3DES解密结果: ' . $decrypted);
            
            // 验证
            $success = $testValue === $decrypted;
            \think\facade\Log::info('Owen 3DES测试结果: ' . ($success ? '成功' : '失败'));
            
            return $success;
            
        } catch (\Exception $e) {
            \think\facade\Log::error('Owen 3DES测试异常: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 批量加密数组中的指定字段
     * @param array $data 数据数组
     * @param array $fields 需要加密的字段名数组
     * @param string $key 加密密钥
     * @return array 加密后的数据数组
     */
    public static function encryptFields($data, $fields, $key)
    {
        foreach ($fields as $field) {
            if (isset($data[$field]) && !empty($data[$field])) {
                try {
                    $data[$field] = self::encrypt($data[$field], $key);
                } catch (\Exception $e) {
                    \think\facade\Log::error('Owen 3DES字段加密失败: field=' . $field . ', error=' . $e->getMessage());
                }
            }
        }
        
        return $data;
    }

    /**
     * 批量解密数组中的指定字段
     * @param array $data 数据数组
     * @param array $fields 需要解密的字段名数组
     * @param string $key 解密密钥
     * @return array 解密后的数据数组
     */
    public static function decryptFields($data, $fields, $key)
    {
        foreach ($fields as $field) {
            if (isset($data[$field]) && !empty($data[$field])) {
                try {
                    $data[$field] = self::decrypt($data[$field], $key);
                } catch (\Exception $e) {
                    \think\facade\Log::error('Owen 3DES字段解密失败: field=' . $field . ', error=' . $e->getMessage());
                }
            }
        }
        
        return $data;
    }
}
