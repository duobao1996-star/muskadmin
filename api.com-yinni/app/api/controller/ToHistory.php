<?php

namespace app\api\controller;

use app\factory\RedisFactory;
use app\model\MoneyLog;
use app\model\MoneyLogHistory;
use app\model\MoneyLogHistoryGuidang;
use app\model\OrderHistory;
use app\model\PayOrder;
use app\model\PayOrderHistory;
use app\model\OrderHistoryGuidan;
use think\facade\Db;

class ToHistory
{

    public function delHistory()
    {
//        $key = "delHistory:order" . date("YmdH");
//        $res = RedisFactory::getLockKey($key);
//        if (empty($res)) {
//            return "正在执行请稍后";
//        }

//        $this->toGuidan();
        $date = date("Y-m-d H:i:s", time() - 86400 *30 );

        $sql3='DELETE FROM order_history 
WHERE  `created_at` < "'.$date.'" and id IN (
        SELECT id FROM (
        SELECT id 
        FROM order_history 
        ORDER BY id ASC 
        LIMIT 5000
    ) AS temp
    WHERE EXISTS (
        SELECT 1 
        FROM order_history_guidan g 
        WHERE g.id = temp.id
    )
);';

        $res = Db::execute($sql3);
        dump($sql3,$res);

        $sql4='DELETE FROM money_log_history 
WHERE  `created_at` < "'.$date.'" and id IN (
        SELECT id FROM (
        SELECT id 
        FROM money_log_history 
        ORDER BY id ASC 
        LIMIT 1000
    ) AS temp
    WHERE EXISTS (
        SELECT 1 
        FROM money_log_history_guidang g 
        WHERE g.id = temp.id
    )
);';

        $res = Db::execute($sql4);
        var_dump($sql4,$res);
//        RedisFactory::delLock($key);
    }

    public function toGuidan()
    {

        $sql1 = "INSERT INTO order_history_guidan ( SELECT * FROM order_history WHERE id > (SELECT MAX(id) AS max_id FROM order_history_guidan) LIMIT 10000 );";
        $res = Db::execute($sql1);
        var_dump($res);
        $sql2 = "INSERT INTO 	money_log_history_guidang ( SELECT * FROM 	money_log_history WHERE id > (SELECT MAX(id) AS max_id FROM 	money_log_history_guidang) LIMIT 10000 );";
        $res = Db::execute($sql2);

        $sql3 = 'INSERT INTO order_history_guidan SELECT * FROM ( SELECT * FROM order_history ORDER BY id ASC LIMIT 1000 ) AS h WHERE NOT EXISTS ( SELECT 1 FROM order_history_guidan g WHERE g.id = h.id );';
        $res = Db::execute($sql3);
        var_dump($res);

    }


    public function order3(){

        // 昨天成功的单子也转转移
        $ids = \app\model\Order::where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * 1))
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400 * 2))
            ->where('status',3)
            ->limit(100)
            // ->order('id desc')
            ->column('id');

        $ids = OrderHistory::where('id', 'in', $ids)
            ->where('status',3)
            ->limit(1000)
            // ->order('id desc')
            ->column('id');
        // dd($ids);
        $num = \app\model\Order::where('id', 'in', $ids)
            // ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * 1))
            ->limit(1000)
            ->delete();
        var_dump("删除条数");
        var_dump($num);

    }

    public function order()
    {
        $key = "ToHistory:order" . date("YmdH");
        $res = RedisFactory::getLockKey($key);
        if (empty($res)) {
            return "正在执行请稍后";
        }

        $yuliutian = 2;
        Db::transaction(function () use ($yuliutian) {
            $id = \app\model\Order::min('id');
            $temp = OrderHistory::where('id', '=', $id)->find();
            if (empty($temp)) {
                $list = \app\model\Order::where('id', '=', $id)->select()->toArray();
                OrderHistory::insertAll($list);
            }


            var_dump($id);
            $ids = OrderHistory::where('id', '>=', $id)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
                ->limit(1000)->order('id asc')->column('id');
//            dump($ids);
            $num = \app\model\Order::where('id', 'in', $ids)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
                ->limit(1000)->delete();
            var_dump("删除条数");
            var_dump($num);

            // $this->order3();

//             var_dump($id);
//             // 昨天成功的单子也转转移
//             $ids = OrderHistory::where('id', '>=', $id)
//                 ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * 1))
//                 ->where('status',3)
//                 ->limit(1000)
//                 ->order('id asc')
//                 ->column('id');
// //            dump($ids);
//             $num = \app\model\Order::where('id', 'in', $ids)
//                 ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * 1))
//                 ->limit(1000)->delete();
//             var_dump("删除条数");
//             var_dump($num);


        });


        Db::transaction(function () use ($yuliutian) {

            // $id = PayOrder::min('id');
            // $temp = PayOrderHistory::where('id', '=', $id)->find();
            // if (empty($temp)) {
            //     $list = PayOrder::where('id', '=', $id)->select()->toArray();
            //     PayOrderHistory::insertAll($list);
            // }


            // var_dump($id);
            // $ids = PayOrderHistory::where('id', '>=', $id)
            //     ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
            //     ->limit(1000)->order('id asc')->column('id');
            // // dump($ids);
            // $num = PayOrder::where('id', 'in', $ids)
            //     ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
            //     ->limit(1000)->delete();
            // var_dump($num);
        });

        Db::transaction(function () use ($yuliutian) {
            $id = MoneyLog::min('id');
            var_dump($id);

            $temp = MoneyLogHistory::where('id', '=', $id)->find();
            var_dump(empty($temp));
            if (empty($temp)) {
                $list = MoneyLog::where('id', '=', $id)->select()->toArray();
                MoneyLogHistory::insertAll($list);
            }

            $ids = MoneyLogHistory::where('id', '>=', $id)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
                ->limit(1000)->
                order('id asc')->column('id');
            // dd($ids);
            $num = MoneyLog::where('id', 'in', $ids)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
                ->limit(1000)->delete();
            var_dump($num);
        });

        $this->toGuidan();

        $this->delHistory();


        RedisFactory::delLock($key);
    }


    public function copy()
    {

        $key = "ToHistory:copy" . date("YmdH");
        $res = RedisFactory::getLockKey($key);
        if (empty($res)) {
            return "正在执行请稍后";
        }
        // $id = OrderHistory::max('id');
        // $list = \app\model\Order::where('id', '>', $id)
        //     ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * 3))
        //     ->limit(500)->select()->toArray();
        // $res = OrderHistory::insertAll($list);
        // var_dump($res);


        $sql ='INSERT INTO order_history SELECT * FROM `order` WHERE id > (SELECT MAX(id) FROM order_history) AND created_at < NOW() - INTERVAL 1 DAY LIMIT 500;';

        $res = Db::execute($sql);
        var_dump($res);
        $yuliutian = 2;
        $id = PayOrderHistory::max('id');
        $list = PayOrder::where('id', '>', $id)
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 86400 * $yuliutian))
            ->limit(500)
            ->select()->toArray();
        $res = PayOrderHistory::insertAll($list);
        var_dump($res);

        $id = MoneyLogHistory::max('id');
        $list = MoneyLog::where('id', '>', $id)
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 3600))
            ->limit(5000)
            ->select()->toArray();
        $res = MoneyLogHistory::insertAll($list);
        var_dump($res);
        RedisFactory::delLock($key);
    }


}
