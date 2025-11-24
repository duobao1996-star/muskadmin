<?php

namespace app\admin\controller;

use app\common\service\JwtAuth;
use app\model\Admin;
use app\model\Config;
use app\model\Download;
use think\facade\Queue;


class OrderExport extends AdminBase
{

    public function index()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('order_export');
        
        $params = [
            // 页码
            'page'               => $this->request->param('page', 1),
            'page_size'          => $this->request->param('limit', 10),
            'order_num'          => $this->request->param('order_num', null),
            'out_trade_no'       => $this->request->param('out_trade_no', null),
            'created_at'         => $this->request->param('created_at', null),
            'pay_at'             => $this->request->param('pay_at', null),
            'status'             => $this->request->param('status', null),
            'passageway_id'      => $this->request->param('passageway_id', null),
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
        unset($params['password']);

        if (empty($params['history'])) {
            $this->model = new \app\model\Order();
        } else {
            $this->model = new \app\model\OrderHistory();
        }


        $this->model = $this->model->with([
            'passageway'     => function ($query) {
                $query->withField('id,name,type_id');
            },
            'passagewayType' => function ($query) {
                $query->withField('id,name');
            },
            'mch'            => function ($query) {
                $query->withField('id,name');
            }
        ]);
        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $this->model = $this->model->where('status', '=', 0);
        }

        $eqKeyList = [
            'order_num',
            'out_trade_no',
            'passageway_id',
            'status',
            'passageway_type_id',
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
        if (!empty($params['pay_at'])) {
            $this->model = $this->model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
        }


        $field = 'id,mch_id,order_num,out_trade_no,passageway_id,passageway_type_id,total_fee,mch_income,status,order_at,pay_at,notice_at';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;


        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['mch_id' => $mchId]);
            $params['mch_id'] = $mchId;
        }
        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $mchIds[] = $this->mch_id;
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }

        $count = $this->model->count();
        if ($count > 1000000) {
            return json(makeErrorData([], '当前导出的数量超出1000000条，很抱歉无法为您提供该条件的下载服务'));
        }
        // 修改：只有大于1000条才走队列，小数据量直接导出
        if ($count > 1000) {
            $mchId = $this->mch_id;
            if ($this->isAdmin()) {
                $mchId = $this->admin_id;
            }
            
            $lastTime = Download::where('mch_id', $mchId)
                ->order('id', 'desc')
                ->value('created_at');
            if (time() - strtotime($lastTime) < 60) {
                $nextDealTime = date('Y-m-d H:i:s', strtotime($lastTime) + 60);
                return json(makeErrorData([], '请合理使用下载服务,' . $nextDealTime . '分钟后重试'));
            }



            $title = uniqid().'代收订单' . date('Y年m月d日H时i分') . '.xlsx';
            // 如果是管理员，从数据库读取真实的role，否则使用JWT中的role
            $roleForLog = $this->role;
            if ($this->isAdmin()) {
                $roleForLog = Admin::getRoleById($this->admin_id);
            }
            $downloadId = Download::addLog($mchId, $roleForLog, Download::TYPE_DAISHOU, $params, $title);
            
            // 推送导出任务到队列
            Queue::push('app\job\ExportTask', ['download_id' => $downloadId], 'ExportTask');
            
            return json(makeErrorData([], '稍后前往下载中心查看下载'));
        }

        // 预加载通道类型列表，用于备用查询
        $passagewayTypeList = \app\model\PassagewayType::column('name', 'id');

        $orderList = $this->model->field($field)->order('id desc')->paginate([
                'page'      => 1,
                'list_rows' => 10000
            ])->each(function ($item, $key) use ($passagewayTypeList) {
                $item->status_name = \app\model\Order::getStatusName($item->status);
                $item->mch_name = $item->mch->name;
                if ($item->passageway) {
                    $item->passageway_name = $item->passageway->name;
                } else {
                    $item->passageway_name = '';
                }
                
                // 优先使用关联关系，如果不存在则通过passageway_type_id或passageway->type_id查询
                if (isset($item->passagewayType) && !empty($item->passagewayType->name)) {
                    $item->passageway_type_name = $item->passagewayType->name;
                } else {
                    // 获取通道类型ID的多种方式
                    $passagewayTypeId = null;
                    
                    // 方法1：直接从 passageway_type_id 字段获取
                    $typeIdValue = $item->passageway_type_id ?? null;
                    if ($typeIdValue !== null && $typeIdValue !== '' && $typeIdValue !== 0) {
                        $passagewayTypeId = (int)$typeIdValue;
                    }
                    // 方法2：如果 passageway_type_id 为空，通过 passageway->type_id 获取
                    elseif (isset($item->passageway) && !empty($item->passageway->type_id)) {
                        $passagewayTypeId = (int)$item->passageway->type_id;
                    }
                    
                    // 根据通道类型ID获取名称
                    if ($passagewayTypeId !== null && $passagewayTypeId > 0) {
                        if (isset($passagewayTypeList[$passagewayTypeId])) {
                            $item->passageway_type_name = $passagewayTypeList[$passagewayTypeId];
                        } elseif (isset($passagewayTypeList[(string)$passagewayTypeId])) {
                            $item->passageway_type_name = $passagewayTypeList[(string)$passagewayTypeId];
                        } else {
                            $item->passageway_type_name = '';
                        }
                    } else {
                        $item->passageway_type_name = '';
                    }
                }
            })->toArray();
            
        $countInfo = [];
        $countInfo['total'] = $orderList['total'];
        $countInfo['sum_cost'] = $this->model->sum('mch_cost');
        $countInfo['total_fee'] = $this->model->sum('total_fee');
        $orderList['count'] = $countInfo;
        $orderList['data'] = array_values($orderList['data']);

        // 关键修复：确保 passageway_type_name 在 toArray() 后仍然存在
        // ThinkPHP 的 toArray() 可能不会包含动态添加的属性，需要手动处理
        foreach ($orderList['data'] as $index => &$item) {
            // 如果 passageway_type_name 不存在或为空，重新计算
            if (!isset($item['passageway_type_name']) || $item['passageway_type_name'] === '') {
                // 优先使用关联关系（toArray 后变成数组）
                if (isset($item['passagewayType']['name']) && !empty($item['passagewayType']['name'])) {
                    $item['passageway_type_name'] = $item['passagewayType']['name'];
                } 
                // 如果关联关系不存在，通过 passageway_type_id 查询
                else {
                    // 直接访问字段值，不依赖 isset
                    $typeIdValue = $item['passageway_type_id'] ?? null;
                    if ($typeIdValue !== null && $typeIdValue !== '' && $typeIdValue !== 0) {
                        $typeId = (int)$typeIdValue;
                        
                        // 尝试直接使用 passageway_type_id 作为键
                        if (isset($passagewayTypeList[$typeId])) {
                            $item['passageway_type_name'] = $passagewayTypeList[$typeId];
                        }
                        // 尝试字符串键（兼容性处理）
                        elseif (isset($passagewayTypeList[(string)$typeId])) {
                            $item['passageway_type_name'] = $passagewayTypeList[(string)$typeId];
                        } else {
                            $item['passageway_type_name'] = '';
                        }
                    } else {
                        $item['passageway_type_name'] = '';
                    }
                }
            }
        }
        unset($item); // 释放引用

        if ($this->isAdmin()) {
            return $this->makeExcelForAdmin($orderList['data']);
        } else {
            return $this->makeExcel($orderList['data']);
        }

    }

    public static function makeExcel($data, $filePath = '')
    {

        $title = '代收订单' . date('Y年m月d日H时i分');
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
                '入账金额',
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
            'passageway_type_name',
            'total_fee',
            'mch_income',
            'status_name',
            'order_at',
            'pay_at',
            'notice_at'
        ], ['A1:L1'], [], ['principal'], false, [
            'id',
            'mch_id',
            'mch_name',
            'order_num',
            'out_trade_no',
            'passageway_type_name',
            'total_fee',
            'mch_income',
            'status_name',
            'order_at',
            'pay_at',
            'notice_at'
        ], $filePath);

    }

    public static function makeExcelForAdmin($data, $filePath = '')
    {

        $title = '代收订单' . date('Y年m月d日H时i分');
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
                    '入账金额',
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
                 'passageway_name',
                'total_fee',
                'mch_income',
                'status_name',
                'order_at',
                'pay_at',
                'notice_at'
            ], ['A1:L1'], [], ['principal'], false, [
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
            ], $filePath);

    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\Order();
    }

}
