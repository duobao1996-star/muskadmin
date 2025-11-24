<?php

namespace app\model;

use think\Model;

class OrderpayNotice extends Model
{

    const SUCCESS = 'success';

    const ERROR = 'error';

    //1程序通知2手动通知
    const NOTICE_TYPE_1 = 1;
    const NOTICE_TYPE_2 = 2;

    public static function addLog($noticeResData)
    {
        $noticeResData['created_at'] = date('Y-m-d H:i:s');
        return self::insertGetId($noticeResData);
    }
}
