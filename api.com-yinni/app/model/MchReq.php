<?php

namespace app\model;

use Exception;
use think\facade\Log;
use think\Model;

class MchReq extends Model
{


    public static function addLog()
    {
        try {
//            记录下单请求日志
            $param = request()->param();
            $header = request()->header();
            $insertData = [];
            if (!empty($param)) {
                if (!empty($param['mch_id'])) {
                    $insertData['mch_id'] = $param['mch_id'];
                }
                if (!empty($param['order_num'])) {
                    $insertData['order_num'] = $param['order_num'];
                }
                $insertData['mch_resq'] = json_encode($param);
            }
            $insertData['url'] = request()->url(true);
            $insertData['ip'] = getRealIp();
            $insertData['mch_resq_header'] = json_encode($header);
            $insertData['created_at'] = date('Y-m-d H:i:s');
            Log::write(json_encode($insertData, JSON_UNESCAPED_UNICODE), 'log');
            return $insertData;
//            self::insert($insertData);
        } catch (Exception $exception) {
            Log::write($exception->getMessage());
//            dump($exception->getMessage());
        }
    }

    public static function UpdateRes($orderNum, array $payData)
    {

        try {
            $data = [];
            $data['mch_resp'] = json_encode($payData);
            if (!empty($payData['out_trade_no'])) {
                $data['out_trade_no'] = $payData['out_trade_no'];
                $data['updated_at'] = date('Y-m-d H:i:s');
            }

            Log::write(json_encode($data, JSON_UNESCAPED_UNICODE), 'log');
//            self::where('order_num', $orderNum)->update($data);
        } catch (Exception $exception) {
            Log::write($exception->getMessage());
//             dump($exception->getMessage());
        }
    }
}
