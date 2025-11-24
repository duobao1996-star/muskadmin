<?php

namespace app\model;

use think\facade\Db;
use think\Model;

class Withdraw extends Model
{

//1待审核  2审核通过  -1 驳回驳回  3打款成功
//    商户启用
    //1待审核  2审核通过  -1 驳回  3打款成功
    const STATUS_1 = 1;
    const STATUS_2 = 2;
    const STATUS_FAILE = -1;
    const STATUS_3 = 3;

    public static function getStatusList()
    {
        return [
            [
                'value' => self::STATUS_1,
                'name' => '待审核',
            ],
            [
                'value' => self::STATUS_2,
                'name' => '审核通过',
            ],
            [
                'value' => self::STATUS_FAILE,
                'name' => '驳回',
            ],
            [
                'value' => self::STATUS_3,
                'name' => '打款成功',
            ],
        ];
    }

}
