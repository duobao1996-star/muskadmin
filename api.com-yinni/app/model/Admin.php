<?php

namespace app\model;

use think\facade\Db;
use think\Model;

class Admin extends Model
{

    public static function checkPassword($admin_id, $password)
    {
        $dbPassword =self::where('id', $admin_id)->value('password');
        if (password_verify($password, $dbPassword)) {
            return true;
        } else {
            return false;
        }

    }

    /**
     * 获取管理员的真实role（从数据库读取）
     */
    public static function getRoleById($admin_id)
    {
        $role = self::where('id', $admin_id)->value('role');
        return $role ?: 'admin'; // 默认返回admin
    }
}
