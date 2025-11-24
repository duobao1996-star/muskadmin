<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use think\facade\Cache;

class Supplier extends AdminBase
{
    public function index()
    {
        $params = [
            // 页码
            'page'      => $this->request->param('page', 1),
            'name'      => $this->request->param('name', null),
            'page_size' => $this->request->param('limit', 10),
            'order'     => $this->request->param('order', 'id desc'),
            'refresh_balance' => $this->request->param('refresh_balance', 0), // 新增：是否刷新余额参数
        ];
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }

        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        // 先查询原始数据，不格式化时间
        $orderList = $this->model->field($field)
            ->order($params['order'])
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        
        // 自动检查余额是否需要刷新（超过5分钟未更新的自动刷新）
        $needRefreshSuppliers = [];
        foreach ($orderList['data'] as $supplier) {
            if (!empty($supplier['controller']) && $supplier['controller'] !== 'empty') {
                $timeDiff = time() - strtotime($supplier['updated_at']);
                if ($timeDiff > 300) { // 超过5分钟未更新
                    $needRefreshSuppliers[] = $supplier;
                }
            }
        }
        
        // 如果有需要刷新的供应商，自动刷新（异步处理，不阻塞列表查询）
        // 暂时禁用自动刷新，避免阻塞请求
        // if (!empty($needRefreshSuppliers)) {
        //     try {
        //         // 记录日志而不是直接输出
        //         \think\facade\Log::info("自动刷新供应商余额: " . count($needRefreshSuppliers) . " 个");
        //         // 异步刷新，不阻塞主流程
        //         $this->refreshSupplierBalances($needRefreshSuppliers);
        //     } catch (\Exception $e) {
        //         // 刷新失败不影响列表显示
        //         \think\facade\Log::error("自动刷新供应商余额失败: " . $e->getMessage());
        //     }
        // }
        
        // 保持原始时间格式，不进行"刚刚"的转换
        // foreach ($orderList['data'] as &$item) {
        //     if ((time() - strtotime($item['updated_at'])) < 300) {
        //         $item['updated_at'] = "刚刚";
        //     }
        // }
        
        // 如果请求刷新余额，则实时查询并更新
        if ($params['refresh_balance']) {
            $orderList['data'] = $this->refreshSupplierBalances($orderList['data']);
        }
        
        return json(makeSuccessData($orderList));
    }

    public function add()
    {        // 获取参数
        $params = [
            'id'             => $this->request->param('id', null),
            'name'           => $this->request->param('name', ''),
            'remark'         => $this->request->param('remark', null),
            'status'         => $this->request->param('status', ''),
            'freeze_money'   => $this->request->param('freeze_money', ''),
            'money'          => $this->request->param('money', ''),
            'controller'     => $this->request->param('controller', ''),
            'admin_password' => $this->request->param('admin_password', ''),
        ];
        $rule = [
            'name'                      => 'require',
            'controller'                => 'require',
            'admin_password|管理员密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        unset($params['admin_password']);

        if (!empty($params['id']) && $params['id'] > 0) {
            //            判断name重复  存在其他人相同的
            $tempInfo = $this->model->where(['name' => $params['name']])
                ->where('id', '<>', $params['id'])->findOrEmpty();

            if (!$tempInfo->isEmpty()) {
                return json(makeErrorData([], '三方名称已存已被他人使用'));
            }
            $this->model->where('id', $params['id'])->update($params);
            AdminActionLog::addLog(0, $this->admin_id, '修改三方信息', json_encode($params));
            
            // 清除相关缓存
            $this->clearSupplierRelatedCache();
            
            return json(makeSuccessData([], '修改成功'));
        } else {
            $temp = $this->model->where('name', $params['name'])->find();
            if ($temp) {
                return json(makeErrorData([], '三方名称已存在请使用其他名称'));
            }
            $params['created_at'] = date('Y-m-d H:i:s');
            $user = $this->model->save($params);
            AdminActionLog::addLog(0, $this->admin_id, '新增三方', json_encode($params));
            
            // 清除相关缓存
            $this->clearSupplierRelatedCache();
            
            return json(makeSuccessData($user, '添加成功'));
        }
    }

    /**
     * 刷新供应商余额
     */
    private function refreshSupplierBalances($suppliers)
    {
        try {
            $balanceLogic = new \app\supplier\logic\Balance();
        } catch (\Exception $e) {
            \think\facade\Log::error('初始化Balance逻辑类失败: ' . $e->getMessage());
            return $suppliers;
        }
        
        foreach ($suppliers as &$supplier) {
            // 只刷新有控制器的供应商
            if (!empty($supplier['controller']) && $supplier['controller'] !== 'empty') {
                try {
                    // 查询实时余额
                    $balanceData = $balanceLogic->query($supplier['controller']);
                    
                    if (!empty($balanceData)) {
                        // 支持多种余额字段格式
                        $balance = null;
                        $freezeMoney = null;
                        
                        // 直接格式: {"money": 1000, "freeze_money": 100}
                        if (isset($balanceData['money'])) {
                            $balance = $balanceData['money'];
                            $freezeMoney = $balanceData['freeze_money'] ?? 0;
                        }
                        // Cashy格式: {"data": {"balance": 1000, "unBalance": 100}}
                        elseif (isset($balanceData['data']['balance'])) {
                            $balance = $balanceData['data']['balance'];
                            $freezeMoney = $balanceData['data']['unBalance'] ?? $balanceData['data']['unbalance'] ?? 0;
                        }
                        // 其他格式: {"balance": 1000, "frozen": 100}
                        elseif (isset($balanceData['balance'])) {
                            $balance = $balanceData['balance'];
                            $freezeMoney = $balanceData['frozen'] ?? $balanceData['freeze_money'] ?? 0;
                        }
                        
                        // 如果成功解析到余额，则更新数据库
                        if ($balance !== null) {
                            $supplier['money'] = $balance;
                            $supplier['freeze_money'] = $freezeMoney ?? 0;
                            
                            // 更新数据库
                            \app\model\Supplier::where('id', $supplier['id'])->update([
                                'money' => $supplier['money'],
                                'freeze_money' => $supplier['freeze_money'],
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                            
                            \think\facade\Log::info("供应商余额更新成功: ID={$supplier['id']}, Name={$supplier['name']}, Balance={$balance}, Freeze={$freezeMoney}");
                        } else {
                            \think\facade\Log::warning("供应商余额数据格式不支持: ID={$supplier['id']}, Data=" . json_encode($balanceData, JSON_UNESCAPED_UNICODE));
                        }
                        
                        // 记录更新日志
                        AdminActionLog::addLog(0, $this->admin_id, '刷新供应商余额', 
                            '供应商: ' . $supplier['name'] . ', 余额: ' . $supplier['money'] . ', 冻结: ' . $supplier['freeze_money']);
                    }
                } catch (\Exception $e) {
                    // 记录错误但不影响其他供应商
                    \think\facade\Log::error('刷新供应商余额失败: ' . ($supplier['name'] ?? 'Unknown') . ' - ' . $e->getMessage());
                }
            }
        }
        
        return $suppliers;
    }

    /**
     * 清除供应商相关缓存
     */
    private function clearSupplierRelatedCache()
    {
        try {
            // 清除Config控制器的缓存（包含suppler_list）
            $configCacheKey = "admin_config_key:" . date('ymdh');
            Cache::delete($configCacheKey);
            
            // 清除其他可能的供应商相关缓存
            $cacheKeys = [
                'supplier_list',
                'suppler_list',
                'admin_supplier_list'
            ];
            
            foreach ($cacheKeys as $key) {
                Cache::delete($key);
            }
            
            // 记录缓存清除日志
            AdminActionLog::addLog(0, $this->admin_id, '清除供应商相关缓存', '清除缓存键: ' . $configCacheKey);
            
        } catch (\Exception $e) {
            // 缓存清除失败不影响主流程
            \think\facade\Log::error('清除供应商缓存失败: ' . $e->getMessage());
        }
    }

    /**
     * 刷新单个供应商余额
     */
    public function refreshBalance()
    {
        $supplierId = $this->request->param('id', 0);
        if (!$supplierId) {
            return json(makeErrorData([], '供应商ID不能为空'));
        }
        
        $supplier = $this->model->where('id', $supplierId)->findOrEmpty();
        if ($supplier->isEmpty()) {
            return json(makeErrorData([], '供应商不存在'));
        }
        
        if (empty($supplier->controller) || $supplier->controller === 'empty') {
            return json(makeErrorData([], '该供应商不支持余额查询'));
        }
        
        try {
            $balanceLogic = new \app\supplier\logic\Balance();
            $balanceData = $balanceLogic->query($supplier->controller);
            
            if (!empty($balanceData)) {
                $oldMoney = $supplier->money;
                $oldFreezeMoney = $supplier->freeze_money;
                
                // 支持多种余额字段格式
                $balance = null;
                $freezeMoney = null;
                
                // 直接格式: {"money": 1000, "freeze_money": 100}
                if (isset($balanceData['money'])) {
                    $balance = $balanceData['money'];
                    $freezeMoney = $balanceData['freeze_money'] ?? 0;
                }
                // Cashy格式: {"data": {"balance": 1000, "unBalance": 100}}
                elseif (isset($balanceData['data']['balance'])) {
                    $balance = $balanceData['data']['balance'];
                    $freezeMoney = $balanceData['data']['unBalance'] ?? $balanceData['data']['unbalance'] ?? 0;
                }
                // 其他格式: {"balance": 1000, "frozen": 100}
                elseif (isset($balanceData['balance'])) {
                    $balance = $balanceData['balance'];
                    $freezeMoney = $balanceData['frozen'] ?? $balanceData['freeze_money'] ?? 0;
                }
                
                // 如果成功解析到余额，则更新
                if ($balance !== null) {
                    $supplier->money = $balance;
                    $supplier->freeze_money = $freezeMoney ?? 0;
                    $supplier->updated_at = date('Y-m-d H:i:s');
                    $supplier->save();
                } else {
                    return json(makeErrorData([], '余额数据格式不支持'));
                }
                
                // 记录操作日志
                AdminActionLog::addLog(0, $this->admin_id, '刷新供应商余额', 
                    '供应商: ' . $supplier->name . 
                    ', 原余额: ' . $oldMoney . ' -> 新余额: ' . $supplier->money .
                    ', 原冻结: ' . $oldFreezeMoney . ' -> 新冻结: ' . $supplier->freeze_money);
                
                return json(makeSuccessData([
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'money' => $supplier->money,
                    'freeze_money' => $supplier->freeze_money,
                    'updated_at' => $supplier->updated_at
                ], '余额刷新成功'));
            } else {
                return json(makeErrorData([], '获取余额失败，请检查供应商配置'));
            }
            
        } catch (\Exception $e) {
            \think\facade\Log::error('刷新供应商余额失败: ' . $e->getMessage());
            return json(makeErrorData([], '刷新余额失败: ' . $e->getMessage()));
        }
    }

    /**
     * 批量刷新所有供应商余额
     */
    public function refreshAllBalances()
    {
        try {
            $suppliers = $this->model->where('status', 1)
                ->where('controller', '<>', '')
                ->where('controller', '<>', 'empty')
                ->select();
            
            $successCount = 0;
            $failCount = 0;
            $balanceLogic = new \app\supplier\logic\Balance();
            
            foreach ($suppliers as $supplier) {
                try {
                    $balanceData = $balanceLogic->query($supplier->controller);
                    
                    if (!empty($balanceData)) {
                        $oldMoney = $supplier->money;
                        $oldFreezeMoney = $supplier->freeze_money;
                        
                        // 支持多种余额字段格式
                        $balance = null;
                        $freezeMoney = null;
                        
                        // 直接格式: {"money": 1000, "freeze_money": 100}
                        if (isset($balanceData['money'])) {
                            $balance = $balanceData['money'];
                            $freezeMoney = $balanceData['freeze_money'] ?? 0;
                        }
                        // Cashy格式: {"data": {"balance": 1000, "unBalance": 100}}
                        elseif (isset($balanceData['data']['balance'])) {
                            $balance = $balanceData['data']['balance'];
                            $freezeMoney = $balanceData['data']['unBalance'] ?? $balanceData['data']['unbalance'] ?? 0;
                        }
                        // 其他格式: {"balance": 1000, "frozen": 100}
                        elseif (isset($balanceData['balance'])) {
                            $balance = $balanceData['balance'];
                            $freezeMoney = $balanceData['frozen'] ?? $balanceData['freeze_money'] ?? 0;
                        }
                        
                        // 如果成功解析到余额，则更新
                        if ($balance !== null) {
                            $supplier->money = $balance;
                            $supplier->freeze_money = $freezeMoney ?? 0;
                            $supplier->updated_at = date('Y-m-d H:i:s');
                            $supplier->save();
                            $successCount++;
                        } else {
                            $failCount++;
                            \think\facade\Log::error('余额数据格式不支持: ' . $supplier->name . ' - ' . json_encode($balanceData));
                        }
                    } else {
                        $failCount++;
                    }
                } catch (\Exception $e) {
                    $failCount++;
                    \think\facade\Log::error('刷新供应商余额失败: ' . $supplier->name . ' - ' . $e->getMessage());
                }
            }
            
            // 记录操作日志
            AdminActionLog::addLog(0, $this->admin_id, '批量刷新供应商余额', 
                '成功: ' . $successCount . '个, 失败: ' . $failCount . '个');
            
            return json(makeSuccessData([
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'total_count' => count($suppliers)
            ], '批量刷新完成'));
            
        } catch (\Exception $e) {
            \think\facade\Log::error('批量刷新供应商余额失败: ' . $e->getMessage());
            return json(makeErrorData([], '批量刷新失败: ' . $e->getMessage()));
        }
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\Supplier();
    }
}
