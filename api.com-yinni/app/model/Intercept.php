<?php

namespace app\model;

use think\Model;
class Intercept extends Model
{

    public static function addLog($id,$action,$actionUser)
    {

        $tempInfo = PayOrder::find($id);
        $insetData = [];
        $insetData['pay_order_id'] = $id;
        $insetData['mch_id'] = $tempInfo['mch_id'];
        $insetData['order_num'] = $tempInfo['order_num'];
        $insetData['out_trade_no'] = $tempInfo['out_trade_no'];
        $insetData['order_fee'] = $tempInfo['order_fee'];
        $insetData['pay_way_id'] = $tempInfo['pay_way_id'];
        $insetData['intercept_action_name'] =  $actionUser;
        $insetData['pay_intercept_amount'] = $tempInfo['pay_intercept_amount'];
        $insetData['intercept_action_type'] =$action;
        $insetData['created_at'] = date('Y-m-d H:i:s');
        return self::insertGetId($insetData);
    }
}
