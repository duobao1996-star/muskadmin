<?php

namespace app\admin\controller;

class AdminActionLog extends AdminBase
{

    public function index()
    {
        $params = [
            // 页码
            'page'         => $this->request->param('page', 1),
            'admin_id'      => $this->request->param('admin_id', null),
            'mch_id'       => $this->request->param('mch_id', null),
            'data'       => $this->request->param('data', null),
            'name'       => $this->request->param('name', null),
            'page_size'    => $this->request->param('limit', 10),
        ];
        $eqKeyList = [
            'admin_id',
            'mch_id',
        ];
        foreach ($eqKeyList as $key => $value) {

            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        if (!empty($params['data'])) {
           $this->model =$this->model->where('data', 'like', "%".$params['data']."%");
        }
        if (!empty($params['name'])) {
           $this->model = $this->model->where('name', 'like', "%".$params['name']."%");
        }

        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $orderList = $this->model->field($field)
            ->order('id desc')
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    protected function initialize()
    {
        parent::initialize();
        $this->model = new \app\model\AdminActionLog();
    }

}
