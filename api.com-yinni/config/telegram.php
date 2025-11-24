<?php

return [
    // Telegram Bot Token
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
    
    // Telegram Webhook URL
    'webhook_url' => env('TELEGRAM_WEBHOOK_URL', ''),
    
    // 运行模式: webhook | polling （生产环境推荐 webhook）
    'mode' => env('TELEGRAM_MODE', 'webhook'),
    
    // 轮询模式参数（仅当 mode=polling 生效）
    'polling' => [
        // Telegram 长轮询超时（秒）——对应 getUpdates 的 timeout 参数
        'long_poll_timeout' => env('TELEGRAM_LONG_POLL_TIMEOUT', 50),
        // HTTP 连接超时（秒）
        'connect_timeout'   => env('TELEGRAM_CONNECT_TIMEOUT', 10),
        // HTTP 总超时（秒），应大于 long_poll_timeout
        'http_timeout'      => env('TELEGRAM_HTTP_TIMEOUT', 65),
    ],
    
    // 群组模板ID（用于复制创建新群组）
    'template_group_id' => env('TELEGRAM_TEMPLATE_GROUP_ID', ''),
    
    // 管理员ID列表
    'admin_ids' => [
        5, 9, 77
    ],
    
    // 群组创建相关配置
    'group_creation' => [
        // 是否启用自动群组创建
        'enabled' => env('TELEGRAM_AUTO_CREATE_GROUP', true),
        
        // 群组名称模板
        'name_template' => '{merchant_id}测试商户群',
        
        // 欢迎消息模板
        'welcome_message' => "🎉 欢迎加入 {group_title}！\n\n商户ID: {merchant_id}\n群组已成功创建并绑定，现在可以使用机器人功能了。\n\n📋 可用命令：\n/help - 查看帮助信息\n/set {merchant_id} - 绑定商户\n/ye - 查询余额\n/tj - 查看统计\n\n如有问题，请联系客服。",
        
        // 通知消息模板
        'notification_message' => "📢 新商户需要创建Telegram群组\n\n商户ID: {merchant_id}\n商户名称: {merchant_name}\n建议群组名称: {group_title}\n创建时间: {created_at}\n\n请手动创建群组后，使用以下命令完成绑定：\n/bindgroup {merchant_id} <群组ID>"
    ],

    // 群组ID统一配置
    'groups' => [
        // 技术/监控群
        'technical_monitor_id' => env('TELEGRAM_TECH_GROUP_ID', '-4817287973'),

        // 默认群组（未匹配到区域时使用）
        'default' => [
            'risk'     => env('TELEGRAM_DEFAULT_RISK_GROUP_ID', '-4817287973'),
            'supplier' => env('TELEGRAM_DEFAULT_SUPPLIER_GROUP_ID', '-4817287973'),
        ],

        // 开发/本地环境使用的群
        'development' => [
            'risk'     => env('TELEGRAM_DEV_RISK_GROUP_ID', '-4817287973'),
            'supplier' => env('TELEGRAM_DEV_SUPPLIER_GROUP_ID', '-4817287973'),
        ],

        // 不同国家/站点的专用群
        'regions' => [
            'cn' => [
                'risk'     => env('TELEGRAM_CN_RISK_GROUP_ID', '-4817287973'),
                'supplier' => env('TELEGRAM_CN_SUPPLIER_GROUP_ID', '-4817287973'),
            ],
            'yinni' => [
                'risk'     => env('TELEGRAM_ID_RISK_GROUP_ID', '-4817287973'),
                'supplier' => env('TELEGRAM_ID_SUPPLIER_GROUP_ID', '-4817287973'),
            ],
            'baxi' => [
                'risk'     => env('TELEGRAM_BR_RISK_GROUP_ID', '-4817287973'),
                'supplier' => env('TELEGRAM_BR_SUPPLIER_GROUP_ID', '-4817287973'),
            ],
            'yindu' => [
                'risk'     => env('TELEGRAM_IN_RISK_GROUP_ID', '-4817287973'),
                'supplier' => env('TELEGRAM_IN_SUPPLIER_GROUP_ID', '-4817287973'),
            ],
        ],
    ],
    
    // 缓存配置
    'cache' => [
        // 待创建群组缓存时间（秒）
        'pending_groups_ttl' => 3600,
        
        // 群组存在状态缓存时间（秒）
        'group_exists_ttl' => 300
    ]
];
