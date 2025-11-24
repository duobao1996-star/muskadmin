<?php

namespace app\api\controller;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use Yurun\Util\Swoole\Guzzle\SwooleHandler;

class Swgu
{

    public function index2()
    {
//        return time();
//        go(function () {
//        });
        $handler = new SwooleHandler();
        $stack = HandlerStack::create($handler);
        $client = new Client(['handler' => $stack]);
        $response = $client->request('GET', 'http://www.baidu.com', [
            'verify' => false,
        ]);
        return $response->getBody()->getContents();

//
//        return time();
    }

    public function index33()
    {
//        return time();
//        go(function () {
//        });
        $handler = new SwooleHandler();
        $stack = HandlerStack::create($handler);
        $client = new Client(['handler' => $stack]);
        $response = $client->request('GET', 'http://www.baidu.com', [
            'verify' => false,
        ]);
        return $response->getBody()->getContents();

//
//        return time();
    }
}
