<?php

namespace app\model;

use app\tgbot\logic\Action;
use think\Model;

class SupplierNotice extends Model
{

    const TYPE_DAIFU            = 'daifu';
    const TYPE_DAISHOU          = 'daishou';
    const NOTICE_RES_SIGN_ERROR = 'sign_error';
    const NOTICE_RES_SUCCESS    = 'success';
    const NOTICE_RES_ILLEGAL_IP = 'illegal ip';
    const NOTICE_RES_FAILED     = 'failed';
    const NOTICE_RES_NOT_PAY    = 'not pay';

    public static function addLog($param, $header, $outTradeNoKey = null, $rawBody = null)
    {
        $data = [];

        // 原始请求体（用于保留上游原文）
        // 如果外部没有传入rawBody，则尝试从request获取（注意：getContent()只能读取一次）
        if (empty($rawBody)) {
            $rawBody = request()->getContent();
        }

        // 提取订单号：优先从 param，其次从原始JSON解析
        $data['out_trade_no'] = self::getOutTradeNo($param, $outTradeNoKey);
        if (empty($data['out_trade_no']) && !empty($rawBody)) {
            $rawArr = json_decode($rawBody, true);
            if (is_array($rawArr)) {
                // 尝试从顶层获取
                $data['out_trade_no'] = self::getOutTradeNo($rawArr, $outTradeNoKey);
                
                // 如果顶层没有，尝试从data对象获取（Toppay等通道的数据结构）
                if (empty($data['out_trade_no']) && isset($rawArr['data']) && is_array($rawArr['data'])) {
                    $data['out_trade_no'] = self::getOutTradeNo($rawArr['data'], $outTradeNoKey);
                }
            }
        }
        // 避免URL过长导致数据库错误，截取URL长度
        $fullUrl = request()->url(true);
        $data['url'] = strlen($fullUrl) > 500 ? substr($fullUrl, 0, 500) . '...' : $fullUrl;
        $data['ip'] = getRealIp();
        // 判断字符串是否存在
        if (strstr($data['url'], "paynotifyUrl")) {
            $data['type'] = self::TYPE_DAIFU;
        } elseif (strstr($data['url'], "notifyUrl")) {
            $data['type'] = self::TYPE_DAISHOU;
        }
        // 保存原始请求体：优先保存原文，其次保存param编码
        if (!empty($rawBody)) {
            // 如果是form-data格式（URL编码），尝试解析后保存JSON格式
            if (strpos($rawBody, '=') !== false && !json_decode($rawBody, true)) {
                parse_str($rawBody, $parsedData);
                $data['resq'] = json_encode($parsedData, JSON_UNESCAPED_UNICODE);
            } else {
                $data['resq'] = $rawBody;
            }
        } else {
            $data['resq'] = json_encode($param, JSON_UNESCAPED_UNICODE);
        }

        if (!empty($header)) {
            $data['res_header'] = json_encode($header, JSON_UNESCAPED_UNICODE);
        }

        //TODO

        if ($data) {
            $data['created_at'] = date('Y-m-d H:i:s');
            if ($data['out_trade_no']){
                self::insertGetId($data);
            }
        }

    }

    public static function getOutTradeNo($param, $outTradeNoKey = null)
    {
        if (!empty($param[$outTradeNoKey])) {
            return $param[$outTradeNoKey];
        } else {
            $keyList = [
                'mchOrderNo',
                'merOrderNo',  // Starpago 使用
                'out_trade_no',
                'outTradeNo',
                'order_id',
                //Today
                'mchOrderId',
                'orderId',

                'merchantOrderId',
            ];
            foreach ($keyList as $k) {
                if (!empty($param[$k])) {
                    return $param[$k];
                }
            }
        }
    }

    public static function updateRes($param, $noticeRes, $outTradeNoKey = null)
    {
        $outTradeNo = self::getOutTradeNo($param, $outTradeNoKey);
        
        // 如果顶层没有，尝试从data对象获取（Toppay等通道的数据结构）
        if (empty($outTradeNo) && isset($param['data']) && is_array($param['data'])) {
            $outTradeNo = self::getOutTradeNo($param['data'], $outTradeNoKey);
        }
        
        if (!empty($outTradeNo)) {
            $info = self::where(['out_trade_no' => $outTradeNo])->order('id', 'desc')->find();
            if ($info) {
                $info->notice_res = $noticeRes;
                $info->save();
            }
        }
        if (!empty($param) && in_array($noticeRes, [
                self::NOTICE_RES_ILLEGAL_IP,
                self::NOTICE_RES_SIGN_ERROR
            ])) {
            $tgMessage = '';
            $tgMessage .= '路径:' . request()->url(true) . PHP_EOL;
            $tgMessage .= '单号:' . $outTradeNo . PHP_EOL;
            $tgMessage .= '回调结果:' . $noticeRes . PHP_EOL;
            $tgMessage .= '回调Ip:' . getRealIp() . PHP_EOL;
            $tgMessage .= '数据:' . json_encode($param, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            Action::sendYuJinMessage($tgMessage, 5);
        }

    }

}
