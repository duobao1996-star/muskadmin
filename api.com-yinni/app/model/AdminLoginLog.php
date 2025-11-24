<?php

namespace app\model;

use think\Model;

class AdminLoginLog extends Model
{

    public static function addLog(int $adminId, $res)
    {
        $data = [];
        $data['admin_id'] = $adminId;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['ip'] = getRealIp();
        $data['address'] = '';
        $data['res'] = $res;
        self::insert($data);
    }

    public static function getErrorTimesToday($adminId)
    {
        return self::whereDay('created_at')->where('admin_id', $adminId)->where('res', 'error')->count();
    }
}
