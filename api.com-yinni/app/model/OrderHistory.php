<?php

namespace app\model;

use think\Model;

class OrderHistory extends Model
{
    protected $table = 'order_history';
    protected $autoWriteTimestamp = true;
    protected $dateFormat = 'Y-m-d H:i:s';
    
    public static function findByOrderNo($orderNo)
    {
        return self::where('out_trade_no', $orderNo)->find();
    }

    public function passageway()
    {
        return $this->hasOne(Passageway::class, 'id', 'passageway_id');
    }

    public function passagewayType()
    {
        return $this->hasOne(PassagewayType::class, 'id', 'passageway_type_id');
    }

    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }

    public function mchReq()
    {
        return $this->hasOne(MchReq::class, 'order_num', 'order_num');
    }
}