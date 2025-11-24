<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use app\model\MchActionLog;
use app\tgbot\logic\Action;

class MchPassageway extends AdminBase
{

    //    商户绑定列表
    public function macList()
    {
        $params = [
            'passageway_id' => $this->request->param('passageway_id', ''),
        ];
        $rule = [
            'passageway_id|通道Id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $mchIds = \app\model\MchPassageway::where('passageway_id', $params['passageway_id'])
            ->column('mch_id');
        $list = \app\model\Mch::order('id desc')
            ->select()
            ->hidden([
                'password',
                'pay_password',
                'jwt_expire_at',
                'jwt_token',
                'key'
            ], 'true')
            ->toArray();

        foreach ($list as &$item) {
            if (in_array($item['id'], $mchIds)) {
                $item['bind'] = 1;
            } else {
                $item['bind'] = 0;
            }


        }
        $resData = [];
        $resData['passageway_info'] = \app\model\Passageway::find($params['passageway_id']);
        $resData['list'] = $list;

        return json(makeSuccessData($resData, '操作成功'));

    }


    // 通道 批量操作
    public function actionBindAll()
    {
        $params = [
            'mch_id' => $this->request->param('mch_id', null),
            //            'mch_id' => $this->request->param('mch_id', null),
            //            'passageway_id' => $this->request->param('passageway_id', ''),
            'status' => $this->request->param('status', ''),
        ];
        $rule = [
            'mch_id'      => 'require',
            //            'mch_id|商户Id' => 'require',
            //            'passageway_id|通道Id' => 'require',
            'status|状态' => 'require|in:1,2',
        ];
        $message = [

        ];
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if ($params['status'] == 1) {
            $res = \app\model\MchPassageway::where('mch_id', $params['mch_id'])
                // ->where('mch_rate', '>', '0')
                ->update($params);
        }
        if ($params['status'] == 2) {
            $res = \app\model\MchPassageway::where('mch_id', $params['mch_id'])
                ->update($params);
        }
        if ($res) {
            return json(makeSuccessData([], '操作成功'));
        } else {
            return json(makeSuccessData([], '操作成功'));
        }

    }

    /**
     * 执行商户和通道绑定动作
     */
    public function actionBind()
    {
        $params = [
            'id'            => $this->request->param('id', null),
            //            'mch_id' => $this->request->param('mch_id', null),
            //            'passageway_id' => $this->request->param('passageway_id', ''),
            'status'        => $this->request->param('status', ''),
            'mch_rate'      => $this->request->param('mch_rate', null),
            'mch_rate_type' => $this->request->param('mch_rate_type', null),
            'mch_money'     => $this->request->param('mch_money', null),
            'mch_extend_cost' => $this->request->param('mch_extend_cost', null),
        ];
        $rule = [
            'id'          => 'require',
            'mch_rate'    => 'require',
            //            'mch_id|商户Id' => 'require',
            //            'passageway_id|通道Id' => 'require',
            'status|状态' => 'require|in:1,2',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if (empty($params['mch_rate'])) {
            return json(makeErrorData([], '当前通道费率不能绑定'));
        }
        if ($params['status'] === 1 && !($params['mch_rate'] > 0)) {
            return json(makeErrorData([], '当前通道费率不能绑定'));
        }
        //        代理上不能修改代理费率 和绑定状态
        if ($this->role === \app\model\Mch::ROLE_DAILI) {

            unset($params['status']);

        }
        $params['updated_at'] = date('Y-m-d H:i:s');
        $res = \app\model\MchPassageway::where('id', $params['id'])
            ->update($params);
        if ($res) {
            //        缓存获取配置 会根据后台的调整而更新
            $tempInfo = \app\model\MchPassageway::getInfoById($params['id'], true);
            if ($this->role === \app\model\Mch::ROLE_DAILI) {
                MchActionLog::addLog($this->mch_id, '修改代收通道', json_encode($params));
            } else {
                if (!empty($params['password'])) {
                    unset($params['password']);
                }
                AdminActionLog::addLog(0, $this->admin_id, "修改商户代收通道", json_encode($params));

                $tgMessage = '管理员: ' . $this->admin_id . " 修改商户代收通道" . PHP_EOL;
                $tgMessage .= '商户Id: ' . $tempInfo['mch_id'] . PHP_EOL;
                $tgMessage .= '通道Id: ' . $tempInfo['passageway_id'] . PHP_EOL;
                $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
                Action::sendYuJinMessage($tgMessage, $this->admin_id);

            }
            return json(makeSuccessData([], '操作成功'));
        } else {
            return json(makeErrorData([\app\model\MchPassageway::getLastSql()], '操作错误'));
        }
    }

    public function actionBindForMch()
    {

        $params = [
            'mch_id'        => $this->request->param('mch_id', null),
            'mch_rate'      => $this->request->param('mch_rate', null),
            'mch_rate_type' => $this->request->param('mch_rate_type', null),
            'mch_money'     => $this->request->param('mch_money', null),
            'mch_extend_cost' => $this->request->param('mch_extend_cost', null),
            'password'      => $this->request->param('password', null),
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
        $res = \app\model\MchPassageway::
//        where('mch_rate_type', $params['mch_rate_type'])
            where('mch_id', $params['mch_id'])
            ->update($params);
        if ($res) {
//            //        缓存获取配置 会根据后台的调整而更新
            $ids = \app\model\MchPassageway::
//            where('mch_rate_type', $params['mch_rate_type'])
                where('mch_id', $params['mch_id'])
                ->where('status', 1)
                ->column('id');
            foreach ($ids as $id) {
                \app\model\MchPassageway::getInfoById($id, true);
            }


            AdminActionLog::addLog(0, $this->admin_id, "批量修改商户代收通道费率", json_encode($params));

            $tgMessage = '管理员: ' . $this->admin_id . " 批量修改商户代收通道费率" . PHP_EOL;
            $tgMessage .= '商户Id: ' . $params['mch_id'] . PHP_EOL;
            $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            Action::sendYuJinMessage($tgMessage, $this->admin_id);

            return json(makeSuccessData([], '操作成功'));
        } else {
            return json(makeErrorData([\app\model\MchPassageway::getLastSql()], '操作错误'));
        }
    }



    /**
     * 通道为基本单位的批量操作
     */
    public function passageWayChange()
    {

        $params = [
            'passageway_id' => $this->request->param('passageway_id', null),
            'passageway_ids' => $this->request->param('passageway_ids', null),
            'mch_rate'      => $this->request->param('mch_rate', null),
            'mch_money'     => $this->request->param('mch_money', null),
            'mch_rate_type' => $this->request->param('mch_rate_type', null),
            'mch_extend_cost' => $this->request->param('mch_extend_cost', null),
            'status'        => $this->request->param('status', null),
            'password'      => $this->request->param('password', null),
            'fengzu_id'     => $this->request->param('fengzu_id', null),
            'merchant_ids'  => $this->request->param('merchant_ids', null),
        ];
        $rule = [
            'password|密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params, function($value) {
            return $value !== null && $value !== '';
        });
        
        // 验证至少有一个通道ID
        if (empty($params['passageway_id']) && empty($params['passageway_ids'])) {
            return json(makeErrorData([], 'passageway_id不能为空'));
        }
        
        // 如果传入了passageway_ids，转换为passageway_id数组
        if (!empty($params['passageway_ids'])) {
            $params['passageway_ids'] = is_array($params['passageway_ids']) ? $params['passageway_ids'] : [$params['passageway_ids']];
        } else {
            $params['passageway_ids'] = [$params['passageway_id']];
        }
        
//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        unset($params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }

        // 验证所有通道是否存在
        $passagewayInfos = \app\model\Passageway::whereIn('id', $params['passageway_ids'])
            ->select();
        if ($passagewayInfos->isEmpty()) {
            return json(makeErrorData('未找到通道'));
        }


        // 修改商户ID获取逻辑：优先使用 merchant_ids，其次使用 fengzu_id，最后使用所有商户
        if (!empty($params['merchant_ids'])) {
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
            $mchIds = \app\model\MchFengzu::getMchIdById($params['fengzu_id']);
            if (empty($mchIds)) {
                return json(makeErrorData('分组参数错误,请重试'));
            }
        } else {
            // 最后才使用所有商户
            $mchIds = \app\model\Mch::column('id');
        }

        // 批量处理多个通道 - 优化版本
        // 先批量查询所有现有的绑定关系，避免N+1查询
        $existingBindings = \app\model\MchPassageway::whereIn('mch_id', $mchIds)
            ->whereIn('passageway_id', $params['passageway_ids'])
            ->select()
            ->toArray();
        
        // 创建现有绑定的映射表，便于快速查找
        $existingMap = [];
        foreach ($existingBindings as $binding) {
            $key = $binding['mch_id'] . '_' . $binding['passageway_id'];
            $existingMap[$key] = $binding;
        }
        
        // 准备批量插入的数据
        $insertData = [];
        $currentTime = date('Y-m-d H:i:s');
        
        foreach ($params['passageway_ids'] as $passagewayId) {
            // 从已查询的通道信息中找到对应的通道
            $passagewayInfo = null;
            foreach ($passagewayInfos as $info) {
                if ($info['id'] == $passagewayId) {
                    $passagewayInfo = $info;
                    break;
                }
            }
            
            if (!$passagewayInfo) {
                continue; // 跳过不存在的通道
            }
            
            foreach ($mchIds as $mchId) {
                $key = $mchId . '_' . $passagewayId;
                if (!isset($existingMap[$key])) {
                    // 需要创建新绑定
                    $insertData[] = [
                        "passageway_id" => $passagewayId,
                        "mch_id"        => $mchId,
                        "created_at"    => $currentTime,
                        "mch_rate"      => bcadd($passagewayInfo['cost_rate'], '0.1', 4),
                        "status"        => $params['status'] ?? 2, // 使用请求的状态，默认为2
                    ];
                }
            }
        }
        
        // 批量插入新绑定关系
        if (!empty($insertData)) {
            \app\model\MchPassageway::insertAll($insertData);
        }
        $update = [];
        if (!empty($params['mch_rate'])) {
            $update['mch_rate'] = $params['mch_rate'];
        }
        if (!empty($params['status'])) {
            $update['status'] = $params['status'];
        }
        if (!empty($params['mch_rate_type'])) {
            $update['mch_rate_type'] = $params['mch_rate_type'];
        }
        if (!empty($params['mch_money'])) {
            $update['mch_money'] = $params['mch_money'];
        }
        if (array_key_exists('mch_extend_cost', $params)) {
            $update['mch_extend_cost'] = $params['mch_extend_cost'];
        }
        $update['updated_at'] = date('Y-m-d H:i:s');
        if (!empty($update)) {
            //        修改绑定结果 - 批量更新多个通道
            $res = \app\model\MchPassageway::whereIn('mch_id', $mchIds)
                ->whereIn('passageway_id', $params['passageway_ids'])
                ->update($update);
            
            // 批量清除所有相关通道的缓存
            $this->clearCacheBatch($params['passageway_ids']);
            
            AdminActionLog::addLog(0, $this->admin_id, "批量修改代收通道", json_encode($params));

            $tgMessage = '管理员: ' . $this->admin_id . " 批量修改代收通道" . PHP_EOL;
            $tgMessage .= '通道Ids: ' . implode(',', $params['passageway_ids']) . PHP_EOL;
            $tgMessage .= '修改数据: ' . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            Action::sendYuJinMessage($tgMessage, $this->admin_id);

            return json(makeSuccessData('修改成功'));
        } else {
            return json(makeErrorData('请提交修改数据'));
        }
        //        修改绑定费率
    }

    public function clearCache($payWayId)
    {
        $ids = \app\model\MchPassageway::where('passageway_id', $payWayId)
            ->column('id');
        foreach ($ids as $id) {
            \app\model\MchPassageway::getInfoById($id, true);
        }
    }

    /**
     * 批量清理缓存 - 优化版本
     */
    public function clearCacheBatch($passagewayIds)
    {
        if (empty($passagewayIds)) {
            return;
        }
        
        // 批量查询所有需要清理缓存的ID
        $ids = \app\model\MchPassageway::whereIn('passageway_id', $passagewayIds)
            ->column('id');
        
        // 批量清理缓存
        foreach ($ids as $id) {
            \app\model\MchPassageway::getInfoById($id, true);
        }
    }

    /**
     * 获取代收通道单笔加收费用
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
        
        // 查询代收通道的单笔加收费用
        $results = [];
        foreach ($params['channel_ids'] as $channelId) {
            $mchPassageway = \app\model\MchPassageway::where('passageway_id', $channelId)
                ->where('status', 1)
                ->find();
            
            $results[] = [
                'id' => $channelId,
                'mch_extend_cost' => $mchPassageway ? (float)$mchPassageway->mch_extend_cost : 0.0
            ];
        }
        
        return json(makeSuccessData($results, 'success'));
    }

}
