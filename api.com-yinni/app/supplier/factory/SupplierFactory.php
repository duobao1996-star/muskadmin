<?php

namespace app\supplier\factory;

use app\model\Config;

use app\supplier\Imples\EmptyImpl;
use app\supplier\Imples\OwenImpl;
use app\supplier\Imples\CbpayImpl;
use app\supplier\Imples\CashyImpl;
use app\supplier\Imples\StarpagoImpl;
use app\supplier\Imples\ToppayImpl;
use app\supplier\Imples\TransafeImpl;
use app\supplier\Imples\ZeImpl;
use app\supplier\payImples\EmptyPayImpl;
use app\supplier\payImples\OwenPayImpl;
use app\supplier\payImples\CbpayPayImpl;
use app\supplier\payImples\CashyPayImpl;
use app\supplier\payImples\StarpagoPayImpl;
use app\supplier\payImples\ToppayPayImpl;
use app\supplier\payImples\TransafePayImpl;
use app\supplier\payImples\ZePayImpl;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use think\facade\Env;
use Yurun\Util\Swoole\Guzzle\SwooleHandler;

class SupplierFactory
{


    const DAISHOU = 'daishou';
    const DAIFU = 'daifu';

//    上游请求超时时间
    const TIMEOUT_SECOND = 30;  // 总超时时间30秒（根据ZEPAY文档优化）
    const CONNECT_TIMEOUT_SECOND = 30;  // 连接超时时间30秒（解决Ze连接超时问题）
    const CONTROLLER_TEST = 'Test';
    const CONTROLLER_OWENPAY= 'Owenpay';
    const CONTROLLER_CBPAY = 'Cbpay';
    const CONTROLLER_CASHY = 'Cashypay';
    const CONTROLLER_STARPAGO = 'Starpagopay';
    const CONTROLLER_TOPPAY = 'Toppay';
    const CONTROLLER_TRANSAFE = 'Transafe';
    const CONTROLLER_ZEPAY = 'Zepay';

    public static function getImpl(string $type, $controller)
    {

        $impl = null;
        //
        
        // Owen供应商
        if ($controller == 'Owenpay') {
            if ($type === self::DAISHOU) {
                $impl = new OwenImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new OwenPayImpl();
            }
        }
        
        // CBPay供应商
        if ($controller == 'Cbpay') {
            if ($type === self::DAISHOU) {
                $impl = new CbpayImpl();
            }

            if ($type === self::DAIFU) {
               
                $impl = new CbpayPayImpl();
            }
        }
        
        // Cashy供应商
        if ($controller == 'Cashypay') {
            if ($type === self::DAISHOU) {
                $impl = new CashyImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new CashyPayImpl();
            }
        }
        
        // Starpago供应商
        if ($controller == 'Starpagopay') {
            if ($type === self::DAISHOU) {
                $impl = new StarpagoImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new StarpagoPayImpl();
            }
        }
        
        // Toppay供应商
        if ($controller == 'Toppay') {
            if ($type === self::DAISHOU) {
                $impl = new ToppayImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new ToppayPayImpl();
            }
        }
        
        // Transafe供应商
        if ($controller == 'Transafe') {
            if ($type === self::DAISHOU) {
                $impl = new TransafeImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new TransafePayImpl();
            }
        }
        
        // ZEPAY供应商
        if ($controller == 'Zepay') {
            if ($type === self::DAISHOU) {
                $impl = new ZeImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new ZePayImpl();
            }
        }
        
        //空上游
        if ($controller == 'empty') {
            if ($type === self::DAISHOU) {
                $impl = new EmptyImpl();
            }

            if ($type === self::DAIFU) {
                $impl = new EmptyPayImpl();
            }
        }
        return $impl;
    }

    public static function getBackUrl(string $type)
    {
        $dev = Env::get('app.LOCAL_DEV', 0);
        if ($dev) {
            // 本地开发环境使用本地回调地址
            $localCallbackUrl = Env::get('app.LOCAL_CALLBACK_URL', 'http://localhost:9090');
            return $localCallbackUrl;
        }
        // 统一使用 api.zhrgkj.com 域名
        return 'https://888.d86ar5k.my';
    }

//    获取guzzle 
    public static function getGuzzleClient()
    {
//        $runSwoole = true;
        $runSwoole = Env::get('app.swoole_guzzle', true);
        if ($runSwoole) {
            $handler = new SwooleHandler();
            $stack = HandlerStack::create($handler);
            $client = new Client([
                'handler' => $stack,
                'verify' => false  // 跳过SSL验证，用于测试环境
            ]);

        } else {
            $client = new Client([
                'verify' => false  // 跳过SSL验证，用于测试环境
            ]);
        }
        return $client;
    }

    public static function dealFormRequest($url, $formData, $header = [])
    {
        $client = SupplierFactory::getGuzzleClient();
        
        // 为ZEPAY添加默认请求头
        $defaultHeaders = [
            'Content-Type' => 'application/json',
            'User-Agent' => 'musk',
            'Accept' => 'application/json'
        ];
        $headers = array_merge($defaultHeaders, $header);
        
        $res = $client->request('POST', $url, [
            'json'            => $formData,  // 使用JSON格式而不是form_params
            'headers'         => $headers,
            'proxy'           => self::supplierGetProxy(),
            'connect_timeout' => self::CONNECT_TIMEOUT_SECOND,
            'timeout'         => self::TIMEOUT_SECOND

        ]);
        return $res;
    }
    public static function supplierGetProxy()
    {
        $dev = Env::get('app.LOCAL_DEV', 0);
        if ($dev) {
            return getProxy();
        } else {
            return [];
        }
    }
}
