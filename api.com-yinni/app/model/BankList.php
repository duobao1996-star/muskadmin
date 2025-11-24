<?php

namespace app\model;

use think\Model;

/**
 * 银行列表模型
 */
class BankList extends Model
{
    protected $table = 'bank_list';
    
    protected $autoWriteTimestamp = true;
    
    protected $createTime = 'created_at';
    
    protected $updateTime = 'updated_at';
    
    /**
     * 根据银行代码获取银行信息
     * @param string $bankCode 银行代码
     * @param string $supplier 供应商，默认zepay
     * @return array|null
     */
    public static function getBankByCode($bankCode, $supplier = 'zepay')
    {
        // 优先使用映射表查询（新方式）
        $mapping = \think\facade\Db::name('bank_supplier_mapping')
            ->alias('m')
            ->join('bank_list b', 'm.bank_id = b.id')
            ->where('m.supplier', $supplier)
            ->where('m.supplier_bank_code', $bankCode)
            ->where('m.status', 1)
            ->where('b.status', 1)
            ->field('b.bank_code, b.bank_name, m.supplier_bank_code')
            ->find();
            
        if ($mapping) {
            return [
                'accountType' => $mapping['supplier_bank_code'],
                'bankName' => $mapping['bank_name']
            ];
        }
        
        // 兼容旧方式：直接从bank_list表查询
        $bank = self::where('bank_code', $bankCode)
            ->where('supplier', $supplier)
            ->where('status', 1)
            ->find();
            
        if ($bank) {
            return [
                'accountType' => $bank->bank_code,
                'bankName' => $bank->bank_name
            ];
        }
        
        return null;
    }
    
    /**
     * 获取所有启用的银行列表
     * @param string $supplier 供应商，默认zepay
     * @param int $countryId 国家ID，默认10019（越南）
     * @return array
     */
    public static function getActiveBanks($supplier = 'zepay', $countryId = 10019)
    {
        // 优先使用映射表查询（新方式）
        $mappings = \think\facade\Db::name('bank_supplier_mapping')
            ->alias('m')
            ->join('bank_list b', 'm.bank_id = b.id')
            ->where('m.supplier', $supplier)
            ->where('b.country_id', $countryId)
            ->where('m.status', 1)
            ->where('b.status', 1)
            ->field('b.bank_name, m.supplier_bank_code')
            ->order('m.supplier_bank_code', 'asc')
            ->select();
            
        if (!empty($mappings)) {
            $result = [];
            foreach ($mappings as $mapping) {
                $result[$mapping['supplier_bank_code']] = $mapping['bank_name'];
            }
            return $result;
        }
        
        // 兼容旧方式：直接从bank_list表查询
        return self::where('supplier', $supplier)
            ->where('country_id', $countryId)
            ->where('status', 1)
            ->order('bank_code', 'asc')
            ->column('bank_name', 'bank_code');
    }
    
    /**
     * 根据银行名称模糊搜索银行
     * @param string $bankName 银行名称
     * @param string $supplier 供应商，默认zepay
     * @return array
     */
    public static function searchBanksByName($bankName, $supplier = 'zepay')
    {
        return self::where('supplier', $supplier)
            ->where('status', 1)
            ->where('bank_name', 'like', '%' . $bankName . '%')
            ->order('bank_code', 'asc')
            ->select()
            ->toArray();
    }
    
    /**
     * 获取银行代码映射表（兼容旧代码）
     * @param string $supplier 供应商，默认zepay
     * @param int $countryId 国家ID，默认10019（越南）
     * @return array
     */
    public static function getBankMappingTable($supplier = 'zepay', $countryId = 10019)
    {
        // 优先使用映射表查询（新方式）
        $mappings = \think\facade\Db::name('bank_supplier_mapping')
            ->alias('m')
            ->join('bank_list b', 'm.bank_id = b.id')
            ->where('m.supplier', $supplier)
            ->where('b.country_id', $countryId)
            ->where('m.status', 1)
            ->where('b.status', 1)
            ->field('b.bank_name, m.supplier_bank_code')
            ->select();
            
        if (!empty($mappings)) {
            $mapping = [];
            foreach ($mappings as $item) {
                $mapping[$item['supplier_bank_code']] = [
                    'accountType' => $item['supplier_bank_code'],
                    'bankName' => $item['bank_name']
                ];
            }
            return $mapping;
        }
        
        // 兼容旧方式：直接从bank_list表查询
        $banks = self::where('supplier', $supplier)
            ->where('country_id', $countryId)
            ->where('status', 1)
            ->select();
            
        $mapping = [];
        foreach ($banks as $bank) {
            $mapping[$bank->bank_code] = [
                'accountType' => $bank->bank_code,
                'bankName' => $bank->bank_name
            ];
        }
        
        return $mapping;
    }
    
    /**
     * 同步银行数据（从ZEPAY接口获取最新数据）
     * @return array 同步结果
     */
    public static function syncBankData()
    {
        try {
            // 这里可以调用ZEPAY接口获取最新银行数据
            // 暂时返回成功状态
            return [
                'success' => true,
                'message' => '银行数据同步功能待实现',
                'count' => 0
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => '银行数据同步失败: ' . $e->getMessage(),
                'count' => 0
            ];
        }
    }
    
    /**
     * 添加银行到映射表
     * @param int $bankId 银行ID
     * @param string $supplier 通道名称
     * @param string $supplierBankCode 通道银行编码
     * @return bool
     */
    public static function addBankMapping($bankId, $supplier, $supplierBankCode)
    {
        try {
            $exists = \think\facade\Db::name('bank_supplier_mapping')
                ->where('bank_id', $bankId)
                ->where('supplier', $supplier)
                ->where('supplier_bank_code', $supplierBankCode)
                ->find();
                
            if ($exists) {
                return true; // 已存在，返回成功
            }
            
            \think\facade\Db::name('bank_supplier_mapping')->insert([
                'bank_id' => $bankId,
                'supplier' => $supplier,
                'supplier_bank_code' => $supplierBankCode,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 批量添加银行映射
     * @param array $mappings 映射数据数组
     * @return array 结果统计
     */
    public static function batchAddBankMappings($mappings)
    {
        $success = 0;
        $failed = 0;
        $errors = [];
        
        foreach ($mappings as $mapping) {
            if (self::addBankMapping(
                $mapping['bank_id'], 
                $mapping['supplier'], 
                $mapping['supplier_bank_code']
            )) {
                $success++;
            } else {
                $failed++;
                $errors[] = "银行ID: {$mapping['bank_id']}, 通道: {$mapping['supplier']}, 编码: {$mapping['supplier_bank_code']}";
            }
        }
        
        return [
            'success' => $success,
            'failed' => $failed,
            'errors' => $errors
        ];
    }
    
    /**
     * 获取所有支持的通道列表
     * @return array
     */
    public static function getSupportedSuppliers()
    {
        return \think\facade\Db::name('bank_supplier_mapping')
            ->distinct(true)
            ->column('supplier');
    }
    
    /**
     * 根据银行名称获取银行ID（用于映射表关联）
     * @param string $bankName 银行名称
     * @param int $countryId 国家ID
     * @return int|null
     */
    public static function getBankIdByName($bankName, $countryId = 10019)
    {
        $bank = self::where('bank_name', $bankName)
            ->where('country_id', $countryId)
            ->where('status', 1)
            ->find();
            
        return $bank ? $bank->id : null;
    }
}
