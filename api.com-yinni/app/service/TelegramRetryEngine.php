<?php

namespace app\service;

use Exception;
use GuzzleHttp\Client;
use think\facade\Log;

/**
 * Telegram消息发送统一重试引擎
 * 提供智能重试、错误分类、性能监控等功能
 */
class TelegramRetryEngine
{
    // 错误类型分类
    const ERROR_NETWORK = 'network';        // 网络错误 - 快速重试
    const ERROR_RATE_LIMIT = 'rate_limit';  // 频率限制 - 延长重试  
    const ERROR_AUTH = 'auth';              // 认证错误 - 不重试
    const ERROR_BUSINESS = 'business';      // 业务错误 - 适中重试
    const ERROR_UNKNOWN = 'unknown';        // 未知错误 - 默认策略

    // 重试策略配置
    private static $retryConfig = [
        'network' => [
            'max_attempts' => 5,
            'delays' => [0.5, 1, 2, 4, 8],        // 指数退避
            'timeouts' => [5, 8, 12, 15, 20]      // 递增超时
        ],
        'rate_limit' => [
            'max_attempts' => 3,
            'delays' => [10, 30, 60],              // 长间隔等待
            'timeouts' => [15, 15, 15]
        ],
        'business' => [
            'max_attempts' => 2,
            'delays' => [2, 5],                    // 适中间隔
            'timeouts' => [10, 15]
        ],
        'auth' => [
            'max_attempts' => 1,                   // 认证错误不重试
            'delays' => [0],
            'timeouts' => [10]
        ],
        'unknown' => [
            'max_attempts' => 3,                   // 默认策略
            'delays' => [1, 2, 4],
            'timeouts' => [8, 12, 15]
        ]
    ];

    /**
     * 统一发送接口 - 兼容现有 Action::sendMessage
     * @param string $message 消息内容
     * @param string $chatId 群组ID
     * @param array $options 发送选项
     * @return array 发送结果
     */
    public static function sendWithRetry($message, $chatId, $options = [])
    {
        // 构建上下文信息
        $context = [
            'type' => $options['type'] ?? 'general',
            'priority' => $options['priority'] ?? 'normal',
            'chat_id' => $chatId,
            'message_length' => mb_strlen($message),
            'has_buttons' => !empty($options['reply_markup'])
        ];

        $startTime = microtime(true);
        $lastError = null;
        $lastResponse = null;
        $totalAttempts = 0;

        // 记录开始发送
        Log::write("统一重试引擎 - 开始发送消息 ChatID: {$chatId}, 类型: {$context['type']}", 'info');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $totalAttempts = $attempt;
            
            try {
                // 执行实际发送
                $result = self::doActualSend($message, $chatId, $options, $attempt);
                
                // 发送成功
                $duration = round((microtime(true) - $startTime) * 1000, 2);
                self::recordSuccess($context, $attempt, $duration);
                
                Log::write("统一重试引擎 - 发送成功 (尝试: {$attempt}, 耗时: {$duration}ms) ChatID: {$chatId}", 'info');
                
                return $result;

            } catch (Exception $e) {
                $lastError = $e;
                
                // 错误分类
                $errorType = self::classifyError($e, $lastResponse);
                $config = self::$retryConfig[$errorType];
                
                // 记录重试信息
                Log::write("统一重试引擎 - 发送失败 (尝试: {$attempt}) 错误类型: {$errorType}, 错误: {$e->getMessage()}", 'error');
                
                // 检查是否还能重试
                if ($attempt >= $config['max_attempts']) {
                    Log::write("统一重试引擎 - 达到最大重试次数 ({$config['max_attempts']}) 错误类型: {$errorType}", 'error');
                    break;
                }
                
                // 智能延迟
                $delay = $config['delays'][$attempt - 1] ?? 1;
                
                Log::write("统一重试引擎 - 准备重试 (延迟: {$delay}秒) 错误类型: {$errorType}", 'info');
                
                if ($delay > 0) {
                    sleep($delay);
                }
            }
        }

        // 所有重试都失败了
        $totalDuration = round((microtime(true) - $startTime) * 1000, 2);
        self::recordFailure($context, $totalAttempts, $lastError, $totalDuration);
        
        Log::write("统一重试引擎 - 发送最终失败 (总尝试: {$totalAttempts}, 总耗时: {$totalDuration}ms) ChatID: {$chatId}", 'error');

        // 返回兼容格式
        return [
            'ok' => false, 
            'error' => $lastError ? $lastError->getMessage() : 'Unknown error',
            'retry_attempts' => $totalAttempts
        ];
    }

    /**
     * 执行实际的消息发送
     * @param string $message 消息内容
     * @param string $chatId 群组ID  
     * @param array $options 发送选项
     * @param int $attempt 当前尝试次数
     * @return array 发送结果
     */
    private static function doActualSend($message, $chatId, $options, $attempt)
    {
        // 检查是否使用Mock服务
        if (\app\service\MockTelegramService::shouldUseMock()) {
            return \app\service\MockTelegramService::sendMessage(
                $chatId, 
                $message, 
                $options['reply_markup'] ?? null
            );
        }

        // 构建请求URL
        $baseUrl = self::getBaseUrl($options['type'] ?? null);
        $url = $baseUrl . '/sendMessage';
        
        // 构建请求数据
        $data = [
            'chat_id' => $chatId,
            'text' => $message,
        ];
        
        if (!empty($options['reply_to_message_id'])) {
            $data['reply_to_message_id'] = $options['reply_to_message_id'];
        }
        
        if (!empty($options['reply_markup'])) {
            $data['reply_markup'] = $options['reply_markup'];
        }

        // 动态超时设置
        $errorType = $options['error_type'] ?? 'unknown';
        $config = self::$retryConfig[$errorType];
        $timeout = $config['timeouts'][$attempt - 1] ?? 15;

        // 执行HTTP请求
        $client = new Client();
        $response = $client->request('POST', $url, [
            'form_params' => $data,
            'headers' => [
                'content-type' => 'application/x-www-form-urlencoded',
            ],
            'proxy' => getProxy(),
            'connect_timeout' => min($timeout - 2, 8),  // 连接超时略小于总超时
            'timeout' => $timeout
        ]);

        $responseBody = $response->getBody()->getContents();
        $result = json_decode($responseBody, true);

        // 检查TG API响应
        if (!$result || !isset($result['ok'])) {
            throw new Exception("Invalid Telegram API response: " . $responseBody);
        }

        if (!$result['ok']) {
            throw new Exception("Telegram API error: " . ($result['description'] ?? 'Unknown error'));
        }

        return $result;
    }

    /**
     * 智能错误分类
     * @param Exception $exception 异常对象
     * @param array|null $response API响应
     * @return string 错误类型
     */
    private static function classifyError($exception, $response = null)
    {
        $message = $exception->getMessage();

        // 网络相关错误
        if (strpos($message, 'Connection timed out') !== false ||
            strpos($message, 'cURL error 28') !== false ||
            strpos($message, 'Connection refused') !== false ||
            strpos($message, 'Could not resolve host') !== false ||
            strpos($message, 'Network is unreachable') !== false) {
            return self::ERROR_NETWORK;
        }

        // TG API错误码分类
        if ($response && isset($response['error_code'])) {
            switch ($response['error_code']) {
                case 429: // Too Many Requests
                    return self::ERROR_RATE_LIMIT;
                case 401: // Unauthorized
                case 403: // Forbidden  
                    return self::ERROR_AUTH;
                case 400: // Bad Request
                case 404: // Not Found
                    return self::ERROR_BUSINESS;
            }
        }

        // 从异常消息中判断
        if (strpos($message, 'Too Many Requests') !== false) {
            return self::ERROR_RATE_LIMIT;
        }
        
        if (strpos($message, 'Unauthorized') !== false || 
            strpos($message, 'Forbidden') !== false) {
            return self::ERROR_AUTH;
        }

        // 特殊处理 "chat not found" 错误 - 这可能是临时问题
        if (strpos($message, 'chat not found') !== false ||
            strpos($message, 'Chat not found') !== false) {
            return self::ERROR_NETWORK; // 按网络错误处理，增加重试次数
        }

        if (strpos($message, 'Bad Request') !== false ||
            strpos($message, 'Invalid') !== false) {
            return self::ERROR_BUSINESS;
        }

        // 默认按网络错误处理
        return self::ERROR_NETWORK;
    }

    /**
     * 获取Bot API基础URL
     * @param string|null $type 机器人类型
     * @return string 基础URL
     */
    private static function getBaseUrl($type = null)
    {
        $tgbotTokenList = \app\constant\AdminConfig::getBotTokenList();
        
        if ($type === \app\constant\AdminConfig::TYPE_CODER_TIP) {
            return "https://api.telegram.org/bot" . $tgbotTokenList[\app\constant\AdminConfig::TYPE_CODER_TIP];
        }
        if ($type === \app\tgbot\logic\Action::ERROR_TIP) {
            return "https://api.telegram.org/bot" . $tgbotTokenList[\app\constant\AdminConfig::TYPE_ERROR];
        }
        if ($type === \app\tgbot\logic\Action::APPRUN_AD_TG) {
            return "https://api.telegram.org/bot" . $tgbotTokenList[\app\constant\AdminConfig::TYPE_AD_TIP];
        }
        
        return "https://api.telegram.org/bot" . $tgbotTokenList[\app\constant\AdminConfig::TYPE_RUN_TIP];
    }

    /**
     * 记录发送成功统计
     * @param array $context 上下文信息
     * @param int $attempts 尝试次数
     * @param float $duration 耗时（毫秒）
     */
    private static function recordSuccess($context, $attempts, $duration)
    {
        $logData = [
            'engine' => 'unified_retry',
            'result' => 'success',
            'type' => $context['type'],
            'priority' => $context['priority'],
            'attempts' => $attempts,
            'duration_ms' => $duration,
            'chat_id' => $context['chat_id'],
            'message_length' => $context['message_length'],
            'has_buttons' => $context['has_buttons'],
            'timestamp' => date('Y-m-d H:i:s')
        ];

        Log::write("统一重试引擎统计 - " . json_encode($logData, JSON_UNESCAPED_UNICODE), 'info');
    }

    /**
     * 记录发送失败统计
     * @param array $context 上下文信息
     * @param int $attempts 尝试次数
     * @param Exception $error 最后的错误
     * @param float $totalDuration 总耗时（毫秒）
     */
    private static function recordFailure($context, $attempts, $error, $totalDuration)
    {
        $errorType = self::classifyError($error);
        
        $logData = [
            'engine' => 'unified_retry',
            'result' => 'failure',
            'type' => $context['type'],
            'priority' => $context['priority'],
            'attempts' => $attempts,
            'total_duration_ms' => $totalDuration,
            'error_type' => $errorType,
            'error_message' => $error->getMessage(),
            'chat_id' => $context['chat_id'],
            'message_length' => $context['message_length'],
            'has_buttons' => $context['has_buttons'],
            'timestamp' => date('Y-m-d H:i:s')
        ];

        Log::write("统一重试引擎统计 - " . json_encode($logData, JSON_UNESCAPED_UNICODE), 'error');
    }
}
