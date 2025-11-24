<?php

namespace app\model;

use think\Model;

class Jobs extends Model
{

    const QUEUE_TGMESSAGE   = 'TgMessage';
    const QUEUE_ORDERUPDATE = 'OrderUpDate';
    const QUEUE_SUPBLANCE   = 'SupBlance';
    const QUEUE_ORDERNOTICE = 'OrderNotice';
    const QUEUE_PAYNOTICE   = 'PayNotice';

    public static function getQueueName(string $key)
    {
        switch ($key) {
            case self::QUEUE_TGMESSAGE:
                $name = "tg消息";
                break;
            case self::QUEUE_ORDERUPDATE:
                $name = "数据更新";
                break;
            case self::QUEUE_SUPBLANCE:
                $name = "余额查询";
                break;
            case self::QUEUE_ORDERNOTICE:
                $name = "代收通知";
                break;
            case self::QUEUE_PAYNOTICE:
                $name = "代付通知";
                break;
            default:
                $name = "其他";
                break;
        }
        return $name;
    }

}
