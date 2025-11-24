<?php

namespace app\service;

use app\model\TgGroup;
use app\model\Mch;
use app\tgbot\logic\Action;
use app\factory\Tgchat;
use think\facade\Log;
use think\facade\Queue;
use Exception;

/**
 * 自动群组创建服务
 * 当商户绑定成功后，自动创建专属群组
 */
class AutoGroupCreator
{
    /**
     * 为商户创建专属群组
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @param string $currentChatId 当前群组ID（用于发送通知）
     * @return array
     */
    public static function createGroupForMerchant($mchId, $mchName, $currentChatId = '')
    {
        try {
            // 检查商户是否已有专属群组
            $existingGroup = TgGroup::where('mch_id', $mchId)
                ->where('status', 1)
                ->findOrEmpty();
                
            if (!$existingGroup->isEmpty()) {
                return [
                    'success' => true,
                    'message' => '商户已有专属群组',
                    'group_id' => $existingGroup->id,
                    'chat_id' => $existingGroup->chat_id,
                    'action' => 'exists'
                ];
            }
            
            // 生成群组信息
            $groupTitle = "印尼{$mchId}测试商户群";
            
            Log::write("开始为商户 {$mchId} 创建专属群组: {$groupTitle}", 'info');
            
            // 由于Telegram Bot API限制，我们使用以下方案：
            // 1. 发送通知给管理员创建群组
            // 2. 使用队列异步处理
            // 3. 提供手动绑定命令
            
            // 发送创建请求到管理员群组
            self::sendGroupCreationRequest($mchId, $mchName, $groupTitle);
            
            // 记录待创建的群组信息
            self::recordPendingGroup($mchId, $mchName, $groupTitle);
            
            // 发送通知到当前群组
            if ($currentChatId) {
                $notificationMessage = "📢 专属群组创建请求已提交\n\n";
                $notificationMessage .= "商户ID: {$mchId}\n";
                $notificationMessage .= "建议群组名称: {$groupTitle}\n";
                $notificationMessage .= "管理员将为您创建专属群组，完成后会通知您";
                
                Action::sendMessage($notificationMessage, $currentChatId);
            }
            
            Log::write("商户 {$mchId} 的专属群组创建请求已提交", 'info');
            
            return [
                'success' => true,
                'message' => '专属群组创建请求已提交',
                'action' => 'pending',
                'group_title' => $groupTitle
            ];
            
        } catch (Exception $e) {
            Log::write("创建专属群组失败 - 商户ID: {$mchId}, 错误: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * 发送群组创建请求到管理员群组
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @param string $groupTitle 群组标题
     */
    private static function sendGroupCreationRequest($mchId, $mchName, $groupTitle)
    {
        try {
            $message = "🚀 新商户需要创建专属群组\n\n";
            $message .= "商户ID: {$mchId}\n";
            $message .= "商户名称: {$mchName}\n";
            $message .= "建议群组名称: {$groupTitle}\n";
            $message .= "创建时间: " . date('Y-m-d H:i:s') . "\n\n";
            $message .= "📋 操作步骤：\n";
            $message .= "1. 在Telegram中创建新群组\n";
            $message .= "2. 群组名称: {$groupTitle}\n";
            $message .= "3. 将机器人添加到群组\n";
            $message .= "4. 使用命令完成绑定：\n";
            $message .= "   /bindgroup {$mchId} <群组ID>\n\n";
            $message .= "⏰ 请在30分钟内完成群组创建";
            
            // 发送到管理员群组
            $adminChatId = Tgchat::getWarnChatId(null, Tgchat::TYPE_YUJJIN);
            Action::sendMessage($message, $adminChatId);
            
            Log::write("群组创建请求已发送到管理员群组: {$adminChatId}", 'info');
            
        } catch (Exception $e) {
            Log::write("发送群组创建请求失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 记录待创建的群组信息
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @param string $groupTitle 群组标题
     */
    private static function recordPendingGroup($mchId, $mchName, $groupTitle)
    {
        try {
            $groupInfo = [
                'mch_id' => $mchId,
                'mch_name' => $mchName,
                'group_title' => $groupTitle,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', time() + 1800) // 30分钟后过期
            ];
            
            // 存储到缓存
            $cacheKey = "pending_group_" . $mchId;
            \think\facade\Cache::set($cacheKey, $groupInfo, 1800); // 30分钟有效
            
            // 存储到数据库（可选）
            // 可以创建一个专门的表来记录待创建的群组
            
            Log::write("待创建群组信息已记录: " . json_encode($groupInfo), 'info');
            
        } catch (Exception $e) {
            Log::write("记录待创建群组信息失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 完成群组创建（管理员手动创建后调用）
     * @param int $mchId 商户ID
     * @param string $chatId 群组ID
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
            
            // 获取商户信息
            $merchant = Mch::where('id', $mchId)->findOrEmpty();
            if ($merchant->isEmpty()) {
                return [
                    'success' => false,
                    'error' => '商户不存在'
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
            
            // 发送欢迎消息到新群组
            self::sendWelcomeMessage($chatId, $mchId, $merchant->name);
            
            // 清除待创建记录
            self::clearPendingGroup($mchId);
            
            // 发送完成通知到管理员群组
            self::sendCompletionNotification($mchId, $merchant->name, $chatId, $groupId);
            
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
     * 发送欢迎消息到新创建的群组
     * @param string $chatId 群组ID
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     */
    private static function sendWelcomeMessage($chatId, $mchId, $mchName)
    {
        try {
            $welcomeMessage = "🎉 欢迎加入 {$mchName} 的专属群组！\n\n";
            $welcomeMessage .= "商户ID: {$mchId}\n";
            $welcomeMessage .= "群组已成功创建并绑定，现在可以使用机器人功能了。\n\n";
            $welcomeMessage .= "📋 可用命令：\n";
            $welcomeMessage .= "/help - 查看帮助信息\n";
            $welcomeMessage .= "/set {$mchId} - 绑定商户\n";
            $welcomeMessage .= "/ye - 查询余额\n";
            $welcomeMessage .= "/tj - 查看统计\n";
            $welcomeMessage .= "/ds <订单号> - 查询订单状态\n\n";
            $welcomeMessage .= "如有问题，请联系客服。";
            
            Action::sendMessage($welcomeMessage, $chatId);
            
            Log::write("欢迎消息已发送到群组 {$chatId}", 'info');
            
        } catch (Exception $e) {
            Log::write("发送欢迎消息失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 发送完成通知到管理员群组
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @param string $chatId 群组ID
     * @param int $groupId 群组记录ID
     */
    private static function sendCompletionNotification($mchId, $mchName, $chatId, $groupId)
    {
        try {
            $message = "✅ 专属群组创建完成\n\n";
            $message .= "商户ID: {$mchId}\n";
            $message .= "商户名称: {$mchName}\n";
            $message .= "群组ID: {$chatId}\n";
            $message .= "群组记录ID: {$groupId}\n";
            $message .= "完成时间: " . date('Y-m-d H:i:s');
            
            $adminChatId = Tgchat::getWarnChatId(null, Tgchat::TYPE_YUJJIN);
            Action::sendMessage($message, $adminChatId);
            
        } catch (Exception $e) {
            Log::write("发送完成通知失败: " . $e->getMessage(), 'error');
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
     * 获取待创建的群组列表
     * @return array
     */
    public static function getPendingGroups()
    {
        try {
            // 这里可以从缓存或数据库中获取待创建的群组列表
            // 暂时返回空数组
            return [];
            
        } catch (Exception $e) {
            Log::write("获取待创建群组列表失败: " . $e->getMessage(), 'error');
            return [];
        }
    }
}
