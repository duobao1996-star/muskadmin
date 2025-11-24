<?php

namespace app\model;

use think\Model;

class AdminActionLog extends Model
{

//    生产操作记录
    public static function addLog($mchId, $adminId,string $actionName, $dataString = '')
    {
        $data = [];
        $data['name'] = $actionName;
        $data['mch_id'] = $mchId;
        $data['admin_id'] = $adminId;
        $data['created_at'] = date('Y-m-d H:i:s');
        if ($data) {

            $data['data'] = $dataString;
        }

        self::create($data);
    }
}
