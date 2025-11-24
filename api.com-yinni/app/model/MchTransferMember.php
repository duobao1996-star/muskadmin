<?php

namespace app\model;

use think\Model;

class MchTransferMember extends Model
{
    const DEFAULT   = 'default';
    const CONFIRMED = 'confirmed';
    const CANCEL    = 'cancel';
    const FINISH    = 'finish';

    /**
     * @param $mchId
     * @return array
     */
    public static function getOkIds($mchId)
    {
        return self::where('from_id', $mchId)->column('to_id');
    }

    public function fromMch()
    {
        return $this->hasOne(Mch::class, 'id', 'from_id');
    }

    public function toMch()
    {
        return $this->hasOne(Mch::class, 'id', 'to_id');
    }


}
