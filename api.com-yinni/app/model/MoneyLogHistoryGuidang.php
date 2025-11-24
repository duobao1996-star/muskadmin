<?php

namespace app\model;

use think\Model;

class MoneyLogHistoryGuidang extends Model
{

//1-100  增加的项目
//101-200  扣减的项目
    // 管理员手动增加
    const TYPE_1 = 1;
//    提现驳回 退回
    const TYPE_2 = 2;
//    付款
    const TYPE_3 = 3;
    const TYPE_4 = 4;
    const TYPE_5 = 5;
//    代收单据解冻
    const TYPE_6 = 6;
    const TYPE_7 = 7;
    const TYPE_8 = 8;
    /**
     * ==========================
     */
//    手动减少
    const TYPE_101 = 101;
//    提现减少
    const TYPE_102 = 102;
    const TYPE_103 = 103;
    const TYPE_105 = 105;
//    代收订单冻结
    const TYPE_106 = 106;
//    发起转账
    const TYPE_107 = 107;


    public static function getTypeList()
    {
        $typeList = [
            self::TYPE_1,
            self::TYPE_2,
            self::TYPE_3,
            self::TYPE_4,
            self::TYPE_5,
            self::TYPE_6,
            self::TYPE_7,
            self::TYPE_8,

            self::TYPE_101,
            self::TYPE_102,
            self::TYPE_103,
            self::TYPE_105,
            self::TYPE_106,
            self::TYPE_107,
        ];
        $arrayList = [];
        foreach ($typeList as $item) {
            $temp = [
                'type' => $item,
                'name' => self::getTypeName($item),
            ];
            $arrayList[] = $temp;

        }
        return $arrayList;
    }

    public static function getTypeName($type)
    {
        switch ($type) {
            case self::TYPE_1:
                return "手动调整增加";
                break;
            case self::TYPE_2:
                return "驳回入账";
                break;
            case self::TYPE_3:
                return "代收付款";
                break;
            case self::TYPE_5:
                return "代付付款";
                break;
            case self::TYPE_6:
                return "代收解冻";
                break;
            case self::TYPE_7:
                return "取消转账";
                break;
            case self::TYPE_8:
                return "平台用户转账";
                break;
            case self::TYPE_4:
                return "代付退回";
                break;

            case self::TYPE_101:
                return "手动调整减少";
                break;
            case self::TYPE_102:
                return "提现扣减";
                break;
            case self::TYPE_103:
                return "代付扣款";
                break;
            case self::TYPE_105:
                return "代付失败退回";
                break;
            case self::TYPE_106:
                return "代收单冻结";
                break;
            case self::TYPE_107:
                return "发起转账";
                break;

            default:
                return "其他";
                break;
        }
    }

    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }
}
