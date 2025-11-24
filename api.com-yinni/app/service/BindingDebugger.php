<?php

namespace app\service;

use app\model\TgGroup;
use app\model\Mch;
use think\facade\Log;
use think\facade\Db;

/**
 * 绑定调试服务
 * 用于诊断和解决绑定失败问题
 */
class BindingDebugger
{
    /**
     * 诊断绑定失败的原因
     * @param string $chatId 群组ID
     * @param int $mchId 商户ID
     * @return array 诊断结果
     */
    public static function diagnoseBindingFailure($chatId, $mchId)
    {
        $diagnosis = [
            'chat_id' => $chatId,
            'mch_id' => $mchId,
            'timestamp' => date('Y-m-d H:i:s'),
            'issues' => [],
            'solutions' => []
        ];
        
        try {
            // 1. 检查群组记录是否存在
            $groupExists = TgGroup::where('chat_id', $chatId)->findOrEmpty();
            if ($groupExists->isEmpty()) {
                $diagnosis['issues'][] = '群组记录不存在';
                $diagnosis['solutions'][] = '需要先创建群组记录';
            } else {
                $diagnosis['group_info'] = [
                    'id' => $groupExists->id,
                    'chat_title' => $groupExists->chat_title,
                    'chat_type' => $groupExists->chat_type,
                    'mch_id' => $groupExists->mch_id,
                    'status' => $groupExists->status,
                    'created_at' => $groupExists->created_at
                ];
            }
            
            // 2. 检查商户是否存在
            $merchantExists = Mch::where('id', $mchId)->findOrEmpty();
            if ($merchantExists->isEmpty()) {
                $diagnosis['issues'][] = '商户不存在';
                $diagnosis['solutions'][] = '请检查商户ID是否正确';
            } else {
                $diagnosis['merchant_info'] = [
                    'id' => $merchantExists->id,
                    'name' => $merchantExists->name,
                    'status' => $merchantExists->status,
                    'created_at' => $merchantExists->created_at
                ];
            }
            
            // 3. 检查数据库连接
            try {
                Db::query('SELECT 1');
                $diagnosis['database_status'] = '正常';
            } catch (\Exception $e) {
                $diagnosis['issues'][] = '数据库连接异常';
                $diagnosis['solutions'][] = '检查数据库配置和连接';
                $diagnosis['database_error'] = $e->getMessage();
            }
            
            // 4. 检查表结构
            try {
                $columns = Db::query("SHOW COLUMNS FROM tg_group");
                $diagnosis['table_structure'] = '正常';
                $diagnosis['columns'] = array_column($columns, 'Field');
            } catch (\Exception $e) {
                $diagnosis['issues'][] = '表结构异常';
                $diagnosis['solutions'][] = '检查tg_group表是否存在';
                $diagnosis['table_error'] = $e->getMessage();
            }
            
            // 5. 检查权限
            try {
                $testUpdate = TgGroup::where('id', 0)->update(['updated_at' => date('Y-m-d H:i:s')]);
                $diagnosis['update_permission'] = '正常';
            } catch (\Exception $e) {
                $diagnosis['issues'][] = '更新权限异常';
                $diagnosis['solutions'][] = '检查数据库用户权限';
                $diagnosis['permission_error'] = $e->getMessage();
            }
            
            // 6. 检查是否有其他绑定
            $otherBindings = TgGroup::where('mch_id', $mchId)->where('chat_id', '<>', $chatId)->select();
            if (!$otherBindings->isEmpty()) {
                $diagnosis['other_bindings'] = $otherBindings->toArray();
                $diagnosis['issues'][] = '商户已绑定其他群组';
                $diagnosis['solutions'][] = '考虑是否需要解绑其他群组';
            }
            
            // 7. 检查群组是否已被其他商户绑定
            $groupBinding = TgGroup::where('chat_id', $chatId)->where('mch_id', '<>', 0)->findOrEmpty();
            if (!$groupBinding->isEmpty() && $groupBinding->mch_id != $mchId) {
                $diagnosis['issues'][] = '群组已被其他商户绑定';
                $diagnosis['solutions'][] = '需要先解绑其他商户';
                $diagnosis['current_binding'] = [
                    'mch_id' => $groupBinding->mch_id,
                    'bound_at' => $groupBinding->updated_at
                ];
            }
            
        } catch (\Exception $e) {
            $diagnosis['issues'][] = '诊断过程异常';
            $diagnosis['solutions'][] = '检查系统日志';
            $diagnosis['diagnosis_error'] = $e->getMessage();
        }
        
        // 记录诊断结果
        Log::write("绑定失败诊断结果: " . json_encode($diagnosis, JSON_UNESCAPED_UNICODE), 'info');
        
        return $diagnosis;
    }
    
    /**
     * 自动修复绑定问题
     * @param string $chatId 群组ID
     * @param int $mchId 商户ID
     * @param array $chatInfo 群组信息
     * @return array 修复结果
     */
    public static function autoFixBinding($chatId, $mchId, $chatInfo = [])
    {
        $fixResult = [
            'success' => false,
            'actions' => [],
            'errors' => []
        ];
        
        try {
            // 1. 确保群组记录存在
            $groupExists = TgGroup::where('chat_id', $chatId)->findOrEmpty();
            if ($groupExists->isEmpty()) {
                if (!empty($chatInfo)) {
                    TgGroup::addGroup($chatInfo);
                    $fixResult['actions'][] = '创建群组记录';
                } else {
                    // 手动创建群组记录
                    $groupData = [
                        'chat_id' => $chatId,
                        'chat_title' => '未知群组',
                        'chat_type' => 'group',
                        'status' => 1,
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                    TgGroup::insertGetId($groupData);
                    $fixResult['actions'][] = '手动创建群组记录';
                }
            }
            
            // 2. 尝试绑定
            $updateResult = TgGroup::where('chat_id', $chatId)->update(['mch_id' => $mchId]);
            
            if ($updateResult) {
                $fixResult['success'] = true;
                $fixResult['actions'][] = '绑定成功';
                
                // 清除缓存
                $mchCacheKey = "chat_mch_binding:" . $chatId;
                \think\facade\Cache::delete($mchCacheKey);
                $fixResult['actions'][] = '清除缓存';
                
            } else {
                $fixResult['errors'][] = '绑定更新失败';
            }
            
        } catch (\Exception $e) {
            $fixResult['errors'][] = $e->getMessage();
            Log::write("自动修复绑定失败: " . $e->getMessage(), 'error');
        }
        
        return $fixResult;
    }
    
    /**
     * 获取绑定状态报告
     * @param string $chatId 群组ID
     * @param int $mchId 商户ID
     * @return string 状态报告
     */
    public static function getBindingStatusReport($chatId, $mchId)
    {
        $report = " 绑定状态诊断报告\n\n";
        
        try {
            // 群组信息
            $group = TgGroup::where('chat_id', $chatId)->findOrEmpty();
            if ($group->isEmpty()) {
                $report .= "群组记录: 不存在\n";
            } else {
                $report .= "群组记录: 存在\n";
                $report .= "   - 群组ID: {$group->id}\n";
                $report .= "   - 群组标题: {$group->chat_title}\n";
                $report .= "   - 绑定商户: {$group->mch_id}\n";
                $report .= "   - 状态: {$group->status}\n";
            }
            
            // 商户信息
            $merchant = Mch::where('id', $mchId)->findOrEmpty();
            if ($merchant->isEmpty()) {
                $report .= " 商户记录: 不存在\n";
            } else {
                $report .= "商户记录: 存在\n";
                $report .= "   - 商户名称: {$merchant->name}\n";
                $report .= "   - 商户状态: {$merchant->status}\n";
            }
            
            // 绑定状态
            if (!$group->isEmpty() && $group->mch_id == $mchId) {
                $report .= " 绑定状态: 已绑定\n";
            } else {
                $report .= " 绑定状态: 未绑定\n";
            }
            
            // 其他绑定
            $otherBindings = TgGroup::where('mch_id', $mchId)->where('chat_id', '<>', $chatId)->select();
            if (!$otherBindings->isEmpty()) {
                $report .= "其他绑定: 发现 " . count($otherBindings) . " 个其他群组\n";
            }
            
        } catch (\Exception $e) {
            $report .= "诊断异常: " . $e->getMessage() . "\n";
        }
        
        return $report;
    }
}
