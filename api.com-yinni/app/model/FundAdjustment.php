<?php

namespace app\model;

use think\Model;

class FundAdjustment extends Model
{


    const STATUS_FAIL = -1;
//    审核中
    const STATUS_DEFAULT = 1;
//    通过
    const STATUS_SUCCESS = 2;

    public static function addLog(array $actionData)
    {

        $actionData['created_at'] = date('Y-m-d H:i:s');
        return self::insertGetId($actionData);
    }


    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }
}
