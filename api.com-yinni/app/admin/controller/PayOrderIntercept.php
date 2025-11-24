<?php

namespace app\admin\controller;

class PayOrderIntercept extends AdminBase
{

//    发送拦截预警
    public function sendIntercept()
    {
        $params = [
            // 页码
            'id' => $this->request->param('id', 1),
        ];
        $orderData = \app\model\PayOrder::where(['id' => $params['id']])->findOrEmpty();
        if (!$orderData->isEmpty()) {
            if ($orderData->status != 1) {
                return json(makeErrorData([], '当前订单状态无法补发'));
            }
            //                执行预警动作
            $orderData = $orderData->toArray();
            \app\api\logic\PayOrderIntercept::intercept($orderData);
            return json(makeSuccessData([], '发送成功'));
        } else {
            return json(makeErrorData([], '参数错误'));
        }

    }


}
