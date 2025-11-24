<?php

namespace app\api\controller;

use app\model\PayOrder;
use app\model\PlatformYeji;

class Pyeji
{


    private $okStatus = [
        \app\model\Order::STATUS_PAYED,
        \app\model\Order::STATUS_FINISH,
    ];

    public function auto($dayList = null)
    {
        // 如果没有传入 dayList 参数，默认生成昨天和今天的数据（保持向后兼容）
        if ($dayList === null) {
            $dayList = [
                0,
                1
            ];
        }
        // 如果传入的是单个数字，转换为数组
        elseif (!is_array($dayList)) {
            $dayList = [(int)$dayList];
        }

        foreach ($dayList as $item) {
            $day = $item;
            $this->daishou($day);
            $this->daifu($day);

        }
    }

    private function daishou($day)
    {
        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $update = [];
        $update['money'] = \app\model\Order::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('total_fee');
        $update['order_number'] = \app\model\Order::whereDay('created_at', $daySting)->count();
        $update['order_ok_number'] = \app\model\Order::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->count();
        if (bccomp($update['money'], '0', 6) > 0) {
            $update['mch_cost'] = \app\model\Order::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('mch_cost');
            $update['channel_cost'] = \app\model\Order::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('channel_cost');

            $update['profit'] = \app\model\Order::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('profit');

            $tempInfo = PlatformYeji::where('day', $daySting)->where('type', PlatformYeji::TYPE_DAISHOU)->findOrEmpty();

            if ($tempInfo->isEmpty()) {
                $update['type'] = PlatformYeji::TYPE_DAISHOU;
                $update['created_at'] = date('Y-m-d H:i:s', time());
                $update['day'] = date('Y-m-d', strtotime($daySting));
                $update['month'] = date('m', strtotime($daySting));
                $update['year'] = date('Y', strtotime($daySting));
                PlatformYeji::insert($update);

            } else {
                $update['updated_at'] = date('Y-m-d H:i:s', time());
                PlatformYeji::where('day', $daySting)->where('type', PlatformYeji::TYPE_DAISHOU)->update($update);
            }
        }
    }

    private function daifu($day)
    {

        $daySting = date('Y-m-d', (time() - 86400 * $day));

        $update = [];
        // 使用 IFNULL 处理 order_fee 为 NULL 的情况，优先使用 order_fee，如果为 NULL 则使用 total_fee
        $update['money'] = PayOrder::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum(\think\facade\Db::raw('IFNULL(order_fee, total_fee)'));
        $update['order_number'] = PayOrder::whereDay('created_at', $daySting)->count();
        $update['order_ok_number'] = PayOrder::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->count();

        // 修复：处理 sum() 返回 null、0、空字符串等情况，确保 money 始终是字符串类型的数值
        if ($update['money'] === null || $update['money'] === '' || $update['money'] === 0 || $update['money'] === '0') {
            $update['money'] = '0';
        } else {
            // 确保 money 是字符串类型
            $update['money'] = (string)$update['money'];
        }

        // 调试日志
        $bccompResult = bccomp($update['money'], '0', 6);
        \think\facade\Log::info('平台代付业绩调试 - day=' . $day . ', daySting=' . $daySting);
        \think\facade\Log::info('平台代付业绩调试 - money=' . var_export($update['money'], true) . ', money类型=' . gettype($update['money']));
        \think\facade\Log::info('平台代付业绩调试 - order_number=' . $update['order_number'] . ', order_ok_number=' . $update['order_ok_number']);
        \think\facade\Log::info('平台代付业绩调试 - okStatus=' . json_encode($this->okStatus));
        \think\facade\Log::info('平台代付业绩调试 - bccomp结果=' . var_export($bccompResult, true) . ', 是否大于0=' . ($bccompResult > 0 ? '是' : '否'));

        if ($bccompResult > 0) {
            $update['mch_cost'] = PayOrder::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('mch_cost');


            $update['channel_cost'] = PayOrder::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('channel_cost');

            $update['profit'] = PayOrder::whereIn('status', $this->okStatus)->whereDay('created_at', $daySting)->sum('profit');

            $tempInfo = PlatformYeji::where('day', $daySting)->where('type', PlatformYeji::TYPE_DAIFU)->findOrEmpty();
            if ($tempInfo->isEmpty()) {
                $update['type'] = PlatformYeji::TYPE_DAIFU;
                $update['created_at'] = date('Y-m-d H:i:s', time());
                $update['day'] = date('Y-m-d', strtotime($daySting));
                $update['month'] = date('m', strtotime($daySting));
                $update['year'] = date('Y', strtotime($daySting));
                PlatformYeji::insert($update);
            } else {
                $update['updated_at'] = date('Y-m-d H:i:s', time());
                PlatformYeji::where('day', $daySting)->where('type', PlatformYeji::TYPE_DAIFU)->update($update);
            }
        }


    }

}
