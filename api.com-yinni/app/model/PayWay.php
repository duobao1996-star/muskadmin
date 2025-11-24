<?php

namespace app\model;

use think\facade\Cache;
use think\Model;

/**
 * 代付通道
 */
class PayWay extends Model
{
    const STATUS_1 = 1;
    protected $schemaCache = false;
    
    // 明确指定可批量赋值的字段
    protected $fillable = [
        'name', 'cost_rate', 'extend_cost', 'supplier_id', 'controller', 
        'show', 'weight', 'pay_way_type_id', 'income_type', 'income_value',
        'status', 'cost_type', 'cost_money'
    ];
    public static function getPayWayInfoById($id, $clearCache = false)
    {
        $mchCacheKey = 'PayWay:' . $id;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = self::findOrEmpty($id);
            Cache::set($mchCacheKey, $mchRes, 60);
        }
        return $mchRes;
    }

    public static function getInfoById($payway_id, $clearCache = false)
    {
        $mchCacheKey = 'payway:' . $payway_id;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = self::findOrEmpty($payway_id);
            Cache::set($mchCacheKey, $mchRes, 300);
        }
        return $mchRes;
    }


    public function supplier()
    {
        return $this->hasOne(Supplier::class, 'id', 'supplier_id');
    }

    public function waytype()
    {
        return $this->hasOne(PayWayType::class, 'id', 'pay_way_type_id');
    }

}
