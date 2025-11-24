<?php

namespace app\model;


use app\tgbot\logic\Action;
use think\facade\Cache;
use think\Model;

class Passageway extends Model
{
//    启用
    const STATUS_1 = 1;
//    禁用
    const STATUS_2 = 2;
//    下单金额取值方式  1  固定金额
    const INCOME_TYPE_1 = 1;
    //    下单金额取值方式  2  区间范围
    const INCOME_TYPE_2 = 2;

    /**
     * 缓存获取商户信息
     * @param $mch_id
     */
    public static function getInfoById($mchId, $clearCache = false)
    {
        $mchCacheKey = 'passageway:' . $mchId;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = self::findOrEmpty($mchId);
            Cache::set($mchCacheKey, $mchRes, 300);
        }
        return $mchRes;
    }

    public static function toClose($passagewayId)
    {

        self::where('id', $passagewayId)->update(['status' => self::STATUS_2]);
        $afterInfo = self::getInfoById($passagewayId,true);

        return $afterInfo;

    }

    public function waytype()
    {
        return $this->hasOne(PassagewayType::class, 'id', 'type_id');
    }

    public function supplier()
    {
        return $this->hasOne(Supplier::class, 'id', 'supplier_id');
    }
}
