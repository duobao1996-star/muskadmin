<?php

namespace app\api\controller;

use app\exception\RunErrorException;
use app\job\PayNotice;
use app\model\Mch;
use app\model\MoneyLog;
use app\model\Order;
use app\model\PassagewayDev;
use app\model\PayOrder;
use app\supplier\Imples\WinwinpayImpl;
use app\supplier\payImples\AoaPayImpl;
use app\supplier\payImples\BbinPayImpl;
use app\supplier\payImples\Epay007PayImpl;
use app\supplier\payImples\HambitPayImpl;
use app\supplier\payImples\HippoPayImpl;
use app\supplier\payImples\ToppayPayImpl;
use app\supplier\payImples\WwwpagoPayImpl;
use Exception;
use think\facade\Db;
use think\facade\Queue;

/**
 * 代理上游查无订单 自定关闭进程
 */
class OrderPr
{
    /**
     *
     */
    public function index()
    {
        $order = new Order();

        $list = $order
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
            ->where('status', '=', Order::STATUS_PAYING)
            // ->where('supplier_resp', 'like', '%balance not enough%')
            ->where('passageway_id', '=', 7)
//            ->orderRaw('RAND()')
            ->orderRaw('updated_at asc, id desc')
            ->limit(10)
            ->select()
            ->toArray();
//        dd($order->getLastSql());


        foreach ($list as $item) {
            $controller = PassagewayDev::where('passageway_id', '=', $item['passageway_id'])->value('controller');
            dump($item);
            if ($controller === 'winwinpay') {
                // if (1) {
                $payController = new WinwinpayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                Order::where('id', $item['id'])->update(['updated_at' => date('Y-m-d H:i:s')]);

            }
            continue;


            if ($item['payway']['controller'] === 'aoa') {
                $payController = new AoaPayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                if ($resData['status'] === PayOrder::STATUS_FAIL) {
                    $res = $this->postToFail($item['id']);

                }
            }
            // continue;
            if ($item['payway']['controller'] === 'wwwpago') {
                $payController = new WwwpagoPayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                if ($resData['status'] === PayOrder::STATUS_FAIL) {
                    $res = $this->postToFail($item['id']);

                }
            }
            if ($item['payway']['controller'] === 'toppay') {
                // if (1) {
                $payController = new ToppayPayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                // if ($resData['status'] === PayOrder::STATUS_FAIL) {
                //     $this->postToFail($item['id']);
                // }
            }

            if ($item['payway']['controller'] === 'bbin') {
                // if (1) {
                $payController = new BbinPayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                if ($resData['status'] === PayOrder::STATUS_FAIL) {
                    $this->postToFail($item['id']);
                }
            }
            if ($item['payway']['controller'] === 'hippopayment') {
                // if (1) {
                $payController = new HippoPayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                if (!empty($resData['status']) && $resData['status'] === PayOrder::STATUS_FAIL) {
                    $this->postToFail($item['id']);
                }
            }


//            if ($item['payway']['controller'] === 'su7') {
//                // if (1) {
//                $payController = new Su7PayImpl();
//                $resData = $payController->query($item, []);
//                dump($resData);
//                // if ($resData['status'] === PayOrder::STATUS_FAIL) {
//                //     $this->postToFail($item['id']);
//                // }
//            }
//
            if ($item['payway']['controller'] === 'hambit') {
                // if (1) {
                $payController = new HambitPayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                // if ($resData['status'] === PayOrder::STATUS_FAIL) {
                //     $this->postToFail($item['id']);
                // }
            }

            if ($item['payway']['controller'] === 'epay007') {
                // if (1) {
                $payController = new Epay007PayImpl();
                $resData = $payController->query($item, []);
                dump($resData);
                if ($resData['status'] === PayOrder::STATUS_FAIL) {
                    $this->postToFail($item['id']);
                }
            }
        }
    }


    /**
     * 订单转失败  手动退回
     * @return
     */
    public function postToFail($id)
    {

        $payOrder = new PayOrder();
        $info = $payOrder->where('id', $id)->findOrEmpty();
        // dd($info->status,$info);

        if ($info->isEmpty()) {
            throw new RunErrorException('Order not found#pfq001');
        }
        if ((int)$info->status !== PayOrder::STATUS_PAYING) {
            throw new RunErrorException('Current order status cannot execute manual refund#pfq002');
        }
        // 启动事务
        Db::startTrans();
        try {
            $info->status = PayOrder::STATUS_FAIL;
            $info->supplier_notice_status = null;
            $info->updated_at = date("Y-m-d H:i:s");
            $res = $info->save();
            if (!$res) {
                throw new RunErrorException('操作失败');
            }

            $koukuanInfo = MoneyLog::where('out_trade_no', $info->out_trade_no)
                ->where('type', MoneyLog::TYPE_103)
                ->findOrEmpty();
            if (!$koukuanInfo->isEmpty()) {

                $logExtend = [];
                $logExtend['order_num'] = $info->order_num;
                $logExtend['out_trade_no'] = $info->out_trade_no;
//            给用户账户加回金额
                Mch::MoneyAction($info->mch_id, $info->total_fee, MoneyLog::TYPE_4, "代付订单退回", $info->id, $logExtend);
                if ($info->daili_id > 0 && bccomp($info->daili_income, '0', 4) > 0) {
                    //        代理入账
                    Mch::MoneyAction($info->daili_id, -$info->daili_income, MoneyLog::TYPE_105, "代付失败，代理分成退回", $info->id, $logExtend);
                }
            }
            // 提交事务
            Db::commit();
//            发通知
            Queue::push(PayNotice::class, ['id' => $info->id], 'PayNotice');
            return json(makeSuccessData([], 'Refund successful'));
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            throw new RunErrorException($e->getMessage());
        }

    }
}
