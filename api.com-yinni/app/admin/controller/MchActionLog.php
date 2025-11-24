<?php

namespace app\admin\controller;

class MchActionLog extends AdminBase
{


    public function index()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('action_log_view');
        
        $params = [
            // 页码
            'page'         => $this->request->param('page', 1),
            'mch_id'       => $this->request->param('mch_id', null),
            'data'       => $this->request->param('data', null),
            'name'       => $this->request->param('name', null),
            'page_size'    => $this->request->param('limit', 10),
        ];
        
        // 权限过滤
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的操作日志
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where('mch_id', '=', $mchChild->mch_id);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where('mch_id', '=', -1);
            }
        }
        
        $eqKeyList = [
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
        $this->model = new \app\model\MchActionLog();
    }

}
