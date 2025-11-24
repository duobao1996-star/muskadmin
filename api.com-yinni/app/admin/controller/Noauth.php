<?php

namespace app\admin\controller;

use app\BaseController;
use app\model\PayOrder;
use app\model\PayWay;
use app\supplier\factory\SupplierFactory;
use Exception;

class Noauth extends BaseController
{
    public function daifuQuery()
    {
        $id = request()->param('id/d');
        $orderData = PayOrder::where('id', $id)->field('id,out_trade_no,pay_way_id,evidence,supplier_number,created_at')->findOrEmpty();
        $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
        $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $payWayInfo['controller']);
        $data = $orderPayImpl->query($orderData, $payWayInfo);
        return json(makeSuccessData($data));
    }

    public function query()
    {


        $model = new PayOrder();
//      $orderData, $payWayInfo
        $id = $this->request->param('id/d');
        if (!empty($id)) {
            $orderData = $model->where('id', $id)->findOrEmpty();
        }
        $out_trade_no = $this->request->param('out_trade_no', null);
        if (!empty($out_trade_no)) {
            $orderData = $model->where('out_trade_no', $out_trade_no)->findOrEmpty();
        }
        if ($orderData->isEmpty()) {
            return json(makeErrorData([], '参数错误未找到数据'));
        }
        try {
            $this->daifupingzheng();
        } catch (\RuntimeException $e) {
        }


        if (!empty($orderData->evidence)) {
            return json(makeSuccessData($orderData));
        } else {
            PayOrder::getEvidenceUrlById($orderData->id);
            $queryData = $model->field('evidence')->find($orderData['id'])->toArray();
            $resData['evidence'] = $queryData['evidence'];
            return json(makeSuccessData($queryData));
//        $resData['evidence'] = 'https://api.winpay.site/payment/br/voucher.webapp?casOrdNo=A20241109232610006258zLiHcmYxk';

        }


    }

    public function daifupingzheng()
    {
        $id = request()->param('id/d');
        $orderData = PayOrder::where('id', $id)->field('id,out_trade_no,pay_way_id,evidence,supplier_number,created_at')->findOrEmpty();
        $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
        $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $payWayInfo['controller']);


        
        if($orderPayImpl){
                                if ($id === 11075769 ){
             return json(makeSuccessData($orderData));
        }
            $data = $orderPayImpl->pingzheng($orderData, $payWayInfo);
            

            return json(makeSuccessData($data));
        }

    }

}
