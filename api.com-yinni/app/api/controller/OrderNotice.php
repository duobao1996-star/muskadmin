<?php

namespace app\api\controller;

use think\facade\Queue;

class OrderNotice
{

//https://api.musk.org/api/OrderNotice/index
    public function index()
    {
        $ids = \app\model\Order::where('status', \app\model\Order::STATUS_PAYED)
//            ->where('mch_id', 20093)
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 120))
            ->where('notice_at','<', date('Y-m-d H:i:s', time() - 60))
            ->where('notice_times','<', 100)
            ->limit(100)
            ->column('id');

        $ids2 =  \app\model\Order::where('status', \app\model\Order::STATUS_PAYED)
//            ->where('mch_id', 20093)
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 20))
            ->where('notice_times','<', 100)
            ->whereNull('notice_at')
            ->limit(100)
            ->column('id');
        array_push($ids, ...$ids2);
        array_unique($ids);
        dump($ids);
//        dd($ids);
        foreach ($ids as $id) {

            try {
                //入队通知处理
            } catch (\Exception $e) {

            }
            Queue::push(\app\job\OrderNotice::class, ['id' => $id], 'OrderNotice');
        }
        return json($ids);

    }
}
