<?php

namespace app\tgbot\logic;

use app\constant\AdminConfig;
use app\factory\RedisFactory;
use app\factory\Tgchat;
use app\model\TgBotMessage;
use app\model\TgGroup;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use think\facade\Log;

class Action
{
//    错误类型
    const ERROR_TIP = "error_tip";
    const APPRUN_AD_TG = "ad_tip";


    //    错误预警机器人

    public static function sendPhotoToDb($message, $chatId, $messageId)
    {
        $res = self::sendMessage($message, $chatId);
        if (!empty($res['ok']) && $res['ok'] == true) {
            $updateData = [];
            $updateData["status"] = 2;
            $updateData["updated_at"] = date("Y-m-d H:i:s");
            $updateData["res_data"] = json_encode($res, true);
            $resNum = TgBotMessage::where("id", $messageId)
                ->update($updateData);
        } else {
            $updateData = [];
            $updateData["status"] = 3;
            $updateData["updated_at"] = date("Y-m-d H:i:s");
            $resNum = TgBotMessage::where("id", $messageId)
                ->update($updateData);
        }
        return true;
    }

    public static function sendMessage($message, $chatId, $replyToMessageId = null, $buttons = null, $type = null)
    {
        // 配置开关：是否使用统一重试引擎
        $useUnifiedRetry = \app\model\Config::getCacheValueByKey('use_unified_retry_engine') === 'true';
        
        if ($useUnifiedRetry) {
            // 使用新的统一重试引擎
            return \app\service\TelegramRetryEngine::sendWithRetry($message, $chatId, [
                'reply_to_message_id' => $replyToMessageId,
                'reply_markup' => $buttons,
                'type' => $type,
                'priority' => 'normal'
            ]);
        }
        
        // 保留原有逻辑作为备用（向后兼容）
        return self::sendMessageLegacy($message, $chatId, $replyToMessageId, $buttons, $type);
    }
    
    /**
     * 原有的发送逻辑（保留作为备用）
     * @param string $message
     * @param string $chatId
     * @param int|null $replyToMessageId
     * @param string|null $buttons
     * @param string|null $type
     * @return array
     */
    private static function sendMessageLegacy($message, $chatId, $replyToMessageId = null, $buttons = null, $type = null)
    {
        // 开发环境使用Mock服务
        if (\app\service\MockTelegramService::shouldUseMock()) {
            return \app\service\MockTelegramService::sendMessage($chatId, $message, $buttons);
        }
        
        $path = "/sendMessage";
        $url = self::getBaseUrl($type) . $path;
        $data = [
            'chat_id' => $chatId,
            // Telegram 单条消息上限约 4096 字符；为稳妥按 2000 截断，避免超长导致发送失败
            'text' => mb_substr($message, 0, 2000, 'UTF-8'),
        ];
        if ($replyToMessageId) {
            $data['reply_to_message_id'] = $replyToMessageId;
        }
        if ($buttons) {
            $data['reply_markup'] = $buttons;
        }
        
        // 添加重试机制
        $maxRetries = 3;
        for ($retry = 0; $retry < $maxRetries; $retry++) {
            try {
                $client = new Client();

                // 构建请求参数，代理仅在可用时启用
                $options = [
                    'form_params' => $data,
                    'headers' => [
                        'content-type' => 'application/x-www-form-urlencoded',
                    ],
                    'connect_timeout' => 8,
                    'timeout' => 15,
                ];
                if (function_exists('getProxy')) {
                    try {
                        $proxy = getProxy();
                        if (!empty($proxy) && is_string($proxy) && stripos($proxy, '://') !== false) {
                            $options['proxy'] = $proxy;
                        }
                    } catch (\Throwable $e) {
                        // 代理获取异常时忽略，走直连
                    }
                }

                $res = $client->request('POST', $url, $options);
                $resString = $res->getBody()->getContents();
                $array = json_decode($resString, true);
                
                // 成功发送，记录日志并返回
                if ($retry > 0) {
                    Log::write("TG消息重试成功 (重试次数: $retry) ChatID: $chatId", 'info');
                }
                return $array;
                
            } catch (\Throwable $exception) {
                $errorMsg = "TG消息发送失败 (重试 $retry/$maxRetries) ChatID: $chatId - " . $exception->getMessage();
                Log::write($errorMsg, 'error');
                
                if ($retry === $maxRetries - 1) {
                    // 最后一次重试失败，返回错误信息
                    return ['ok' => false, 'error' => $exception->getMessage()];
                }
                
                // 重试前等待，避免频繁请求
                sleep(1);
            }
        }
    }

    public static function getBaseUrl($type)
    {
        $tgbotTokenList = AdminConfig::getBotTokenList();
        if ($type === AdminConfig::TYPE_CODER_TIP) {
            return "https://api.telegram.org/bot" . $tgbotTokenList[AdminConfig::TYPE_CODER_TIP];
        }
        if ($type === Action::ERROR_TIP) {
            return "https://api.telegram.org/bot" . $tgbotTokenList[AdminConfig::TYPE_ERROR];
        }
        //  广告机器人
        if ($type === Action::APPRUN_AD_TG) {
            return "https://api.telegram.org/bot" . $tgbotTokenList[AdminConfig::TYPE_AD_TIP];
        }
        return "https://api.telegram.org/bot" . $tgbotTokenList[AdminConfig::TYPE_RUN_TIP];
    }

    /**
     * 发送预警消息专用方法
     * @param $message
     * @param $adminId
     * @return mixed
     * @throws GuzzleException
     */
    public static function sendYuJinMessage($message, $adminId, $enableHtml = false)
    {
        // 开发环境使用Mock服务，避免网络超时
        if (\app\service\MockTelegramService::shouldUseMock()) {
            $finalMessage = $message . PHP_EOL . '====================' . PHP_EOL . date("Y-m-d H:i:s");
            $chatId = Tgchat::getWarnChatId($adminId, Tgchat::TYPE_YUJJIN);
            return \app\service\MockTelegramService::sendMessage($chatId, $finalMessage);
        }
        
        $message .= PHP_EOL . '====================' . PHP_EOL;
        $message .= date("Y-m-d H:i:s");
        $chatId = Tgchat::getWarnChatId($adminId, Tgchat::TYPE_YUJJIN);
        $path = "/sendMessage";
        
        // 技术管理员(5,9,77)使用运营机器人发送到系统监控群，其他使用错误提示机器人
        $robotType = in_array($adminId, [5, 9, 77]) ? AdminConfig::TYPE_RUN_TIP : Action::ERROR_TIP;
        $url = self::getBaseUrl($robotType) . $path;
        $data = [
            'chat_id' => $chatId,
            'text' => mb_substr($message, 0, 2000, "UTF-8"), // 提前截断消息
        ];
        
        // 如果启用HTML模式
        if ($enableHtml) {
            $data['parse_mode'] = 'HTML';
        }
        
        // 添加重试机制
        $maxRetries = 3;
        for ($retry = 0; $retry < $maxRetries; $retry++) {
            try {
                $client = new Client();
                $res = $client->request('POST', $url, [
                    'form_params' => $data,
                    'headers' => [
                        'content-type' => 'application/x-www-form-urlencoded',
                    ],
                    'proxy' => getProxy(),
                    'connect_timeout' => 8,  // 增加连接超时到8秒
                    'timeout' => 15          // 增加总超时到15秒
                ]);
                $resString = $res->getBody()->getContents();
                $array = json_decode($resString, true);
                
                // 成功发送，记录日志并返回
                if ($retry > 0) {
                    Log::write("预警消息重试成功 (重试次数: $retry) ChatID: $chatId", 'info');
                }
                return $array;
                
            } catch (\Throwable $exception) {
                $errorMsg = "预警消息发送失败 (重试 $retry/$maxRetries) ChatID: $chatId - " . $exception->getMessage();
                Log::write($errorMsg, 'error');
                
                if ($retry === $maxRetries - 1) {
                    // 最后一次重试失败
                    return ['ok' => false, 'error' => $exception->getMessage()];
                }
                
                sleep(1); // 重试前等待1秒
            }
        }
    }

    public static function sendMessageToDb($message, $img, $chatId, $messageId, $type = null, $replyToMessageId = null)
    {

//        标记开始执行发送
        $temp = TgBotMessage::where("id", $messageId)
            ->where("status", 1)
            ->update([
                'status' => -1,
                'updated_at' => date("Y-m-d H:i:s")
            ]);
        if ($temp < 1) {
            return "正在执行请稍后";
        }
        try {
            if (!empty($img)) {
                $res = self::sendPhoto($message, $img, $chatId, $type);
            } else {
                $res = self::sendMessage($message, $chatId, $replyToMessageId, null, $type);
            }

            Log::write(json_encode($res), 'critical');
            $updateData = [];
            $updateData["updated_at"] = date("Y-m-d H:i:s");
            $updateData["res_data"] = json_encode($res, true);
            if (!empty($res['ok']) && $res['ok'] == true) {
                $updateData["status"] = 2;
            } else {
                $updateData["status"] = 3;
            }
            $resNum = TgBotMessage::where("id", $messageId)
                ->update($updateData);
            return true;
        } catch (Exception $exception) {
            $updateData = [];
            $updateData["status"] = 3;
            $updateData["updated_at"] = date("Y-m-d H:i:s");
            $string = $exception->getMessage() . PHP_EOL . $exception->getFile() . PHP_EOL . $exception->getLine();
            $updateData["res_data"] = $string;
            $resNum = TgBotMessage::where("id", $messageId)
                ->update($updateData);
            return false;
        }
    }

    public static function sendPhoto($message, $photoUrl, $chatId, $type = null)
    {

        $path = "/sendPhoto";

        $url = self::getBaseUrl($type) . $path;
        $data = [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $message,
        ];
        $client = new Client();

        try {
            $res = $client->request('POST', $url, [
                'form_params' => $data,
                'headers' => [
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
                'proxy' => getProxy(),
                'connect_timeout' => 2,
                'timeout' => 5
            ]);
            $resString = $res->getBody()
                ->getContents();
            $array = json_decode($resString, true);
            return $array;
        } catch (\Throwable $exception) {
            Log::write($exception->getMessage() . $exception->getFile() . $exception->getLine(), 'error');
        }

    }

    /**
     * 编辑消息的回复键盘
     * @param string $chatId 群组ID
     * @param int $messageId 消息ID
     * @param string $replyMarkup 新的键盘JSON
     * @param string $robotType 机器人类型
     * @return array 结果
     */
    public static function editMessageReplyMarkup($chatId, $messageId, $replyMarkup, $robotType = null)
    {
        try {
            $botTokens = \app\constant\AdminConfig::getBotTokenList();
            $token = $botTokens[$robotType] ?? $botTokens[\app\constant\AdminConfig::TYPE_RUN_TIP];
            
            if (empty($token)) {
                throw new Exception("机器人Token未找到: {$robotType}");
            }
            
            $url = "https://api.telegram.org/bot{$token}/editMessageReplyMarkup";
            $data = [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'reply_markup' => $replyMarkup
            ];
            
            $client = new \GuzzleHttp\Client();
            $response = $client->post($url, [
                'form_params' => $data,
                'timeout' => 10
            ]);
            
            $resString = $response->getBody()->getContents();
            $array = json_decode($resString, true);
            
            Log::write("编辑消息键盘 - ChatID: {$chatId}, MessageID: {$messageId}, 结果: " . json_encode($array), 'info');
            
            return $array;
        } catch (\Throwable $exception) {
            Log::write("编辑消息键盘异常: " . $exception->getMessage() . " 文件: " . $exception->getFile() . " 行号: " . $exception->getLine(), 'error');
            return ['ok' => false, 'error' => $exception->getMessage()];
        }
    }

    /**
     * 编辑消息文本和回复键盘
     * @param string $chatId 群组ID
     * @param int $messageId 消息ID
     * @param string $newText 新的消息文本
     * @param string $replyMarkup 新的键盘JSON
     * @param string $robotType 机器人类型
     * @return array 结果
     */
    public static function editMessageText($chatId, $messageId, $newText = null, $replyMarkup = null, $robotType = null)
    {
        try {
            $botTokens = \app\constant\AdminConfig::getBotTokenList();
            $token = $botTokens[$robotType] ?? $botTokens[\app\constant\AdminConfig::TYPE_RUN_TIP];
            
            if (empty($token)) {
                throw new Exception("机器人Token未找到: {$robotType}");
            }
            
            $url = "https://api.telegram.org/bot{$token}/editMessageText";
            $data = [
                'chat_id' => $chatId,
                'message_id' => $messageId
            ];
            
            if ($newText !== null) {
                $data['text'] = $newText;
            }
            
            if ($replyMarkup !== null) {
                $data['reply_markup'] = $replyMarkup;
            }
            
            $client = new \GuzzleHttp\Client();
            $response = $client->post($url, [
                'form_params' => $data,
                'timeout' => 10
            ]);
            
            $resString = $response->getBody()->getContents();
            $array = json_decode($resString, true);
            
            Log::write("编辑消息文本和按钮 - ChatID: {$chatId}, MessageID: {$messageId}, 结果: " . json_encode($array), 'info');
            
            return $array;
        } catch (\Throwable $exception) {
            Log::write("编辑消息文本异常: " . $exception->getMessage() . " 文件: " . $exception->getFile() . " 行号: " . $exception->getLine(), 'error');
            return ['ok' => false, 'error' => $exception->getMessage()];
        }
    }

    public static function sendToMch(string $sendMessage, int $mchId)
    {
        $chatIds = TgGroup::where('mch_id', $mchId)
            ->column('chat_id');
        foreach ($chatIds as $chatId) {
            try {
                Action::sendMessage($sendMessage, $chatId);
            } catch (Exception $e) {
                Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
            }
        }
    }
}
