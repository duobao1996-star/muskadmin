<?php

namespace app\api\logic;

use app\supplier\factory\SupplierFactory;
use RuntimeException;
use think\facade\Log;


class ThreeOrder
{
    /**
     * 下单
     * @param $orderData
     * @param $passageWayDevConfig
     * @return array
     */
    public function makeOrder($orderData, $passageWayDevConfig)
    {
        $orderImpl = SupplierFactory::getImpl(SupplierFactory::DAISHOU, $passageWayDevConfig['controller']);
        if (empty($orderImpl)) {
            throw new RuntimeException('配置错误,请联系客服#empty_controller01' . $passageWayDevConfig['controller']);
        }
        $resData = $orderImpl->create($orderData, $passageWayDevConfig);
        $payData = [
            "out_trade_no" => $orderData['out_trade_no']
        ];
        
        // 处理不同供应商返回的数据结构
        if (isset($resData['status']) && $resData['status'] === 'success' && isset($resData['data'])) {
            // Cashy等供应商返回的数据结构：{status: 'success', data: {...}}
            $payData['pay_params'] = self::makeOrderPayParamsData($resData['data']);
        } elseif (isset($resData['success']) && $resData['success'] === true && isset($resData['data'])) {
            // Starpago等供应商返回的数据结构：{success: true, data: {...}}
            $payData['pay_params'] = self::makeOrderPayParamsData($resData['data']);
        } else {
            // 其他供应商返回的数据结构：直接返回数据
            $payData['pay_params'] = self::makeOrderPayParamsData($resData);
        }
        Log::write(json_encode($payData, JSON_UNESCAPED_UNICODE), 'log');
        //        更新返回结果
//        MchReq::UpdateRes($orderData['order_num'], $payData);
        return $payData;
    }


    /**
     * 订单返回工厂
     * @param $resData
     * @return array
     */
    private static function makeOrderPayParamsData($resData)
    {
        // 兼容不同的数据结构
        $qrcode = '';
        $pay_url = '';
        
        // 处理qrcode字段
        if (!empty($resData['qrcode'])) {
            $qrcode = $resData['qrcode'];
        } elseif (!empty($resData['QRcode'])) {
            $qrcode = $resData['QRcode'];
        } elseif (!empty($resData['qr_code'])) {
            $qrcode = $resData['qr_code'];
        } elseif (!empty($resData['pay_code'])) {
            $qrcode = $resData['pay_code']; // 添加Cashy的pay_code字段支持
        }
        
        // 处理pay_url字段 - 优先使用收银台链接
        if (!empty($resData['pay_desk_url'])) {
            $pay_url = $resData['pay_desk_url']; // 优先使用收银台链接
        } elseif (!empty($resData['pay_url'])) {
            $pay_url = $resData['pay_url'];
        } elseif (!empty($resData['payUrl'])) {
            $pay_url = $resData['payUrl'];
        } elseif (!empty($resData['H5_url'])) {
            $pay_url = $resData['H5_url'];
        } elseif (!empty($resData['Url'])) {
            $pay_url = $resData['Url'];
        } elseif (!empty($resData['cashier_url'])) {
            $pay_url = $resData['cashier_url'];
        }
        
        return [
            "pay_method" => "formJump",
            "qrcode"     => $qrcode,
            "pay_url"    => $pay_url,
        ];
    }

    /**
     * 查询订单
     * @param $orderData
     * @param $passageWayDevConfig
     * @return array
     */
    public function queryOrder($orderData, $passageWayDevConfig)
    {
        $orderImpl = SupplierFactory::getImpl(SupplierFactory::DAISHOU, $passageWayDevConfig['controller']);
        if (empty($orderImpl)) {
            throw new RuntimeException('配置错误,请联系客服#empty_controller');
        }
        $resData = $orderImpl->query($orderData, $passageWayDevConfig);
        return $resData;
    }


}
