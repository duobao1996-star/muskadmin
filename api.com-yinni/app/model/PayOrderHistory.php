<?php

namespace app\model;

use think\Model;

class PayOrderHistory extends Model
{
    protected $table = 'pay_order_history';
    protected $autoWriteTimestamp = true;
    protected $dateFormat = 'Y-m-d H:i:s';
    
    public static function findByOrderNo($orderNo)
    {
        return self::where('out_trade_no', $orderNo)->find();
    }

    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }

    public function payway()
    {
        return $this->hasOne(PayWay::class, 'id', 'pay_way_id');
    }

    public function mchReq()
    {
        return $this->hasOne(MchReq::class, 'order_num', 'order_num');
    }
}