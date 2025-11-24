<?php

namespace app\model;

use think\facade\Cache;
use think\Model;

/**
 * 商家与代付通道板顶
 */
class MchPayway extends Model
{
//    绑定
    const STATUS_1 = 1;
//    解除绑定
    const STATUS_2 = 2;

    public static function getInfoById($id, $clearCache = false)
    {

        $mchCacheKey = 'MchPayway:' . $id;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = self::findOrEmpty($id);
            if (!$mchRes->isEmpty()) {
                Cache::set($mchCacheKey, $mchRes->toArray(), 60);
            }

        }
        return $mchRes;
    }
}
