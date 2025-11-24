<?php

namespace app\service;

/**
 * 用户友好提示服务
 * 提供各种场景下的友好提示信息
 */
class UserFriendlyMessages
{
    /**
     * 获取绑定成功提示
     * @param int $mchId 商户ID
     * @param string $mchName 商户名称
     * @param string $scenario 场景类型
     * @return string
     */
    public static function getBindingSuccessMessage($mchId, $mchName, $scenario = 'normal')
    {
        $baseMessage = "商户绑定成功！\n商户ID: {$mchId}\n商户名称: {$mchName}\n\n";
        
        switch ($scenario) {
            case 'has_exclusive_group':
                $baseMessage .= "ℹ 您已有专属群组，当前群组已绑定\n";
                break;
                
            case 'group_creation_requested':
                $baseMessage .= " 专属群组创建请求已提交，管理员将为您创建专属群组\n";
                break;
                
            case 'group_creation_failed':
                $baseMessage .= " 专属群组创建请求失败\n";
                $baseMessage .= " 当前群组已绑定，您可以正常使用所有功能\n";
                $baseMessage .= " 如需专属群组，请联系管理员手动创建\n\n";
                break;
                
            case 'group_creation_exception':
                $baseMessage .= "专属群组创建过程中出现异常\n";
                $baseMessage .= " 当前群组已绑定，您可以正常使用所有功能\n";
                $baseMessage .= " 如需专属群组，请联系管理员手动创建\n\n";
                break;
                
            case 'auto_fixed':
                $baseMessage .= " 系统已自动修复绑定问题\n";
                break;
                
            default:
                $baseMessage .= "现在可以使用 /ye 查询余额了\n";
                break;
        }
        
        $baseMessage .= "现在可以使用 /ye 查询余额了";
        
        return $baseMessage;
    }
    
    /**
     * 获取群组冲突提示
     * @param string $otherMerchantName 其他商户名称
     * @param int $otherMchId 其他商户ID
     * @param string $bindingTime 绑定时间
     * @return string
     */
    public static function getGroupConflictMessage($otherMerchantName, $otherMchId, $bindingTime = '未知')
    {
        $message = "⚠️ 当前群组已被其他商户绑定\n\n";
        $message .= "已绑定商户：{$otherMerchantName} (ID: {$otherMchId})\n";
        $message .= "绑定时间：{$bindingTime}\n\n";
        $message .= "💡 解决方案：\n";
        $message .= "1. 联系管理员解绑其他商户\n";
        $message .= "2. 使用其他群组进行绑定\n";
        $message .= "3. 等待管理员为您创建专属群组";
        
        return $message;
    }
    
    /**
     * 获取绑定失败提示
     * @param array $issues 问题列表
     * @param array $solutions 解决方案列表
     * @return string
     */
    public static function getBindingFailureMessage($issues = [], $solutions = [])
    {
        $message = "❌ 绑定操作失败\n\n";
        
        if (!empty($issues)) {
            $message .= "🔍 可能的原因：\n";
            foreach ($issues as $issue) {
                $message .= "• " . $issue . "\n";
            }
            $message .= "\n";
        }
        
        if (!empty($solutions)) {
            $message .= "💡 建议解决方案：\n";
            foreach ($solutions as $solution) {
                $message .= "• " . $solution . "\n";
            }
        }
        
        $message .= "\n🆘 如问题持续存在，请联系技术支持";
        
        return $message;
    }
    
    /**
     * 获取商户不存在提示
     * @param int $mchId 商户ID
     * @return string
     */
    public static function getMerchantNotFoundMessage($mchId)
    {
        return "❌ 未找到商户[{$mchId}]，请核实后重试\n\n💡 请检查：\n• 商户ID是否正确\n• 商户是否已激活\n• 商户是否被禁用";
    }
    
    /**
     * 获取命令格式错误提示
     * @param string $command 命令名称
     * @param string $example 示例
     * @return string
     */
    public static function getCommandFormatErrorMessage($command, $example)
    {
        return "❌ 命令格式错误\n正确格式: {$command}\n例如: {$example}";
    }
    
    /**
     * 获取权限不足提示
     * @param string $action 操作名称
     * @return string
     */
    public static function getPermissionDeniedMessage($action = '此操作')
    {
        return "❌ 权限不足，只有管理员可以使用{$action}";
    }
    
    /**
     * 获取群组创建中提示
     * @param int $mchId 商户ID
     * @return string
     */
    public static function getGroupCreationInProgressMessage($mchId)
    {
        return "🔄 检测到商户 {$mchId} 还没有专属群组，正在为您创建...";
    }
    
    /**
     * 获取欢迎消息
     * @param string $mchName 商户名称
     * @param int $mchId 商户ID
     * @return string
     */
    public static function getWelcomeMessage($mchName, $mchId)
    {
        $message = "🎉 欢迎加入 {$mchName} 的专属群组！\n\n";
        $message .= "商户ID: {$mchId}\n";
        $message .= "群组已成功创建并绑定，现在可以使用机器人功能了。\n\n";
        $message .= "📋 可用命令：\n";
        $message .= "/help - 查看帮助信息\n";
        $message .= "/set {$mchId} - 绑定商户\n";
        $message .= "/ye - 查询余额\n";
        $message .= "/tj - 查看统计\n";
        $message .= "/ds <订单号> - 查询订单状态\n\n";
        $message .= "如有问题，请联系客服。";
        
        return $message;
    }
    
    /**
     * 获取系统状态提示
     * @return string
     */
    public static function getSystemStatusMessage()
    {
        $message = "🟢 系统状态正常\n\n";
        $message .= "📊 服务状态：\n";
        $message .= "• Telegram Bot: 正常运行\n";
        $message .= "• 数据库连接: 正常\n";
        $message .= "• 缓存服务: 正常\n\n";
        $message .= "⏰ 当前时间：" . date('Y-m-d H:i:s') . "\n";
        $message .= "🌍 服务器时区：" . date_default_timezone_get();
        
        return $message;
    }
    
    /**
     * 获取帮助信息
     * @param int $mchId 商户ID
     * @return string
     */
    public static function getHelpMessage($mchId)
    {
        $message = "📋 可用命令列表\n\n";
        $message .= "🔗 绑定相关：\n";
        $message .= "/set {$mchId} - 绑定商户到当前群组\n\n";
        $message .= "💰 查询相关：\n";
        $message .= "/ye - 查询商户余额\n";
        $message .= "/tj - 查看交易统计\n";
        $message .= "/ds <订单号> - 查询订单状态\n\n";
        $message .= "ℹ️ 其他功能：\n";
        $message .= "/help - 查看此帮助信息\n";
        $message .= "/status - 查看系统状态\n";
        $message .= "/gz - 查看交易规则\n\n";
        $message .= "💡 提示：如果遇到问题，请联系客服";
        
        return $message;
    }
}
