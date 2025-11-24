<?php

namespace app\job;

use app\tgbot\logic\Action;
use app\model\TgBotMessage;
use app\constant\AdminConfig;
use think\facade\Log;
use Exception;

class TgGroupMessage
{
    /**
     * 处理TG群发消息任务
     * @param object $job 队列任务对象
     * @param array $data 消息数据
     */
    public function fire($job, $data)
    {
        try {
            // 确保 $data 是数组格式
            if (is_object($data)) {
                if (method_exists($data, 'toArray')) {
                    $data = $data->toArray();
                } else {
                    $data = (array) $data;
                }
            }
            
            // 记录接收到的数据
            Log::write("TG群发消息队列接收数据: " . json_encode($data), 'info');
            Log::write("TG群发消息队列 - Mock服务状态: " . (\app\service\MockTelegramService::shouldUseMock() ? '启用' : '禁用'), 'info');
            
            // 特别记录order_data的存在
            if (isset($data['order_data'])) {
                Log::write("TG群发消息队列 - 检测到order_data: " . json_encode($data['order_data'], JSON_UNESCAPED_UNICODE), 'info');
            } else {
                Log::write("TG群发消息队列 - 未检测到order_data", 'warning');
            }
            
            $chatId = $data['chat_id'] ?? '';
            $content = $data['content'] ?? '';
            $img = $data['img'] ?? '';
            $messageId = $data['message_id'] ?? 0;
            $chatTitle = $data['chat_title'] ?? '';
            
            if (empty($chatId) || empty($content)) {
                Log::write("TG群发消息队列：必要参数缺失 - chatId: {$chatId}, content: " . substr($content, 0, 50), 'error');
                return;
            }
            
            Log::write("开始发送TG群发消息 - ChatID: {$chatId}, MessageID: {$messageId}", 'info');
            
            // 发送消息 - 根据消息类型选择机器人
            // 1) 优先使用上游传入的 robot_type
            $robotType = $data['robot_type'] ?? null;

            // 2) 若未指定，且标题明确为接口错误预警，则强制错误预警机器人
            if ($robotType === null && $chatTitle === '接口错误预警') {
                $robotType = Action::ERROR_TIP;
            }

            // 3) 仍未确定，则根据内容关键词判定
            if ($robotType === null) {
                if (strpos($content, '接口错误预警') !== false || 
                    strpos($content, '代收') !== false || 
                    strpos($content, '代付') !== false ||
                    strpos($content, '错误返回') !== false) {
                    $robotType = Action::ERROR_TIP; // 使用上游报错机器人
                }
            }
            
            // 大额预警使用运营机器人
            if (strpos($content, '大额代付拦截通知') !== false || 
                strpos($content, '大额预警') !== false) {
                $robotType = AdminConfig::TYPE_RUN_TIP; // 使用运营机器人
            }
            
            Log::write("TG群发消息 - 机器人类型: " . ($robotType ?: '默认运营机器人') . ", 标题: " . $chatTitle . ", 内容预览: " . substr($content, 0, 100), 'info');
            
            // 构建键盘（如果有操作按钮）
            $keyboard = null;
            if (strpos($content, '大额代付拦截通知') !== false && !empty($data['order_data'])) {
                $orderData = $data['order_data'];
                
                Log::write("构建拦截消息按钮 - 订单ID: {$orderData['id']}, Token: {$orderData['intercept_token']}", 'info');
                
                // 使用callback_data执行回调操作，而不是打开链接
                $keyboard = [
                    'inline_keyboard' => [
                        [
                            [
                                'text' => '✅ 通过',
                                'callback_data' => \app\model\PayOrder::ACTION_TYPE_AGREE . "_" . $orderData['id'] . "_" . $orderData['intercept_token']
                            ],
                            [
                                'text' => '❌ 驳回',
                                'callback_data' => \app\model\PayOrder::ACTION_TYPE_REJECT . "_" . $orderData['id'] . "_" . $orderData['intercept_token']
                            ]
                        ]
                    ]
                ];
                
                Log::write("按钮构建完成: " . json_encode($keyboard, JSON_UNESCAPED_UNICODE), 'info');
            } else {
                Log::write("未构建按钮 - 内容包含拦截通知: " . (strpos($content, '大额代付拦截通知') !== false ? 'YES' : 'NO') . ", 有订单数据: " . (!empty($data['order_data']) ? 'YES' : 'NO'), 'info');
            }
            
            $result = Action::sendMessage($content, $chatId, null, $keyboard ? json_encode($keyboard) : null, $robotType);
            
            Log::write("TG群发消息发送结果: " . json_encode($result), 'info');
            
            // 更新消息状态
            if (!empty($result['ok']) && $result['ok'] == true) {
                // 发送成功
                TgBotMessage::where('id', $messageId)->update([
                    'status' => 2, // 发送成功
                    'updated_at' => date('Y-m-d H:i:s'),
                    'res_data' => json_encode($result)
                ]);
                Log::write("TG群发消息发送成功 - MessageID: {$messageId}", 'info');
            } else {
                // 发送失败
                TgBotMessage::where('id', $messageId)->update([
                    'status' => 3, // 发送失败
                    'updated_at' => date('Y-m-d H:i:s'),
                    'res_data' => json_encode($result)
                ]);
                Log::write("TG群发消息发送失败 - MessageID: {$messageId}", 'error');
            }
            
            // 标记任务完成
            $job->delete();
            
        } catch (Exception $e) {
            Log::write("TG群发消息发送异常: " . $e->getMessage() . " 文件: " . $e->getFile() . " 行号: " . $e->getLine(), 'error');
            
            // 更新消息状态为失败
            if (!empty($data['message_id'])) {
                TgBotMessage::where('id', $data['message_id'])->update([
                    'status' => 3, // 发送失败
                    'updated_at' => date('Y-m-d H:i:s'),
                    'res_data' => json_encode(['error' => $e->getMessage()])
                ]);
            }
            
            // 重新抛出异常，让队列知道任务失败
            throw $e;
        }
    }
}
