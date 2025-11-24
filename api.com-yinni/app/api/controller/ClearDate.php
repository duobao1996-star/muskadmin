<?php

namespace app\api\controller;

use app\model\OrderpayNotice;
use app\model\PayOrder;
use app\model\SupplierNotice;
use app\model\TgBotMessage;

/**
 * 清楚数据
 */
class ClearDate
{

    public function index()
    {

        $days = 2;
        $number = SupplierNotice::where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $days))->limit(1000)->delete();
        var_dump($number);

        $number = SupplierNotice::where('created_at', '<', date('Y-m-d H:i:s', time() - 43200))->limit(1000)->where('notice_res','success')->delete();
        var_dump($number);

        $number = \app\model\OrderNotice::where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $days))->limit(1000)->delete();
        var_dump($number);

        $number = \app\model\OrderNotice::where('created_at', '<', date('Y-m-d H:i:s', time() - 43200))->where('resp','OK')->limit(1000)->delete();
        var_dump($number);


        $number = OrderpayNotice::where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $days))->limit(1000)->delete();
        var_dump($number);

        $number = OrderpayNotice::where('created_at', '<', date('Y-m-d H:i:s', time() - 43200))->where('resp','OK')->limit(1000)->delete();
        var_dump($number);


        $number = TgBotMessage::where('created_at', '<', date('Y-m-d H:i:s', time() - 7200))
            ->limit(1000)
            ->delete();
        var_dump($number);
        $number = TgBotMessage::where('status', '=',2)
            ->limit(1000)
            ->delete();
        var_dump($number);
        return time();

    }
}
