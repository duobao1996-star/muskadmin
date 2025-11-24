<?php

namespace app\model;

use think\facade\Cache;
use think\facade\Log;
use think\Model;

class PassagewayDev extends Model
{


    const CONTROLLER_WINPAY = 'winpay';

    public static function getPassagewayBackIp(string $controller, bool $clearCache = false): array
    {
        $res = [];
        $info = self::getPassagewayDevInfoByController($controller, $clearCache);
        if (!empty($info['backip'])) {
            $res = explode('|', $info['backip']);
            $res = array_map('trim', $res);
        }
        return $res;
    }

    /**
     * 获取通道信息
     * @param string $controller
     * @param bool $clearCache
     * @return array
     */
    public static function getPassagewayDevInfoByController(string $controller, bool $clearCache = false): array
    {
        $mchCacheKey = 'PassagewayDevController:' . $controller;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = self::where('controller', $controller)->findOrEmpty();
            if ($mchRes->isEmpty()) {
                $mchRes = [];
            } else {
                $mchRes = $mchRes->toArray();
            }
            Cache::set($mchCacheKey, $mchRes, 300); // 恢复5分钟缓存，回调IP很少改动
        }
        return $mchRes;
    }

    /**
     * 获取通道信息
     * @param int $passagewayDevId
     * @param bool $clearCache
     * @return array
     */
    public static function getPassagewayDevInfoById(int $passagewayDevId, bool $clearCache = false): array
    {
        $mchCacheKey = 'PassagewayDevId:' . $passagewayDevId;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = self::findOrEmpty($passagewayDevId);
            if ($mchRes->isEmpty()) {
                $mchRes = [];
            } else {
                $mchRes = $mchRes->toArray();
                self::getPassagewayDevInfoByController($mchRes['controller'], $clearCache);
            }
            Cache::set($mchCacheKey, $mchRes, 300);
        }
        return $mchRes;
    }

    /**
     * 清除指定控制器的缓存
     * @param string $controller
     */
    public static function clearControllerCache(string $controller)
    {
        $mchCacheKey = 'PassagewayDevController:' . $controller;
        Cache::delete($mchCacheKey);
        Log::info('已清除控制器缓存: ' . $controller);
    }

    /**
     * 清除Owen通道IP白名单缓存
     */
    public static function clearOwenIpWhitelistCache()
    {
        self::clearControllerCache('owenpay');
        Log::info('已清除Owen通道IP白名单缓存');
    }
}
