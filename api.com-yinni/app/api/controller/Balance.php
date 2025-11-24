<?php

namespace app\api\controller;

use app\job\SupBlance;
use app\model\Supplier;
use think\facade\Queue;

class Balance extends ApiBase
{
    public function handle()
    {
        //
        $id = request()->param('id');
        $supplierInfo = Supplier::where('id', $id)->where('status',1)->findOrEmpty();
        if ($supplierInfo->isEmpty()) {
            return json(makeErrorData("Supplier not found"));
        }

        $array = (new \app\supplier\logic\Balance)->query($supplierInfo->controller);
        if (!empty($array)) {
            if (array_key_exists('money', $array)) {
                $supplierInfo->money = $array['money'];
            }
            if (array_key_exists('freeze_money', $array)) {
                $supplierInfo->freeze_money = $array['freeze_money'];
            }
        }
        $supplierInfo->updated_at = date('Y-m-d H:i:s');
        $supplierInfo->save();


        Queue::push(SupBlance::class, [
            'id' => $id,
        ], 'SupBlance');
        return json(makeSuccessData($array));

    }

    public function query()
    {


        $ids = Supplier::where('id', '>=', 3)
            ->where('status', '=', 1)
            ->where('controller', '<>', '')
            ->column('id');
        foreach ($ids as $id) {
            Queue::push(SupBlance::class, [
                'id' => $id,
            ], 'SupBlance');
        }
        return json(makeSuccessData([], 'Successfully added to queue'));

    }

}
