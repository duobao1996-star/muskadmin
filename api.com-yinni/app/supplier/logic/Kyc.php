<?php

namespace app\supplier\logic;

class Kyc
{

    public static function getInfo($orderData)
    {
        $data = [];
        if (!empty($orderData['user_info_type'])) {
            $data['userInfoType'] = $orderData['user_info_type'];
        }
        if (!empty($orderData['user_info_no'])) {
            $data['userInfoNo'] = $orderData['user_info_no'];
        }
        if (!empty($orderData['user_info_name'])) {
            $data['userInfoName'] = $orderData['user_info_name'];
        }
        return $data;
    }
}
