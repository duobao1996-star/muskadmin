<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use app\tgbot\logic\Action;

class Passageway extends AdminBase
{
    public function index()
    {
        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'name' => $this->request->param('name', null),
            'status' => $this->request->param('status', null),
            'type_id' => $this->request->param('type_id', null),
            'page_size' => $this->request->param('limit', 10),
        ];
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }

        $eqKeyList = [
            'status',
            'type_id',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }


        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $orderList = $this->model->field($field)
            ->order([
                'status',
                'id' => 'desc'
            ])
            ->paginate([
                'page' => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    public function dealDataList($orderList)
    {

        $typeList = \app\model\PassagewayType::column('name', 'id');

        foreach ($orderList as &$item) {
            $item['type_name'] = $typeList[$item['type_id']];

//            $item['count'] = [
//                'day_sum_number'  => (new \app\model\Order())->where('passageway_id', $item['id'])->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
//                    ->count(),
//
//                'day_ok_number'   => (new \app\model\Order())->where('passageway_id', $item['id'])->whereIn('status', [\app\model\Order::STATUS_PAYED,\app\model\Order::STATUS_FINISH])->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))->count(),
//                'hour_sum_number' => (new \app\model\Order())->where('passageway_id', $item['id'])->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))->count(),
//                'hour_ok_number'  => (new \app\model\Order())->where('passageway_id', $item['id'])->whereIn('status', [\app\model\Order::STATUS_PAYED,\app\model\Order::STATUS_FINISH])->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))->count(),
//            ];
//            if ($item['count']['day_sum_number'] > 0) {
//                $item['count']['day_lv'] = $item['count']['day_ok_number'] / $item['count']['day_sum_number'] * 100;
//
//            } else {
//                $item['count']['day_lv'] = 0;
//            }
//
//            if ($item['count']['hour_sum_number'] > 0) {
//                $item['count']['hour_lv'] = $item['count']['hour_ok_number'] / $item['count']['hour_sum_number'] * 100;
//            } else {
//                $item['count']['hour_lv'] = 0;
//            }
//            $item['count']['day_lv'] = sprintf('%.2f%%', $item['count']['day_lv']);
//            $item['count']['hour_lv'] = sprintf('%.2f%%', $item['count']['hour_lv']);


            $item['count'] = [
                'day_sum_number' => 0,

                'day_ok_number' => 0,
                'hour_sum_number' => 0,
                'hour_ok_number' => 0,
            ];
            if ($item['count']['day_sum_number'] > 0) {
                $item['count']['day_lv'] = $item['count']['day_ok_number'] / $item['count']['day_sum_number'] * 100;

            } else {
                $item['count']['day_lv'] = 0;
            }

            if ($item['count']['hour_sum_number'] > 0) {
                $item['count']['hour_lv'] = $item['count']['hour_ok_number'] / $item['count']['hour_sum_number'] * 100;
            } else {
                $item['count']['hour_lv'] = 0;
            }
            $item['count']['day_lv'] = sprintf('%.2f%%', $item['count']['day_lv']);
            $item['count']['hour_lv'] = sprintf('%.2f%%', $item['count']['hour_lv']);

        }


        return $orderList;
    }

    public function countInfo()
    {
        $id = $this->request->param('id');
        $dayStart = date('Y-m-d 00:00:00', time());


        $item['count'] = [
            'day_sum_number' => (new \app\model\Order())->where('passageway_id', $id)
                ->where('created_at', '>', $dayStart)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),

            'day_ok_number' => (new \app\model\Order())->where('passageway_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->where('created_at', '>', $dayStart)
                ->count(),
            'hour_sum_number' => (new \app\model\Order())->where('passageway_id', $id)
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3900))
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
            'hour_ok_number' => (new \app\model\Order())->where('passageway_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3900))
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
        ];
        if ($item['count']['day_sum_number'] > 0) {
            $item['count']['day_lv'] = $item['count']['day_ok_number'] / $item['count']['day_sum_number'] * 100;

        } else {
            $item['count']['day_lv'] = 0;
        }

        if ($item['count']['hour_sum_number'] > 0) {
            $item['count']['hour_lv'] = $item['count']['hour_ok_number'] / $item['count']['hour_sum_number'] * 100;
        } else {
            $item['count']['hour_lv'] = 0;
        }
        $item['count']['day_lv'] = sprintf('%.2f%%', $item['count']['day_lv']);
        $item['count']['hour_lv'] = sprintf('%.2f%%', $item['count']['hour_lv']);

        return json(makeSuccessData($item, '成功'));

    }

    public function add()
    {        // 获取参数
        $params = [
            'id' => $this->request->param('id', null),
            'name' => $this->request->param('name', ''),
            'type_id' => $this->request->param('type_id', ''),
            'weight' => $this->request->param('weight', 1),
            'status' => $this->request->param('status', null),
            'income_type' => $this->request->param('income_type', ''),
            'income_value' => $this->request->param('income_value', ''),
            'cost_rate' => $this->request->param('cost_rate', ''),
            'withdraw_cost_type' => $this->request->param('withdraw_cost_type', ''),
            'withdraw_cost_value' => $this->request->param('withdraw_cost_value', ''),
            'supplier_id' => $this->request->param('supplier_id', ''),
            'password' => $this->request->param('password', ''),
            'cost_type' => $this->request->param('cost_type', 1),
            'cost_money' => $this->request->param('cost_money', null),
            'extend_cost' => $this->request->param('extend_cost', 0),
        ];
        $rule = [
            "name" => 'require',
            "type_id" => 'require|gt:0',
            "weight" => 'require',
            "status" => 'require|in:1,2',
            "income_type" => 'require',
            "income_value" => 'require',
            "cost_rate" => 'require',
            "withdraw_cost_type" => 'require|in:1,2',
            "withdraw_cost_value" => 'require',
            "supplier_id" => 'require|gt:0',
            'password|密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);

        if ($params['income_type'] === \app\model\Passageway::INCOME_TYPE_1) {
//            用竖线切割
            $tempArray = explode("|", $params['income_value']);
            foreach ($tempArray as $item) {
//                return json(makeErrorData(is_numeric($item), '请核实收款金额与收款方式是否正确'));
                if (!is_numeric($item)) {
                    return json(makeErrorData([], '请核实收款金额与收款方式是否正确#1'));
                }
            }
        }
        if ($params['income_type'] === \app\model\Passageway::INCOME_TYPE_2) {
            $tempArray = explode("-", $params['income_value']);
            if (count($tempArray) !== 2) {
                return json(makeErrorData([], '区间金额配置错误#2'));
            }
            foreach ($tempArray as $item) {
                if (!is_numeric($item)) {
                    return json(makeErrorData([], '请核实收款金额与收款方式是否正确#3'));
                }
            }
        }

//        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        unset($params['password']);

        if (!empty($params['id']) && $params['id'] > 0) {
            $this->checkActionAdminId();
//            $this->checkSuperAdmin();
//            $this->checkAdminGoogleCode($params['google_code']);
            unset($params['google_code']);
            $temp = $this->model->where('id', $params['id'])
                ->update($params);
            AdminActionLog::addLog(0, $this->admin_id, '修改代收通道配置', json_encode($params));


            try {
                $tgMessage = '管理员: ' . $this->admin_id . " 修改代收通道配置" . PHP_EOL;
                $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
                Action::sendYuJinMessage($tgMessage, $this->admin_id);

            } catch (\Exception $e) {
            }
            return json(makeSuccessData([], '修改成功'));

        } else {
            $temp = $this->model->where('name', $params['name'])
                ->find();
            if ($temp) {
                return json(makeErrorData([], '通道名称已存'));
            }
            $params['created_at'] = date('Y-m-d H:i:s');
            $temp = $this->model->save($params);
            AdminActionLog::addLog(0, $this->admin_id, "新增代收通道", json_encode($params));
            return json(makeSuccessData($temp, '添加成功'));
        }
    }

    public function batchEdit()
    {
        // 获取参数
        $params = request()->param();
        $rule = [
            "passageway_ids" => 'require|array',
            "config" => 'require|array',
            "google_code|谷歌验证" => 'require',
        ];
        $message = [
            "passageway_ids" => '通道ID列表不能为空',
            "config" => '配置信息不能为空',
            "google_code" => '谷歌验证码不能为空',
        ];
        
        // 基础数据验证
        $this->validate($params, $rule, $message);
        
        $passagewayIds = $params['passageway_ids'];
        $config = $params['config'];
        $googleCode = $params['google_code'];
        
        // 验证谷歌验证码
        $this->checkAdminGoogleCode($googleCode);
        
        // 验证通道ID
        if (empty($passagewayIds) || !is_array($passagewayIds)) {
            throw new \app\exception\ApiValidateException('通道ID列表不能为空');
        }
        
        // 过滤空值，只保留有值的配置项
        $config = array_filter($config);
        
        // 如果没有配置项需要更新，直接返回
        if (empty($config)) {
            return json(makeSuccessData([], '没有需要更新的配置项'));
        }
        
        // 验证收入类型和收入值（仅当两个字段都存在时验证）
        if (isset($config['income_type']) && isset($config['income_value'])) {
            if ($config['income_type'] === \app\model\Passageway::INCOME_TYPE_1) {
                // 固定金额，用竖线切割
                $tempArray = explode("|", $config['income_value']);
                foreach ($tempArray as $value) {
                    if (!is_numeric($value) || $value <= 0) {
                        throw new \app\exception\ApiValidateException('固定金额必须为正数');
                    }
                }
            } else {
                // 区间范围，用横线切割
                $tempArray = explode("-", $config['income_value']);
                if (count($tempArray) !== 2) {
                    throw new \app\exception\ApiValidateException('区间范围格式错误，应为：最小值-最大值');
                }
                if (!is_numeric($tempArray[0]) || !is_numeric($tempArray[1]) || $tempArray[0] >= $tempArray[1]) {
                    throw new \app\exception\ApiValidateException('区间范围必须为有效数字且最小值小于最大值');
                }
            }
        }
        
        // 验证成本类型和成本值（仅当相关字段存在时验证）
        if (isset($config['cost_type'])) {
            if ($config['cost_type'] == 1) {
                // 按比例
                if (isset($config['cost_rate']) && (!is_numeric($config['cost_rate']) || $config['cost_rate'] < 0 || $config['cost_rate'] > 1)) {
                    throw new \app\exception\ApiValidateException('成本比例必须在0-1之间');
                }
            } else {
                // 按固定金额
                if (isset($config['cost_money']) && (!is_numeric($config['cost_money']) || $config['cost_money'] < 0)) {
                    throw new \app\exception\ApiValidateException('固定成本必须为非负数');
                }
            }
        }
        
        // 验证提现成本值（仅当相关字段存在时验证）
        if (isset($config['withdraw_cost_type']) && isset($config['withdraw_cost_value'])) {
            if ($config['withdraw_cost_type'] == 1) {
                // 按比例
                if (!is_numeric($config['withdraw_cost_value']) || $config['withdraw_cost_value'] < 0 || $config['withdraw_cost_value'] > 1) {
                    throw new \app\exception\ApiValidateException('提现成本比例必须在0-1之间');
                }
            } else {
                // 按固定金额
                if (!is_numeric($config['withdraw_cost_value']) || $config['withdraw_cost_value'] < 0) {
                    throw new \app\exception\ApiValidateException('提现固定成本必须为非负数');
                }
            }
        }
        
        // 验证其他字段
        if (isset($config['weight']) && (!is_numeric($config['weight']) || $config['weight'] <= 0)) {
            throw new \app\exception\ApiValidateException('权重必须为正数');
        }
        
        if (isset($config['status']) && !in_array($config['status'], [1, 2])) {
            throw new \app\exception\ApiValidateException('状态值无效');
        }
        
        $config['updated_at'] = date('Y-m-d H:i:s');
        
        // 批量更新
        $successCount = 0;
        $failCount = 0;
        $errors = [];
        
        foreach ($passagewayIds as $passagewayId) {
            try {
                // 检查通道是否存在
                $passageway = $this->model->find($passagewayId);
                if (!$passageway) {
                    throw new \Exception("通道ID {$passagewayId} 不存在");
                }
                
                // 更新通道信息
                $this->model->where('id', $passagewayId)->update($config);
                
                // 清除缓存
                \app\model\Passageway::getInfoById($passagewayId, true);
                
                $successCount++;
            } catch (\Exception $e) {
                $failCount++;
                $errors[] = "通道ID {$passagewayId}: " . $e->getMessage();
            }
        }
        
        // 记录操作日志
        AdminActionLog::addLog(0, $this->admin_id, '批量修改通道基本信息', json_encode([
            'passageway_ids' => $passagewayIds,
            'config' => $config,
            'success_count' => $successCount,
            'fail_count' => $failCount
        ]));
        
        $message = "批量更新完成，成功: {$successCount}，失败: {$failCount}";
        if (!empty($errors)) {
            $message .= "，错误信息: " . implode('; ', $errors);
        }
        
        return json(makeSuccessData([
            'success_count' => $successCount,
            'fail_count' => $failCount,
            'errors' => $errors
        ], $message));
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\Passageway();
    }
}
