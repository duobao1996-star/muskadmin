<?php

namespace app\admin\controller;

use app\exception\ApiValidateException;
use app\model\AdminActionLog;

class PassagewayDev extends AdminBase
{
    public function info()
    {

        $params = [
            'passageway_id' => $this->request->param('passageway_id', null),
        ];
        $rule = [
            "passageway_id" => 'require|gt:0',
        ];
        $message = [

        ];
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $info = $this->model->where('passageway_id', '=', $params['passageway_id'])->findOrEmpty();

        if ($info->isEmpty()) {
            $this->model->passageway_id = $params['passageway_id'];
            $this->model->created_at = date('Y-m-d H:i:s');
            $this->model->save();
            $info = $this->model->find($this->model->id);
        }
        return json(makeSuccessData($info->toArray(), '添加成功'));
    }

    public function edit()
    {
        // 获取参数
        $params = request()->param();
        $rule = [
            "id"                    => 'require|gt:0',
            "controller|下单控制器" => 'require',
            "add_url|下单网关"      => 'require',
            "query_url|查询网关"    => 'require',
            "way_code|通道编码"     => 'require',
            "memberid|商户id"       => 'require',
            "google_code|谷歌验证"  => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
        $params['updated_at'] = date('Y-m-d H:i:s');
//        基础数据验证
        $this->validate($params, $rule, $message);
//        $this->checkAdminGoogleCode($params['google_code']);
        unset($params['google_code']);


        $temp = $this->model->where('id', $params['id'])->update($params);

        if (!empty($params['backip'])) {

            $resList = explode('|', $params['backip']);
            foreach ($resList as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    throw new ApiValidateException('请检查回调IP是否有效');
                }
            }
        }
        
        // 清除缓存
        \app\model\PassagewayDev::getPassagewayDevInfoById($params['id'], true);
        
        // 如果修改了IP白名单，同步清除对应通道的IP白名单缓存
        if (!empty($params['backip']) && !empty($params['controller'])) {
            \app\model\PassagewayDev::clearControllerCache($params['controller']);
            \think\facade\Log::info('管理后台修改IP白名单，已清除通道缓存: ' . $params['controller']);
        }
        AdminActionLog::addLog(0, $this->admin_id, '修改通道开发配置', json_encode($params));
        if ($temp) {
            return json(makeSuccessData([], '修改成功'));
        } else {
            return json(makeSuccessData([], '修改成功'));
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
            throw new ApiValidateException('通道ID列表不能为空');
        }
        
        // 过滤空值，只保留有值的配置项
        $config = array_filter($config);
        
        // 如果没有配置项需要更新，直接返回
        if (empty($config)) {
            return json(makeSuccessData([], '没有需要更新的配置项'));
        }
        
        // 验证回调IP格式
        if (!empty($config['backip'])) {
            $resList = explode('|', $config['backip']);
            foreach ($resList as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    throw new ApiValidateException('请检查回调IP是否有效');
                }
            }
        }
        
        $config['updated_at'] = date('Y-m-d H:i:s');
        
        // 批量更新
        $successCount = 0;
        $failCount = 0;
        $errors = [];
        
        foreach ($passagewayIds as $passagewayId) {
            try {
                // 检查是否存在开发配置记录
                $devInfo = $this->model->where('passageway_id', $passagewayId)->findOrEmpty();
                
                if ($devInfo->isEmpty()) {
                    // 如果不存在，创建新记录
                    $config['passageway_id'] = $passagewayId;
                    $config['created_at'] = date('Y-m-d H:i:s');
                    $this->model->save($config);
                } else {
                    // 如果存在，更新记录
                    $this->model->where('passageway_id', $passagewayId)->update($config);
                }
                
                // 清除缓存
                \app\model\PassagewayDev::getPassagewayDevInfoById($devInfo->id ?: $this->model->id, true);
                
                // 如果修改了IP白名单，同步清除对应通道的IP白名单缓存
                if (!empty($config['backip']) && !empty($config['controller'])) {
                    \app\model\PassagewayDev::clearControllerCache($config['controller']);
                }
                
                $successCount++;
            } catch (\Exception $e) {
                $failCount++;
                $errors[] = "通道ID {$passagewayId}: " . $e->getMessage();
            }
        }
        
        // 记录操作日志
        AdminActionLog::addLog(0, $this->admin_id, '批量修改通道开发配置', json_encode([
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

        $this->model = new \app\model\PassagewayDev();
    }


}
