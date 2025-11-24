<?php

namespace app\model;

use think\Model;

class MchActionLog extends Model
{

//    生产操作记录
    public static function addLog($mchId, string $actionName, $dataString = '')
    {
        $data = [];
        $data['name'] = $actionName;
        $data['mch_id'] = $mchId;
        $data['created_at'] = date('Y-m-d H:i:s');
        if ($data) {

            $data['data'] = $dataString;
        }

        self::create($data);
    }
}
