<?php

namespace app\model;

use think\Model;

/**
 * 商家与代付通道板顶
 */
class MchQunhao extends Model
{
//    绑定
    const STATUS_DEFAULT = -1;
    const STATUS_1       = 1;
    const STATUS_2       = 2;

    public static function addUse($mchId, array $fromUser)
    {

        $tempWhere = [];
        $tempWhere['mch_id'] = $mchId;
        $tempWhere['tg_user_id'] = $fromUser['id'];
        $tempId = self::where($tempWhere)->value('id');
        if ($tempId){
            return $tempId;
        } else {
            $data = [];
            $data['mch_id'] = $mchId;
            if (!empty($fromUser['username'])) {
                $data['tg_name'] = $fromUser['username'];
            }
            if (!empty($fromUser['id'])) {
                $data['tg_user_id'] = $fromUser['id'];
            }
            $data['created_at'] = date('Y-m-d H:i:s');
            return self::insertGetId($data);
        }
    }

    /**
     * 获取已经绑定tgId
     * @param $mchId
     * @return array
     */
    public static function getOkTgId($mchId)
    {
        return self::where('mch_id', $mchId)->where('status', self::STATUS_1)->column('tg_user_id');
    }

}