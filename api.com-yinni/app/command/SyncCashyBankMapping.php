<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\supplier\payImples\CashyPayImpl;

/**
 * Cashy银行映射同步命令
 * 用于同步Cashy的银行列表到平台映射表
 */
class SyncCashyBankMapping extends Command
{
    protected function configure()
    {
        $this->setName('cashy:sync-bank-mapping')
            ->setDescription('同步Cashy银行映射到平台数据库');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('开始同步Cashy银行映射...');
        
        try {
            $cashyPayImpl = new CashyPayImpl();
            $result = $cashyPayImpl->syncBankMapping();
            
            if ($result['status'] === 'success') {
                $output->writeln('<info>Cashy银行映射同步成功!</info>');
                $output->writeln("成功映射: {$result['data']['success']} 个银行");
                $output->writeln("失败映射: {$result['data']['failed']} 个银行");
                
                if (!empty($result['data']['errors'])) {
                    $output->writeln('<comment>失败的银行:</comment>');
                    foreach ($result['data']['errors'] as $error) {
                        $output->writeln("  - {$error}");
                    }
                }
                
                return 0;
            } else {
                $output->writeln('<error>Cashy银行映射同步失败: ' . $result['message'] . '</error>');
                return 1;
            }
            
        } catch (\Exception $e) {
            $output->writeln('<error>同步过程中发生错误: ' . $e->getMessage() . '</error>');
            Log::error('Cashy银行映射同步失败: ' . $e->getMessage());
            return 1;
        }
    }
}
