<?php

namespace app\model;

use think\Model;

class Mchapp extends Model
{

//    创建商户的默认应用
    public static function makeDefaultApp($mchId)
    {
        $data = [];
        $data['name'] = '默认应用';
        $data['default'] = 1;
        $data['mch_id'] = $mchId;
        $data['created_at'] = date('Y-m-d H:i:s');
        self::create($data);
    }
}
