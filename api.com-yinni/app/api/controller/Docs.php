<?php
declare (strict_types = 1);

namespace app\api\controller;

use app\BaseController;
use app\model\Passageway;

class Docs extends BaseController
{
    /**
     * 返回中国区API文档
     */
    public function muskCnDocs()
    {
        $filePath = app()->getRootPath() . 'public/api/musk-cn-docs.html';
        
        if (!file_exists($filePath)) {
            return json(['code' => 404, 'msg' => '文档文件不存在', 'data' => []]);
        }
        
        $content = file_get_contents($filePath);
        
        return response($content, 200, [
            'Content-Type' => 'text/html; charset=utf-8'
        ]);
    }
    
    /**
     * 获取开启的 Range 通道列表
     */
    public function rangeChannels()
    {
        $channels = Passageway::alias('p')
            ->leftJoin('passageway_type pt', 'pt.id = p.type_id')
            ->where('p.status', 1)
            ->where('p.show', 1)
            ->where('p.income_type', 2)
            ->field('p.id,p.name,p.type_id,pt.name as type_name,p.income_value,p.cost_rate,p.weight')
            ->order(['p.weight' => 'desc', 'p.id' => 'asc'])
            ->select()
            ->map(function ($item) {
                $item = $item->toArray();
                $item['income_ranges'] = $this->formatIncomeValue($item['income_value'] ?? '');
                return $item;
            })
            ->values()
            ->toArray();
        
        return json(makeSuccessData([
            'count' => count($channels),
            'list'  => $channels
        ]));
    }
    
    private function formatIncomeValue(?string $value): array
    {
        if (empty($value)) {
            return [];
        }
        $value = str_replace(['，', '、', "\n", "\r"], ['|', '|', '|', ''], $value);
        $parts = array_filter(array_map('trim', explode('|', $value)));
        $result = [];
        foreach ($parts as $part) {
            if (strpos($part, '-') !== false) {
                [$min, $max] = array_map('trim', explode('-', $part, 2));
                $result[] = [
                    'type' => 'range',
                    'min'  => $min,
                    'max'  => $max,
                    'label'=> "{$min} - {$max}"
                ];
            } else {
                $result[] = [
                    'type'  => 'fixed',
                    'value' => $part,
                    'label' => $part
                ];
            }
        }
        return $result;
    }
    
    /**
     * 返回历史印尼银行列表HTML（兼容旧链接）
     */
    public function indonesiaBankList()
    {
        $filePath = app()->getRootPath() . 'public/api/indonesia-bank-list.html';
        
        if (!file_exists($filePath)) {
            return json(['code' => 404, 'msg' => '文档文件不存在', 'data' => []]);
        }
        
        $content = file_get_contents($filePath);
        
        return response($content, 200, [
            'Content-Type' => 'text/html; charset=utf-8'
        ]);
    }
}

