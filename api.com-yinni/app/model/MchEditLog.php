<?php

namespace app\model;

use think\Model;
class MchEditLog extends Model
{

    public static function addLog($data)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        self::create($data);
    }
    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id')->field('id,name');
    }
}