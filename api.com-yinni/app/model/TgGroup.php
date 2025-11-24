<?php

namespace app\model;
use think\Model;

/**
 * 代付通道
 */
class TgGroup extends Model
{



    public static function addGroup($chat, $updateId = null)
    {
        if (empty($chat['id'])) {
            return;
        }
        
        // 使用缓存减少数据库查询
        $cacheKey = "tg_group_exists:" . $chat['id'];
        $exists = \think\facade\Cache::get($cacheKey);
        
        if ($exists === null) {
            // 缓存中没有，查询数据库
            $temp = self::where('chat_id', $chat['id'])->findOrEmpty();
            $exists = !$temp->isEmpty();
            
            if (!$exists) {
                // 新群组，插入数据
                $data = [
                    'chat_id' => $chat['id'],
                    'chat_title' => $chat['title'] ?? '',
                    'chat_type' => $chat['type'] ?? '',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                try {
                    self::insertGetId($data);
                    $exists = true;
                    \think\facade\Log::write("新群组添加: " . $chat['id'] . " - " . ($chat['title'] ?? ''), 'info');
                } catch (\Exception $e) {
                    \think\facade\Log::write("群组添加失败: " . $e->getMessage(), 'error');
                    return;
                }
            }
            
            // 缓存群组存在状态，5分钟有效
            \think\facade\Cache::set($cacheKey, $exists, 300);
        }
        
        // 如果群组存在且有updateId，更新最后活跃时间
        if ($exists && !empty($updateId)) {
            try {
                // 使用批量更新，减少数据库压力
                self::where('chat_id', $chat['id'])->update([
                    'update_id' => $updateId,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            } catch (\Exception $e) {
                // 更新失败不影响主流程，只记录日志
                \think\facade\Log::write("群组更新失败 ChatID[{$chat['id']}]: " . $e->getMessage(), 'error');
            }
        }
    }
    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }
}
