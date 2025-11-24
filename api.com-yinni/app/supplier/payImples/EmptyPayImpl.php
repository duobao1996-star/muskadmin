<?php

namespace app\supplier\payImples;

use app\model\PayOrder;
use app\supplier\face\PayInterface;

class EmptyPayImpl implements PayInterface
{


    public function create($orderData)
    {


        $data = [];
        $data['fee'] = 10;
        $data['demo'] = "模拟上游结果";
        $resString = json_encode($data);


        // TODO: Implement create() method.

        PayOrder::updateResq($orderData['id'], [
            'supplier_add_url' => "3w.demo.com",
            'supplier_resq'    => json_encode([
                $data
            ]),
        ]);


        PayOrder::updateResp($orderData['id'], $resString);
    }

    public function query($param, $passageWayDevConfig)
    {
        // TODO: Implement query() method.
    }

    public function notice($param)
    {
        // TODO: Implement notice() method.
    }

    public function toToFail($param)
    {
        // TODO: Implement toToFail() method.
    }

    public function balance()
    {
        // TODO: Implement balance() method.
    }
}


