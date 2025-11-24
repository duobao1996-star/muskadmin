<?php

namespace app\api\controller;

use app\model\DailiYeji;

class Ip
{
    public function index()
    {

        for ($i = 0; $i <= 30; $i++) {
            $time = strtotime('2024-09-01');
            $time = $time + $i * 86400;
            $data = [];
            $data['daili_id'] = 20059;
            $data['daili_name'] = 20059;
            $data['day'] = date("Y-m-d", $time);
            $data['year'] = date("Y", $time);
            $data['month'] = date("m", $time);
            $data['money'] = rand(100000, 999999);
            $data['created_at'] = date("Y-m-d H:i:s", $time);
            DailiYeji::insert($data);
        }

    }

}
