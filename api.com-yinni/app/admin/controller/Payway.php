<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use app\model\Passageway;
use app\tgbot\logic\Action;
use think\facade\Log;

class Payway extends AdminBase
{
    public function index()
    {
        $params = [
            // 页码
            'page'      => $this->request->param('page', 1),
            'name'      => $this->request->param('name', null),
            'status'    => $this->request->param('status', null),
            'page_size' => $this->request->param('limit', 10),
        ];
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }

        $eqKeyList = [
            'status',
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
                'page'      => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    public function dealDataList($orderList)
    {

        foreach ($orderList as &$item) {


            $item['count'] = [
                'day_sum_number'  => 0,
                'day_ok_number'   => 0,
                'hour_sum_number' => 0,
                'hour_ok_number'  => 0,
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

        $id = request()->param('id');

        $dayStart = date('Y-m-d 00:00:00', time());

        $item['count'] = [
            'day_sum_number' => (new \app\model\PayOrder())->where('pay_way_id', $id)
                ->where('created_at', '>', $dayStart)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),

            'day_ok_number'   => (new \app\model\PayOrder())->where('pay_way_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '>', $dayStart)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
            'hour_sum_number' => (new \app\model\PayOrder())->where('pay_way_id', $id)
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3900))
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
            'hour_ok_number'  => (new \app\model\PayOrder())->where('pay_way_id', $id)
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

        $params = request()->param();

        $rule = [
            "name"          => 'require',
            "income_type"   => 'require|in:1,2',
            "status"        => 'require|in:1,2',
            "cost_rate"     => 'require',
            "supplier_id"   => 'require|gt:0',
            "controller"    => 'require',
            'password|密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
        if (!empty($params)) {
            unset($params['count']);
        }
//        基础数据验证
        $this->validate($params, $rule, $message);

        if ($params['income_type'] === Passageway::INCOME_TYPE_1) {
//            用竖线切割
            $tempArray = explode("|", $params['income_value']);
            foreach ($tempArray as $item) {
//                return json(makeErrorData(is_numeric($item), '请核实收款金额与收款方式是否正确'));
                if (!is_numeric($item)) {
                    return json(makeErrorData([], '请核实收款金额与收款方式是否正确#1'));
                }
            }
        }
        if ($params['income_type'] === Passageway::INCOME_TYPE_2) {
            $tempArray = explode("-", $params['income_value']);
            foreach ($tempArray as $item) {
                if (!is_numeric($item)) {
                    return json(makeErrorData([], '请核实收款金额与收款方式是否正确#2'));
                }
            }
        }


//        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        unset($params['password']);

//        $this->checkAdminGoogleCode($params['google_code']);
//        unset($params['google_code']);
        if (!empty($params['id']) && $params['id'] > 0) {

//            $this->checkSuperAdmin();
            try {
                $this->checkActionAdminId();
            } catch (\Exception $e) {
                return json(makeErrorData([], '权限不足：' . $e->getMessage()));
            }

            // 添加调试日志
            Log::write('Payway更新调试 - 更新参数: ' . json_encode($params, JSON_UNESCAPED_UNICODE), 'info');
            Log::write('Payway更新调试 - 更新前extend_cost: ' . ($params['extend_cost'] ?? 'null'), 'info');
            
            // 临时使用原生SQL更新extend_cost字段
            if (isset($params['extend_cost'])) {
                \think\facade\Db::execute("UPDATE pay_way SET extend_cost = ? WHERE id = ?", [$params['extend_cost'], $params['id']]);
                unset($params['extend_cost']); // 从ORM更新中移除
            }
            
            $temp = $this->model->where('id', $params['id'])
                ->update($params);
            
            // 添加调试日志
            Log::write('Payway更新调试 - 更新结果: ' . ($temp ? 'true' : 'false'), 'info');
            
            // 检查更新是否成功
            if ($temp === false) {
                return json(makeErrorData([], '数据库更新失败，请重试'));
            }
            
            // 验证更新是否真的生效
            $updatedRecord = $this->model->where('id', $params['id'])->find();
            if ($updatedRecord->isEmpty()) {
                return json(makeErrorData([], '更新后无法找到记录，请重试'));
            }
            
            \app\model\PayWay::getPayWayInfoById($params['id'], true);
            AdminActionLog::addLog(0, $this->admin_id, '修改代付通道配置', json_encode($params));

            $tgMessage = '管理员: ' . $this->admin_id . " 修改代付通道配置" . PHP_EOL;
            $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            Action::sendYuJinMessage($tgMessage, $this->admin_id);

            // 添加调试日志 - 验证更新后的值
            Log::write('Payway更新调试 - 更新后extend_cost: ' . ($updatedRecord['extend_cost'] ?? 'null'), 'info');
            
            return json(makeSuccessData($updatedRecord->toArray(), '修改成功'));

        } else {
            $temp = $this->model->where('name', $params['name'])
                ->find();
            if ($temp) {
                return json(makeErrorData([], '通道名称已存'));
            }
            $params['created_at'] = date('Y-m-d H:i:s');
            $temp = $this->model->save($params);
            AdminActionLog::addLog(0, $this->admin_id, "新增代付通道", json_encode($params));
            return json(makeSuccessData($temp, '添加成功'));
        }
    }

    /**
     * 测试extend_cost字段更新
     */
    public function testExtendCost()
    {
        $id = request()->param('id', 1);
        $extendCost = request()->param('extend_cost', '0');
        
        // 1. 检查字段是否存在
        $columns = \think\facade\Db::query("SHOW COLUMNS FROM pay_way LIKE 'extend_cost'");
        
        // 2. 检查当前值
        $current = \think\facade\Db::query("SELECT id, name, extend_cost FROM pay_way WHERE id = ?", [$id]);
        
        // 3. 直接使用原生SQL更新
        $sql = "UPDATE pay_way SET extend_cost = ? WHERE id = ?";
        $result = \think\facade\Db::execute($sql, [$extendCost, $id]);
        
        // 4. 查询更新后的结果
        $record = \think\facade\Db::query("SELECT id, name, extend_cost FROM pay_way WHERE id = ?", [$id]);
        
        // 5. 测试ORM更新
        $ormResult = $this->model->where('id', $id)->update(['extend_cost' => $extendCost]);
        
        return json(makeSuccessData([
            'field_exists' => !empty($columns),
            'current_record' => $current[0] ?? null,
            'sql_update_result' => $result,
            'after_sql_update' => $record[0] ?? null,
            'orm_update_result' => $ormResult,
            'test_params' => ['id' => $id, 'extend_cost' => $extendCost]
        ], '测试完成'));
    }

    /**
     * 测试代付回调签名生成
     */
    public function testDaifuSign()
    {
        // 模拟代付回调数据
        $noticeData = [
            'order_num' => '9281_0926040302',
            'out_trade_no' => '2000_30013_812155240311827944',
            'order_fee' => 5000000,
            'total_fee' => 5000000,
            'currency' => 'IDR',
            'attach' => null,
            'status' => '2',
            'mch_id' => 30013,
            'created_at' => '2025-09-26 11:03:06',
            'pay_at' => '2025-09-26 11:04:06',
            'mch_cost' => '0.0000',
            'mch_rate' => '0.0000'
        ];
        
        // 获取商户密钥
        $mchRes = \app\model\Mch::find(30013);
        $key = $mchRes['key'] ?? '1e7c40f2c6a037f803bf370f222a5188';
        
        // 平台签名生成逻辑
        $signArray = $noticeData;
        unset($signArray['sign']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray)) . '&key=' . $key;
        $platformSign = strtoupper(md5($beforeString));
        
        // 商户验签逻辑（错误的）
        $merchantSignArray = $noticeData;
        unset($merchantSignArray['sign']);
        ksort($merchantSignArray, 4);
        $merchantBeforeString = http_build_query($merchantSignArray) . '$key=' . $key;
        $merchantSign = strtoupper(md5($merchantBeforeString));
        
        // 正确的商户验签逻辑
        $correctMerchantSignArray = $noticeData;
        unset($correctMerchantSignArray['sign']);
        ksort($correctMerchantSignArray, 4);
        $correctMerchantBeforeString = urldecode(http_build_query($correctMerchantSignArray)) . '&key=' . $key;
        $correctMerchantSign = strtoupper(md5($correctMerchantBeforeString));
        
        return json(makeSuccessData([
            'notice_data' => $noticeData,
            'merchant_key' => $key,
            'platform_sign' => [
                'before_string' => $beforeString,
                'sign' => $platformSign
            ],
            'merchant_wrong_sign' => [
                'before_string' => $merchantBeforeString,
                'sign' => $merchantSign
            ],
            'merchant_correct_sign' => [
                'before_string' => $correctMerchantBeforeString,
                'sign' => $correctMerchantSign
            ],
            'received_sign' => '31D1C6C90C647E2DE08FA08821195CB9',
            'is_platform_match' => $platformSign === '31D1C6C90C647E2DE08FA08821195CB9',
            'is_correct_match' => $correctMerchantSign === '31D1C6C90C647E2DE08FA08821195CB9'
        ], '签名测试完成'));
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\PayWay();
    }


}
