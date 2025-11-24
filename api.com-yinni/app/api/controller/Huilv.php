<?php

namespace app\api\controller;

use app\model\Config;
use app\supplier\factory\SupplierFactory;

class Huilv
{

    public function index()
    {

//        $this->jiaoyidui();
        $key = input('key', null);
        if ($key == 'huilvupdate') {
            $requestPath = '/api/v5/market/ticker';
            $client = SupplierFactory::getGuzzleClient();
            $timestamp = gmdate('Y-m-d\TH:i:s\Z'); // UTC 时间戳
            $method = 'GET';
            $postData = ['instId' => 'USDT-BRL'];
//        $body = json_encode($postData);
            $secretKey = '6AC5543912EE71C415C05829B9FE3FCB';
            $password = 'Qwer1234.';

            $url = 'https://www.okx.com' . $requestPath;
//        dump($timestamp);

            $signature = generate_signature($timestamp, $method, $requestPath, '', $secretKey);


            $header = [
                'OK-ACCESS-KEY: ' . 'fba091d6-4964-40cf-b4ea-67f1a2e228b4',
                'OK-ACCESS-SIGN: ' . $signature,
                'OK-ACCESS-TIMESTAMP: ' . $timestamp,
                'OK-ACCESS-PASSPHRASE: ' . $password,
            ];
            $res = $client->request($method, $url, [
                'query'           => $postData,
                'headers'         => $header,
                'proxy'           => getProxy(),
                'connect_timeout' => 5,
                'timeout'         => 15

            ]);
            $resString = $res->getBody()->getContents();
            $array = json_decode($resString, 1);
            if (!empty($array['data'][0])) {
                Config::setValueByKey('api_huilv', $array['data'][0]['last']);
            }
//        dd($array['data']);
//
//{
//   "disclaimer": "Usage subject to terms: https://openexchangerates.org/terms",
//  "license": "https://openexchangerates.org/license",
//  "timestamp": 1736485192,
//  "base": "USD",
//  "rates": {
//      "BRL": 6.0367
//  }
//}
//
//            $oxr_url = "https://openexchangerates.org/api/latest.json?symbols=BRL&app_id=0d5a19702b3142a6bfab841e349bc394";
//            $ch = curl_init($oxr_url);
//            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
//            $json = curl_exec($ch);
//            curl_close($ch);
//            $data = json_decode($json, true);
//
//            Config::setValueByKey('api_huilv', $data['rates']['BRL']);

            return json($array);
        } else {
            return "key 错误";
        }

    }

//    跟新汇率接口

    public function jiaoyidui()
    {


        $requestPath = '/api/v5/public/instruments';
        $client = SupplierFactory::getGuzzleClient();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z'); // UTC 时间戳
        $method = 'GET';
        $postData = ['instType' => 'SPOT'];
//        $body = json_encode($postData);
        $secretKey = '6AC5543912EE71C415C05829B9FE3FCB';
        $password = 'Qwer1234.';

        $url = 'https://www.okx.com' . $requestPath;

        $signature = generate_signature($timestamp, $method, $requestPath, '', $secretKey);


        $header = [
            'OK-ACCESS-KEY: ' . 'fba091d6-4964-40cf-b4ea-67f1a2e228b4',
            'OK-ACCESS-SIGN: ' . $signature,
            'OK-ACCESS-TIMESTAMP: ' . $timestamp,
            'OK-ACCESS-PASSPHRASE: ' . $password,
        ];
        $res = $client->request($method, $url, [
            'query'           => $postData,
            'headers'         => $header,
            'proxy'           => getProxy(),
            'connect_timeout' => 5,
            'timeout'         => 15

        ]);
        $resString = $res->getBody()->getContents();
        $array = json_decode($resString, 1);
        dd($array, $resString);

    }

}


function generate_signature($timestamp, $method, $requestPath, $body, $secretKey)
{
    $message = $timestamp . $method . $requestPath . $body;
    return base64_encode(hash_hmac('sha256', $message, $secretKey, true));
}
