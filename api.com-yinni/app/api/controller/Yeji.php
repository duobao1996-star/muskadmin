<?php

namespace app\api\controller;

use app\model\DailiYeji;
use app\model\Mch;
use app\model\MchYeji;
use app\model\Passageway;
use app\model\PayOrder;
use app\model\PayWay;
use app\model\Supplier;
use app\model\SupplierYeji;

class Yeji
{


    private $okStatus = [
        \app\model\Order::STATUS_PAYED,
        \app\model\Order::STATUS_FINISH,
    ];

    public function auto()
    {
        // 默认生成昨天和今天的数据
        $dayList = [0, 1]; 
        
        // 如果传入了 'day' 参数，则只生成指定天的数据
        $specificDayParam = input('day');
        if (!is_null($specificDayParam) && is_numeric($specificDayParam)) {
            $dayList = [(int)$specificDayParam];
        }

        $type = input('t'); // 获取类型参数

        foreach ($dayList as $item) {
            $day = $item;
            
            // 如果没有指定类型，生成所有类型
            if (is_null($type)) {
                $this->mchDaishou($day);
                $this->mchDaifu($day);
                $this->dailiDaishou($day);
                $this->dailiDaifu($day);
                $this->supplierDaishou($day);
                $this->supplierDaiFu($day);
                
                // 生成平台业绩，传递 day 参数以保持一致性
                $pyejiController = new \app\api\controller\Pyeji();
                $pyejiController->auto($day);
            } else {
                // 根据参数生成指定类型
                if ($type == 1) {
                    $this->mchDaishou($day);
                    $this->mchDaifu($day);
                }
                if ($type == 2) {
                    $this->dailiDaishou($day);
                    $this->dailiDaifu($day);
                }
                if ($type == 3) {
                    $this->supplierDaishou($day);
                    $this->supplierDaiFu($day);
                }
                if ($type == 4) {
                    // 调用平台业绩生成，传递 day 参数以保持一致性
                    $pyejiController = new \app\api\controller\Pyeji();
                    $pyejiController->auto($day);
                }
            }
        }
        
        // 返回成功信息，但不发送HTTP头（避免命令行测试时的header错误）
        if (php_sapi_name() === 'cli') {
            return ['code' => 200, 'msg' => 'Performance data generated successfully', 'data' => []];
        }
        return json(makeSuccessData([], 'Performance data generated successfully'));
    }

    private function mchDaishou($day)
    {


        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $mchIds = \app\model\Order::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('mch_id', '>', 0)
            ->distinct(true)
            ->column('mch_id');

        foreach ($mchIds as $mchId) {
            $update = [];
            $update['money'] = \app\model\Order::whereIn('status', $this->okStatus)
                ->where('mch_id', $mchId)
                ->whereDay('created_at', $daySting)
                ->sum('total_fee');


            $update['order_number'] = \app\model\Order::where('mch_id', $mchId)
                ->whereDay('created_at', $daySting)
                ->count();
            $update['order_ok_number'] = \app\model\Order::whereIn('status', $this->okStatus)
                ->where('mch_id', $mchId)
                ->whereDay('created_at', $daySting)
                ->count();


            if (bccomp($update['money'], '0', 6) > 0) {
                $update['mch_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
                    ->where('mch_id', $mchId)
                    ->whereDay('created_at', $daySting)
                    ->sum('mch_cost');


                $update['channel_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
                    ->where('mch_id', $mchId)
                    ->whereDay('created_at', $daySting)
                    ->sum('channel_cost');

                $update['profit'] = \app\model\Order::whereIn('status', $this->okStatus)
                    ->where('mch_id', $mchId)
                    ->whereDay('created_at', $daySting)
                    ->sum('profit');

                $tempInfo = MchYeji::where(['mch_id' => $mchId])
                    ->where('day', $daySting)
                    ->where('type', MchYeji::TYPE_DAISHOU)
                    ->findOrEmpty();
                if ($tempInfo->isEmpty()) {
                    $update['mch_id'] = $mchId;
                    $update['mch_name'] = Mch::where('id', $update['mch_id'])
                        ->value('name');
                    $update['type'] = MchYeji::TYPE_DAISHOU;
                    $update['created_at'] = date('Y-m-d H:i:s', time());
                    $update['day'] = date('Y-m-d', strtotime($daySting));
                    $update['month'] = date('m', strtotime($daySting));
                    $update['year'] = date('Y', strtotime($daySting));
                    MchYeji::insert($update);

                } else {
                    $update['updated_at'] = date('Y-m-d H:i:s', time());
                    MchYeji::where(['mch_id' => $mchId])
                        ->where('day', $daySting)
                        ->where('type', MchYeji::TYPE_DAISHOU)
                        ->update($update);
                }
            }


        }
    }

    private function mchDaifu($day)
    {

        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $mchIds = PayOrder::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('mch_id', '>', 0)
            ->distinct(true)
            ->column('mch_id');

        foreach ($mchIds as $mchId) {
            $update = [];
            // 使用 IFNULL 处理 order_fee 为 NULL 的情况，优先使用 order_fee，如果为 NULL 则使用 total_fee
            $update['money'] = PayOrder::whereIn('status', $this->okStatus)
                ->where('mch_id', $mchId)
                ->whereDay('created_at', $daySting)
                ->sum(\think\facade\Db::raw('IFNULL(order_fee, total_fee)'));
            $update['order_number'] = PayOrder::where('mch_id', $mchId)
                ->whereDay('created_at', $daySting)
                ->count();
            $update['order_ok_number'] = PayOrder::whereIn('status', $this->okStatus)
                ->where('mch_id', $mchId)
                ->whereDay('created_at', $daySting)
                ->count();

            if (bccomp($update['money'], '0', 6) > 0) {
                $update['mch_cost'] = PayOrder::whereIn('status', $this->okStatus)
                    ->where('mch_id', $mchId)
                    ->whereDay('created_at', $daySting)
                    ->sum('mch_cost');


                $update['channel_cost'] = PayOrder::whereIn('status', $this->okStatus)
                    ->where('mch_id', $mchId)
                    ->whereDay('created_at', $daySting)
                    ->sum('channel_cost');

                $update['profit'] = PayOrder::whereIn('status', $this->okStatus)
                    ->where('mch_id', $mchId)
                    ->whereDay('created_at', $daySting)
                    ->sum('profit');

                $tempInfo = MchYeji::where(['mch_id' => $mchId])
                    ->where('day', $daySting)
                    ->where('type', MchYeji::TYPE_DAIFU)
                    ->findOrEmpty();
                if ($tempInfo->isEmpty()) {
                    $update['mch_id'] = $mchId;
                    $update['mch_name'] = Mch::where('id', $update['mch_id'])
                        ->value('name');
                    $update['type'] = MchYeji::TYPE_DAIFU;
                    $update['created_at'] = date('Y-m-d H:i:s', time());
                    $update['day'] = date('Y-m-d', strtotime($daySting));
                    $update['month'] = date('m', strtotime($daySting));
                    $update['year'] = date('Y', strtotime($daySting));
                    MchYeji::insert($update);

                } else {
                    $update['updated_at'] = date('Y-m-d H:i:s', time());
                    MchYeji::where(['mch_id' => $mchId])
                        ->where('day', $daySting)
                        ->where('type', MchYeji::TYPE_DAIFU)
                        ->update($update);
                }
            }


        }
    }

    private function dailiDaishou($day)
    {


        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $dailiIds = \app\model\Order::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('daili_id', '>', 0)
            ->distinct(true)
            ->column('daili_id');

        foreach ($dailiIds as $dailiId) {
            $update = [];
            $update['money'] = \app\model\Order::whereIn('status', $this->okStatus)
                ->where('daili_id', $dailiId)
                ->whereDay('created_at', $daySting)
                ->sum('total_fee');

            if (bccomp($update['money'], '0', 6) > 0) {
                $update['mch_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
                    ->where('daili_id', $dailiId)
                    ->whereDay('created_at', $daySting)
                    ->sum('mch_cost');


                $update['channel_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
                    ->where('daili_id', $dailiId)
                    ->whereDay('created_at', $daySting)
                    ->sum('channel_cost');

                $update['profit'] = \app\model\Order::whereIn('status', $this->okStatus)
                    ->where('daili_id', $dailiId)
                    ->whereDay('created_at', $daySting)
                    ->sum('profit');

                $tempInfo = DailiYeji::where(['daili_id' => $dailiId])
                    ->where('day', $daySting)
                    ->where('type', DailiYeji::TYPE_DAISHOU)
                    ->findOrEmpty();
                if ($tempInfo->isEmpty()) {
                    $update['daili_id'] = $dailiId;
                    $update['daili_name'] = Mch::where('id', $dailiId)
                        ->value('name');
                    $update['type'] = DailiYeji::TYPE_DAISHOU;
                    $update['created_at'] = date('Y-m-d H:i:s', time());
                    $update['day'] = date('Y-m-d', strtotime($daySting));
                    $update['month'] = date('m', strtotime($daySting));
                    $update['year'] = date('Y', strtotime($daySting));
                    DailiYeji::insert($update);

                } else {
                    $update['updated_at'] = date('Y-m-d H:i:s', time());
                    DailiYeji::where(['daili_id' => $dailiId])
                        ->where('day', $daySting)
                        ->where('type', DailiYeji::TYPE_DAISHOU)
                        ->update($update);
                }
            }


        }

    }

    /**
     * 处理业绩
     * @param $daySting
     * @param $supplierId
     */
    public function dealSupplierDaishou($daySting,$supplierId)
    {
        $tempPassagewayIds = Passageway::where('supplier_id', $supplierId)
            ->distinct(true)
            ->column('id');
        $update = [];
        $update['money'] = \app\model\Order::whereIn('status', $this->okStatus)
            ->whereIn('passageway_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->sum('total_fee');
        $update['order_number'] = \app\model\Order::whereIn('passageway_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->count();
        $update['order_ok_number'] = \app\model\Order::whereIn('status', $this->okStatus)
            ->whereIn('passageway_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->count();


        if (bccomp($update['money'], '0', 6) > 0) {
//                $update['supplier_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
//                    ->whereIn('passageway_id', $tempPassagewayIds)
//                    ->whereDay('created_at', $daySting)
//                    ->sum('channel_cost');


            $update['channel_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
                ->whereIn('passageway_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->sum('channel_cost');

            $update['supplier_cost'] = $update['channel_cost'];

            $update['profit'] = \app\model\Order::whereIn('status', $this->okStatus)
                ->whereIn('passageway_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->sum('profit');

            $tempInfo = SupplierYeji::where(['supplier_id' => $supplierId])
                ->where('day', $daySting)
                ->where('type', MchYeji::TYPE_DAISHOU)
                ->findOrEmpty();
            if ($tempInfo->isEmpty()) {
                $update['supplier_id'] = $supplierId;
                $update['supplier_name'] = Supplier::where('id', $supplierId)
                    ->value('name');
                $update['type'] = MchYeji::TYPE_DAISHOU;
                $update['created_at'] = date('Y-m-d H:i:s', time());
                $update['day'] = date('Y-m-d', strtotime($daySting));
                $update['month'] = date('m', strtotime($daySting));
                $update['year'] = date('Y', strtotime($daySting));
                SupplierYeji::insert($update);

            } else {
                $update['updated_at'] = date('Y-m-d H:i:s', time());
                SupplierYeji::where(['supplier_id' => $supplierId])
                    ->where('day', $daySting)
                    ->where('type', MchYeji::TYPE_DAISHOU)
                    ->update($update);
            }
        }
    }

    private function dailiDaifu(int $day)
    {
        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $dailiIds = PayOrder::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('daili_id', '>', 0)
            ->distinct(true)
            ->column('daili_id');

        foreach ($dailiIds as $dailiId) {
            $update = [];
            // 使用 IFNULL 处理 order_fee 为 NULL 的情况，优先使用 order_fee，如果为 NULL 则使用 total_fee
            $update['money'] = PayOrder::whereIn('status', $this->okStatus)
                ->where('daili_id', $dailiId)
                ->whereDay('created_at', $daySting)
                ->sum(\think\facade\Db::raw('IFNULL(order_fee, total_fee)'));

            if (bccomp($update['money'], '0', 6) > 0) {
                $update['mch_cost'] = PayOrder::whereIn('status', $this->okStatus)
                    ->where('daili_id', $dailiId)
                    ->whereDay('created_at', $daySting)
                    ->sum('mch_cost');


                $update['channel_cost'] = PayOrder::whereIn('status', $this->okStatus)
                    ->where('daili_id', $dailiId)
                    ->whereDay('created_at', $daySting)
                    ->sum('channel_cost');

                $update['profit'] = PayOrder::whereIn('status', $this->okStatus)
                    ->where('daili_id', $dailiId)
                    ->whereDay('created_at', $daySting)
                    ->sum('profit');

                $tempInfo = DailiYeji::where(['daili_id' => $dailiId])
                    ->where('day', $daySting)
                    ->where('type', DailiYeji::TYPE_DAIFU)
                    ->findOrEmpty();
                dump($update);
                if ($tempInfo->isEmpty()) {
                    $update['daili_id'] = $dailiId;
                    $update['daili_name'] = Mch::where('id', $dailiId)
                        ->value('name');
                    $update['type'] = DailiYeji::TYPE_DAIFU;
                    $update['created_at'] = date('Y-m-d H:i:s', time());
                    $update['day'] = date('Y-m-d', strtotime($daySting));
                    $update['month'] = date('m', strtotime($daySting));
                    $update['year'] = date('Y', strtotime($daySting));
                    DailiYeji::insert($update);

                } else {
                    $update['updated_at'] = date('Y-m-d H:i:s', time());
                    DailiYeji::where(['daili_id' => $dailiId])
                        ->where('day', $daySting)
                        ->where('type', DailiYeji::TYPE_DAIFU)
                        ->update($update);
                }
            }
        }
    }

    private function supplierDaishou($day)
    {
        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $passagewayIds = \app\model\Order::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('passageway_id', '>', 0)
            ->distinct(true)
            ->column('passageway_id');

        $supplierIds = Passageway::whereIn('id', $passagewayIds)
            ->distinct(true)
            ->column('supplier_id');

        foreach ($supplierIds as $supplierId) {

            $this->dealSupplierDaishou($daySting,$supplierId);

        }
    }

    private function supplierDaiFu($day)
    {


        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $passagewayIds = PayOrder::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('pay_way_id', '>', 0)
            ->distinct(true)
            ->column('pay_way_id');


        $supplierIds = PayWay::whereIn('id', $passagewayIds)
            ->distinct(true)
            ->column('supplier_id');

        foreach ($supplierIds as $supplierId) {
            $tempPassagewayIds = PayWay::whereIn('supplier_id', $supplierId)
                ->distinct(true)
                ->column('id');

            $update = [];
            // 使用 IFNULL 处理 order_fee 为 NULL 的情况，优先使用 order_fee，如果为 NULL 则使用 total_fee
            $update['money'] = PayOrder::whereIn('status', $this->okStatus)
                ->whereIn('pay_way_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->sum(\think\facade\Db::raw('IFNULL(order_fee, total_fee)'));


            $update['order_number'] = PayOrder::whereIn('pay_way_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->count();
            $update['order_ok_number'] = PayOrder::whereIn('status', $this->okStatus)
                ->whereIn('pay_way_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->count();


            if (bccomp($update['money'], '0', 6) > 0) {
//                $update['supplier_cost'] = \app\model\PayOrder::whereIn('status', $this->okStatus)
//                    ->whereIn('pay_way_id', $tempPassagewayIds)
//                    ->whereDay('created_at', $daySting)
//                    ->sum('channel_cost');


                $update['channel_cost'] = PayOrder::whereIn('status', $this->okStatus)
                    ->whereIn('pay_way_id', $tempPassagewayIds)
                    ->whereDay('created_at', $daySting)
                    ->sum('channel_cost');

                $update['supplier_cost'] = $update['channel_cost'];

                $update['profit'] = PayOrder::whereIn('status', $this->okStatus)
                    ->whereIn('pay_way_id', $tempPassagewayIds)
                    ->whereDay('created_at', $daySting)
                    ->sum('profit');

                $tempInfo = SupplierYeji::where(['supplier_id' => $supplierId])
                    ->where('day', $daySting)
                    ->where('type', MchYeji::TYPE_DAIFU)
                    ->findOrEmpty();
                if ($tempInfo->isEmpty()) {
                    $update['supplier_id'] = $supplierId;
                    $update['supplier_name'] = Supplier::where('id', $supplierId)
                        ->value('name');
                    $update['type'] = MchYeji::TYPE_DAIFU;
                    $update['created_at'] = date('Y-m-d H:i:s', time());
                    $update['day'] = date('Y-m-d', strtotime($daySting));
                    $update['month'] = date('m', strtotime($daySting));
                    $update['year'] = date('Y', strtotime($daySting));
                    SupplierYeji::insert($update);

                } else {
                    $update['updated_at'] = date('Y-m-d H:i:s', time());
                    SupplierYeji::where(['supplier_id' => $supplierId])
                        ->where('day', $daySting)
                        ->where('type', MchYeji::TYPE_DAIFU)
                        ->update($update);
                }
            }


        }
    }
}
