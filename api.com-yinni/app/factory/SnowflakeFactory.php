<?php

namespace app\factory;

use Godruoyi\Snowflake\Snowflake;

class SnowflakeFactory
{

    const TYPE_DAIFU      = 'daifu';
    const TYPE_DAISHOU    = 'daishou';
    const TYPE_TRANSFER   = 'transfer';
    const TYPE_TG_MESSAGE = 'tg_message';

    public static function getId(string $type, $preString = '')
    {
        $snowFlake = self::getInitObj();
        $id = $snowFlake->id();
        if ($type === self::TYPE_DAISHOU) {
            return '1000' . '_' . $preString . '_' . $id;
        }
        if ($type === self::TYPE_DAIFU) {
            return '2000' . '_' . $preString . '_' . $id;
        }
        if ($type === self::TYPE_TRANSFER) {
            return '3000' . '_' . $preString . '_' . $id;
        }
        if ($type === self::TYPE_TG_MESSAGE) {
            return $id;
        }
        return $id;
    }

    public static function getInitObj()
    {
        $datacenter = function_exists('env') ? env('snow.DATACENTER', null) : null;
        $workerid = function_exists('env') ? env('snow.WORKERID', null) : null;
        $snowFlake = new Snowflake($datacenter, $workerid);
        return $snowFlake;
    }


}
