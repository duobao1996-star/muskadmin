<?php

namespace app\api\controller;

use app\BaseController;

class Paypage extends BaseController
{


    //http://3w.pay.com/api/paypage?sid=1666762979732644&amount=10&qrcode=00020126850014br.gov.bcb.pix2563pix.pagweb.com.br/qr/v3/at/47b74bfb-44a1-4d75-88b7-bac74e1bc1145204000053039865802BR5924STA7_PAY_TECNOLOGIA_LTDA6009SAO_PAULO62070503***63043358


    public function index()
    {
        $number = request()->param('number');
        $info = \app\model\Order::where('out_trade_no', $number)
            ->field('id,out_trade_no,total_fee,pay_params')
            ->findOrEmpty();


        if ($info->isEmpty()) {
            return view('error');
        } else {
            if (empty($info['pay_params'])) {
                $redisOrderData = \app\model\Order::getDataFromRedis($info['id']);
                if (!empty($info['pay_params'])) {
                    $info['pay_params'] = $redisOrderData['pay_params'];
                }

            }
            if (empty($info['pay_params'])) {
                return view('error');
            }
            $res = json_decode($info['pay_params'], true);
            $resData = [];
            $resData['out_trade_no'] = $info['out_trade_no'];
            $resData['total_fee'] = $info['total_fee'];
            $resData['qrcode'] = $res['qrcode'];
            if (!empty($res)) {
                return view('index', $resData);
            } else {
                return view('error');
            }
        }

    }

}
