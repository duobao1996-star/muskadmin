<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\supplier\payImples\CashyPayImpl;

/**
 * 获取Cashy真实银行列表命令
 * 用于获取Cashy API返回的真实银行ID和名称
 */
class GetCashyBankList extends Command
{
    protected function configure()
    {
        $this->setName('cashy:get-bank-list')
            ->setDescription('获取Cashy真实银行列表');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('正在获取Cashy银行列表...');
        
        try {
            $cashyPayImpl = new CashyPayImpl();
            $result = $cashyPayImpl->getBankList();
            
            if ($result['status'] === 'success') {
                $output->writeln('<info>Cashy银行列表获取成功!</info>');
                $output->writeln('');
                
                $bankList = $result['data'];
                $output->writeln('银行列表:');
                $output->writeln('ID | 银行代码 | 银行名称');
                $output->writeln('---|---------|----------');
                
                foreach ($bankList as $bankId => $bankInfo) {
                    $output->writeln(sprintf('%s | %s | %s', 
                        str_pad($bankId, 2, ' ', STR_PAD_LEFT),
                        str_pad($bankInfo['bank_code'], 8, ' '),
                        $bankInfo['bank_name']
                    ));
                }
                
                $output->writeln('');
                $output->writeln('<comment>请将这些真实的银行ID用于更新映射表</comment>');
                
                return 0;
            } else {
                $output->writeln('<error>获取Cashy银行列表失败: ' . $result['message'] . '</error>');
                return 1;
            }
            
        } catch (\Exception $e) {
            $output->writeln('<error>获取过程中发生错误: ' . $e->getMessage() . '</error>');
            Log::error('获取Cashy银行列表失败: ' . $e->getMessage());
            return 1;
        }
    }
}
