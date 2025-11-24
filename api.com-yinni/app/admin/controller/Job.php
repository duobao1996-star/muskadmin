<?php

namespace app\admin\controller;

use Predis\Client;

class Job extends AdminBase
{
    public function index()
    {

//        $orderList = [];
//
//        $items = [
//            Jobs::QUEUE_TGMESSAGE,
//            Jobs::QUEUE_ORDERUPDATE,
//            Jobs::QUEUE_SUPBLANCE,
//            Jobs::QUEUE_ORDERNOTICE,
//            Jobs::QUEUE_PAYNOTICE,
//        ];
//        foreach ($items as $item) {
//            $temp = [];
//            $temp['key'] = $item;
//            $temp['name'] = Jobs::getQueueName($item);
//            $temp['number'] = Jobs::where('queue', $item)->count();
//            $orderList[] = $temp;
//        }
//        $resData = [];
//        $resData['data'] = $orderList;
//        return json(makeSuccessData($resData));
//


        $predis = new Client(
            [
                'host'     => env('redis.hostname', '127.0.0.1'),
                'port'     => env('redis.hostport', 6379),
                'password' => env('redis.password', ''),
            ]
        );

        $list = $predis->keys("{queues:*}:*");
        $orderList = [];
        foreach ($list as $item) {
            $temp = [];
            $temp['key'] = $item;
            $temp['name'] = $item;
            $temp['number'] = $predis->zcard($item);
            $orderList[] = $temp;
//            dump($item);
//            $num = $predis->zcard($item);
//            dump($num);
//            $temp = $predis->zrange($item, 0, 10);
//            foreach ($temp as $itemv) {
//                $string = json_decode($itemv, 1);
//                dump($string);
//            }
        }
        $resData = [];
        $resData['data'] = $orderList;
        return json(makeSuccessData($resData));


    }

}
