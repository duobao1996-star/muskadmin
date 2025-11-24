<?php

namespace app\task;

use think\facade\Log;

class YejiTask
{
    /**
     * 每日凌晨1点生成业绩数据
     */
    public function generateDailyYeji()
    {
        Log::info('开始执行每日业绩数据生成任务');
        
        try {
            // 生成最近2天的业绩数据（昨天和今天）
            $yejiController = new \app\api\controller\Yeji();
            
            // 生成商户业绩数据
            $_GET['t'] = 1;
            $yejiController->auto();
            
            Log::info('商户业绩数据生成完成');
            
            // 生成代理业绩数据
            $_GET['t'] = 2;
            $yejiController->auto();
            
            Log::info('代理业绩数据生成完成');
            
            Log::info('每日业绩数据生成任务执行完成');
            
        } catch (\Exception $e) {
            Log::error('每日业绩数据生成任务执行失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 每小时检查并补充业绩数据
     */
    public function checkAndGenerateYeji()
    {
        Log::info('开始执行业绩数据检查任务');
        
        try {
            // 检查今天是否有业绩数据
            $today = date('Y-m-d');
            $mchYejiCount = \think\facade\Db::query("
                SELECT COUNT(*) as count 
                FROM mch_yeji 
                WHERE day = ? AND type = 'daishou'
            ", [$today])[0]['count'] ?? 0;
            
            // 如果今天没有业绩数据，则生成
            if ($mchYejiCount == 0) {
                Log::info('发现今天没有业绩数据，开始生成');
                
                $yejiController = new \app\api\controller\Yeji();
                $_GET['t'] = 1;
                $yejiController->auto();
                
                Log::info('业绩数据补充完成');
            } else {
                Log::info('今天已有业绩数据，无需生成');
            }
            
        } catch (\Exception $e) {
            Log::error('业绩数据检查任务执行失败: ' . $e->getMessage());
        }
    }
}
