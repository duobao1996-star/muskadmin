<?php

namespace app\model;

use think\Model;

class FreezeMoneyLog extends Model
{

    //    支付成功
//    201-300
//    冻结增加
//   301-400
//    冻结减少
//"提现审核"
    const TYPE_201 = 201;
    const TYPE_301 = 301;


    public static function getTypeName($type)
    {
        switch ($type) {
            case self::TYPE_201:
                return "提现冻结";
                break;
            case self::TYPE_301:
                return "解冻";
                break;
            default:
                return "其他";
                break;
        }
    }
}
