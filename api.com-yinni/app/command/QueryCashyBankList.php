<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;

/**
 * 查询Cashy银行列表命令
 * 直接调用Cashy API获取银行列表
 */
class QueryCashyBankList extends Command
{
    protected function configure()
    {
        $this->setName('cashy:query-bank-list')
            ->setDescription('查询Cashy银行列表');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('正在查询Cashy银行列表...');
        
        try {
            $cashyImpl = new \app\supplier\Imples\CashyImpl();
            
            $output->writeln('✓ 使用Cashy配置');
            $output->writeln('  商户ID: ' . $cashyImpl->merchantId);
            $output->writeln('  基础URL: ' . $cashyImpl->baseUrl);
            $output->writeln('');
            
            // 构建请求
            $url = $cashyImpl->baseUrl . 'api/bankListQuery';
            $requestData = [
                "nonceStr" => $this->generateNonceStr()
            ];
            
            $header = [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'XiaodaoPay/1.0',
                'MerchantId' => $cashyImpl->merchantId
            ];
            
            // 生成签名
            $requestBody = json_encode($requestData, JSON_UNESCAPED_UNICODE);
            $sign = $this->generateSign($requestBody, $cashyImpl->apiKey);
            $header['Sign'] = $sign;
            
            $output->writeln('请求URL: ' . $url);
            $output->writeln('请求数据: ' . $requestBody);
            $output->writeln('签名: ' . $sign);
            $output->writeln('');
            
            // 发送请求
            $client = \app\supplier\factory\SupplierFactory::getGuzzleClient();
            
            $res = $client->request('POST', $url, [
                'json' => $requestData,
                'headers' => $header,
                'proxy' => $cashyImpl->proxy,
                'connect_timeout' => 30,
                'timeout' => 30,
                'verify' => false
            ]);
            
            $responseBody = $res->getBody()->getContents();
            $output->writeln('响应状态: ' . $res->getStatusCode());
            $output->writeln('响应内容: ' . $responseBody);
            
            $responseData = json_decode($responseBody, true);
            
            if ($responseData && $responseData['code'] == 200) {
                $bankList = $responseData['data'] ?? [];
                $output->writeln('');
                $output->writeln('<info>✓ Cashy银行列表查询成功!</info>');
                $output->writeln('Cashy支持 ' . count($bankList) . ' 个银行');
                $output->writeln('');
                
                $output->writeln('银行列表:');
                $output->writeln('ID | 银行代码 | 银行名称');
                $output->writeln('---|---------|----------');
                
                foreach ($bankList as $bank) {
                    $output->writeln(sprintf('%s | %s | %s', 
                        str_pad($bank['bankId'], 2, ' ', STR_PAD_LEFT),
                        str_pad($bank['bankCode'], 8, ' '),
                        $bank['bankName']
                    ));
                }
                
                // 保存到文件
                $filename = 'cashy_bank_list_' . date('Ymd_His') . '.json';
                file_put_contents($filename, $responseBody);
                $output->writeln('');
                $output->writeln('<comment>银行列表已保存到: ' . $filename . '</comment>');
                
                return 0;
            } else {
                $errorMsg = $responseData['msg'] ?? '查询失败';
                $output->writeln('<error>✗ Cashy银行列表查询失败: ' . $errorMsg . '</error>');
                return 1;
            }
            
        } catch (\Exception $e) {
            $output->writeln('<error>查询过程中发生错误: ' . $e->getMessage() . '</error>');
            Log::error('查询Cashy银行列表失败: ' . $e->getMessage());
            return 1;
        }
    }
    
    /**
     * 生成随机字符串
     */
    private function generateNonceStr($length = 32)
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $str = '';
        for ($i = 0; $i < $length; $i++) {
            $str .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        return $str;
    }
    
    /**
     * 生成签名
     */
    private function generateSign($content, $secretKey)
    {
        $signStr = $content . $secretKey;
        return strtoupper(md5($signStr));
    }
}
