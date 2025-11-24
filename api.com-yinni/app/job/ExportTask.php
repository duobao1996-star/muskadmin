<?php

namespace app\job;

use app\model\Download;
use Exception;
use think\facade\Log;
use think\queue\Job;

/**
 * 导出任务队列处理
 * 用于处理导出Excel/CSV文件的异步任务
 */
class ExportTask
{
    /**
     * @var string
     */
    private $fullPath;
    /**
     * @var string
     */
    private $path;
    /**
     * fire是消息队列默认调用的方法
     * @param Job $job 当前的任务对象
     * @param array|mixed $data 发布任务时自定义的数据
     */
    public function fire(Job $job, $data)
    {
        //检查任务重试次数
        if ($job->attempts() >= 3) {
            Log::channel('job')->record("导出任务已达最大重试次数停止");
            $job->delete(); // 删除任务
            return;
        }

        Log::channel('job')->info('开始处理导出任务: ' . json_encode($data));
        
        if (empty($data) || empty($data['download_id'])) {
            Log::channel('job')->error(sprintf('[%s][%s] 导出任务数据不完整', __CLASS__, __FUNCTION__));
            $job->delete();
            return;
        }

        try {
            // 执行导出任务
            if ($this->doExportTask($data['download_id'])) {
                Log::channel('job')->record("导出任务完成");
                $job->delete(); // 任务执行成功后删除
            } else {
                Log::channel('job')->record("导出任务失败，重试次数: " . $job->attempts());
                $job->release(60 * $job->attempts()); // 延迟重试
            }
        } catch (Exception $e) {
            Log::channel('job')->error("导出任务异常: " . $e->getMessage());
            $job->release(60 * $job->attempts());
        }
    }

    /**
     * 执行导出任务
     * @param int $downloadId 下载任务ID
     * @return bool
     */
    private function doExportTask($downloadId)
    {
        try {
            // 获取下载任务信息
            $info = Download::where('id', $downloadId)->where('status', '1')->findOrEmpty();
            if ($info->isEmpty()) {
                Log::channel('job')->error("导出任务不存在或已处理: " . $downloadId);
                return false;
            }
            
            // 详细日志
            Log::channel('job')->info("开始处理导出任务 - ID: {$downloadId}, Type: {$info->type}, Role: {$info->role}, MchId: {$info->mch_id}");

            // 更新状态为正在处理
            $res = Download::where('id', $downloadId)->where('status', '1')->update(['status' => 2]);
            if (!$res) {
                Log::channel('job')->error("导出任务正在处理中: " . $downloadId);
                return false;
            }

            // 设置执行时间和内存限制
            set_time_limit(7200); // 2小时
            ini_set('memory_limit', '512M'); // 512MB - 已使用chunk分块处理，不需要过高的内存限制

            $path = '';
            if ($info->type == Download::TYPE_DAISHOU) {
                $path = $this->dealDaishou($info);
            } elseif ($info->type == Download::TYPE_DAIFU) {
                $path = $this->dealDaifu($info);
            } elseif ($info->type == Download::TYPE_ZIJIN) {
                $path = $this->dealZijin($info);
            }

            // 更新任务状态
            $baseData = [
                'status' => !empty($path) ? 3 : 4, // 3=完成，4=失败
                'updated_at' => date('Y-m-d H:i:s'),
                'path' => $path,
                'name' => basename($path),
            ];

            Download::where('id', $downloadId)->update($baseData);
            
            Log::channel('job')->info("导出任务处理完成: " . $downloadId . ", 文件路径: " . $path);
            return !empty($path);

        } catch (Exception $e) {
            Log::channel('job')->error("导出任务处理异常: " . $e->getMessage());
            // 更新状态为失败
            Download::where('id', $downloadId)->update([
                'status' => 4,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            return false;
        }
    }

    /**
     * 处理代收订单导出
     */
    private function dealDaishou($info)
    {
        try {
            $this->path = self::getSavePath();
            $this->fullPath = $this->path . $info->name;
            $this->fullPath = str_replace('xlsx', 'csv', $this->fullPath);

            $params = json_decode($info->param, true);

            if (empty($params['history'])) {
                $model = new \app\model\Order();
            } else {
                $model = new \app\model\OrderHistory();
            }

            if (!empty($params['status']) && $params['status'] == 99) {
                $params['status'] = 0;
                $model = $model->where('status', '=', 0);
            }

            if (!empty($params['created_at'])) {
                // 兼容两种字段名：order_at 和 created_at
                $model = $model->whereBetweenTime('order_at', $params['created_at'][0], $params['created_at'][1]);
            }
            if (!empty($params['pay_at'])) {
                $model = $model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
            }

            $field = 'id,mch_id,order_num,out_trade_no,passageway_id,passageway_type_id,total_fee,mch_income,status,order_at,pay_at,notice_at';

            if (!empty($params['mch_id'])) {
                $model = $model->where(['mch_id' => $params['mch_id']]);
            }

            $keyField = [
                '序号',
                '商户号',
                '商户订单号',
                '平台订单号',
                '订单金额',
                '出账金额',
                '下单时间',
                '支付时间',
                '通知时间',
                '状态',
                '商户名称',
            ];
            // 判断role是否包含admin（排除mch和daili）
            $roleArray = explode(',', $info->role);
            $isAdminUser = in_array('admin', $roleArray) && !in_array('mch', $roleArray) && !in_array('daili', $roleArray);
            
            if ($isAdminUser) {
                $keyField[] = '通道';
            } else {
                // 商户导出只显示通道类型
                $keyField[] = '通道类型';
            }

            $fileHandle = fopen($this->fullPath, 'a');
            fputcsv($fileHandle, $keyField);

            // 获取所有通道类型信息，确保键是整数类型（避免字符串/整数类型不匹配）
            $passagewayTypeList = [];
            $passagewayTypes = \app\model\PassagewayType::field('id,name')->select();
            foreach ($passagewayTypes as $type) {
                $passagewayTypeList[(int)$type->id] = $type->name;
            }
            
            // 获取所有通道信息（包含通道类型ID），用于备用获取
            $passagewayData = \app\model\Passageway::field('id,name,type_id')->select()->toArray();
            $passagewayList = [];
            foreach ($passagewayData as $way) {
                $passagewayList[$way['id']] = [
                    'name' => $way['name'],
                    'type_id' => $way['type_id'] ?? 0
                ];
            }
            
            $model->field($field)
                ->order('id desc')
                ->chunk(2000, function ($items) use ($fileHandle, $info, $isAdminUser, $passagewayTypeList, $passagewayList) {
                    foreach ($items as $item) {
                        $mchInfo = \app\model\Mch::getMchInfoById($item->mch_id);
                        $item->status_name = \app\model\Order::getStatusName($item->status);
                        $item->mch_name = $mchInfo['name'];
                        
                        // 获取通道信息
                        $passagewayInfo = \app\model\Passageway::getInfoById($item->passageway_id);
                        
                        if ($isAdminUser) {
                            $item->passageway_name = $passagewayInfo->name ?? '';
                        } else {
                            // 商户只获取通道类型名称（直接使用订单表中的 passageway_type_id 字段）
                            $passagewayTypeId = null;
                            
                            // 方法1：优先使用订单表中的 passageway_type_id 字段（直接访问字段值，不依赖 isset）
                            $typeIdValue = $item->passageway_type_id ?? null;
                            if ($typeIdValue !== null && $typeIdValue !== '' && $typeIdValue !== 0) {
                                $passagewayTypeId = (int)$typeIdValue;
                            }
                            // 方法2：如果订单表中没有，通过通道关联获取
                            elseif (!empty($passagewayInfo)) {
                                $typeIdValue = $passagewayInfo->type_id ?? null;
                                if ($typeIdValue !== null && $typeIdValue !== '' && $typeIdValue !== 0) {
                                    $passagewayTypeId = (int)$typeIdValue;
                                }
                            }
                            // 方法3：如果关联查询失败，从预加载的通道列表中获取
                            if ($passagewayTypeId === null && !empty($item->passageway_id) && isset($passagewayList[$item->passageway_id])) {
                                $typeId = $passagewayList[$item->passageway_id]['type_id'] ?? null;
                                if ($typeId !== null && $typeId !== '' && $typeId !== 0) {
                                    $passagewayTypeId = (int)$typeId;
                                }
                            }
                            
                            // 根据通道类型ID获取名称（确保键类型匹配，同时尝试整数和字符串键）
                            if ($passagewayTypeId !== null && $passagewayTypeId > 0) {
                                // 优先尝试整数键
                                if (isset($passagewayTypeList[$passagewayTypeId])) {
                                    $item->passageway_type_name = $passagewayTypeList[$passagewayTypeId];
                                } 
                                // 如果整数键不存在，尝试字符串键（兼容性处理）
                                elseif (isset($passagewayTypeList[(string)$passagewayTypeId])) {
                                    $item->passageway_type_name = $passagewayTypeList[(string)$passagewayTypeId];
                                } else {
                                    $item->passageway_type_name = '';
                                }
                            } else {
                                // 如果所有方法都失败，显示空字符串
                                $item->passageway_type_name = '';
                            }
                        }
                        
                        // 按顺序手动组装数组，确保与表头顺序一致
                        $row = [
                            $item->id,
                            $item->mch_id,
                            $item->order_num,
                            $item->out_trade_no,
                            $item->total_fee,
                            $item->mch_income,
                            $item->order_at ?? $item->created_at ?? '',  // 兼容两种字段名
                            $item->pay_at,
                            $item->notice_at,
                            $item->status_name,
                            $item->mch_name,
                        ];
                        if ($isAdminUser) {
                            $row[] = $item->passageway_name ?? '';
                        } else {
                            // 商户只显示通道类型
                            $row[] = $item->passageway_type_name ?? '';
                        }
                        fputcsv($fileHandle, $row);
                    }
                });
            fclose($fileHandle);
            return $this->fullPath;
        } catch (Exception $exception) {
            Log::channel('job')->error("代收订单导出异常: " . $exception->getMessage());
            return false;
        }
    }

    /**
     * 处理代付订单导出
     */
    private function dealDaifu($info)
    {
        try {
            $params = json_decode($info->param, true);
            if (empty($params['history'])) {
                $model = new \app\model\PayOrder();
            } else {
                $model = new \app\model\PayOrderHistory();
            }

            if (!empty($params['status']) && $params['status'] == 99) {
                $params['status'] = 0;
                $model = $model->where('status', '=', 0);
            }

            $eqKeyList = [
                'order_num',
                'out_trade_no',
                'pay_way_id',
                'status',
                'passageway_type_id',
                'mch_id'
            ];
            foreach ($eqKeyList as $key => $value) {
                if (!empty($params[$value])) {
                    $model = $model->where($value, '=', $params[$value]);
                }
            }

            if (!empty($params['created_at'])) {
                $model = $model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
            }
            if (!empty($params['pay_at'])) {
                $model = $model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
            }

            // 添加 supplier_number 字段以支持上游供应商信息导出
            $field = 'id,mch_id,order_num,out_trade_no,pay_way_id,order_fee,total_fee,status,created_at,pay_at,notice_at,supplier_number';

            if (!empty($params['mch_id'])) {
                $model = $model->where(['mch_id' => $params['mch_id']]);
            }

            $this->path = self::getSavePath();
            $this->fullPath = $this->path . $info->name;
            $this->fullPath = str_replace('xlsx', 'csv', $this->fullPath);
            
            $fileHandle = fopen($this->fullPath, 'a');
            
            // 写入标题行（第一行）
            $titleRow = ['代付订单' . date('Y年m月d日H时i分')];
            fputcsv($fileHandle, $titleRow);
            
            $keyFiled = [
                '序号',
                '商户号',
                '商户名称',
                '商户订单号',
                '平台订单号',
                '订单金额',
                '出账金额',
                '下单时间',
                '支付时间',
                '通知时间',
                '状态',
            ];

            // 判断role是否包含admin（排除mch和daili）
            $roleArray = explode(',', $info->role);
            $isAdminUser = in_array('admin', $roleArray) && !in_array('mch', $roleArray) && !in_array('daili', $roleArray);
            
            if ($isAdminUser) {
                $keyFiled[] = '通道';
                $keyFiled[] = '上游供应商';
                $keyFiled[] = '上游订单号';
            } else {
                // 商户导出只显示通道类型
                $keyFiled[] = '通道类型';
            }
            fputcsv($fileHandle, $keyFiled);

            // 获取所有通道类型信息
            $payWayTypeList = \app\model\PayWayType::column('name', 'id');

            $model->field($field)
                ->order('id desc')
                ->chunk(2000, function ($items) use ($fileHandle, $info, $isAdminUser, $payWayTypeList) {
                    foreach ($items as $item) {
                        $mchInfo = \app\model\Mch::getMchInfoById($item->mch_id);
                        $item->status_name = \app\model\PayOrder::getStatusName($item->status);
                        $item->mch_name = $mchInfo['name'];
                        
                        // 获取通道信息
                        $paywayInfo = \app\model\PayWay::getInfoById($item->pay_way_id);
                        
                        if ($isAdminUser) {
                            $item->payway_name = $paywayInfo->name ?? '';
                            
                            // 获取上游供应商信息
                            $item->supplier_name = '';
                            $item->supplier_number = $item->supplier_number ?? '';
                            
                            if ($paywayInfo && !empty($paywayInfo->supplier_id)) {
                                $supplierInfo = \app\model\Supplier::find($paywayInfo->supplier_id);
                                if ($supplierInfo) {
                                    $item->supplier_name = $supplierInfo->name ?? '';
                                }
                            }
                        } else {
                            // 商户只获取通道类型名称
                            if (!empty($paywayInfo->pay_way_type_id) && isset($payWayTypeList[$paywayInfo->pay_way_type_id])) {
                                $item->payway_type_name = $payWayTypeList[$paywayInfo->pay_way_type_id];
                            } else {
                                $item->payway_type_name = '未知类型';
                            }
                        }

                        // 按顺序手动组装数组，确保与表头顺序一致
                        $row = [
                            $item->id,
                            $item->mch_id,
                            $item->mch_name,
                            $item->order_num,
                            $item->out_trade_no,
                            $item->order_fee,
                            $item->total_fee,
                            $item->created_at,
                            $item->pay_at,
                            $item->notice_at,
                            $item->status_name,
                        ];
                        if ($isAdminUser) {
                            $row[] = $item->payway_name ?? '';
                            $row[] = $item->supplier_name ?? '';
                            $row[] = $item->supplier_number ?? '';
                        } else {
                            // 商户只显示通道类型
                            $row[] = $item->payway_type_name ?? '';
                        }
                        fputcsv($fileHandle, $row);
                    }
                });
            fclose($fileHandle);
            return $this->fullPath;
        } catch (Exception $exception) {
            Log::channel('job')->error("代付订单导出异常: " . $exception->getMessage());
            return false;
        }
    }

    /**
     * 处理资金流水导出
     */
    private function dealZijin($info)
    {
        try {
            $this->path = self::getSavePath();
            $this->fullPath = $this->path . $info->name;
            $this->fullPath = str_replace('xlsx', 'csv', $this->fullPath);

            $params = json_decode($info->param, true);

            if (empty($params['history'])) {
                $model = new \app\model\MoneyLog();
            } else {
                $model = new \app\model\MoneyLogHistory();
            }
            
            if (!empty($params['name'])) {
                $model = $model->where('name', 'like', '%' . $params['name'] . '%');
            }

            $eqKeyList = [
                'order_num',
                'out_trade_no',
                'type',
                'mch_id'
            ];
            foreach ($eqKeyList as $key => $value) {
                if (!empty($params[$value])) {
                    $model = $model->where($value, '=', $params[$value]);
                }
            }
            
            if (!empty($params['direction'])) {
                if ($params['direction'] > 0) {
                    $model = $model->where('action_money', '>', 0);
                }
                if ($params['direction'] < 0) {
                    $model = $model->where('action_money', '<', 0);
                }
            }
            
            if (!empty($params['created_at'])) {
                $model = $model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
            }
            if (!empty($params['mch_id'])) {
                $model = $model->where(['mch_id' => $params['mch_id']]);
            }

            $fileHandle = fopen($this->fullPath, 'a');
            $field = 'id,mch_id,before_money,action_money,after_money,order_num,out_trade_no,created_at,remark,type';
            fputcsv($fileHandle, [
                '序号',
                '商户号',
                '发生前',
                '发生金额',
                '发生后',
                '商户订单号',
                '平台订单号',
                '时间',
                '备注',
                '商户名称',
                '类型',
            ]);

            $model->field($field)
                ->order('id desc')
                ->chunk(2000, function ($items) use ($fileHandle) {
                    foreach ($items as $item) {
                        $mchInfo = \app\model\Mch::getMchInfoById($item->mch_id);
                        $item->mch_name = $mchInfo['name'];
                        $item->type_name = \app\model\MoneyLog::getTypeName($item->type);
                        $temp = $item->toArray();
                        unset($temp['type']);
                        fputcsv($fileHandle, $temp);
                    }
                });
            fclose($fileHandle);
            return $this->fullPath;
        } catch (Exception $exception) {
            Log::channel('job')->error("资金流水导出异常: " . $exception->getMessage());
            return false;
        }
    }

    /**
     * 获取保存路径
     */
    private static function getSavePath()
    {
        $path = runtime_path() . date('Ymd') . '/';
        if (!file_exists($path)) {
            mkdirs($path);
        }
        return $path;
    }
}
