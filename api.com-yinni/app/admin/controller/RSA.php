<?php

namespace app\admin\controller;

use app\admin\logic\GoogleCode;
use app\exception\RunErrorException;
use app\model\Mch;
use app\model\MchActionLog;

class RSA extends AdminBase
{
    /**
     * 验证谷歌验证码并执行RSA相关操作
     * POST /admin/mch/rsa/verify-google
     */
    public function verifyGoogle()
    {
        $params = [
            'code' => $this->request->param('code', null),
            'action' => $this->request->param('action', null),
        ];
        
        $rule = [
            'code' => 'require',
            'action' => 'require|in:generate,update,test',
        ];
        
        $message = [
            'code.require' => '谷歌验证码不能为空',
            'action.require' => '操作类型不能为空',
            'action.in' => '操作类型无效',
        ];

        // 基础数据验证
        $this->validate($params, $rule, $message);

        try {
            // 验证谷歌验证码
            $googleCode = new GoogleCode();
            
            if ($this->role === 'mch' || $this->role === 'daili') {
                $googleCode->checkMchGoogleCode($this->mch_id, $params['code'], 'mch');
            } else {
                $googleCode->checkMchGoogleCode($this->admin_id, $params['code'], 'admin');
            }

            // 根据操作类型执行相应的RSA操作
            switch ($params['action']) {
                case 'generate':
                    return $this->generateRSAKeys();
                case 'update':
                    return $this->updateRSAPublicKey();
                case 'test':
                    return $this->testRSASignature();
                default:
                    throw new RunErrorException('不支持的操作类型');
            }

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 生成RSA密钥对
     */
    private function generateRSAKeys()
    {
        try {
            // 生成RSA密钥对
            $config = [
                "digest_alg" => "sha256",
                "private_key_bits" => 2048,
                "private_key_type" => OPENSSL_KEYTYPE_RSA,
            ];
            
            $res = openssl_pkey_new($config);
            if (!$res) {
                throw new RunErrorException('RSA密钥生成失败');
            }

            // 获取私钥
            openssl_pkey_export($res, $privateKey);
            
            // 获取公钥
            $keyDetails = openssl_pkey_get_details($res);
            $publicKey = $keyDetails["key"];
            
            // 提取公钥内容（去除PEM头尾）
            $publicKeyContent = str_replace([
                "-----BEGIN PUBLIC KEY-----",
                "-----END PUBLIC KEY-----",
                "\n",
                "\r"
            ], "", $publicKey);

            // 更新商户RSA密钥
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = Mch::find($mchId);
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            $mch->rsa_public_key = $publicKeyContent;
            $mch->sign_type = 'RSA';
            $mch->save();

            // 记录操作日志
            MchActionLog::addLog($mchId, "生成RSA密钥对");

            return json(makeSuccessData([
                'rsa_public_key' => $publicKeyContent,
                'rsa_public_key_pem' => $publicKey,
                'rsa_private_key' => str_replace([
                    "-----BEGIN PRIVATE KEY-----",
                    "-----END PRIVATE KEY-----",
                    "\n",
                    "\r"
                ], "", $privateKey),
                'rsa_private_key_pem' => $privateKey,
                'warning' => '私钥仅显示一次，请妥善保存'
            ], 'RSA密钥对生成成功'));

        } catch (\Exception $e) {
            throw new RunErrorException('RSA密钥生成失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新RSA公钥
     */
    private function updateRSAPublicKey()
    {
        $params = [
            'rsa_public_key' => $this->request->param('rsa_public_key', null),
        ];
        
        $rule = [
            'rsa_public_key' => 'require',
        ];
        
        $message = [
            'rsa_public_key.require' => 'RSA公钥不能为空',
        ];

        $this->validate($params, $rule, $message);

        try {
            // 验证公钥格式
            $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                           chunk_split($params['rsa_public_key'], 64, "\n") . 
                           "-----END PUBLIC KEY-----";
            
            $res = openssl_pkey_get_public($publicKeyPem);
            if (!$res) {
                throw new RunErrorException('RSA公钥格式无效');
            }

            // 更新商户RSA公钥
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = Mch::find($mchId);
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            $mch->rsa_public_key = $params['rsa_public_key'];
            $mch->sign_type = 'RSA';
            $mch->save();

            // 记录操作日志
            MchActionLog::addLog($mchId, "更新RSA公钥");

            return json(makeSuccessData([
                'rsa_public_key' => $params['rsa_public_key'],
                'rsa_public_key_pem' => $publicKeyPem,
            ], 'RSA公钥更新成功'));

        } catch (\Exception $e) {
            throw new RunErrorException('RSA公钥更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 测试RSA签名
     */
    private function testRSASignature()
    {
        $params = [
            'test_data' => $this->request->param('test_data', null),
            'private_key' => $this->request->param('private_key', null),
        ];
        
        $rule = [
            'test_data' => 'require|array',
            'private_key' => 'require',
        ];
        
        $message = [
            'test_data.require' => '测试数据不能为空',
            'test_data.array' => '测试数据格式错误',
            'private_key.require' => '私钥不能为空',
        ];

        $this->validate($params, $rule, $message);

        try {
            // 生成测试签名
            $testParams = $params['test_data'];
            $testParams['sign_type'] = 'RSA';
            
            // 生成签名
            $signature = $this->makeRSASign($testParams, $params['private_key']);
            $testParams['sign'] = $signature;

            return json(makeSuccessData([
                'test_params' => $testParams,
                'signature' => $signature,
                'note' => '请使用这些参数测试RSA签名验证'
            ], 'RSA签名测试成功'));

        } catch (\Exception $e) {
            throw new RunErrorException('RSA签名测试失败: ' . $e->getMessage());
        }
    }

    /**
     * 生成RSA签名
     */
    private function makeRSASign($data, $privateKey)
    {
        // 移除sign字段
        unset($data['sign']);
        
        // 按键名排序
        ksort($data);
        
        // 构建签名字符串
        $signString = http_build_query($data);
        
        // 准备私钥
        $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                        chunk_split($privateKey, 64, "\n") . 
                        "-----END PRIVATE KEY-----";
        
        // 生成签名
        $signature = '';
        $res = openssl_sign($signString, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        
        if (!$res) {
            throw new RunErrorException('RSA签名生成失败');
        }
        
        return base64_encode($signature);
    }

    /**
     * 获取RSA公钥信息
     * GET /admin/mch/rsa/public-key
     */
    public function getPublicKey()
    {
        try {
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = Mch::find($mchId);
            
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            if (empty($mch['rsa_public_key'])) {
                return json(makeSuccessData([
                    'has_rsa_key' => false,
                    'rsa_public_key' => null,
                    'rsa_public_key_pem' => null,
                ], '未配置RSA密钥'));
            }

            $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                           chunk_split($mch['rsa_public_key'], 64, "\n") . 
                           "-----END PUBLIC KEY-----";

            return json(makeSuccessData([
                'rsa_public_key' => $mch['rsa_public_key'],
                'rsa_public_key_pem' => $publicKeyPem,
                'has_rsa_key' => true,
            ], '获取成功'));

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 获取接口数据
     * GET /admin/mch/rsa/interface-data
     */
    public function getInterfaceData()
    {
        try {
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = Mch::find($mchId);
            
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            if (empty($mch['rsa_public_key'])) {
                throw new RunErrorException('请先配置RSA公钥');
            }

            // 平台公钥（这里可以从配置中获取）
            $platformPublicKey = config('app.platform_rsa_public_key', '');
            
            $timestamp = time() * 1000;
            
            $interfaceData = [
                'platform_public_key' => $platformPublicKey,
                'merchant_public_key' => $mch['rsa_public_key'],
                'timestamp' => $timestamp,
            ];

            return json(makeSuccessData([
                'platform_public_key' => $platformPublicKey,
                'merchant_public_key' => $mch['rsa_public_key'],
                'timestamp' => $timestamp,
                'interface_data_json' => $interfaceData,
            ], '获取成功'));

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }
}
