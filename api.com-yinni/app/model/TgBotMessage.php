<?php

namespace app\model;

use think\Model;

/**
 * 代付通道
 */
class TgBotMessage extends Model
{
    const STATUS_1 = 1;

    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }
}
