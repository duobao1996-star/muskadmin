<?php

namespace app\command;

use app\model\Supplier;
use app\supplier\logic\Balance;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;

/**
 * 更新供应商余额命令
 * 使用方式：php think update:supplier:balance
 */
class UpdateSupplierBalance extends Command
{
    protected function configure()
    {
        $this->setName('update:supplier:balance')
            ->setDescription('更新所有启用供应商的余额');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln("开始更新供应商余额...");
        Log::info('命令行任务：开始更新供应商余额');
        
        // 查询所有需要更新余额的供应商
        $suppliers = Supplier::where('id', '>=', 3)
            ->where('status', '=', 1)
            ->where('controller', '<>', '')
            ->where('controller', '<>', 'empty')
            ->select();
        
        if ($suppliers->isEmpty()) {
            $output->writeln("没有需要更新的供应商");
            Log::info('命令行任务：没有需要更新的供应商');
            return;
        }
        
        $balanceLogic = new Balance();
        $successCount = 0;
        $failCount = 0;
        $totalCount = count($suppliers);
        
        foreach ($suppliers as $supplier) {
            $output->write("正在更新供应商 [{$supplier->id}] {$supplier->name} ... ");
            
            try {
                $result = $balanceLogic->updateBalance($supplier->id);
                
                if ($result !== false) {
                    $successCount++;
                    $output->writeln("<info>成功</info>");
                    Log::info("命令行任务：供应商 [{$supplier->id}] {$supplier->name} 余额更新成功");
                } else {
                    $failCount++;
                    $output->writeln("<error>失败</error>");
                    Log::warning("命令行任务：供应商 [{$supplier->id}] {$supplier->name} 余额更新失败");
                }
            } catch (\Exception $e) {
                $failCount++;
                $output->writeln("<error>异常: {$e->getMessage()}</error>");
                Log::error("命令行任务：供应商 [{$supplier->id}] {$supplier->name} 余额更新异常: " . $e->getMessage());
            }
        }
        
        $output->writeln("");
        $output->writeln("=================================");
        $output->writeln("余额更新完成:");
        $output->writeln("总数: {$totalCount}");
        $output->writeln("<info>成功: {$successCount}</info>");
        $output->writeln("<error>失败: {$failCount}</error>");
        $output->writeln("=================================");
        
        Log::info("命令行任务：余额更新完成 - 总数: {$totalCount}, 成功: {$successCount}, 失败: {$failCount}");
    }
}

