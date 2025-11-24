<?php

namespace app\api\controller;

use app\job\PayNotice;
use app\model\PayOrder;
use think\facade\Queue;

class PayOrderNotice
{

    public function index()
    {
        $ids = PayOrder::whereIn('status', [
            \app\model\Order::STATUS_FAIL,
            \app\model\Order::STATUS_PAYED
        ])
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 20))
            ->whereNull('notice_at')
//            ->where('notice_times', '<=5')
            ->limit(100)
            ->column('id');


        $ids2 = PayOrder::whereIn('status', [
            // \app\model\Order::STATUS_FAIL,
            \app\model\Order::STATUS_PAYED
        ])
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 20))
            ->where('notice_at','<', date('Y-m-d H:i:s', time() - 60))
//            ->where('notice_times', '<=5')
            ->limit(100)
            ->column('id');
//            ->select('id');
        array_push($ids, ...$ids2);

        foreach ($ids as $id) {
            try {
                PayOrder::doNotice($id);
            } catch (\Exception $e) {

            }

            Queue::push(PayNotice::class, ['id' => $id], 'PayNotice');
        }

        $temp= PayOrder::whereIn('id', $ids)
//            ->where('notice_times', '<=5')
            ->limit(100)
            ->column('out_trade_no');
        return json([$ids,$temp]);
    }
}
