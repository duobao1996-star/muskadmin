<?php

namespace app\service;

use think\facade\Log;

/**
 * Mock Telegram服务 - 用于本地开发测试
 */
class MockTelegramService 
{
    /**
     * 模拟发送TG消息
     */
    public static function sendMessage($chatId, $message, $replyMarkup = null) 
    {
        // 记录到专门的Mock日志
        Log::write("=== Mock TG消息发送 ===", 'mock_tg');
        Log::write("ChatID: {$chatId}", 'mock_tg');
        Log::write("消息内容: " . substr($message, 0, 500), 'mock_tg');
        
        if ($replyMarkup) {
            Log::write("交互按钮: " . json_encode($replyMarkup, JSON_UNESCAPED_UNICODE), 'mock_tg');
        }
        
        Log::write("发送状态: 模拟成功", 'mock_tg');
        Log::write("=== Mock TG消息结束 ===\n", 'mock_tg');
        
        // 同时记录到info日志，便于调试
        Log::write("Mock TG消息发送 - ChatID: {$chatId}, 内容长度: " . mb_strlen($message), 'info');
        
        // 模拟轻微延迟
        usleep(50000); // 0.05秒
        
        // 返回成功响应
        return [
            'ok' => true,
            'result' => [
                'message_id' => rand(1000, 9999),
                'chat' => ['id' => $chatId],
                'date' => time(),
                'text' => $message
            ]
        ];
    }
    
    /**
     * 检查是否应该使用Mock服务
     */
    public static function shouldUseMock()
    {
        // 详细的环境检查
        $isDev = env('app.dev', false);
        $isDebug = env('app_debug', false);
        $currentDomain = $_SERVER['HTTP_HOST'] ?? '';
        $isLocalhost = in_array($currentDomain, ['localhost', '127.0.0.1']);
        
        // 记录详细的环境信息
        Log::write("Mock环境详细检查:", 'info');
        Log::write("- app.dev: " . ($isDev ? 'true' : 'false'), 'info');
        Log::write("- app_debug: " . ($isDebug ? 'true' : 'false'), 'info');
        Log::write("- HTTP_HOST: {$currentDomain}", 'info');
        Log::write("- isLocalhost: " . ($isLocalhost ? 'true' : 'false'), 'info');
        
        // 临时禁用Mock服务，使用真实TG API
        $shouldMock = false; // 强制使用真实API
        
        // 原逻辑（已注释）：
        // 对于线上环境（api.zhrgkj.com），即使通过localhost访问也使用真实TG服务
        // 只有在真正的开发环境（app.dev=true）下才使用Mock服务
        // $shouldMock = $isDev && ($isDebug || $isLocalhost);
        
        if ($shouldMock) {
            Log::write("Mock TG检查 - 启用Mock服务", 'info');
        } else {
            Log::write("Mock TG检查 - 使用真实TG服务", 'info');
        }
        
        return $shouldMock;
    }
}
