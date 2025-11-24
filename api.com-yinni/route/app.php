<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------
use think\facade\Route;

Route::get('think', function () {
    return 'hello,ThinkPHP6!';
});

Route::get('hello/:name', 'index/hello');

// 银行编码查询接口
Route::get('Bank/getDaifuBankList', 'api.Bank/getDaifuBankList');
Route::post('Bank/validateBankCode', 'api.Bank/validateBankCode');

// 代付测试接口
Route::get('test/merchants', 'api.Test/merchants');
Route::get('test/channels', 'api.Test/channels');
Route::post('test/daifu', 'api.Test/daifu');

// 代付接口
Route::post('Daifu/createOrder', 'api.Daifu/createOrder');
Route::post('Daifu/createOrderDemo', 'api.Daifu/createOrderDemo');
Route::post('Daifu/queryOrder', 'api.Daifu/queryOrder');

// TG机器人webhook路由
Route::post('tgbot/Webhook/index', 'tgbot.Webhook/index');
Route::get('tgbot/Webhook/index', 'tgbot.Webhook/index');

// API文档路由
Route::get('api/musk-cn-docs.html', 'api.Docs/muskCnDocs');
Route::get('api/range-channels', 'api.Docs/rangeChannels');
Route::get('api/indonesia-bank-list.html', 'api.Docs/indonesiaBankList');
Route::get('api/musk-idn-docs.html', function () {
    return redirect('/api/musk-cn-docs.html');
});