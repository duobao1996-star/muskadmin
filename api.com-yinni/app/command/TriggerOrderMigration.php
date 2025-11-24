<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Queue;
use think\facade\Log;

class TriggerOrderMigration extends Command
{
    protected function configure()
    {
        $this->setName('orders:trigger-migration')
             ->setDescription('触发订单迁移任务')
             ->addOption('date', 'd', \think\console\input\Option::VALUE_OPTIONAL, '指定迁移日期，格式：Y-m-d')
             ->addOption('type', 't', \think\console\input\Option::VALUE_OPTIONAL, '迁移类型：all|order|payorder，默认为all')
             ->addOption('batch-size', 'b', \think\console\input\Option::VALUE_OPTIONAL, '批次大小，默认为1000');
    }

    protected function execute(Input $input, Output $output)
    {
        // 获取参数
        $targetDate = $input->getOption('date') ?: $this->getTargetDate();
        $migrationType = $input->getOption('type') ?: 'all';
        $batchSize = (int)($input->getOption('batch-size') ?: 1000);
        
        $output->writeln("触发订单迁移任务");
        $output->writeln("目标日期: {$targetDate}");
        $output->writeln("迁移类型: {$migrationType}");
        $output->writeln("批次大小: {$batchSize}");
        
        // 将迁移任务加入队列
        Queue::push(\app\job\OrderMigration::class, [
            'target_date' => $targetDate,
            'type' => $migrationType,
            'batch_size' => $batchSize
        ], 'OrderMigration');
        
        $output->writeln("迁移任务已加入队列");
        return 0;
    }
    
    /**
     * 统一按30天前迁移
     */
    private function getTargetDate()
    {
        // 统一按30天前迁移，不管是否是月初
        $targetDate = date('Y-m-d', strtotime('-30 days'));
        
        Log::channel('job')->info("统一迁移策略: 30天前={$targetDate}");
        
        return $targetDate;
    }
}
