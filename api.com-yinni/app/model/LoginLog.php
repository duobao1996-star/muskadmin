<?php

namespace app\model;

use think\Model;

class LoginLog extends Model
{

    public static function addLog($id, $res)
    {
        $data = [];
        $data['mch_id'] = $id;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['ip'] = getRealIp();
        $data['address'] = '';
        $data['res'] = $res;
        self::insert($data);
    }

    public static function getErrorTimesToday($id)
    {
        return self::whereDay('created_at')->where('mch_id', $id)->where('res', 'error')->count();
    }
}
