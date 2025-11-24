<?php

namespace app\admin\controller;

class Mchapp extends AdminBase
{

    public function index()
    {
        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'name' => $this->request->param('name', null),
            'page_size' => $this->request->param('limit', 10),
        ];
        $model = new \app\model\Mchapp();
        if (!empty($params['name'])) {
            $model =$model ->where('name', 'like', '%' . $params['name'] . '%');
        }

        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;


        $orderList = $model->field($field)
            ->order('id desc')
            ->paginate(['page' => $page, 'list_rows' => $limit])
            ->toArray();
        return json(makeSuccessData($orderList));
    }
}
