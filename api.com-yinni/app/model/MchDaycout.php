<?php

namespace app\model;

use think\Model;

class MchDaycout extends Model
{

    const TYPE_DAISHOU = 'daishou';
    const TYPE_DAIFU   = 'daifu';

    public static function addLog($data, $mchId, string $type)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['mch_id'] = $mchId;
        $data['type'] = $type;
        self::insertGetId($data);
    }

    public static function delOldData()
    {
        return self::where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * 2))->delete();
    }
}
