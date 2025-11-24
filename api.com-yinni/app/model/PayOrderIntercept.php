<?php

namespace app\model;

use think\Model;

class PayOrderIntercept extends Model
{

    const TYPE_AGREE  = 'agree';
    const TYPE_REJECT = 'reject';

    public static function addLog($orderData)
    {
        $pay_intercept_amount = Config::getValueByKey('pay_intercept_amount');
        $data = [];
        $data['pay_order_id'] = $orderData['id'];
        $data['order_num'] = $orderData['order_num'];
        $data['out_trade_no'] = $orderData['out_trade_no'];
        $data['created_at'] = date('Y-m-d H:i:');
        $data['total_fee'] = $orderData['total_fee'];
        $data['pay_intercept_amount'] = $pay_intercept_amount;
        $data['order_fee'] = $orderData['order_fee'];
        $data['token'] = uniqid();
        $data['mch_id'] = $orderData['mch_id'];
        return self::insertGetId($data);


    }
}