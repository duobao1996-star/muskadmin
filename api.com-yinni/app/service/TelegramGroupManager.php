<?php

namespace app\service;

use app\model\TgGroup;
use app\tgbot\logic\Action;
use think\facade\Log;
use Exception;

/**
 * Telegram群组管理服务
 * 提供群组创建、绑定、管理等功能
 */
class TelegramGroupManager
{
    /**
     * 为商户准备群组创建
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @return array
     */
    public static function prepareGroupForMerchant($mchId, $mchName)
    {
        try {
            // 检查是否已有群组
            if (self::groupExistsForMerchant($mchId)) {
                return [
                    'success' => true,
                    'message' => '商户已有群组',
                    'action' => 'exists'
                ];
            }
            
            // 生成群组信息
            $groupTitle = "印尼{$mchId}测试商户群";
            $groupInfo = [
                'mch_id' => $mchId,
                'mch_name' => $mchName,
                'group_title' => $groupTitle,
                'status' => 'pending', // 待创建状态
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // 发送通知给管理员
            self::notifyAdminForGroupCreation($groupInfo);
            
            // 记录待创建的群组信息
            self::recordPendingGroup($groupInfo);
            
            Log::write("商户 {$mchId} 的群组创建请求已提交", 'info');
            
            return [
                'success' => true,
                'message' => '群组创建请求已提交，管理员将手动创建',
                'action' => 'pending',
                'group_info' => $groupInfo
            ];
            
        } catch (Exception $e) {
            Log::write("准备群组创建失败 - 商户ID: {$mchId}, 错误: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * 手动创建群组后调用此方法完成绑定
     * @param int $mchId 商户ID
     * @param string $chatId Telegram群组ID
     * @param string $chatTitle 群组标题
     * @return array
     */
    public static function completeGroupCreation($mchId, $chatId, $chatTitle = '')
    {
        try {
            // 检查群组是否已存在
            $existingGroup = TgGroup::where('chat_id', $chatId)->findOrEmpty();
            if (!$existingGroup->isEmpty()) {
                return [
                    'success' => false,
                    'error' => '群组已存在'
                ];
            }
            
            // 创建群组记录
            $groupData = [
                'chat_id' => $chatId,
                'chat_title' => $chatTitle ?: "印尼{$mchId}测试商户群",
                'chat_type' => 'group',
                'mch_id' => $mchId,
                'status' => 1, // 1表示正常状态
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $groupId = TgGroup::insertGetId($groupData);
            
            // 发送欢迎消息
            self::sendWelcomeMessage($chatId, $mchId, $chatTitle);
            
            // 清除待创建记录
            self::clearPendingGroup($mchId);
            
            Log::write("群组创建完成 - 商户ID: {$mchId}, 群组ID: {$groupId}, ChatID: {$chatId}", 'info');
            
            return [
                'success' => true,
                'group_id' => $groupId,
                'chat_id' => $chatId,
                'message' => '群组创建完成'
            ];
            
        } catch (Exception $e) {
            Log::write("完成群组创建失败 - 商户ID: {$mchId}, 错误: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * 通知管理员需要创建群组
     * @param array $groupInfo 群组信息
     */
    private static function notifyAdminForGroupCreation($groupInfo)
    {
        try {
            $message = "📢 新商户需要创建Telegram群组\n\n";
            $message .= "商户ID: {$groupInfo['mch_id']}\n";
            $message .= "商户名称: {$groupInfo['mch_name']}\n";
            $message .= "建议群组名称: {$groupInfo['group_title']}\n";
            $message .= "创建时间: {$groupInfo['created_at']}\n\n";
            $message .= "请手动创建群组后，使用以下命令完成绑定：\n";
            $message .= "/bindgroup {$groupInfo['mch_id']} <群组ID>";
            
            // 发送到管理员群组
            $adminChatId = \app\factory\Tgchat::getWarnChatId(null, \app\factory\Tgchat::TYPE_YUJJIN);
            Action::sendMessage($message, $adminChatId);
            
        } catch (Exception $e) {
            Log::write("发送管理员通知失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 记录待创建的群组信息
     * @param array $groupInfo 群组信息
     */
    private static function recordPendingGroup($groupInfo)
    {
        try {
            // 可以存储到数据库或缓存中
            $cacheKey = "pending_group_" . $groupInfo['mch_id'];
            \think\facade\Cache::set($cacheKey, $groupInfo, 3600); // 1小时有效
            
        } catch (Exception $e) {
            Log::write("记录待创建群组失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 清除待创建群组记录
     * @param int $mchId 商户ID
     */
    private static function clearPendingGroup($mchId)
    {
        try {
            $cacheKey = "pending_group_" . $mchId;
            \think\facade\Cache::delete($cacheKey);
            
        } catch (Exception $e) {
            Log::write("清除待创建群组记录失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 发送欢迎消息到群组
     * @param string $chatId 群组ID
     * @param int $mchId 商户ID
     * @param string $chatTitle 群组标题
     */
    private static function sendWelcomeMessage($chatId, $mchId, $chatTitle)
    {
        try {
            $welcomeMessage = "🎉 欢迎加入 {$chatTitle}！\n\n";
            $welcomeMessage .= "商户ID: {$mchId}\n";
            $welcomeMessage .= "群组已成功创建并绑定，现在可以使用机器人功能了。\n\n";
            $welcomeMessage .= "📋 可用命令：\n";
            $welcomeMessage .= "/help - 查看帮助信息\n";
            $welcomeMessage .= "/set {$mchId} - 绑定商户\n";
            $welcomeMessage .= "/ye - 查询余额\n";
            $welcomeMessage .= "/tj - 查看统计\n\n";
            $welcomeMessage .= "如有问题，请联系客服。";
            
            Action::sendMessage($welcomeMessage, $chatId);
            
            Log::write("欢迎消息已发送到群组 {$chatId}", 'info');
            
        } catch (Exception $e) {
            Log::write("发送欢迎消息失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 检查商户是否已有群组
     * @param int $mchId 商户ID
     * @return bool
     */
    public static function groupExistsForMerchant($mchId)
    {
        $existingGroup = TgGroup::where('mch_id', $mchId)
            ->where('status', 1)
            ->findOrEmpty();
            
        return !$existingGroup->isEmpty();
    }
    
    /**
     * 获取待创建的群组列表
     * @return array
     */
    public static function getPendingGroups()
    {
        try {
            // 从缓存中获取所有待创建的群组
            $cacheKeys = \think\facade\Cache::store()->getTagItems('pending_groups');
            $pendingGroups = [];
            
            foreach ($cacheKeys as $key) {
                if (strpos($key, 'pending_group_') === 0) {
                    $groupInfo = \think\facade\Cache::get($key);
                    if ($groupInfo) {
                        $pendingGroups[] = $groupInfo;
                    }
                }
            }
            
            return $pendingGroups;
            
        } catch (Exception $e) {
            Log::write("获取待创建群组列表失败: " . $e->getMessage(), 'error');
            return [];
        }
    }
}
