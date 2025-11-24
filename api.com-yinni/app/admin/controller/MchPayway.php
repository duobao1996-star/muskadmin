<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use app\model\MchActionLog;
use app\model\MchFengzu;
use app\tgbot\logic\Action;

class MchPayway extends AdminBase
{

    /**
     * 执行商户和通道绑定动作
     */
    public function actionPayBind()
    {
        $params = [
            'id'       => $this->request->param('id', null),
            'status'   => $this->request->param('status', ''),
            'mch_rate' => $this->request->param('mch_rate', null),
            'mch_money' => $this->request->param('mch_money', null),
            'mch_rate_type' => $this->request->param('mch_rate_type', null),
            'mch_extend_cost' => $this->request->param('mch_extend_cost', null),
        ];
        $rule = [
            'id'          => 'require',
            'mch_rate'    => 'require',
            'status|状态' => 'require|in:1,2',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);


        if ($params['mch_rate'] < 0) {
            return json(makeErrorData([], '当前通道费率不能绑定'));
        }
//        代理上不能修改代理费率
        if ($this->role === \app\model\Mch::ROLE_DAILI) {
            unset($params['status']);
        }
        $params['updated_at'] = date('Y-m-d H:i:s');
        $res = \app\model\MchPayway::where('id', $params['id'])
            ->update($params);
        $tempInfo = \app\model\MchPayway::getInfoById($params['id'], true);
        if ($res) {
            if (!empty($params['password'])) {
                unset($params['password']);
            }
            if ($this->role === \app\model\Mch::ROLE_DAILI) {
                MchActionLog::addLog($this->mch_id, '修改商户代付通道', json_encode($params));
            } else {
                AdminActionLog::addLog(0, $this->admin_id, "修改商户代付通道", json_encode($params));
                $tgMessage = '管理员: ' . $this->admin_id . " 修改商户代付通道" . PHP_EOL;
                $tgMessage .= '商户Id: ' . $tempInfo['mch_id'] . PHP_EOL;
                $tgMessage .= '通道Id: ' . $tempInfo['pay_way_id'] . PHP_EOL;
                $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
                Action::sendYuJinMessage($tgMessage, $this->admin_id);
            }
            return json(makeSuccessData([], '操作成功'));
        } else {
            return json(makeErrorData([], '操作错误'));
        }
    }


    public function PaywayChange()
    {

        $params = [
            'pay_way_id' => $this->request->param('pay_way_id', null),
            'pay_way_ids' => $this->request->param('pay_way_ids', null),
            'mch_rate'   => $this->request->param('mch_rate', null),
            'status'     => $this->request->param('status', null),
            'password'   => $this->request->param('password', null),
            'fengzu_id'  => $this->request->param('fengzu_id', null),
            'mch_rate_type'  => $this->request->param('mch_rate_type', null),
            'mch_money'  => $this->request->param('mch_money', null),
            'mch_extend_cost'  => $this->request->param('mch_extend_cost', null),
            'merchant_ids'  => $this->request->param('merchant_ids', null),
        ];
        $rule = [
            'password|密码' => 'require',
        ];
        $message = [

        ];
        // 保存 merchant_ids，防止被 sign_filter 过滤掉
        $merchantIds = $params['merchant_ids'] ?? null;
        $params = sign_filter($params);
        // 恢复 merchant_ids，确保它被正确保留
        if ($merchantIds !== null) {
            $params['merchant_ids'] = $merchantIds;
        }
        
        // 验证至少有一个通道ID
        if (empty($params['pay_way_id']) && empty($params['pay_way_ids'])) {
            return json(makeErrorData([], 'pay_way_id不能为空'));
        }
        
        // 如果传入了pay_way_ids，转换为pay_way_id数组
        if (!empty($params['pay_way_ids'])) {
            $params['pay_way_ids'] = is_array($params['pay_way_ids']) ? $params['pay_way_ids'] : [$params['pay_way_ids']];
        } else {
            $params['pay_way_ids'] = [$params['pay_way_id']];
        }
        
//        基础数据验证
        $this->validate($params, $rule, $message);

        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        if (!empty($params['password'])) {
            unset($params['password']);
        }

        // 验证所有通道是否存在
        $passagewayInfos = \app\model\PayWay::whereIn('id', $params['pay_way_ids'])
            ->select();
        if ($passagewayInfos->isEmpty()) {
            return json(makeErrorData('未找到通道'));
        }

        // 修改商户ID获取逻辑：优先使用 merchant_ids，其次使用 fengzu_id，最后使用所有商户
        // 检查 merchant_ids 是否存在（使用 isset 检查键是否存在，而不是 empty，因为空数组也会被认为是 empty）
        if (isset($params['merchant_ids']) && !empty($params['merchant_ids'])) {
            // 如果传入了 merchant_ids，优先使用它
            $params['merchant_ids'] = is_array($params['merchant_ids']) ? $params['merchant_ids'] : [$params['merchant_ids']];
            $mchIds = $params['merchant_ids'];
            // 验证商户ID是否存在
            $existMchIds = \app\model\Mch::whereIn('id', $mchIds)->column('id');
            if (count($existMchIds) !== count($mchIds)) {
                return json(makeErrorData('部分商户ID不存在，请检查'));
            }
            $mchIds = $existMchIds;
        } elseif (!empty($params['fengzu_id'])) {
            // 其次使用 fengzu_id（分组）
            $mchIds = MchFengzu::getMchIdById($params['fengzu_id']);
            if (empty($mchIds)) {
                return json(makeErrorData('分组参数错误,请重试'));
            }
        } else {
            // 最后才使用所有商户
            $mchIds = \app\model\Mch::column('id');
        }

        // 批量处理多个通道 - 优化版本
        // 先批量查询所有现有的绑定关系，避免N+1查询
        $existingBindings = \app\model\MchPayway::whereIn('mch_id', $mchIds)
            ->whereIn('pay_way_id', $params['pay_way_ids'])
            ->select()
            ->toArray();
        
        // 创建现有绑定的映射表，便于快速查找
        $existingMap = [];
        foreach ($existingBindings as $binding) {
            $key = $binding['mch_id'] . '_' . $binding['pay_way_id'];
            $existingMap[$key] = $binding;
        }
        
        // 准备批量插入的数据
        $insertData = [];
        $currentTime = date('Y-m-d H:i:s');
        
        foreach ($params['pay_way_ids'] as $payWayId) {
            // 从已查询的通道信息中找到对应的通道
            $passagewayInfo = null;
            foreach ($passagewayInfos as $info) {
                if ($info['id'] == $payWayId) {
                    $passagewayInfo = $info;
                    break;
                }
            }
            
            if (!$passagewayInfo) {
                continue; // 跳过不存在的通道
            }
            
            foreach ($mchIds as $mchId) {
                $key = $mchId . '_' . $payWayId;
                if (!isset($existingMap[$key])) {
                    // 需要创建新绑定
                    $insertData[] = [
                        "pay_way_id" => $payWayId,
                        "mch_id"     => $mchId,
                        "created_at" => $currentTime,
                        "mch_rate"   => bcadd($passagewayInfo['cost_rate'], '0', 4),
                        "status"     => $params['status'] ?? 2, // 使用请求的状态，默认为2
                    ];
                }
            }
        }
        
        // 批量插入新绑定关系
        if (!empty($insertData)) {
            \app\model\MchPayway::insertAll($insertData);
        }
        $update = [];
        if (array_key_exists('mch_rate', $params)) {
            $update['mch_rate'] = $params['mch_rate'];
        }
        if (array_key_exists('mch_money', $params)) {
            $update['mch_money'] = $params['mch_money'];
        }
        if (array_key_exists('mch_rate_type', $params)) {
            $update['mch_rate_type'] = $params['mch_rate_type'];
        }
        if (array_key_exists('mch_extend_cost', $params)) {
            $update['mch_extend_cost'] = $params['mch_extend_cost'];
        }
        if (!empty($params['status'])) {
            $update['status'] = $params['status'];
        }
        $update['updated_at'] = date('Y-m-d H:i:s');
        
        // 添加调试信息
        \think\facade\Log::info('PaywayChange调试 - 更新参数: ' . json_encode($update, JSON_UNESCAPED_UNICODE));
        \think\facade\Log::info('PaywayChange调试 - 商户IDs: ' . json_encode($mchIds, JSON_UNESCAPED_UNICODE));
        \think\facade\Log::info('PaywayChange调试 - 通道IDs: ' . json_encode($params['pay_way_ids'], JSON_UNESCAPED_UNICODE));
        
        if (!empty($update)) {
            //        修改绑定结果 - 批量更新多个通道
            $res = \app\model\MchPayway::whereIn('mch_id', $mchIds)
                ->whereIn('pay_way_id', $params['pay_way_ids'])
                ->update($update);
                
            \think\facade\Log::info('PaywayChange调试 - 更新结果: ' . $res);
            
            // 检查每个通道的更新情况
            foreach ($params['pay_way_ids'] as $payWayId) {
                $count = \app\model\MchPayway::whereIn('mch_id', $mchIds)
                    ->where('pay_way_id', $payWayId)
                    ->count();
                \think\facade\Log::info("PaywayChange调试 - 通道{$payWayId}绑定记录数: {$count}");
                
                // 检查通道76的具体情况
                if ($payWayId == 76) {
                    $records = \app\model\MchPayway::whereIn('mch_id', $mchIds)
                        ->where('pay_way_id', 76)
                        ->select();
                    \think\facade\Log::info('PaywayChange调试 - 通道76绑定记录: ' . json_encode($records->toArray(), JSON_UNESCAPED_UNICODE));
                }
            }
            
            // 批量清除所有相关通道的缓存
            $this->clearCacheBatch($params['pay_way_ids']);
            
            AdminActionLog::addLog(0, $this->admin_id, "批量修改代付通道", json_encode($params));

            $tgMessage = '管理员: ' . $this->admin_id . " 批量修改代付通道" . PHP_EOL;
            $tgMessage .= '通道Ids: ' . implode(',', $params['pay_way_ids']) . PHP_EOL;
            $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            Action::sendYuJinMessage($tgMessage, $this->admin_id);
            return json(makeSuccessData('修改成功'));
        } else {
            return json(makeErrorData('请提交修改数据'));
        }
        //        修改绑定费率
    }

    //    商户级别的批量

    public function clearCache($payWayId)
    {
        $ids = \app\model\MchPayway::where('pay_way_id', $payWayId)
            ->column('id');
        foreach ($ids as $id) {
            \app\model\MchPayway::getInfoById($id, true);
        }
    }

    /**
     * 批量清理缓存 - 优化版本
     */
    public function clearCacheBatch($payWayIds)
    {
        if (empty($payWayIds)) {
            return;
        }
        
        // 批量查询所有需要清理缓存的ID
        $ids = \app\model\MchPayway::whereIn('pay_way_id', $payWayIds)
            ->column('id');
        
        // 批量清理缓存
        foreach ($ids as $id) {
            \app\model\MchPayway::getInfoById($id, true);
        }
    }

    public function actionBindForMch()
    {

        $params = [
            'mch_id'            => $this->request->param('mch_id', null),
            'mch_rate'          => $this->request->param('mch_rate', null),
            'mch_rate_type'     => $this->request->param('mch_rate_type', null),
            'mch_money'         => $this->request->param('mch_money', null),
            'mch_extend_cost'   => $this->request->param('mch_extend_cost', null),
            'password'          => $this->request->param('password', null),
        ];
        $rule = [
            'mch_id|商户'            => 'require|>=:1',
            'password|密码'          => 'require',
            'mch_rate'               => 'require',
            'mch_money'              => 'require',
            'mch_rate_type|调整对象' => 'require|in:1,2',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $passWordRes = $this->checkPassword($params['password']);
        if (!$passWordRes) {
            return json(makeErrorData([], '密码错误'));
        }
        if (!empty($params['password'])) {
            unset($params['password']);
        }
        $params['updated_at'] = date('Y-m-d H:i:s');
        $res = \app\model\MchPayway::
//            where('mch_rate_type', $params['mch_rate_type'])
            where('mch_id', $params['mch_id'])
            ->update($params);
        if ($res) {
//            //        缓存获取配置 会根据后台的调整而更新
            $ids = \app\model\MchPayway::
//            where('mch_rate_type', $params['mch_rate_type'])
                where('mch_id', $params['mch_id'])
                ->where('status', 1)
                ->column('id');
            foreach ($ids as $id) {
                \app\model\MchPayway::getInfoById($id, true);
            }


            AdminActionLog::addLog(0, $this->admin_id, "批量修改商户代付通道费率", json_encode($params));


            $tgMessage = '管理员: ' . $this->admin_id . " 批量修改商户代付通道费率" . PHP_EOL;
            $tgMessage .= '商户Id: ' . $params['mch_id'] . PHP_EOL;
            $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            Action::sendYuJinMessage($tgMessage, $this->admin_id);

            return json(makeSuccessData([], '操作成功'));
        } else {
            return json(makeErrorData([\app\model\MchPayway::getLastSql()], '操作错误'));
        }
    }

    public function actionBindAll()
    {
        try {
            $params = [
                'mch_id' => $this->request->param('mch_id', null),
                'status' => $this->request->param('status', ''),
            ];
            $rule = [
                'mch_id'      => 'require',
                'status|状态' => 'require|in:1,2',
            ];
            $message = [

            ];
            $params = array_filter($params);
            //        基础数据验证
            $this->validate($params, $rule, $message);
        if ($params['status'] == 1) {
            // 先检查是否有费率为0的记录
            $zeroRateCount = \app\model\MchPayway::where('mch_id', $params['mch_id'])
                ->where('mch_rate', '<=', '0')
                ->count();
            
            if ($zeroRateCount > 0) {
                // 获取费率为0的记录详情
                $zeroRateRecords = \app\model\MchPayway::where('mch_id', $params['mch_id'])
                    ->where('mch_rate', '<=', '0')
                    ->field('id,pay_way_id,mch_rate')
                    ->select();
                
                // 获取通道名称
                $channelNames = [];
                foreach ($zeroRateRecords as $record) {
                    $payway = \app\model\PayWay::where('id', $record['pay_way_id'])->field('name')->find();
                    $channelName = $payway ? $payway['name'] : "通道ID:{$record['pay_way_id']}";
                    $channelNames[] = $channelName;
                }
                $channelList = implode('、', $channelNames);
                
                return json(makeErrorData([
                    'zero_rate_channels' => $zeroRateRecords->toArray(),
                    'channel_names' => $channelNames
                ], "无法启用：以下代付通道费率未配置或为0，请先配置费率后再启用：{$channelList}"));
            }
            
            // 只更新状态为禁用且费率大于0的记录
            $res = \app\model\MchPayway::where('mch_id', $params['mch_id'])
                ->where('mch_rate', '>', '0')
                ->where('status', '<>', 1)  // 只更新非启用状态的记录
                ->update($params);
        } else {
            // 禁用时直接更新所有记录
            $res = \app\model\MchPayway::where('mch_id', $params['mch_id'])
                ->update($params);
        }
        if ($res) {
            return json(makeSuccessData([], '操作成功'));
        } else {
            // 提供更准确的错误信息
            if ($params['status'] == 1) {
                // 检查是否所有记录都已经启用
                $alreadyEnabledCount = \app\model\MchPayway::where('mch_id', $params['mch_id'])
                    ->where('status', 1)
                    ->count();
                
                if ($alreadyEnabledCount > 0) {
                    return json(makeSuccessData([], '所有代付通道已经绑定，无需重复操作'));
                } else {
                    return json(makeErrorData([], '启用失败：没有找到费率大于0的代付通道记录'));
                }
            } else {
                return json(makeErrorData([], '操作失败：没有找到可更新的记录'));
            }
        }

        } catch (\Exception $e) {
            return json(makeErrorData([], '操作失败：' . $e->getMessage()));
        }

    }

    /**
     * 获取代付通道单笔加收费用
     */
    public function getExtendCosts()
    {
        $params = [
            'channel_ids' => $this->request->param('channel_ids', []),
        ];
        
        $rule = [
            'channel_ids' => 'require|array',
        ];
        
        $message = [
            'channel_ids.require' => '通道ID不能为空',
            'channel_ids.array' => '通道ID必须是数组格式',
        ];
        
        $params = sign_filter($params);
        $this->validate($params, $rule, $message);
        
        // 验证通道ID数组不为空
        if (empty($params['channel_ids'])) {
            return json(makeErrorData([], '通道ID不能为空'));
        }
        
        // 查询代付通道的单笔加收费用
        $results = [];
        foreach ($params['channel_ids'] as $channelId) {
            // 查询该通道的所有绑定记录，获取最新的单笔加收费用
            $mchPayway = \app\model\MchPayway::where('pay_way_id', $channelId)
                ->order('updated_at', 'desc')  // 按更新时间倒序
                ->find();
            
            $results[] = [
                'id' => $channelId,
                'mch_extend_cost' => $mchPayway ? (float)$mchPayway->mch_extend_cost : 0.0
            ];
        }
        
        return json(makeSuccessData($results, 'success'));
    }

}
