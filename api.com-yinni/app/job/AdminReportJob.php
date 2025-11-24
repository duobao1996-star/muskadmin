<?php

namespace app\job;

        use app\model\Admin;
        use app\tgbot\logic\Action;
        use app\constant\AdminConfig;
        use app\factory\Tgchat;
        use think\facade\Log;
        use GuzzleHttp\Client;
        use Exception;

/**
 * 管理员报告任务 - 定时任务专用
 */
class AdminReportJob
{
    /**
     * 队列任务入口（兼容队列模式）
     */
    public function fire($job = null, $data = null)
    {
        // 调用执行方法
        $this->execute();
        
        // 如果有队列任务，删除任务
        if ($job) {
            $job->delete();
        }
    }
    
    /**
     * 执行管理员报告
     */
    public function execute()
    {
        try {
            // Log::write("开始执行管理员报告任务", 'info');
            echo "开始执行管理员报告任务\n";
            
            // 从配置获取印尼运营预警群组ID
            $warningChatId = Tgchat::getWarnChatId(null, Tgchat::TYPE_YUJJIN);
            
            $adminUsers = Admin::field('id,name,role,ip,status,created_at')
                ->select();
            
            // 构建消息
            $msg = "🔔 <b>管理员状态报告</b>\n";
            $msg .= "📅 时间: " . date('Y-m-d H:i:s') . "\n";
            $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            foreach ($adminUsers as $user) {
                $role = $user['role'] ?: '未设置';
                $ip = $user['ip'] ?: '未记录';
                $status = $user['status'] == '1' ? '✅ 启用' : '❌ 禁用';
                $statusColor = $user['status'] == '1' ? '🟢' : '🔴';
                
                $msg .= "👤 <b>管理{$user['id']}</b>\n";
                $msg .= "   📝 登录名称: {$user['name']}\n";
                $msg .= "   🎭 角色: {$role}\n";
                $msg .= "   {$statusColor} 状态: {$status}\n";
                $msg .= "   🌐 IP: <code>{$ip}</code>\n\n";
            }
            
            $msg .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
            $msg .= "📊 总计: " . count($adminUsers) . " 个管理员账户";
            
            // 发送到Telegram群组
            echo "准备发送消息到群组: {$warningChatId}\n";
            echo "消息内容长度: " . mb_strlen($msg) . "\n";
            echo "消息内容预览: " . mb_substr($msg, 0, 200) . "\n";
            
            // 临时禁用所有日志记录
            $originalErrorReporting = error_reporting();
            error_reporting(0);
            
            // 直接发送HTML消息到指定群组
            $result = $this->sendHtmlMessage($msg, $warningChatId);
            
            error_reporting($originalErrorReporting);
            
            echo "发送结果: " . json_encode($result) . "\n";
            
            if ($result && $result['ok']) {
                echo "管理员报告发送成功\n";
            } else {
                echo "管理员报告发送失败: " . json_encode($result) . "\n";
            }
            
        } catch (Exception $e) {
            // Log::write("管理员报告任务异常: " . $e->getMessage(), 'error');
            echo "任务异常: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    /**
     * 发送HTML格式消息到指定群组
     */
    private function sendHtmlMessage($message, $chatId)
    {
        try {
            // 使用运营查询机器人
            $botTokens = AdminConfig::getBotTokenList();
            $botToken = $botTokens[AdminConfig::TYPE_RUN_TIP];
            $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
            
            // 尝试使用实体API来设置颜色
            $entities = [];
            $text = $message;
            
            // 查找所有IP地址并添加红色实体
            preg_match_all('/🌐 IP: <code>([^<]+)<\/code>/', $message, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[1] as $match) {
                $ip = $match[0];
                $offset = $match[1];
                $entities[] = [
                    'type' => 'text_link',
                    'offset' => $offset + 7, // "🌐 IP: " 的长度
                    'length' => strlen($ip),
                    'url' => 'tg://resolve?domain=red&text=' . urlencode($ip)
                ];
            }
            
            $data = [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'entities' => json_encode($entities)
            ];
            
            $client = new Client();
            $response = $client->request('POST', $url, [
                'form_params' => $data,
                'headers' => [
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
                'connect_timeout' => 8,
                'timeout' => 15
            ]);
            
            $responseBody = $response->getBody()->getContents();
            return json_decode($responseBody, true);
            
        } catch (\Throwable $exception) {
            echo "HTML消息发送失败: " . $exception->getMessage() . "\n";
            return ['ok' => false, 'error' => $exception->getMessage()];
        }
    }
}
