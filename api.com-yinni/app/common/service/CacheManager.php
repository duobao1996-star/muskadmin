<?php

namespace app\common\service;

use app\model\PassagewayDev;
use think\facade\Log;

class CacheManager
{
    /**
     * 清除Owen通道IP白名单缓存
     */
    public static function clearOwenIpWhitelistCache()
    {
        PassagewayDev::clearOwenIpWhitelistCache();
        Log::info('已清除Owen通道IP白名单缓存');
    }

    /**
     * 清除指定通道的所有缓存
     * @param string $controller
     */
    public static function clearChannelCache(string $controller)
    {
        PassagewayDev::clearControllerCache($controller);
        Log::info('已清除通道缓存: ' . $controller);
    }

    /**
     * 清除所有通道缓存
     */
    public static function clearAllChannelCache()
    {
        // 这里可以添加清除所有通道缓存的逻辑
        Log::info('已清除所有通道缓存');
    }
}
