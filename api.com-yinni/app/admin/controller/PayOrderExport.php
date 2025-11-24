<?php

namespace app\admin\controller;

use app\common\service\JwtAuth;
use app\model\Admin;
use app\model\Config;
use app\model\Download;
use think\facade\Queue;

class PayOrderExport extends AdminBase
{
    public function index()
    {
        // 检查子账户权限（代付订单导出权限继承自 pay_order_view，而 pay_order_view 继承自 order_view）
        $this->checkMchChildPermission('pay_order_view');

        if ($this->role == 'mch') {
            $cacheKey = 'mchdown:' . date('Ymd') . $this->mch_id;
            $num = cache($cacheKey);
            if ($num > 20) {
                return json(makeSuccessData([], '已达每日最大下载'));
            } else {
                cache($cacheKey, ++$num);
            }
        }
        $params = [
            // 页码
            'page'               => $this->request->param('page', 1),
            'page_size'          => $this->request->param('limit', 10),
            'order_num'          => $this->request->param('order_num', null),
            'out_trade_no'       => $this->request->param('out_trade_no', null),
            'created_at'         => $this->request->param('created_at', null),
            'pay_at'             => $this->request->param('pay_at', null),
            'status'             => $this->request->param('status', null),
            'pay_way_id'         => $this->request->param('pay_way_id', null),
            'passageway_type_id' => $this->request->param('passageway_type_id', null),
            'mch_id'             => $this->request->param('mch_id', null),
            'password'           => $this->request->param('password', null),
            'history'            => $this->request->param('history', null),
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
        if (empty($params['history'])) {
            $this->model = new \app\model\PayOrder();
        } else {
            $this->model = new \app\model\PayOrderHistory();
        }

        $this->model = $this->model->with([
            'mch'    => function ($query) {
                $query->withField('id,name');
            },
            'payway' => function ($query) {
                $query->withField('id,name,pay_way_type_id');
            },
        ]);
        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $this->model = $this->model->where('status', '=', 0);
        }
        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'pay_way_id',
            'status',
            'passageway_type_id',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
//
        if (empty($params['order_num']) && empty($params['out_trade_no']) && empty($params['created_at'])) {
            return json(makeErrorData([], '当前查询条件范围太大,请输入时间或单号'));
        }
        if (!empty($params['created_at'])) {
            if(strtotime($params['created_at'][1]) - strtotime($params['created_at'][0]) > 15*86400) {
                if (empty($params['order_num']) && empty($params['out_trade_no'])) {
                    return json(makeErrorData([], '导出日期跨度不能大于15天'));
                }
            }else {
                $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
            }
        } else{
            if (empty($params['order_num']) && empty($params['out_trade_no'])) {
                return json(makeErrorData([], '导出日期条件不能为空'));
            }
        }
        if (!empty($params['pay_at'])) {
            $this->model = $this->model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
        }

//
//        $field = '*';
        $field = 'id,mch_id,order_num,out_trade_no,pay_way_id,order_fee,total_fee,status,created_at,pay_at,notice_at';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;

        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['mch_id' => $mchId]);
            $params['mch_id'] = $mchId;
        }
        if ($this->role === 'mch_child') {
            // 子账户只能导出所属主商户的代付订单
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where(['mch_id' => $mchChild->mch_id]);
                $params['mch_id'] = $mchChild->mch_id;
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where(['mch_id' => -1]);
            }
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $mchIds[] = $this->mch_id;
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }
        $count = $this->model->count();
        if ($count > 200000) {
            return json(makeErrorData([], '当前导出的数量超出200000条，很抱歉无法为您提供该条件的下载服务'));
        }
        if ($count > 1000) {
            // 获取实际商户ID（用于下载记录）
            $mchIdForLog = $this->mch_id;
            if ($this->isAdmin()) {
                $mchIdForLog = $this->admin_id;
            } elseif ($this->role === 'mch_child') {
                // 子账户使用主商户ID记录下载日志
                $mchChild = \app\model\MchChild::find($this->mch_id);
                if ($mchChild && !empty($mchChild->mch_id)) {
                    $mchIdForLog = $mchChild->mch_id;
                }
            }
            
            $lastTime = Download::where('mch_id', $mchIdForLog)
                ->order('id', 'desc')
                ->value('created_at');
            if (time() - strtotime($lastTime) < 60) {
                $nextDealTime = date('Y-m-d H:i:s', strtotime($lastTime) + 60);
                return json(makeErrorData([], '请合理使用下载服务,' . $nextDealTime . '分钟后重试'));
            }
            
            $title = '代付订单' . date('Y年m月d日H时i分') . '.xlsx';
            // 如果是管理员，从数据库读取真实的role，否则使用JWT中的role
            $roleForLog = $this->role;
            if ($this->isAdmin()) {
                $roleForLog = Admin::getRoleById($this->admin_id);
            }
            $downloadId = Download::addLog($mchIdForLog, $roleForLog, Download::TYPE_DAIFU, $params, $title);
            
            // 推送导出任务到队列
            Queue::push('app\job\ExportTask', ['download_id' => $downloadId], 'ExportTask');
            
            return json(makeErrorData([], '当前导出的数量超出1000条，稍后前往下载中心查看下下载'));
        }

        // 获取所有通道类型信息
        $payWayTypeList = \app\model\PayWayType::column('name', 'id');

        $orderList = $this->model->field($field)->order('id desc')->paginate([
                'page'      => 1,
                'list_rows' => 10000
            ])->each(function ($item, $key) use ($payWayTypeList) {
                $item->status_name = \app\model\PayOrder::getStatusName($item->status);
                $item->mch_name = $item->mch->name;
                if ($item->payway) {
                    $item->payway_name = $item->payway->name;
                    // 添加通道类型名称
                    if (!empty($item->payway->pay_way_type_id) && isset($payWayTypeList[$item->payway->pay_way_type_id])) {
                        $item->payway_type_name = $payWayTypeList[$item->payway->pay_way_type_id];
                    } else {
                        $item->payway_type_name = '未知类型';
                    }
                } else {
                    $item->payway_name = '';
                    $item->payway_type_name = '';
                }

            })->toArray();


        $countInfo = [];
        $countInfo['total'] = $orderList['total'];
        $countInfo['sum_cost'] = $this->model->sum('mch_cost');
        $countInfo['total_fee'] = $this->model->sum('total_fee');
        $orderList['count'] = $countInfo;
        $orderList['data'] = array_values($orderList['data']);

        if ($this->isAdmin() ) {
            return $this->makeExcelForAdmin($orderList['data']);
        } else {
            return $this->makeExcel($orderList['data']);
        }

    }

    public static function makeExcel($data, $filePath = '')
    {

        $title = '代付订单' . date('Y年m月d日H时i分');
//            $data = [];//自己组装数据，可以有其它字段，使用字段根据下面配置字段来
        return excelExport($title, [
                [$title],
                [
                    '序号',
                    '商户号',
                    '商户名称',
                    '商户订单号',
                    '平台订单号',
                    '通道类型',
                    '订单金额',
                    '出账金额',
                    '状态',
                    '下单时间',
                    '支付时间',
                    '通知时间'
                ]
            ], $data, [
                'id',
                'mch_id',
                'mch_name',
                'order_num',
                'out_trade_no',
                'payway_type_name',
                'order_fee',
                'total_fee',
                'status_name',
                'created_at',
                'pay_at',
                'notice_at'
            ], ['A1:L1'], [], ['principal'], false, [
                'id',
                'mch_id',
                'mch_name',
                'order_num',
                'out_trade_no',
                'payway_type_name',
                'order_fee',
                'total_fee',
                'status_name',
                'created_at',
                'pay_at',
                'notice_at'
            ], $filePath);

    }

    public static function makeExcelForAdmin($data, $filePath = '')
    {

        $title = '代付订单' . date('Y年m月d日H时i分');
//            $data = [];//自己组装数据，可以有其它字段，使用字段根据下面配置字段来
        return excelExport($title, [
            [$title],
            [
                '序号',
                '商户号',
                '商户名称',
                '商户订单号',
                '平台订单号',
                 '通道',
                '订单金额',
                '出账金额',
                '状态',
                '下单时间',
                '支付时间',
                '通知时间'
            ]
        ], $data, [
            'id',
            'mch_id',
            'mch_name',
            'order_num',
            'out_trade_no',
             'payway_name',
            'order_fee',
            'total_fee',
            'status_name',
            'created_at',
            'pay_at',
            'notice_at'
        ], ['A1:L1'], [], ['principal'], false, [
            'id',
            'mch_id',
            'mch_name',
            'order_num',
            'out_trade_no',
            'payway_name',
            'order_fee',
            'total_fee',
            'status_name',
            'created_at',
            'pay_at',
            'notice_at'
        ], $filePath);

    }


    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        // 不在这里设置 model，让 index() 方法根据参数决定使用哪个模型
    }


}
