<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;

class GenerateYeji extends Command
{
    protected function configure()
    {
        $this->setName('yeji:generate')
             ->setDescription('生成业绩数据')
             ->addOption('days', 'd', \think\console\input\Option::VALUE_OPTIONAL, '生成最近几天的数据，默认为1')
             ->addOption('type', 't', \think\console\input\Option::VALUE_OPTIONAL, '生成类型：mch|daili|supplier，默认为mch');
    }

    protected function execute(Input $input, Output $output)
    {
        $days = (int)($input->getOption('days') ?: 1);
        $type = $input->getOption('type') ?: 'mch';
        
        $output->writeln("开始生成业绩数据");
        $output->writeln("类型: {$type}");
        $output->writeln("天数: {$days}");
        
        try {
            // 调用业绩生成逻辑
            $this->generateYejiData($days, $type, $output);
            
            $output->writeln("<info>业绩数据生成完成</info>");
            return 0;
            
        } catch (\Exception $e) {
            $output->writeln("<error>业绩数据生成失败: " . $e->getMessage() . "</error>");
            Log::error('业绩数据生成失败: ' . $e->getMessage());
            return 1;
        }
    }
    
    /**
     * 生成业绩数据
     */
    private function generateYejiData($days, $type, $output)
    {
        // 引入业绩生成类
        $yejiController = new \app\api\controller\Yeji();
        
        // 生成指定天数的数据
        for ($i = 0; $i < $days; $i++) {
            $output->writeln("生成第 " . ($i + 1) . " 天的数据...");
            
            // 设置参数并调用生成方法
            $_GET['t'] = $this->getTypeValue($type);
            $yejiController->auto();
            
            $output->writeln("第 " . ($i + 1) . " 天数据生成完成");
        }
    }
    
    /**
     * 获取类型值
     */
    private function getTypeValue($type)
    {
        switch ($type) {
            case 'mch':
                return 1;
            case 'daili':
                return 2;
            case 'supplier':
                return 3;
            default:
                return 1;
        }
    }
}
