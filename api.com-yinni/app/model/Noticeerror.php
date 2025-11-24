<?php

namespace app\model;

use think\Model;

class Noticeerror extends Model
{

//    创建商户的默认应用
    const TYPE_DAISHOU = 'daishou';
    const TYPE_DAIFU = 'daifu';

    public static function addLog($out_trade_no, $type, $remark)
    {
        $info = self::where('out_trade_no', $out_trade_no)->findOrEmpty();
        if ($info->isEmpty()) {
            $data = [];
            $data['out_trade_no'] = $out_trade_no;
            $data['type'] = $type;
            $data['remark'] = $remark;
            $data['created_at'] = date('Y-m-d H:i:s');
            self::create($data);
        } else {
            $info->remark = $remark;
            $info->save();
        }
    }
}
