<?php

namespace app\job;

use app\tgbot\logic\Action;
use think\facade\Log;
use Exception;

class TgMessage
{
    /**
     * 处理TG消息发送任务
     * @param object $job 队列任务对象
     * @param array $data 消息数据
     */
    public function fire($job, $data)
    {
        try {
            // 确保 $data 是数组格式
            if (is_object($data)) {
                // 如果是对象，尝试转换为数组
                if (method_exists($data, 'toArray')) {
                    $data = $data->toArray();
                } else {
                    $data = (array) $data;
                }
            }
            
            // 记录接收到的数据
            Log::write("TG消息队列接收数据: " . json_encode($data), 'info');
            
            $message = $data['message'] ?? '';
            $adminId = $data['admin_id'] ?? 0;
            $type = $data['type'] ?? 'default';
            
            // 处理群发消息 - 支持多种数据格式
            if (isset($data['chat_id']) && (isset($data['content']) || isset($data['message']))) {
                $chatId = $data['chat_id'];
                $content = $data['content'] ?? $data['message'] ?? '';
                $img = $data['img'] ?? '';
                $messageId = $data['message_id'] ?? 0;
                
                Log::write("处理群发消息 - ChatID: {$chatId}, MessageID: {$messageId}", 'info');
                
                // 发送消息到指定群组 - 使用sendMessage而不是sendYuJinMessage
                $result = Action::sendMessage($content, $chatId, 0, $img);
                Log::write("群发消息发送结果: " . json_encode($result), 'info');
                
                // 更新消息状态
                if ($messageId > 0) {
                    if (!empty($result['ok']) && $result['ok'] == true) {
                        \app\model\TgBotMessage::where('id', $messageId)->update(['status' => 2]); // 2表示已发送
                        Log::write("消息状态已更新为已发送 - MessageID: {$messageId}", 'info');
                    } else {
                        \app\model\TgBotMessage::where('id', $messageId)->update(['status' => 3]); // 3表示发送失败
                        Log::write("消息状态已更新为发送失败 - MessageID: {$messageId}", 'error');
                    }
                } else {
                    Log::write("没有message_id，无法更新状态", 'warning');
                }
                
                Log::write("群发消息处理完成 - ChatID: {$chatId}", 'info');
                $job->delete();
                return;
            }
            
            if (empty($message)) {
                Log::write("TG消息队列：消息内容为空", 'error');
                return;
            }
            
            Log::write("开始发送TG消息 - 类型: {$type}, AdminID: {$adminId}", 'info');
            
                    // 根据类型发送不同的消息
                    switch ($type) {
                        case 'admin_login':
                        case 'admin_login_success':
                        case 'admin_locked':
                        case 'admin_ip_warning':
                        case 'admin_auth_request':
                        case 'admin_google_missing':
                        case 'admin_google_error':
                        case 'admin_password_error':
                            $result = Action::sendYuJinMessage($message, $adminId);
                            Log::write("sendYuJinMessage返回结果: " . json_encode($result), 'info');
                            break;
                        case 'mch_login':
                            $result = Action::sendToMch($message, $adminId);
                            Log::write("sendToMch返回结果: " . json_encode($result), 'info');
                            break;
                        default:
                            $result = Action::sendYuJinMessage($message, $adminId);
                            Log::write("sendYuJinMessage(默认)返回结果: " . json_encode($result), 'info');
                            break;
                    }
            
            Log::write("TG消息发送成功 - 类型: {$type}, AdminID: {$adminId}", 'info');
            
            // 标记任务完成
            $job->delete();
            
        } catch (Exception $e) {
            Log::write("TG消息发送失败: " . $e->getMessage() . " 文件: " . $e->getFile() . " 行号: " . $e->getLine(), 'error');
            // 重新抛出异常，让队列知道任务失败
            throw $e;
        }
    }
}