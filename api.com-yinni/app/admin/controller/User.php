<?php

namespace app\admin\controller;

use app\model\Mch;
use app\model\MchFengzu;

class User extends AdminBase
{
    /**
     * 获取商户的分组信息
     * @param array $mchIds 商户ID数组
     * @return array 商户分组映射
     */
    private function getMchFengzuMap($mchIds)
    {
        if (empty($mchIds)) {
            return [];
        }

        $fengzuMap = [];
        $fengzuList = MchFengzu::field('id,name,mch_ids')->select()->toArray();
        
        foreach ($fengzuList as $fengzu) {
            if (!empty($fengzu['mch_ids'])) {
                $fengzuMchIds = explode(',', $fengzu['mch_ids']);
                foreach ($fengzuMchIds as $mchId) {
                    $mchId = trim($mchId);
                    if (in_array($mchId, $mchIds)) {
                        $fengzuMap[$mchId] = [
                            'fengzu_id' => (int)$fengzu['id'],
                            'fengzu_name' => $fengzu['name']
                        ];
                    }
                }
            }
        }
        
        return $fengzuMap;
    }
    /**
     * 商户列表查询接口
     * 接口路径: GET /admin/user/list 或 POST /admin/user/list
     * 支持按分组筛选或返回所有商户
     */
    public function list()
    {
        $params = [
            'fengzu_id' => $this->request->param('fengzu_id', null),
            'role' => $this->request->param('role', 'mch'),
            'page' => $this->request->param('page', 1),
            'limit' => $this->request->param('limit', 1000),
            'all' => $this->request->param('all', false), // 是否返回所有商户
        ];

        // 参数验证
        if ($params['role'] !== 'mch') {
            return json(makeErrorData(null, '用户角色必须为mch'));
        }

        try {
            $mchModel = new Mch();
            
            // 如果指定了分组ID，按分组筛选
            if (!empty($params['fengzu_id'])) {
                $mchIds = MchFengzu::getMchIdById($params['fengzu_id']);
                
                if (empty($mchIds)) {
                    // 分组不存在或没有商户
                    return json(makeSuccessData([], 'success', 0));
                }
                
                $mchModel = $mchModel->whereIn('id', $mchIds);
            }
            // 如果没有指定分组ID或all=true，返回所有商户
            elseif ($params['all'] === true || $params['all'] === 'true' || $params['all'] === '1') {
                // 返回所有商户，不做分组限制
            }
            else {
                return json(makeErrorData(null, '请指定商户分组ID或设置all=true返回所有商户'));
            }

            // 查询商户信息
            $mchList = $mchModel->where('role', 'mch')
                ->field('id,name,role,status,created_at')
                ->order('id', 'desc')
                ->paginate([
                    'page' => $params['page'],
                    'list_rows' => $params['limit']
                ])
                ->toArray();

            // 获取分组信息
            $fengzuInfo = null;
            $fengzuMap = [];
            
            if (!empty($params['fengzu_id'])) {
                // 按分组筛选的情况
                $fengzuInfo = MchFengzu::where('id', $params['fengzu_id'])->field('id,name')->find();
            } else {
                // 返回所有商户的情况，需要获取每个商户的分组信息
                $mchIds = array_column($mchList['data'], 'id');
                $fengzuMap = $this->getMchFengzuMap($mchIds);
            }

            // 格式化返回数据
            $data = [];
            foreach ($mchList['data'] as $item) {
                $mchId = (string)$item['id'];
                
                if (!empty($params['fengzu_id'])) {
                    // 按分组筛选
                    $fengzuId = (int)$params['fengzu_id'];
                    $fengzuName = $fengzuInfo ? $fengzuInfo['name'] : null;
                } else {
                    // 返回所有商户
                    $fengzuId = isset($fengzuMap[$mchId]) ? $fengzuMap[$mchId]['fengzu_id'] : null;
                    $fengzuName = isset($fengzuMap[$mchId]) ? $fengzuMap[$mchId]['fengzu_name'] : null;
                }
                
                $data[] = [
                    'id' => (int)$item['id'],
                    'name' => $item['name'],
                    'fengzu_id' => $fengzuId,
                    'fengzu_name' => $fengzuName,
                    'role' => $item['role'],
                    'status' => (int)$item['status'],
                    'created_at' => $item['created_at']
                ];
            }

            return json(makeSuccessData($data, 'success', $mchList['total']));

        } catch (\Exception $e) {
            return json(makeErrorData(null, '查询失败：' . $e->getMessage()));
        }
    }

    /**
     * getList接口（兼容旧版本调用）
     * 接口路径: GET /admin/user/getList
     */
    public function getList()
    {
        return $this->list();
    }

    /**
     * 获取所有商户列表（不分页）
     * 接口路径: GET /admin/user/listAll 或 POST /admin/user/listAll
     * 支持按分组筛选或返回所有商户
     */
    public function listAll()
    {
        $params = [
            'fengzu_id' => $this->request->param('fengzu_id', null),
            'role' => $this->request->param('role', 'mch'),
            'all' => $this->request->param('all', false), // 是否返回所有商户
        ];

        // 参数验证
        if ($params['role'] !== 'mch') {
            return json(makeErrorData(null, '用户角色必须为mch'));
        }

        try {
            $mchModel = new Mch();
            
            // 如果指定了分组ID，按分组筛选
            if (!empty($params['fengzu_id'])) {
                $mchIds = MchFengzu::getMchIdById($params['fengzu_id']);
                
                if (empty($mchIds)) {
                    // 分组不存在或没有商户
                    return json(makeSuccessData([], 'success'));
                }
                
                $mchModel = $mchModel->whereIn('id', $mchIds);
            }
            // 如果没有指定分组ID或all=true，返回所有商户
            elseif ($params['all'] === true || $params['all'] === 'true' || $params['all'] === '1') {
                // 返回所有商户，不做分组限制
            }
            else {
                return json(makeErrorData(null, '请指定商户分组ID或设置all=true返回所有商户'));
            }

            // 查询商户信息
            $mchList = $mchModel->where('role', 'mch')
                ->field('id,name,role,status,created_at')
                ->order('id', 'desc')
                ->select()
                ->toArray();

            // 获取分组信息
            $fengzuInfo = null;
            $fengzuMap = [];
            
            if (!empty($params['fengzu_id'])) {
                // 按分组筛选的情况
                $fengzuInfo = MchFengzu::where('id', $params['fengzu_id'])->field('id,name')->find();
            } else {
                // 返回所有商户的情况，需要获取每个商户的分组信息
                $mchIds = array_column($mchList, 'id');
                $fengzuMap = $this->getMchFengzuMap($mchIds);
            }

            // 格式化返回数据
            $data = [];
            foreach ($mchList as $item) {
                $mchId = (string)$item['id'];
                
                if (!empty($params['fengzu_id'])) {
                    // 按分组筛选
                    $fengzuId = (int)$params['fengzu_id'];
                    $fengzuName = $fengzuInfo ? $fengzuInfo['name'] : null;
                } else {
                    // 返回所有商户
                    $fengzuId = isset($fengzuMap[$mchId]) ? $fengzuMap[$mchId]['fengzu_id'] : null;
                    $fengzuName = isset($fengzuMap[$mchId]) ? $fengzuMap[$mchId]['fengzu_name'] : null;
                }
                
                $data[] = [
                    'id' => (int)$item['id'],
                    'name' => $item['name'],
                    'fengzu_id' => $fengzuId,
                    'fengzu_name' => $fengzuName,
                    'role' => $item['role'],
                    'status' => (int)$item['status'],
                    'created_at' => $item['created_at']
                ];
            }

            return json(makeSuccessData($data, 'success'));

        } catch (\Exception $e) {
            return json(makeErrorData(null, '查询失败：' . $e->getMessage()));
        }
    }
}
