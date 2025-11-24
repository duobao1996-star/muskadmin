<?php

namespace app\supplier\logic;

use app\model\Supplier;
use app\supplier\factory\SupplierFactory;
use Exception;
use think\facade\Log;

class Balance
{
    public function updateBalance($supplierId)
    {
        Log::info('开始更新供应商余额: ID=' . $supplierId);
        
        $supplierInfo = Supplier::where('id', $supplierId)->findOrEmpty();
        if ($supplierInfo->isEmpty()) {
            Log::error('未找到供应商: ID=' . $supplierId);
            return false;
        }
        
        try {
            Log::info('开始查询供应商余额: ID=' . $supplierId . ', controller=' . $supplierInfo->controller);
            $array = $this->query($supplierInfo->controller);
            
            if (!empty($array)) {
                // 支持多种余额字段格式
                $balance = 0;
                $freezeMoney = 0;
                
                Log::info('供应商' . $supplierId . '余额查询结果: ' . json_encode($array, JSON_UNESCAPED_UNICODE));
                
                if (isset($array['money'])) {
                    // 直接格式: {"money": 1000, "freeze_money": 100}
                    $balance = $array['money'];
                    $freezeMoney = $array['freeze_money'] ?? 0;
                    Log::info('使用money字段格式: balance=' . $balance . ', freeze_money=' . $freezeMoney);
                } elseif (isset($array['data']['balance'])) {
                    // Cashy格式: {"status": "success", "data": {"balance": 1000, "unBalance": 100}}
                    $balance = $array['data']['balance'];
                    $freezeMoney = $array['data']['unBalance'] ?? $array['data']['unbalance'] ?? 0;
                    Log::info('使用data.balance字段格式: balance=' . $balance . ', freeze_money=' . $freezeMoney);
                } else {
                    Log::warning('供应商' . $supplierId . '余额数据格式不支持: ' . json_encode($array, JSON_UNESCAPED_UNICODE));
                    return false;
                }
                
                Log::info('供应商' . $supplierId . '余额解析结果: balance=' . $balance . ', freeze_money=' . $freezeMoney);
                
                // 更新数据库
                $supplierInfo->money = $balance;
                $supplierInfo->freeze_money = $freezeMoney;
                $supplierInfo->updated_at = date('Y-m-d H:i:s');
                
                $saveResult = $supplierInfo->save();
                if ($saveResult) {
                    Log::info('供应商' . $supplierId . '数据库更新成功: balance=' . $balance . ', freeze_money=' . $freezeMoney);
                    return $array;
                } else {
                    Log::error('供应商' . $supplierId . '数据库更新失败');
                    return false;
                }
            } else {
                Log::warning('供应商' . $supplierId . '余额查询返回空结果');
                return false;
            }
        } catch (Exception $exception) {
            Log::error('供应商' . $supplierId . '余额更新异常: ' . $exception->getMessage());
            Log::error('异常文件: ' . $exception->getFile() . ', 行号: ' . $exception->getLine());
            Log::error('异常堆栈: ' . $exception->getTraceAsString());
            return false;
        }
    }

    public function query($controller)
    {

        $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $controller);
        if (!empty($orderPayImpl)) {
            $resData = $orderPayImpl->balance();
            return $resData;
        }
    }

}
