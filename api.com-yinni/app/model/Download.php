<?php

namespace app\model;

use think\Model;

class Download extends Model
{

    const TYPE_DAISHOU = 'daishou';
    const TYPE_DAIFU   = 'daifu';
    const TYPE_ZIJIN   = 'zijin';

    public static function addLog($mchId, $role, string $type, array $params, $title)
    {
        $data = [];
        $data['mch_id'] = $mchId;
        $data['role'] = $role;
        $data['type'] = $type;
        $data['param'] = json_encode($params);
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['name'] = $title;
        $data['status'] = 1; // 1=待处理
        return self::insertGetId($data);
    }
}