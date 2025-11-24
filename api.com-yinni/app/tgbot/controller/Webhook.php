<?php

namespace app\tgbot\controller;

use app\model\TgGroup;
use app\tgbot\logic\Action;
use app\tgbot\logic\Directive;
use Exception;
use think\facade\Cache;
use think\facade\Log;

class Webhook
{

    public function index()
    {
        // 临时强制记录所有请求，用于调试
        Log::write("Webhook接收: " . json_encode(request()->param(), JSON_UNESCAPED_UNICODE));


//        $string = '{"update_id":184145072,"message":{"message_id":51,"from":{"id":6595055728,"is_bot":false,"first_name":"\u5b8b","last_name":"\u6c5f","username":"songjiangchiniurou","language_code":"ms"},"chat":{"id":-4517454923,"title":"text2","type":"group","all_members_are_administrators":true},"date":1728824603,"text":"745"}}';
//
//        $message =  json_decode($string);


        $message = request()->param();
        if (!empty($message['update_id'])) {
            // 检查是否为重复消息
            $key = 'tgwebhooke:update_id:' . $message['update_id'];
            $temp = Cache::get($key);
            if (!empty($temp)) {
                // 重复消息，直接返回
                Log::write("重复消息忽略: " . $message['update_id']);
                die('OK');
            }
            // 新消息，设置缓存标记
            Cache::set($key, 1, 3600);
            Log::write("新消息处理: " . $message['update_id']);
        } else {
            die('OK');
        }
        $messageObj = null;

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


        if (!empty($messageObj)) {
            $chatId = null;
            if (!empty($messageObj['chat'])) {
                $chatId = $messageObj['chat']['id'];
                Log::write("准备添加群组: " . json_encode($messageObj['chat'], JSON_UNESCAPED_UNICODE), 'info');
                try {
                    TgGroup::addGroup($messageObj['chat'], $message['update_id']);
                    Log::write("群组添加成功: " . $chatId, 'info');
                } catch (Exception $exception) {
                    Log::write("群组添加异常: " . $exception->getMessage(), 'error');
                }
            }
            if (!empty($messageObj['text'])) {
                if (!empty($chatId)) {
                    $messageText = $messageObj['text'];
                    $replyToMessageId = 0;
                    if (!empty($messageObj['message_id'])) {
                        $replyToMessageId = $messageObj['message_id'];
                    }
                    // 处理 /set 命令（绑定商户）
                    if (!empty($messageText) && strpos($messageText, '/set') === 0) {
                        preg_match("/^\/set\s+([\w|-]+)$/", $messageText, $m);
                        if (!empty($m[1])) {
                            $mchId = $m[1];
                            $mchInfo = \app\model\Mch::where('id', $mchId)->findOrEmpty();
                            if ($mchInfo->isEmpty()) {
                                $responseMessage = \app\service\UserFriendlyMessages::getMerchantNotFoundMessage($mchId);
                            } else {
                                // 检查商户是否已有专属群组
                                $existingGroup = TgGroup::where('mch_id', $mchId)->where('status', 1)->findOrEmpty();
                                
                                if (!$existingGroup->isEmpty()) {
                                    // 商户已有群组，直接绑定当前群组
                                    // 确保群组记录存在
                                    $currentGroup = TgGroup::where('chat_id', $chatId)->findOrEmpty();
                                    if ($currentGroup->isEmpty()) {
                                        // 如果当前群组记录不存在，先创建
                                        TgGroup::addGroup($messageObj['chat'], $message['update_id']);
                                    }
                                    
                                    // 检查当前群组是否已被其他商户绑定
                                    $currentGroupBinding = TgGroup::where('chat_id', $chatId)->where('mch_id', '<>', 0)->findOrEmpty();
                                    
                                    if (!$currentGroupBinding->isEmpty() && $currentGroupBinding->mch_id != $mchId) {
                                        // 当前群组已被其他商户绑定
                                        $otherMerchant = \app\model\Mch::where('id', $currentGroupBinding->mch_id)->findOrEmpty();
                                        $otherMerchantName = $otherMerchant->isEmpty() ? '未知商户' : $otherMerchant->name;
                                        
                                        $responseMessage = \app\service\UserFriendlyMessages::getGroupConflictMessage(
                                            $otherMerchantName, 
                                            $currentGroupBinding->mch_id, 
                                            $currentGroupBinding->updated_at ?? '未知'
                                        );
                                        
                                        \think\facade\Log::write("群组绑定冲突 - ChatID: {$chatId}, 当前商户: {$mchId}, 已绑定商户: {$currentGroupBinding->mch_id}", 'warning');
                                        
                                    } else {
                                        // 尝试绑定
                                        $res = TgGroup::where('chat_id', $chatId)->update(['mch_id' => $mchId]);
                                        if ($res) {
                                            // 清除群组绑定缓存，确保新绑定立即生效
                                            $mchCacheKey = "chat_mch_binding:" . $chatId;
                                            \think\facade\Cache::delete($mchCacheKey);
                                            
                                            $responseMessage = \app\service\UserFriendlyMessages::getBindingSuccessMessage(
                                                $mchId, 
                                                $mchInfo->name ?? 'N/A', 
                                                'has_exclusive_group'
                                            );
                                        } else {
                                            // 绑定失败，进行诊断
                                            $diagnosis = \app\service\BindingDebugger::diagnoseBindingFailure($chatId, $mchId);
                                            
                                            // 尝试自动修复
                                            $fixResult = \app\service\BindingDebugger::autoFixBinding($chatId, $mchId, $messageObj['chat']);
                                            
                                            if ($fixResult['success']) {
                                                $responseMessage = \app\service\UserFriendlyMessages::getBindingSuccessMessage(
                                                    $mchId, 
                                                    $mchInfo->name ?? 'N/A', 
                                                    'auto_fixed'
                                                );
                                                
                                                // 清除缓存
                                                $mchCacheKey = "chat_mch_binding:" . $chatId;
                                                \think\facade\Cache::delete($mchCacheKey);
                                            } else {
                                                // 提供更友好的错误信息
                                                $responseMessage = \app\service\UserFriendlyMessages::getBindingFailureMessage(
                                                    $diagnosis['issues'] ?? [],
                                                    $diagnosis['solutions'] ?? []
                                                );
                                                
                                                \think\facade\Log::write("商户绑定失败 - ChatID: {$chatId}, MchID: {$mchId}, 诊断: " . json_encode($diagnosis), 'error');
                                            }
                                        }
                                    }
                                } else {
                                    // 商户没有专属群组，需要创建
                                    $responseMessage = \app\service\UserFriendlyMessages::getGroupCreationInProgressMessage($mchId);
                                    Action::sendMessage($responseMessage, $chatId, $replyToMessageId);
                                    
                                    // 自动创建专属群组
                                    try {
                                        $groupResult = \app\service\AutoGroupCreator::createGroupForMerchant($mchId, $mchInfo->name, $chatId);
                                        
                                        if ($groupResult['success']) {
                                            // 确保群组记录存在
                                            $currentGroup = TgGroup::where('chat_id', $chatId)->findOrEmpty();
                                            if ($currentGroup->isEmpty()) {
                                                TgGroup::addGroup($messageObj['chat'], $message['update_id']);
                                            }
                                            
                                            // 先绑定当前群组
                                            TgGroup::where('chat_id', $chatId)->update(['mch_id' => $mchId]);
                                            
                                            // 清除缓存
                                            $mchCacheKey = "chat_mch_binding:" . $chatId;
                                            \think\facade\Cache::delete($mchCacheKey);
                                            
                                            if ($groupResult['action'] === 'exists') {
                                                $responseMessage = \app\service\UserFriendlyMessages::getBindingSuccessMessage(
                                                    $mchId, 
                                                    $mchInfo->name ?? 'N/A', 
                                                    'has_exclusive_group'
                                                );
                                            } else {
                                                $responseMessage = \app\service\UserFriendlyMessages::getBindingSuccessMessage(
                                                    $mchId, 
                                                    $mchInfo->name ?? 'N/A', 
                                                    'group_creation_requested'
                                                );
                                            }
                                        } else {
                                            // 创建失败，仍然绑定当前群组
                                            TgGroup::where('chat_id', $chatId)->update(['mch_id' => $mchId]);
                                            $mchCacheKey = "chat_mch_binding:" . $chatId;
                                            \think\facade\Cache::delete($mchCacheKey);
                                            
                                            $responseMessage = \app\service\UserFriendlyMessages::getBindingSuccessMessage(
                                                $mchId, 
                                                $mchInfo->name ?? 'N/A', 
                                                'group_creation_failed'
                                            );
                                        }
                                    } catch (\Exception $e) {
                                        // 异常情况，仍然绑定当前群组
                                        // 确保群组记录存在
                                        $currentGroup = TgGroup::where('chat_id', $chatId)->findOrEmpty();
                                        if ($currentGroup->isEmpty()) {
                                            TgGroup::addGroup($messageObj['chat'], $message['update_id']);
                                        }
                                        
                                        TgGroup::where('chat_id', $chatId)->update(['mch_id' => $mchId]);
                                        $mchCacheKey = "chat_mch_binding:" . $chatId;
                                        \think\facade\Cache::delete($mchCacheKey);
                                        
                                        $responseMessage = \app\service\UserFriendlyMessages::getBindingSuccessMessage(
                                            $mchId, 
                                            $mchInfo->name ?? 'N/A', 
                                            'group_creation_exception'
                                        );
                                        
                                        \think\facade\Log::write("商户 {$mchId} 群组创建异常: " . $e->getMessage(), 'error');
                                    }
                                }
                            }
                            Action::sendMessage($responseMessage, $chatId, $replyToMessageId);
                            return;
                        } else {
                            Action::sendMessage(\app\service\UserFriendlyMessages::getCommandFormatErrorMessage('/set 商户ID', '/set 20000'), $chatId, $replyToMessageId);
                            return;
                        }
                    }
                    
                    // 临时回滚：直接查询商户ID，确保功能正常
                    $mchId = TgGroup::where('chat_id', $chatId)->value('mch_id');
                    if (!empty($messageText)) {
                        if (empty($mchId)) {
                            $sendMessage = "❌ 未绑定商户，请先使用 /set 商户ID 进行绑定\n例如: /set 20000";
                            Action::sendMessage($sendMessage, $chatId, $replyToMessageId);
                            return;
                        }

                        $sendMessage = Directive::analyseDirective($messageText, $mchId);
                        if ($sendMessage) {
                            Action::sendMessage($sendMessage, $chatId, $replyToMessageId);
                        } else {
                            Log::write("无响应");
                        }
                    }
                }
            }
        }
        die('OK');
    }
    
    /**
     * 获取群组绑定的商户ID（带缓存优化）
     */
    private static function getMchIdFromChat($chatId)
    {
        $cacheKey = "chat_mch_binding:" . $chatId;
        $mchId = \think\facade\Cache::get($cacheKey);
        
        if ($mchId === null) {
            $mchId = TgGroup::where('chat_id', $chatId)->value('mch_id') ?: 0;
            // 缓存10分钟（群组绑定很少变化）
            \think\facade\Cache::set($cacheKey, $mchId, 600);
        }
        
        return $mchId;
    }
}
