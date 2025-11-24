<?php

namespace app\supplier\Imples;

use app\model\Order;
use app\supplier\face\OrderInterface;
use app\supplier\factory\SupplierFactory;

class EmptyImpl implements OrderInterface
{


    public function create($orderData, $passageWayDevConfig)
    {
        // 将分转换为元，保留2位小数
        $amount = number_format($orderData['total_fee'] / 100, 2, '.', '');
        
        // 生成动态的响应字符串，使用实际订单金额
        $resString = '{"result_code":"SUCCESS","result_msg":"SUCCESS","mch_id":"6645649542137","platform_trade_no":1906723316260245,"trade_type":"PIX","nonce":"484f218f29c2ef2c180821e7a467eb8d","pay_url":"https:\/\/api.winpay.site\/PayPage.html?sid=20241107103452796356uKw9t1P87&amount=' . $amount . '&qrcode=00020126870014br.gov.bcb.pix2565pix.creditag.com.br\/qr\/v3\/at\/1fd3c623-8916-4837-b142-3142397f812f5204000053039865802BR5912BHTRADE_LTDA6014BELO_HORIZONTE62070503***6304F068","qrcode":"00020126870014br.gov.bcb.pix2565pix.creditag.com.br\/qr\/v3\/at\/1fd3c623-8916-4837-b142-3142397f812f5204000053039865802BR5912BHTRADE_LTDA6014BELO_HORIZONTE62070503***6304F068","jump":1,"sign_type":"MD5","sign":"9715FCD1F1B2F509A2AC605D41377220"}';

        //        支付域名：https://pay.bgpaypro.com/api/pay/create_order
//        代付域名:
//        https://pay.bgpaypro.com/api/agentpay/apply

        $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
        $url = 'https://bra.oppay.group/pay/unifiedorder';
        $data = [

            'mch_id'           => '6645649542137',
            // 正式
            //            'mch_id' => '6563645543861',
            'trade_type'       => 'PIX',
            'currency'         => 'brl',
            'nonce'            => uniqid(),
            'timestamp'        => time(),
            'subject'          => 'all',
            'out_trade_no'     => $orderData['out_trade_no'],
            'total_fee'        => $orderData['total_fee'],
            'spbill_create_ip' => request()->ip(),
            //            跳转地址
            'return_url'       => $appApiDomain . "/supplier/Winwinpay/returnUrl",
            //            通知地址
            'notify_url'       => $appApiDomain . "/supplier/Winwinpay/notifyUrl",
            'sign_type'        => 'MD5',

        ];

        if (!empty($orderData['subject'])) {
            $data['body'] = $orderData['subject'];
        }


        Order::updateResq($orderData['id'], [
            'supplier_add_url' => $url,
            'supplier_resq'    => json_encode($data),
            'supplier_key'     => '123456'
        ]);

//        $client = \app\supplier\factory\SupplierFactory::getGuzzleClient();
//
//        $res = $client->request('POST', $url, [
//            'json'            => $data,
//            'headers'         => [
//                'content-type' => 'application/json',
//            ],
//            'proxy'           => [],
//            'connect_timeout' => \app\supplier\factory\SupplierFactory::CONNECT_TIMEOUT_SECOND,
//'timeout'=>15
//        ]);
//        $resString = $res->getBody()->getContents();

        Order::updateResp($orderData['id'], $resString);
        // TODO 待对接响应结果
        $array = json_decode($resString, true);

        if (empty($array)) {
            Order::markSupplierRespError($orderData['id'], $resString);
        } else {
//            ^ array:11 [
//                "result_code" => "SUCCESS"
//  "result_msg" => "SUCCESS"
//  "mch_id" => "6645649542137"
//  "platform_trade_no" => 546701231762503
//  "trade_type" => "PIX"
//  "nonce" => "60a4182d261142ea2133977d1be25679"
//  "pay_url" => "https://api.winpay.site/PayPage.html?sid=20241005090752182440ZtyXKwYqu&amount=100.00&qrcode=00020101021226880014br.gov.bcb.pix2566qrcode.microcashif.com.br/pix/93b0299d-7e6e-4c69-8ad3-50d310d295195204000053039865802BR5919Fastcash%20Pagamentos6009Sao%20Paulo62070503***63046929"
//  "qrcode" => "00020101021226880014br.gov.bcb.pix2566qrcode.microcashif.com.br/pix/93b0299d-7e6e-4c69-8ad3-50d310d295195204000053039865802BR5919Fastcash Pagamentos6009Sao Paulo62070503***63046929"
//  "jump" => 1
//  "sign_type" => "MD5"
//  "sign" => "7ABA245B361A8241561FE054965EEC64"
//]
            if ($array['result_code'] == 'FAIL') {
                Order::markSupplierRespError($orderData['id'], $resString);
            }
            if ($array['result_code'] == 'SUCCESS') {
                Order::saveDataToRedis($orderData['id'], ['supplier_number' => $array['platform_trade_no']]);
            }
            $resData = [];
            if (!empty($array['pay_url'])) {
                $resData['pay_url'] = $array['pay_url'];
            }
            if (!empty($array['qrcode'])) {
                $resData['qrcode'] = $array['qrcode'];
            }
            return $resData;
        }


        $array = json_decode($string, true);
//        dd($array);
        $resData = [
            "pay_method" => "formJump",
            "qrcode"     => $array['qrcode'],
            "pay_url"    => $array['pay_url'],
            "msg"        => "测试下单成功",
        ];
        return $resData;
        $resData = [
            "pay_method" => "formJump",
            "qrcode"     => 'https://www.baidu.com',
            "pay_url"    => "https://www.baidu.com",
            "msg"        => "测试下单成功",
        ];
        return $resData;
    }

    public function query($param, $passageWayDevConfig)
    {
        // TODO: Implement query() method.
    }

    public function notice($param)
    {
        // TODO: Implement notice() method.
    }
}


