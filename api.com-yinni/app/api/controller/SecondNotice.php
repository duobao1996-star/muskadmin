<?php

namespace app\api\controller;

use app\model\Noticeerror;
use GuzzleHttp\Client;

class SecondNotice
{


    public function adminNotice()
    {
        $out_trade_no = input('out_trade_no');

        if (str_starts_with($out_trade_no, "1000")) {
            $orderInfo = \app\model\Order::where('out_trade_no', $out_trade_no)->find();
        } else {
            $orderInfo = \app\model\PayOrder::where('out_trade_no', $out_trade_no)->find();
        }
        $resMessage = $this->doDaifuNotice($orderInfo);
        return json(makeSuccessData([], $resMessage));
    }


    private static function doDaifuNotice($orderInfo)
    {

        $supplierNoticeModel = new \app\model\SupplierNotice();
//            已经通知过了10秒了  没有成功的再处理
        $noticeInfo = $supplierNoticeModel->order('id asc')
            ->where('out_trade_no', '=', $orderInfo->out_trade_no)
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - 5))
            ->findOrEmpty();

        // dd($noticeInfo);
        if (!$noticeInfo->isEmpty()) {
            $postDataTemp = $noticeInfo->toArray();

            $baseUrl = "https://backapi.musk.org";
            $parUrl = parse_url($postDataTemp['url']);
            $url = $baseUrl . $parUrl['path'];

            // dd($postDataTemp['resq']);
            //  return $postDataTemp['resq'];
            $postData = json_decode($postDataTemp['resq'], true);
            $headerData = json_decode($postDataTemp['res_header'], true);
            $newArray = [];

            $headerKey = [
                'x-signature',
                'Signature',
                'signature',
                'access_key',
                'timestamp',
                'nonce',
                'sign'
            ];
            foreach ($headerKey as $key) {
                if (array_key_exists($key, $headerData)) {
                    $newArray[$key] = $headerData[$key];
                }
            }


            if (
                strpos($parUrl['path'], "Toppay") !== false ||
                strpos($parUrl['path'], "Sulcredi") !== false ||
                strpos($parUrl['path'], "Voluti") !== false
            ) {
                $option = [
                    'headers' => $newArray,
                    'json' => ['data' => $postData],
                ];
            } else {
                $option = [
                    'headers' => $newArray,
                    'json' => $postData,
                ];
            }
            $client = new Client();
            $res = $client->request('POST', $url, $option);

            $resString = $res->getBody()->getContents();
            return $resString;

        }

    }


    public function v2Daishou()
    {
        $noticeList = Noticeerror::where('type', Noticeerror::TYPE_DAISHOU)
            ->limit(10)
            ->select()
            ->toArray();
        $resList = [];
        if (!$noticeList) {
            foreach ($noticeList as $k => $v) {
                $order = \app\model\Order::where('status', 1)
                    ->where('out_trade_no', '=', $v['out_trade_no'])
                    ->field('id,out_trade_no')
                    ->find();
                if ($order) {
                    $supplierNoticeModel = new \app\model\SupplierNotice();
                    $noticeInfo = $supplierNoticeModel->where('out_trade_no', $v['out_trade_no'])->find();
                    $resList[$v['out_trade_no']] = $this->doDaifuNotice($noticeInfo);
                } else {
                    Noticeerror::where('id', $v['id'])->delete();
                }
            }
        }
        return json(makeSuccessData($noticeList));
    }


    public function v2Daifu()
    {
        $noticeList = Noticeerror::where('type', Noticeerror::TYPE_DAIFU)
            ->limit(10)
            ->select()
            ->toArray();
        $resList = [];
        if ($noticeList) {
            foreach ($noticeList as $k => $v) {
                $order = \app\model\PayOrder::where('status', 1)
                    ->where('out_trade_no', '=', $v['out_trade_no'])
                    ->field('id,out_trade_no')
                    ->find();
                if ($order) {
                    $supplierNoticeModel = new \app\model\SupplierNotice();
                    $noticeInfo = $supplierNoticeModel->where('out_trade_no', $v['out_trade_no'])->find();
                    $resList[$v['out_trade_no']] = $this->doDaifuNotice($noticeInfo);
                } else {
                    Noticeerror::where('id', $v['id'])->delete();
                }
            }
        }
        return json(makeSuccessData($noticeList));
    }

    /**
     *  代收的二次通知
     */
    public function daishou()
    {
//        获取未执行通知的订单
        $resList = [];
        $orderList = \app\model\Order::where('status', 1)
            ->where("created_at", "<", date('Y-m-d H:i:s', time() - 30))
            ->where("created_at", ">", date('Y-m-d H:i:s', time() - 7200))
            // ->where("id",72565825)
            ->order("id", "desc")
            ->limit(1000)
            ->field('id,out_trade_no')
            ->select();
        foreach ($orderList as $order) {
            $resList[$order['out_trade_no']] = self::doDaifuNotice($order);
        }
        return json(makeSuccessData($resList));
    }

    /**
     *  代付的二次通知
     */
    public function daifu()
    {
//        获取未执行通知的订单
        $resList = [];
        $orderList = \app\model\PayOrder::where('status', 1)
            ->where("created_at", "<", date('Y-m-d H:i:s', time() - 60))
            ->where("created_at", ">", date('Y-m-d H:i:s', time() - 7200))
//            ->where('id',19257654)
            ->limit(100)
            ->field('id,out_trade_no')
            ->order("id", "desc")
            ->select();
        foreach ($orderList as $order) {
            $resList[$order['out_trade_no']] = self::doDaifuNotice($order);
        }
        return json(makeSuccessData($resList));
    }
}