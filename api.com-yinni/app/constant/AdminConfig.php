<?php

namespace app\constant;

class AdminConfig
{

//获取群ID
//https://api.telegram.org/bot7058108918:AAG2uks8O8e0bywF5NmRlXFbMM-n1FiiMgo/getUpdates
    const TYPE_ERROR = 'error';
    const TYPE_RUN_TIP = 'run_tip';
    const TYPE_AD_TIP = 'ad_tip';

//    开发组提示机器人
    const TYPE_CODER_TIP = 'coder_tip';

    public static function getBotTokenList()
    {

        $country = env('app.country', 'yinni');
        
        if ($country === 'yinni') {

            return [
                self::TYPE_RUN_TIP => "7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus", // @inmuskyunying_bot
                self::TYPE_ERROR => '7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus',
                self::TYPE_AD_TIP => "7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus",
                self::TYPE_CODER_TIP => '7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus',
            ];
        }
        
        // 默认返回印尼配置（防止未定义错误）
        return [
            self::TYPE_RUN_TIP => "7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus", // @inmuskyunying_bot
            self::TYPE_ERROR => '7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus',
            self::TYPE_AD_TIP => "7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus",
            self::TYPE_CODER_TIP => '7690757320:AAGs-0klDrUFmwqz9rtDt0NFBYnfCiMMXus',
        ];

    }
}
