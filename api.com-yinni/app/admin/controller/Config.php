<?php

namespace app\admin\controller;

use think\facade\Cache;

class Config extends AdminBase
{

    public function index()
    {

        $key = "admin_config_key:" . date('ymdh');
        $resData = Cache::get($key);
        if (!$resData) {


            $resData = [];
            $resData['transferStatuslist'] = $this->transferStatusList();
            $resData['passageway_type_list'] = \app\model\PassagewayType::column('id,name');
            $resData['passageway_list'] = \app\model\Passageway::where('show', 1)->column('id,name,cost_rate');
            $resData['status_list'] = $this->getStatusList();
            $resData['supplier_resp_error_list'] = $this->getSupplierRespErrorList();
            $resData['dongjie_status_list'] = $this->getDongjieStatusList();
            $resData['pay_status_list'] = $this->getPayStatusList();
            $resData['money_type_list'] = \app\model\MoneyLog::getTypeList();
            $resData['direction_list'] = $this->directionList();
            $resData['jiesuan_status_list'] = \app\model\Withdraw::getStatusList();
            $resData['suppler_list'] = \app\model\Supplier::column('id,name');
            $resData['payway_list'] = \app\model\PayWay::where('show', 1)->column('id,name,cost_rate');
            $resData['payway_type_list'] = \app\model\PayWayType::where('status', 1)->column('id,name');
            if ($this->role === 'daili') {
                $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
//            $this->model = $this->model->whereIn('mch_id', $mchIds);
                $resData['mch_list'] = \app\model\Mch::whereIn('id', $mchIds)->where('role', \app\model\Mch::ROLE_MCH)->order('id desc')->column('id,name');

            } else {
                $resData['mch_list'] = \app\model\Mch::where('role', \app\model\Mch::ROLE_MCH)->order('id desc')->column('id,name');
            }
            $resData['fengzu_list'] = \app\model\MchFengzu::order('id desc')->column('id,name');
            $resData['tg_chat'] = \app\model\TgGroup::where('mch_id', '>', 0)
                ->where('status', 1)
                ->order('id desc')
                ->column('id,mch_id,chat_id,chat_title');
            $resData['tg_img_list'] = self::getTGImgList();

            $resData['intercept_list'] = self::getInterceptList();
            Cache::set($key, $resData, 300);
        }

        $resData['daili_list'] = \app\model\Mch::where('role', \app\model\Mch::ROLE_DAILI)->column('id,name');
        $resData['initCreateAt'][] = date('Y-m-d 00:00:00');
        $resData['initCreateAt'][] = date('Y-m-d 00:00:00', strtotime(date('Y-m-d 00:00:00')) + 86400);
        $exchangeRate = \app\model\Config::getValueByKey('exchange_rate');
        $resData['exchange_rate'] = $exchangeRate;
        $systemMode = \app\model\Config::getValueByKey('system_mode');
        $resData['system_mode'] = $systemMode ? (int)$systemMode : 3; // 默认值为3
        $resData['bankNumberList'] = $this->getbankNumberList();
        return json(makeSuccessData($resData));

    }

    private function bankNameList()
    {
        return [
            '北京银行',
            '东亚银行',
            '中国工商银行',
            '中国光大银行',
            '广发银行',
            '华夏银行',
            '中国建设银行',
            '交通银行',
            '中国民生银行',
            '南京银行',
            '宁波银行',
            '中国农业银行',
            '平安银行',
            '上海银行',
            '上海浦东发展银行',
            '深圳发展银行',
            '兴业银行',
            '中国邮政储蓄银行',
            '招商银行',
            '浙商银行',
            '中国银行',
            '中信银行',
            '支付宝',
            '微信支付',
            '河北省农村信用社',
            '山西省农村信用社',
            '辽宁省农村信用社',
            '吉林省农村信用社',
            '黑龙江省农村信用社',
            '江苏省农村信用社',
            '浙江省农村信用社',
            '安徽省农村信用社',
            '福建省农村信用社',
            '江西省农村信用社',
            '山东省农村信用社',
            '河南省农村信用社',
            '湖北省农村信用社',
            '湖南省农村信用社',
            '广东省农村信用社',
            '海南省农村信用社',
            '四川省农村信用社',
            '贵州省农村信用社',
            '云南省农村信用社',
            '陕西省农村信用社',
            '甘肃省农村信用社',
            '青海省农村信用社',
        ];

    }

    private function transferStatusList()
    {

        //    default 待确认confirmed确认cancel取消payed出款完成
        return [
            [
                'label' => '待确认',
                'value' => 'default'
            ],
            [
                'label' => '确认',
                'value' => 'confirmed'
            ],
            [
                'label' => '取消',
                'value' => 'cancel'
            ],
            [
                'label' => '出款完成',
                'value' => 'payed'
            ]
        ];
    }

    private function getStatusList()
    {
        return [
            [
                'label' => '订单过期',
                'value' => -2
            ],
            [
                'label' => '支付失败',
                'value' => -1
            ],
            [
                'label' => '订单生成',
                'value' => 99
            ],
            [
                'label' => '支付中',
                'value' => 1
            ],
            [
                'label' => '支付成功',
                'value' => 2
            ],
            [
                'label' => '业务处理完成',
                'value' => 3
            ]
        ];
    }

    private function getSupplierRespErrorList()
    {
        return [
            [
                'label' => '全部',
                'value' => null
            ],
            [
                'label' => '正常',
                'value' => 1
            ],
            [
                'label' => '异常',
                'value' => 2
            ]
        ];
    }

    private function getDongjieStatusList()
    {
        return [
            [
                'label' => '全部',
                'value' => null
            ],
            [
                'label' => '未操作',
                'value' => -1
            ],
            [
                'label' => '冻结',
                'value' => 1
            ],
            [
                'label' => '解冻',
                'value' => 2
            ]
        ];
    }

    private function getPayStatusList()
    {
        return [

            [
                'label' => '处理失败',
                'value' => -1
            ],
            [
                'label' => '处理中',
                'value' => 1
            ],
            [
                'label' => '处理成功',
                'value' => 2
            ],
            [
                'label' => '处理完成',
                'value' => 3
            ]
        ];
    }

    private function directionList()
    {
        return [
            [
                'label' => '增加',
                'value' => 1
            ],
            [
                'label' => '减少',
                'value' => -1
            ],
        ];
    }

    private static function getTGImgList()
    {

        $newText = \app\model\Config::getValueByKey('tg_imgs');
        $allArray = explode(',', $newText);
        $allArray = array_map(function ($item) {
            return trim($item);
        }, $allArray);
        return $allArray;
    }

    private static function getInterceptList()
    {
        return [
            [
                'label' => '全部',
                'value' => null
            ],
            [
                'label' => '拦截',
                'value' => 1
            ],
            [
                'label' => '正常',
                'value' => -1
            ]
        ];
    }

    private function getbankNumberList()
    {


        return [
            [
                'label' => '全部',
                'value' => null
            ],
            [
                'label' => 'SHOPEEPAY',
                'value' => '608',
            ],
            [
                'label' => 'LINKAJA',
                'value' => '607',
            ],
            [
                'label' => 'GOPAY',
                'value' => '606',
            ],
            [
                'label' => 'OVO',
                'value' => '605',
            ],
            [
                'label' => 'BRIVA',
                'value' => '604',
            ],
            [
                'label' => 'BANK',
                'value' => '603',
            ],
            [
                'label' => 'DANA',
                'value' => '602',
            ]
        ];

    }

}
