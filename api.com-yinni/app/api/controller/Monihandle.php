<?php

namespace app\api\controller;

use app\BaseController;

class Monihandle extends BaseController
{
    /**
     * 模拟支付成功逻辑
     */
    public function pay()
    {
        $params = [
            'id' => $this->request->param('id', null),

        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);

        $model = new \app\model\Order();

        $info = $model->where('id', $params['id'])->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], 'Order not found'));
        }

        \app\model\Order::paySuccess($params['id'], "付款成功");

        return json(makeSuccessData([], 'Notification successful'));

    }

}
