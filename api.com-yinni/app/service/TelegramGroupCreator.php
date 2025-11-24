<?php

namespace app\service;

use app\model\TgGroup;
use app\tgbot\logic\Action;
use think\facade\Log;
use Exception;

/**
 * Telegram群组自动创建服务
 */
class TelegramGroupCreator
{
    /**
     * 为商户自动创建Telegram群组
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @return array 返回创建结果
     */
    public static function createGroupForMerchant($mchId, $mchName)
    {
        try {
            // 生成群组名称
            $groupTitle = "印尼{$mchId}测试商户群";
            
            Log::write("开始为商户 {$mchId} 创建Telegram群组: {$groupTitle}", 'info');
            
            // 调用Telegram API创建群组
            $result = self::createTelegramGroup($groupTitle);
            
            if ($result['success']) {
                $chatId = $result['chat_id'];
                
                // 将群组信息保存到数据库
                $groupData = [
                    'chat_id' => $chatId,
                    'chat_title' => $groupTitle,
                    'chat_type' => 'group',
                    'mch_id' => $mchId,
                    'status' => 1, // 1表示正常状态
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $groupId = TgGroup::insertGetId($groupData);
                
                Log::write("群组创建成功 - 商户ID: {$mchId}, 群组ID: {$groupId}, ChatID: {$chatId}", 'info');
                
                // 发送欢迎消息到群组
                self::sendWelcomeMessage($chatId, $mchId, $mchName);
                
                return [
                    'success' => true,
                    'group_id' => $groupId,
                    'chat_id' => $chatId,
                    'group_title' => $groupTitle
                ];
            } else {
                Log::write("群组创建失败 - 商户ID: {$mchId}, 错误: " . $result['error'], 'error');
                return [
                    'success' => false,
                    'error' => $result['error']
                ];
            }
            
        } catch (Exception $e) {
            Log::write("创建群组异常 - 商户ID: {$mchId}, 错误: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * 调用Telegram API创建群组
     * @param string $title 群组标题
     * @return array
     */
    private static function createTelegramGroup($title)
    {
        try {
            // Telegram Bot API 限制：机器人无法直接创建群组
            // 解决方案：
            // 1. 使用预先创建的群组模板
            // 2. 使用Telegram客户端API (需要用户授权)
            // 3. 手动创建群组后通过webhook自动绑定
            
            // 这里我们使用预先创建群组模板的方法
            $templateGroupId = self::getTemplateGroupId();
            
            if ($templateGroupId) {
                // 复制群组模板
                $newChatId = self::copyGroupTemplate($templateGroupId, $title);
                
                if ($newChatId) {
                    return [
                        'success' => true,
                        'chat_id' => $newChatId,
                        'title' => $title
                    ];
                }
            }
            
            // 如果模板方法失败，返回需要手动创建的提示
            Log::write("无法自动创建群组，需要手动创建: {$title}", 'warning');
            
            return [
                'success' => false,
                'error' => '需要手动创建群组，请联系管理员'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * 获取群组模板ID
     * @return string|null
     */
    private static function getTemplateGroupId()
    {
        // 这里应该返回一个预先创建的群组模板ID
        // 可以从配置文件或数据库中读取
        $config = \think\facade\Config::get('telegram.template_group_id');
        return $config ?: null;
    }
    
    /**
     * 复制群组模板
     * @param string $templateId 模板群组ID
     * @param string $newTitle 新群组标题
     * @return string|null
     */
    private static function copyGroupTemplate($templateId, $newTitle)
    {
        try {
            // 这里需要实现群组复制逻辑
            // 由于Telegram API限制，可能需要使用第三方服务或客户端API
            
            // 暂时返回null，表示需要手动处理
            Log::write("群组模板复制功能需要进一步实现", 'info');
            return null;
            
        } catch (Exception $e) {
            Log::write("复制群组模板失败: " . $e->getMessage(), 'error');
            return null;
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
            $welcomeMessage = "欢迎加入 {$mchName} 的专属群组！\n\n";
            $welcomeMessage .= "商户ID: {$mchId}\n";
            $welcomeMessage .= "群组已成功创建，现在可以使用机器人功能了。\n\n";
            $welcomeMessage .= "使用 /help 查看可用命令";
            
            // 发送欢迎消息
            Action::sendMessage($welcomeMessage, $chatId);
            
            Log::write("欢迎消息已发送到群组 {$chatId}", 'info');
            
        } catch (Exception $e) {
            Log::write("发送欢迎消息失败: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * 检查群组是否已存在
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
}
