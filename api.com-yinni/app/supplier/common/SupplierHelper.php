<?php

namespace app\supplier\common;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use think\facade\Env;
use Yurun\Util\Swoole\Guzzle\SwooleHandler;

/**
 * 供应商通用工具类
 * 解决SuppplierFactory与被实现类之间的循环依赖问题
 */
class SupplierHelper
{
    const TIMEOUT_SECOND = 30;
    const CONNECT_TIMEOUT_SECOND = 30;

    /**
     * 获取回调地址
     */
    public static function getBackUrl(string $type)
    {
        $dev = Env::get('app.LOCAL_DEV', 0);
        if ($dev) {
            // 本地开发环境使用本地回调地址
            $localCallbackUrl = Env::get('app.LOCAL_CALLBACK_URL', 'http://localhost:9090');
            return $localCallbackUrl;
        }
        // 统一使用 api.zhrgkj.com 域名
        return 'https://demoapi.idn.musk.shop';
    }

    /**
     * 获取Guzzle客户端
     */
    public static function getGuzzleClient()
    {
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

    /**
     * 获取代理设置
     */
    public static function getProxy()
    {
        $dev = Env::get('app.LOCAL_DEV', 0);
        if ($dev) {
            return getProxy();
        } else {
            return [];
        }
    }
}
