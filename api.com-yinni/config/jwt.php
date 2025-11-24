<?php
// +----------------------------------------------------------------------
// | JWT Token配置
// +----------------------------------------------------------------------
return [
    // 签名私钥
    'secret'           => env('jwt.secret', 'lefengchaoshi'),
    // 签名失效时间 - 分钟-1年
    'ttl'              => env('jwt.ttl', 43200),
    // 宽限时间 单位：秒
    'leeway'           => env('jwt.leeway', 60),
    // 距离签名失效时间多少内可以重置签名- 30分钟
    'refresh_ttl'      => env('jwt.refresh_ttl', 30),
    // Header头 Token 名称
    'header_token_key' => env('jwt.header_token_key', 'lfcs-token'),
];
