<?php

namespace app\api\controller;

use app\exception\RunErrorException;
use app\job\PayNotice;
use app\model\Mch;
use app\model\MoneyLog;
use app\model\PayOrder;
use app\supplier\payImples\AoaPayImpl;
use app\supplier\payImples\BbinPayImpl;
use app\supplier\payImples\Epay007PayImpl;
use app\supplier\payImples\HambitPayImpl;
use app\supplier\payImples\HippoPayImpl;
use app\supplier\payImples\ToppayPayImpl;
use app\supplier\payImples\WinwinpayPayImpl;
use app\supplier\payImples\WwwpagoPayImpl;
use Exception;
use think\facade\Db;
use think\facade\Queue;

/**
 * 代理上游查无订单 自定关闭进程
 */
class DaifuPr
{
    /**
     * 取消自动驳回
     */
    public function index()
    {
        return false;
        $payOrder = new PayOrder();
//         $list = $payOrder->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
//             ->where('supplier_notice_status', '=', '-1')
//             ->where('status', '=', '1')
// //            ->where('pay_way_id', '=', 24)
//             ->order('id asc')
//             // ->limit(1)
//             ->select()
//             ->toArray();
//                     dd($list);
//                     foreach ($list as $item) {
//                                      $res = $this->postToFail($item['id']);
//                 continue;
//                     }


        dump(date('Y-m-d'));


        $list = $payOrder->with(['payway'])->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))->where('status', '=', PayOrder::STATUS_PAYING)
            // ->where('supplier_resp', 'like', '%balance not enough%')
            // ->where('pay_way_id', '=', 8)
            ->orderRaw('RAND()')
            // ->limit(50)
            ->select()->toArray();

        // dd($list);


        foreach ($list as $item) {


            if (strpos($item['supplier_resp'], 'accesskey无效') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
            }
            if (strpos($item['supplier_resp'], '可用或总金额不足') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
            }
            if (strpos($item['supplier_resp'], '可代付余额不足') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
            }

            if (strpos($item['supplier_resp'], 'balance not enough') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
            }

            if (strpos($item['supplier_resp'], '支付金额不足') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
            }

            // if (strpos($item['supplier_resp'], '"該帳戶餘額不足"') !== false) {
            if (strpos($item['supplier_resp'], '"ip访问受限"') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
            }
            if (strpos($item['supplier_resp'], '"該帳戶餘額不足"') !== false) {
                $res = $this->postToFail($item['id']);
                continue;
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
