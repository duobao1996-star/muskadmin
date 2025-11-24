<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * RSA密钥生成工具
 * 用于生成商户RSA密钥对
 */
class GenerateRSAKey extends Command
{
    protected function configure()
    {
        $this->setName('rsa:generate')
            ->setDescription('生成RSA密钥对')
            ->addArgument('mch_id', null, '商户ID')
            ->addOption('bits', 'b', null, '密钥长度，默认2048位')
            ->addOption('output', 'o', null, '输出目录，默认当前目录');
    }

    protected function execute(Input $input, Output $output)
    {
        $mchId = $input->getArgument('mch_id');
        $bits = $input->getOption('bits') ?: 2048;
        $outputDir = $input->getOption('output') ?: './';

        if (empty($mchId)) {
            $output->error('请指定商户ID');
            return;
        }

        $output->info("正在为商户 {$mchId} 生成 {$bits} 位RSA密钥对...");

        try {
            // 生成密钥对
            $config = [
                "digest_alg" => "sha256",
                "private_key_bits" => $bits,
                "private_key_type" => OPENSSL_KEYTYPE_RSA,
            ];

            $res = openssl_pkey_new($config);
            if (!$res) {
                throw new \Exception('密钥生成失败: ' . openssl_error_string());
            }

            // 获取私钥
            openssl_pkey_export($res, $privateKey);

            // 获取公钥
            $keyDetails = openssl_pkey_get_details($res);
            $publicKey = $keyDetails['key'];

            // 提取公钥内容（去除头尾）
            $publicKeyContent = str_replace([
                "-----BEGIN PUBLIC KEY-----\n",
                "\n-----END PUBLIC KEY-----"
            ], '', $publicKey);

            // 保存到文件
            $privateKeyFile = $outputDir . "mch_{$mchId}_private_key.pem";
            $publicKeyFile = $outputDir . "mch_{$mchId}_public_key.pem";

            file_put_contents($privateKeyFile, $privateKey);
            file_put_contents($publicKeyFile, $publicKey);

            $output->info("密钥生成成功！");
            $output->info("私钥文件: {$privateKeyFile}");
            $output->info("公钥文件: {$publicKeyFile}");
            $output->info("公钥内容（用于数据库）:");
            $output->write($publicKeyContent);

            // 更新数据库
            $this->updateMchRSAKey($mchId, $publicKeyContent, $output);

        } catch (\Exception $e) {
            $output->error('生成失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新商户RSA公钥
     */
    private function updateMchRSAKey($mchId, $publicKeyContent, Output $output)
    {
        try {
            $mch = \app\model\Mch::find($mchId);
            if (!$mch) {
                $output->warning("商户 {$mchId} 不存在，跳过数据库更新");
                return;
            }

            $mch->rsa_public_key = $publicKeyContent;
            $mch->sign_type = 'RSA';
            $mch->save();

            $output->info("已更新商户 {$mchId} 的RSA公钥和签名类型");
        } catch (\Exception $e) {
            $output->warning("数据库更新失败: " . $e->getMessage());
        }
    }
}
