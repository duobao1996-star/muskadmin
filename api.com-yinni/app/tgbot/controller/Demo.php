<?php

namespace app\tgbot\controller;

use app\api\logic\PayOrderIntercept;
use app\constant\AdminConfig;
use app\factory\RedisFactory;
use app\factory\SnowflakeFactory;
use app\factory\Tgchat;
use app\model\Config;
use app\model\Mch;
use app\model\MchQunhao;
use app\model\PayOrder;
use app\model\TgBotMessage;
use app\model\TgGroup;
use app\model\TransferLog;
use app\tgbot\logic\Action;
use app\tgbot\logic\Directive;
use GuzzleHttp\Client;
use think\Exception;
use think\facade\Log;



class Demo
{

    public $proxy = [];

    public $botToken = "8236427711:AAFGNJ_KZuqIAE8xzeUF3_7Ff6XNPc5SCI4";
    public $baseUrl  = "";
    public $chatId   = "-4522860539";

    public function __construct()
    {
        $dev = env('app.LOCAL_DEV', 0);
        if ($dev) {
            $this->proxy = getProxy();
        }

        $tgbotTokenList = AdminConfig::getBotTokenList();
        $this->baseUrl = "https://api.telegram.org/bot".$tgbotTokenList[AdminConfig::TYPE_RUN_TIP];
    }


    public function setWebhook()
    {
        $path = "/setWebhook";
        $appApiDomain = Config::getValueByKey('admin_api_url');
        $hookUrl = $appApiDomain . '/tgbot/Webhook/index';
        $hookUrl = "";
        $url = $this->baseUrl . $path . "?url=" . $hookUrl;
        $data = [

        ];
        $client = new Client();

        $res = $client->request('GET', $url, [
            'form_params'     => $data,
            'headers'         => [
                'content-type' => 'application/x-www-form-urlencoded',
            ],
            'proxy'           => $this->proxy,
            'connect_timeout' => 5,
        ]);
        $resString = $res->getBody()->getContents();
        dd($resString);
    }

    public function setMyCommands()
    {
        $path = "/setMyCommands";
        $url = $this->baseUrl . $path;
        $locale = config('tg_locale') ?? [];
        $currencyCode = $locale['currency_code'] ?? 'CNY';
        
        // 获取系统模式配置
        $systemMode = \app\model\Config::getCacheValueByKey('system_mode') ?: '3';
        
        $commands = [
            [
                "command"     => "/ye",
                "description" => "💰 查询商户余额({$currencyCode})"
            ],
            [
                "command"     => "/tj",
                "description" => "📊 查询交易统计数据"
            ],
            [
                "command"     => "/set",
                "description" => "🔗 绑定商户账号"
            ],
        ];
        
        // 根据系统模式添加代收/代付命令
        if ($systemMode === '1') {
            // 只显示代收功能
            $commands[] = [
                "command"     => "/ds",
                "description" => "💳 查询代收订单状态"
            ];
        } elseif ($systemMode === '2') {
            // 只显示代付功能
            $commands[] = [
                "command"     => "/df",
                "description" => "💸 查询代付订单状态"
            ];
        } else {
            // 显示所有功能
            $commands[] = [
                "command"     => "/ds",
                "description" => "💳 查询代收订单状态"
            ];
            $commands[] = [
                "command"     => "/df",
                "description" => "💸 查询代付订单状态"
            ];
        }
        
        // 添加其他通用命令
        $commands[] = [
                "command"     => "/gz",
                "description" => "📋 查询交易规则"
        ];
        $commands[] = [
                "command"     => "/help",
                "description" => "❓ 查看所有可用指令"
        ];
        $commands[] = [
                "command"     => "/qunhao",
                "description" => "🆔 查看群组信息"
        ];
        $commands[] = [
                "command"     => "/usdt",
            "description" => "💱 查询{$currencyCode}汇率"
        ];
        $commands[] = [
                "command"     => "/status",
                "description" => "🟢 查询系统状态"
        ];

        $data = [
            "commands" => $commands,
            //            "scope"    => [
            //                "type"    => "chat",
            //                "chat_id" => '-4517454923'
            //            ]
        ];

        $client = new Client();

        $res = $client->request('POST', $url, [
            'json'            => $data,
            'proxy'           => $this->proxy,
            'connect_timeout' => 15,  // 增加连接超时
            'timeout'         => 30   // 增加总超时
        ]);
        $resString = $res->getBody()->getContents();
        dd($resString);
    }

    public function getWebhookInfo()
    {
        $path = "/getWebhookInfo";
        $url = $this->baseUrl . $path;
        $data = [

        ];
        $client = new Client();

        $res = $client->request('GET', $url, [
            'form_params'     => $data,
            'headers'         => [
                'content-type' => 'application/x-www-form-urlencoded',
            ],
            'proxy'           => $this->proxy,
            'connect_timeout' => 5,
        ]);
        $resString = $res->getBody()->getContents();
        dd($resString);
    }

    public function getUpdates()
    {
        // return;
        $key = "tggetUpdates:".date("YmdH");
        $res = RedisFactory::getLockKey($key);
        if (empty($res)) {
            return "正在执行请稍后";
        }
        $tg_update_id_key = 'cache:tg_update_id:';

//        https://api.telegram.org/8160879794:AAFgdx9KSifCGD-boQrPTzgKNxqC1ZgMDfE/getUpdates
        // $updateId = (int)Config::getValueByKey('tg_update_id');
        $updateId = \cache($tg_update_id_key);
        if (empty($updateId)){
            $updateId = (int)Config::getValueByKey('tg_update_id');
        }

        $path = "/getUpdates";
        $url = $this->baseUrl . $path;
        $data = [
            'offset'          => $updateId,
            // 从此 update_id 开始
            'limit'           => 10,
            // 最多获取 50 条更新
            'timeout'         => 50,
            // 设置 30 秒超时
            'allowed_updates' => json_encode(['message','callback_query']),
        ];

//"message"：普通消息
//"edited_message"：被编辑过的消息
//"channel_post"：频道中的消息
//"edited_channel_post"：被编辑过的频道消息
//"inline_query"：来自内联模式的查询
//"chosen_inline_result"：被用户选择的内联查询结果
//"callback_query"：来自回调按钮的查询
//"shipping_query"：与支付相关的运费查询
//"pre_checkout_query"：与支付相关的预结账查询
//"poll"：群组或频道中的投票
//"poll_answer"：用户对投票的回答
//null：表示获取所有更新。

        $client = new Client();
//
        $res = $client->request('GET', $url, [
            'query'           => $data,
            'proxy'           => $this->proxy,
            'connect_timeout' => 2,
            'timeout'         => 5
        ]);
        $resString = $res->getBody()->getContents();
//        数据回来了就可以删除
        RedisFactory::delLock($key);
        // Log::write($resString, 'notice');
        $update_array = json_decode($resString, true);
        Log::write(json_encode($update_array,256), 'notice');

        if (!empty($update_array['result'])) {
            $maxUpDateId = max(array_column($update_array['result'], 'update_id'));

            \cache($tg_update_id_key, $maxUpDateId);
            $tempuid = (int)Config::getValueByKey('tg_update_id');
            if ($maxUpDateId - $tempuid > 200){
                $tempRes = Config::setValueByKey('tg_update_id', $maxUpDateId);
            }



            // if (!$tempRes) {
            //     return '没有新的消息';
            // }
        } else {
            return false;
        }
//        dd($update_array);
        $chatId = null;
        if (isset($update_array['result']) && count($update_array['result']) > 0) {
            foreach ($update_array['result'] as $message) {
                if ($message['update_id'] <= $updateId) {
                    continue;
                }


                $messageObj = null;
                $callBackQuery = null;

                if (!empty($message['message'])) {
                    $messageObj = $message['message'];
                }
                if (!empty($message['edited_message'])) {
                    $messageObj = $message['edited_message'];
                }
                if (!empty($message['channel_post'])) {
                    $messageObj = $message['channel_post'];
                }
                if (!empty($message['edited_channel_post'])) {
                    $messageObj = $message['edited_channel_post'];
                }
                if (!empty($message['callback_query'])) {
                    $callBackQuery = $message['callback_query'];
                    $messageObj = $callBackQuery['message'];

                }

                if (!empty($messageObj)) {
                    if (!empty($messageObj['chat'])) {
                        $chatId = $messageObj['chat']['id'];
                        $replyToMessageId = 0;
                        if (!empty($messageObj['message_id'])) {
                            $replyToMessageId = $messageObj['message_id'];
                        }
                        try {
                            TgGroup::addGroup($messageObj['chat'], $message['update_id']);
                        } catch (Exception $exception) {

                        }
                    }


                    if (!empty($messageObj['text'])) {
//                        dump($messageObj['text']);
//                        $messageText = "/set 20000";
//                        $chatId = "4517454923";
                        $messageText = $messageObj['text'];
                        if (strpos($messageText, '/set') === 0) {
                            preg_match("/^\/set\s+([\w|-]+)$/", $messageText, $m);
                            if (!empty($m[1])) {
                                $mchId = $m[1];
                                $mchInfo = Mch::where('id', $mchId)->findOrEmpty();
                                if ($mchInfo->isEmpty()) {
                                    $messageText = "未找到商戶,请核实后重试";
                                } else {
                                    $res = TgGroup::where('chat_id', $chatId)->update(['mch_id' => $mchId]);
                                    $messageText = "设置完毕";
                                }
                                Action::sendMessage($messageText, $chatId, $replyToMessageId, null);
                                return;
                            }
                        }

                        $mchId = TgGroup::where('chat_id', $chatId)->value('mch_id');
                        if (!empty($messageText)) {

                            if (empty($mchId)) {
                                $sendMessage="未绑定商户,请联系客服处理！";
                                Action::sendMessage($sendMessage, $chatId, $replyToMessageId, null);
                                return;
                            }

                            $sendMessage = Directive::analyseDirective($messageText, $mchId, $messageObj);
                            if ($sendMessage) {
                                Log::write(json_encode($sendMessage, JSON_UNESCAPED_UNICODE));



                                // if($mchId === 20000){
                                if(true){
//                                 if(false){
                                    $insertData = [];
                                    $insertData['created_at'] = date('Y-m-d H:i:s');
                                    $insertData['chat_id'] = $chatId;
                                    $insertData['chat_title'] = "指令消息";
                                    $insertData['content'] = $sendMessage;
                                    $insertData['mch_id'] = $mchId;
                                    $insertData['admin_id'] = 0;
                                    $insertData['batch_number'] = SnowflakeFactory::getId(SnowflakeFactory::TYPE_TG_MESSAGE);
                                    $insertData['img'] = '';
                                    $insertData['status'] = TgBotMessage::STATUS_1;
                                    $messageId = TgBotMessage::insertGetId($insertData);
                                    $res = Action::sendMessageToDb($sendMessage, null, $chatId, $messageId, null, $replyToMessageId);
                                    // Action::sendMessage($sendMessage, $chatId, $replyToMessageId, null);
                                } else {
                                    Action::sendMessage($sendMessage, $chatId, $replyToMessageId, null);
                                }
                            } else {
                                Log::write("无响应");
                            }
                        }
                    }
//                    处理代付拦截回调相关
                    if (!empty($callBackQuery)) {
//                        是否开启验证
                        $tempStart = Config::getValueByKey('qunhao_open');
                        if ($tempStart) {
                            //                        获取商户绑定的所有TG账号Id
                            $tgIds = MchQunhao::getOkTgId($mchId);
//                            if (empty($tgIds)) {
//                                Action::sendMessage("请绑定出款审核账户", $chatId, $replyToMessageId, null);
//                                return false;
//                            }
                            if (!empty($tgIds) && !empty($callBackQuery['from']['id'])) {
                                if (!in_array($callBackQuery['from']['id'], $tgIds)) {
                                    Action::sendMessage("请指定使用指定账号审核", $chatId, $replyToMessageId, null);
                                    return false;
                                }
                            }
                        }
                        $actionUser = '';
                        if (!empty($callBackQuery['from']['first_name'])) {
                            $actionUser .= $callBackQuery['from']['first_name'];
                        }
                        if (!empty($callBackQuery['from']['last_name'])) {
                            $actionUser .= $callBackQuery['from']['last_name'];
                        }
                        $messageString = "未知指令," . '执行用户:' . $actionUser;
                        if (!empty($message['callback_query'])) {
                            $callBackQuery = $message['callback_query'];
                            if (!empty($callBackQuery['data'])) {
                                $data = $callBackQuery['data'];
                                $list = explode('_', $data);

                                // 处理禁用的自动驳回按钮
                                if ($data === 'disabled_auto_rejected') {
                                    Action::sendMessage("⚠️ 此订单已超过10分钟未处理，已自动驳回并退款给商户，请勿重复操作", $chatId, $replyToMessageId, null);
                                    continue;
                                }

                                if (count($list) === 3) {
//                                    代付拦截确认
                                    if (in_array($list[0],
                                        [
                                            PayOrder::ACTION_TYPE_AGREE,
                                            PayOrder::ACTION_TYPE_REJECT
                                        ])) {
                                        // 先更新按钮显示为操作结果（立即反馈）
                                        $buttonUpdateResult = self::updateButtonDisplay($callBackQuery, $list[0], $actionUser, $list[1]);
                                        Log::write("代付拦截按钮更新结果: " . ($buttonUpdateResult ? '成功' : '失败'), 'info');
                                        
                                        // 再处理业务逻辑
                                        try {
                                            $messageString = PayOrderIntercept::tgMessageAction($list[0], $list[1], $list[2], $actionUser);
                                            $messageString = $messageString . "\n执行用户:" . $actionUser;
                                        } catch (\Exception $e) {
                                            Log::write("代付拦截业务逻辑处理失败: " . $e->getMessage(), 'error');
                                            $messageString = "操作处理失败: " . $e->getMessage();
                                        }

                                    }
//                                    转账确认
                                    if (in_array($list[0],
                                        [
                                            TransferLog::ACTION_TYPE_AGREE,
                                            TransferLog::ACTION_TYPE_REJECT
                                        ])) {
                                        // 先更新按钮显示为操作结果（立即反馈）
                                        self::updateButtonDisplay($callBackQuery, $list[0], $actionUser, $list[1]);
                                        
                                        // 再处理业务逻辑
                                        try {
                                            $messageString = TransferLog::tgMessageAction($list[0], $list[1], $list[2], $actionUser);
                                            $messageString = $messageString . "\n执行用户:" . $actionUser;
                                        } catch (\Exception $e) {
                                            Log::write("转账确认业务逻辑处理失败: " . $e->getMessage(), 'error');
                                            $messageString = "操作处理失败: " . $e->getMessage();
                                        }
                                    }
                                }
                            }
                        }
                        Action::sendMessage($messageString, $chatId, $replyToMessageId, null);
                    }
                }
            }
        }
        return json(makeSuccessData($update_array));
    }
    
    /**
     * 更新按钮显示为操作结果
     * @param array $callBackQuery Telegram回调查询对象
     * @param string $action 操作类型 (agree/reject)
     * @param string $actionUser 操作用户
     * @param int $orderId 订单ID
     */
    private static function updateButtonDisplay($callBackQuery, $action, $actionUser, $orderId = 0)
    {
        try {
            $chatId = $callBackQuery['message']['chat']['id'] ?? null;
            $messageId = $callBackQuery['message']['message_id'] ?? null;
            
            if (!$chatId || !$messageId) {
                Log::write("更新按钮显示失败: 缺少chatId或messageId", 'error');
                return;
            }
            
            // 根据操作类型确定显示文本
            $actionText = '';
            $actionEmoji = '';
            Log::write("按钮更新调试 - 操作类型: {$action}", 'info');
            
            if ($action === \app\model\PayOrder::ACTION_TYPE_AGREE) {
                $actionText = '通过';
                $actionEmoji = '✅';
                Log::write("按钮更新调试 - 匹配到代付通过操作", 'info');
            } elseif ($action === \app\model\PayOrder::ACTION_TYPE_REJECT) {
                $actionText = '驳回';
                $actionEmoji = '❌';
                Log::write("按钮更新调试 - 匹配到代付驳回操作", 'info');
            } elseif ($action === \app\model\TransferLog::ACTION_TYPE_AGREE) {
                $actionText = '通过';
                $actionEmoji = '✅';
                Log::write("按钮更新调试 - 匹配到转账通过操作", 'info');
            } elseif ($action === \app\model\TransferLog::ACTION_TYPE_REJECT) {
                $actionText = '驳回';
                $actionEmoji = '❌';
                Log::write("按钮更新调试 - 匹配到转账驳回操作", 'info');
            } else {
                Log::write("按钮更新调试 - 未匹配到任何操作类型: {$action}", 'error');
                return;
            }
            
            // 查询订单确认信息
            $order = null;
            $times = 0;
            $totalTimes = 1;
            $allConfirmUsers = [];
            
            if ($orderId > 0 && in_array($action, [\app\model\PayOrder::ACTION_TYPE_AGREE, \app\model\PayOrder::ACTION_TYPE_REJECT])) {
                try {
                    $order = \app\model\PayOrder::where('id', $orderId)->find();
                    if ($order) {
                        // 查询当前确认次数（仅针对通过操作）
                        if ($action === \app\model\PayOrder::ACTION_TYPE_AGREE) {
                            // 查询所有确认的用户名
                            $confirmUsers = \app\model\Intercept::where('pay_order_id', $orderId)
                                ->where('intercept_action_type', \app\model\PayOrder::ACTION_TYPE_AGREE)
                                ->column('intercept_action_name');
                            
                            $times = count($confirmUsers);
                            $allConfirmUsers = array_unique($confirmUsers);
                            
                            // ⚠️ 关键修复：加上当前操作用户（因为Intercept::addLog还没执行）
                            // 确保能正确显示进度，不会遗漏本次操作
                            if (!in_array($actionUser, $allConfirmUsers)) {
                                $allConfirmUsers[] = $actionUser;
                                $times++;  // 当前操作也算一次确认
                            }
                            
                            // 查询需要的确认次数
                            $totalTimes = \app\model\Mch::where('id', $order['mch_id'])->value('daifu_queren_times') ?: 1;
                        }
                    }
                } catch (\Exception $e) {
                    Log::write("查询订单确认信息失败: " . $e->getMessage(), 'error');
                }
            }
            
            // 构建按钮显示文本和布局
            $newKeyboard = ['inline_keyboard' => []];
            
            if ($action === \app\model\PayOrder::ACTION_TYPE_AGREE && $totalTimes > 1) {
                // 多次确认的"通过"操作
                Log::write("处理多次确认 - times: {$times}, totalTimes: {$totalTimes}, users: " . implode(', ', $allConfirmUsers), 'info');
                
                if ($times >= $totalTimes) {
                    // 次数够了：完全移除按钮
                    $userNames = implode(', ', $allConfirmUsers);
                    Log::write("通过次数已够 ({$times}/{$totalTimes})，移除按钮 - 用户: {$userNames}", 'info');
                    // newKeyboard 保持为空数组，移除所有按钮
                } else {
                    // 次数不够：显示进度和已确认用户，保持通过和驳回两个按钮
                    $userNames = implode(', ', $allConfirmUsers);
                    // 优化按钮文本：限制长度，用户名太长时截断
                    $buttonText = "✅ 通过 ({$times}/{$totalTimes})";
                    if (!empty($userNames)) {
                        // 显示用户名，但限制长度避免按钮文本太长
                        $maxNameLength = 20;
                        if (mb_strlen($userNames) > $maxNameLength) {
                            $userNames = mb_substr($userNames, 0, $maxNameLength) . '...';
                        }
                        $buttonText .= "\n(" . $userNames . ")";
                    }
                    
                    // 关键修复：不要使用disabled_开头，保持按钮可点击
                    // 使用实际的action操作，让其他人可以继续点击
                    $token = $order['intercept_token'] ?? '';
                    
                    // 显示两个按钮：通过（显示进度和用户名）和驳回（仍然可用）
                    $newKeyboard['inline_keyboard'] = [[
                        [
                            'text' => $buttonText,
                            'callback_data' => \app\model\PayOrder::ACTION_TYPE_AGREE . "_" . $orderId . "_" . $token
                        ],
                        [
                            'text' => '❌ 驳回',
                            'callback_data' => \app\model\PayOrder::ACTION_TYPE_REJECT . "_" . $orderId . "_" . $token
                        ]
                    ]];
                    Log::write("显示可继续点击的进度按钮: {$buttonText} + 驳回按钮", 'info');
                }
            } else {
                // 一次确认或驳回
                if ($action === \app\model\PayOrder::ACTION_TYPE_REJECT) {
                    $buttonText = "❌ 用户 {$actionUser} 执行驳回操作";
                } else {
                    $buttonText = "{$actionEmoji} 用户 {$actionUser} 执行 {$actionText} 操作";
                }
                
                $newKeyboard['inline_keyboard'] = [[[
                    'text' => $buttonText,
                    'callback_data' => 'processed_' . time()
                ]]];
                Log::write("显示普通按钮: {$buttonText}", 'info');
            }
            
            // 调用Telegram API更新按钮和文本
            $botToken = \app\constant\AdminConfig::getBotTokenList()[\app\constant\AdminConfig::TYPE_RUN_TIP] ?? '';
            if (empty($botToken)) {
                Log::write("更新按钮显示失败: 未找到机器人Token", 'error');
                return;
            }
            
            Log::write("开始更新按钮显示: chatId={$chatId}, messageId={$messageId}, action={$action}, user={$actionUser}", 'info');
            
            $client = new \GuzzleHttp\Client();
            $result = null;
            
            // 判断是否需要同时更新文本
            $needUpdateText = ($action === \app\model\PayOrder::ACTION_TYPE_AGREE && $times >= $totalTimes && $totalTimes > 1);
            
            if ($needUpdateText) {
                // 次数够了：更新消息文本，显示所有用户名
                $userNames = implode(', ', $allConfirmUsers);
                $messageText = $callBackQuery['message']['text'] ?? '';
                
                // 在消息末尾添加确认信息
                $newMessageText = $messageText . "\n\n✅ {$userNames} 执行通过操作";
                
                $url = "https://api.telegram.org/bot{$botToken}/editMessageText";
                $data = [
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                    'text' => $newMessageText,
                    'reply_markup' => json_encode($newKeyboard),
                    'parse_mode' => 'HTML'
                ];
                
                Log::write("更新消息文本和按钮: " . json_encode($data), 'info');
                
                $response = $client->request('POST', $url, [
                    'form_params' => $data,
                    'timeout' => 5,
                    'connect_timeout' => 2
                ]);
                
                $result = json_decode($response->getBody()->getContents(), true);
            } else {
                // 只更新按钮
                $url = "https://api.telegram.org/bot{$botToken}/editMessageReplyMarkup";
                $data = [
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                    'reply_markup' => json_encode($newKeyboard)
                ];

                Log::write("发送按钮更新请求: " . json_encode($data), 'info');

                $response = $client->request('POST', $url, [
                    'form_params' => $data,
                    'timeout' => 5,
                    'connect_timeout' => 2
                ]);

                $result = json_decode($response->getBody()->getContents(), true);
            }

            Log::write("按钮更新响应: " . json_encode($result), 'info');

            if ($result && $result['ok']) {
                Log::write("✅ 按钮显示更新成功", 'info');
                return true;
            } else {
                Log::write("❌ 按钮显示更新失败: " . json_encode($result), 'error');
                return false;
            }
            
        } catch (\Exception $e) {
            Log::write("更新按钮显示异常: " . $e->getMessage(), 'error');
            return false;
        }
    }

    public function sendMessage()
    {

        $message = "Hello, this is a message from my bot!";

        $path = "/sendMessage";
        $url = $this->baseUrl . $path;
        $data = [
            'chat_id' => $this->chatId,
            'text'    => $message,
        ];
        $client = new Client();

        $res = $client->request('POST', $url, [
            'form_params'     => $data,
            'headers'         => [
                'content-type' => 'application/x-www-form-urlencoded',
            ],
            'proxy'           => $this->proxy,
            'connect_timeout' => 5,
        ]);
        $resString = $res->getBody()->getContents();
        $array = json_decode($resString, true);
        dd($array);
    }

    public function demoData()
    {
        $string = '{"ok":true,"result":[{"update_id":184145053,
"message":{"message_id":23,"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"chat":{"id":-4522860539,"title":"text","type":"group","all_members_are_administrators":true},"date":1728552539,"photo":[{"file_id":"AgACAgUAAxkBAAMXZweeW4jAdVkMReVo7uM7trxr_rsAAv7AMRtWdUFUWA6tBfNa8SUBAAMCAANtAAM2BA","file_unique_id":"AQAD_sAxG1Z1QVRy","file_size":1381,"width":49,"height":48}]}},{"update_id":184145054,
"my_chat_member":{"chat":{"id":-4517454923,"title":"text2","type":"group","all_members_are_administrators":true},"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"date":1728552772,"old_chat_member":{"user":{"id":8160879794,"is_bot":true,"first_name":"\u5c0f\u725b","username":"niuniu2024go_bot"},"status":"left"},"new_chat_member":{"user":{"id":8160879794,"is_bot":true,"first_name":"\u5c0f\u725b","username":"niuniu2024go_bot"},"status":"member"}}},{"update_id":184145055,
"message":{"message_id":24,"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"chat":{"id":-4517454923,"title":"text2","type":"group","all_members_are_administrators":true},"date":1728552772,"group_chat_created":true}},{"update_id":184145056,
"message":{"message_id":25,"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"chat":{"id":-4517454923,"title":"text2","type":"group","all_members_are_administrators":true},"date":1728552772,"message_auto_delete_timer_changed":{"message_auto_delete_time":86400}}},{"update_id":184145057,
"message":{"message_id":26,"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"chat":{"id":-4517454923,"title":"text2","type":"group","all_members_are_administrators":true},"date":1728552783,"text":"text2"}},{"update_id":184145058,
"message":{"message_id":27,"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"chat":{"id":6595055728,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","type":"private"},"date":1728553172,"text":"222222222222"}}]}
';
        return json_decode($string, true);
    }

}
