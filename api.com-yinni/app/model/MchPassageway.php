<?php

namespace app\model;

use think\facade\Cache;
use think\Model;

class MchPassageway extends Model
{
//    绑定
    const STATUS_1 = 1;
//    解除绑定
    const STATUS_2 = 2;

    public static function actionBind($mch_id, $passageway_id)
    {
        $id = self::where('mch_id', $mch_id)->where('passageway_id', $passageway_id)->value('id');
        if (empty($id)) {
            $data = [];
            $data['mch_id'] = $mch_id;
            $data['passageway_id'] = $passageway_id;
            $data['created_at'] = date('Y-m-d H:i:s');

            self::insertGetId($data);
        } else {
            $id = self::where('id', $id)->delete();
        }
    }


    public static function getInfoById($id, $clearCache = false)
    {

        $mchCacheKey = 'MchPassageway:' . $id;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchResTemp = self::findOrEmpty($id);
            if (!$mchResTemp->isEmpty()) {
                $mchRes = $mchResTemp->toArray();
                Cache::set($mchCacheKey, $mchRes, 60);
            }
        }
        return $mchRes;
    }
}
