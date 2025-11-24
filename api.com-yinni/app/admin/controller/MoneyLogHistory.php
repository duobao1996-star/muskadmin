<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\Config;
use app\model\Download;

class MoneyLogHistory extends AdminBase
{

    public function index()
    {

        $params = [
            // 页码
            'page'         => $this->request->param('page', 1),
            'name'         => $this->request->param('name', null),
            'page_size'    => $this->request->param('limit', 10),
            'order_num'    => $this->request->param('order_num', null),
            'out_trade_no' => $this->request->param('out_trade_no', null),
            'type'         => $this->request->param('type', null),
            'direction'    => $this->request->param('direction', null),
            'mch_id'       => $this->request->param('mch_id', null),
            'created_at'   => $this->request->param('created_at', null),
        ];
        $params = array_filter($params);

        $this->model = $this->model->with([
            'mch' => function ($query) {
                $query->withField('id,name');
            }
        ]);
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }
        //        带商户ID条件
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的历史资金流水
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where('mch_id', '=', $mchChild->mch_id);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where('mch_id', '=', -1);
            }
        }

        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $mchIds[] = $this->mch_id;
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }


        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'type',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }
        if (!empty($params['direction'])) {
            if ($params['direction'] > 0) {
                $this->model = $this->model->where('action_money', '>', 0);
            }
            if ($params['direction'] < 0) {
                $this->model = $this->model->where('action_money', '<', 0);
            }

        }
        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        }

        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $orderList = $this->model->field($field)
            ->order('id desc')
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ],true)
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    public function dealDataList($list)
    {
        foreach ($list as $k => $v) {
            $list[$k]['type_name'] = \app\model\MoneyLog::getTypeName($v['type']);
            $list[$k]['mch_name'] = $v['mch']['name'];
        }
        return $list;
    }

    public function logExport()
    {

        $params = [
            // 页码
            'page'         => $this->request->param('page', 1),
            'name'         => $this->request->param('name', null),
            'page_size'    => $this->request->param('limit', 10),
            'order_num'    => $this->request->param('order_num', null),
            'out_trade_no' => $this->request->param('out_trade_no', null),
            'type'         => $this->request->param('type', null),
            'direction'    => $this->request->param('direction', null),
            'mch_id'       => $this->request->param('mch_id', null),
            'created_at'   => $this->request->param('created_at', null),
            
            'password'     => $this->request->param('password', null),
            'history'     => $this->request->param('history', null),
        ];
        $params = array_filter($params);
        $rule = [
            "password" => 'require',
        ];
        $message = [

        ];
//        基础数据验证
        $this->validate($params, $rule, $message);

        // 强制验证密码
        $passWordRes = $this->checkPassword($params['password']);
        if (!$passWordRes) {
            return json(makeErrorData([], '密码错误'));
        }
        unset($params['password']);


        $this->model = $this->model->with([
            'mch' => function ($query) {
                $query->withField('id,name');
            }
        ]);
        
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }
        
        
        if (!empty($params['created_at'])) {
            if (strtotime($params['created_at'][1]) - strtotime($params['created_at'][0]) > 15 * 86400) {
                //                如果按商户ID  活平台ID查询 不限制
                if (empty($params['order_num']) && empty($params['out_trade_no'])) {
                    return json(makeErrorData([], '查询日期跨度不能大于15天'));
                }
            } else {
                $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
            }
        } else {
            if (empty($params['order_num']) && empty($params['out_trade_no'])) {
                return json(makeErrorData([], '导出日期条件不能为空'));
            }
        }
        
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }
        //        带商户ID条件
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
            $params['mch_id'] = $this->mch_id;
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的历史资金流水
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where('mch_id', '=', $mchChild->mch_id);
                $params['mch_id'] = $mchChild->mch_id;
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where('mch_id', '=', -1);
            }
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $mchIds[] = $this->mch_id;
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }

        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'type',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        if (!empty($params['direction'])) {
            if ($params['direction'] > 0) {
                $this->model = $this->model->where('action_money', '>', 0);
            }
            if ($params['direction'] < 0) {
                $this->model = $this->model->where('action_money', '<', 0);
            }

        }
        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        }
        $count = $this->model->count();
        if ($count > 200000) {
            return json(makeErrorData([], '当前导出的数量超出200000条，很抱歉无法为您提供该条件的下载服务'));
        }
        if ($count > 1000) {
            $mchId = $this->mch_id;
            if ($this->isAdmin() ) {
                $mchId = $this->admin_id;
            }
            $title = uniqid().'资金明细' . date('Y年m月d日H时i分') . '.xlsx';
            // 如果是管理员，从数据库读取真实的role，否则使用JWT中的role
            $roleForLog = $this->role;
            if ($this->isAdmin()) {
                $roleForLog = Admin::getRoleById($this->admin_id);
            }
            Download::addLog($mchId, $roleForLog, Download::TYPE_ZIJIN, $params, $title);
            return json(makeErrorData([], '当前导出的数量超出1000条，稍后前往下载中心查看下下载'));
        }

        $field = '*';
        $orderList = $this->model->field($field)
            ->order('id desc')
            ->paginate([
                'page'      => 1,
                'list_rows' => 10000
            ])
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return $this->makeExcel($orderList['data']);
    }


    public static function makeExcel($data, $filePath = null)
    {

        $title = '资金明细' . date('Y年m月d日H时i分');
//            $data = [];//自己组装数据，可以有其它字段，使用字段根据下面配置字段来
        return excelExport(
            $title,
            [
                [$title],
                [
                    '序号',
                    '商户号',
                    '商户名称',
                    '类型',
                    '发生前',
                    '发生金额',
                    '发生后',
                    '商户订单号',
                    '平台订单号',
                    '时间',
                    '备注',
                ]
            ],
            $data,
            [

                'id',
                'mch_id',
                'mch_name',
                'type_name',
                'before_money',
                'action_money',
                'after_money',
                'order_num',
                'out_trade_no',
                'created_at',
                'remark'
            ],
            ['A1:L1'],
            [],
            ['principal'],
            false,
            [
                'id',
                'mch_id',
                'mch_name',
                'order_num',
                'out_trade_no',
                'passageway_name',
                'total_fee',
                'mch_income',
                'status_name',
                'order_at',
                'pay_at',
                'notice_at'
            ], $filePath
        );

    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub
        $this->model = new \app\model\MoneyLogHistory();
    }
}