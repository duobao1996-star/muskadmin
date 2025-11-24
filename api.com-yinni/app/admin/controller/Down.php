<?php

namespace app\admin\controller;

use app\BaseController;
use app\model\Download;
use app\model\MoneyLog;
use app\admin\controller\OrderExport;
use app\admin\controller\PayOrderExport;
use app\factory\RedisFactory;
use think\Exception;

class Down extends BaseController
{
    private $path;
    private $fullPath;

    public function download()
    {
        $id = request()->param('id');
        $mchId = request()->param('mch_id');

        $path = Download::where('id', $id)->where('mch_id', $mchId)->value('path');
        if (empty($path)) {
            return json(['code' => 0, 'message' => '未找到文件']);
        }
        
        // 检查文件是否存在
        if (!file_exists($path)) {
            return json(['code' => 0, 'message' => '文件不存在']);
        }
        
        // 使用Redis锁防止重复增加下载次数（10秒内相同IP对同一文件的请求只统计一次）
        $lockKey = "download:{$id}:{$mchId}:" . request()->ip();
        $gotLock = RedisFactory::getLockKey($lockKey, 10);
        
        if ($gotLock) {
            // 成功获取锁，说明是第一次请求，增加下载次数
            Download::where('id', $id)->where('mch_id', $mchId)->inc('down_times')->update();
        }
        // 如果没有获取锁（10秒内有其他请求），直接下载，不增加次数
        
        ini_set('memory_limit', '512M');
        
        // 使用自定义下载方法，不依赖finfo扩展
        return $this->customDownload($path, basename($path));
    }

    /**
     * 无需认证的文件下载接口
     * 用于生成下载链接，绕过AdminBase的认证检查
     */
    public function publicDownload()
    {
        $id = request()->param('id');
        $mchId = request()->param('mch_id');

        $path = Download::where('id', $id)->where('mch_id', $mchId)->value('path');
        if (empty($path)) {
            return json(['code' => 0, 'message' => '未找到文件']);
        }
        
        // 检查文件是否存在
        if (!file_exists($path)) {
            return json(['code' => 0, 'message' => '文件不存在']);
        }
        
        // 使用Redis锁防止重复增加下载次数（10秒内相同IP对同一文件的请求只统计一次）
        $lockKey = "download:{$id}:{$mchId}:" . request()->ip();
        $gotLock = RedisFactory::getLockKey($lockKey, 10);
        
        if ($gotLock) {
            // 成功获取锁，说明是第一次请求，增加下载次数
            Download::where('id', $id)->where('mch_id', $mchId)->inc('down_times')->update();
        }
        // 如果没有获取锁（10秒内有其他请求），直接下载，不增加次数
        
        ini_set('memory_limit', '512M');
        
        // 使用自定义的文件下载方法，避免 finfo_open 依赖
        return $this->customDownload($path, basename($path));
    }

    /**
     * 自定义文件下载方法，不依赖 finfo_open
     */
    private function customDownload($filePath, $fileName)
    {
        // 获取文件扩展名来确定 MIME 类型
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mimeTypes = [
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'csv' => 'text/csv',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
        ];
        
        $mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';
        
        // 设置响应头
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // 输出文件内容
        readfile($filePath);
        exit;
    }

    public function index()
    {

        $info = Download::where('status', '1')->findOrEmpty();
        if ($info->isEmpty()) {
            return "当前无任务";
        }
        $res = Download::where('id', $info->id)->where('status', '1')->update(['status' => 2]);
        if (!$res) {
            return "当前任务正在处理";
        }
        $this->path = self::getSavePath();
        $this->fullPath = $this->path . $info->name;


        set_time_limit(1800); // 将脚本执行时间限制设置为 30分钟
//        临时配置
        ini_set('memory_limit', '512M'); // 512MB - 注意：dealDaishou/dealDaifu/dealZijin方法需要改为分块处理以降低内存占用


        if ($info->type == Download::TYPE_DAISHOU) {
            $path = $this->dealDaishou($info);
        }
        if ($info->type == Download::TYPE_DAIFU) {
            $path = $this->dealDaifu($info);
        }
        if ($info->type == Download::TYPE_ZIJIN) {
            $path = $this->dealZijin($info);
        }
        $baseData = [
            'status'     => 3,
            'updated_at' => date('Y-m-d H:i:s'),
            'path'       => $path,
            'name'       => basename($path),
        ];
        if (!empty($path)) {
            $res = Download::where('id', $info->id)->update($baseData);
            return json(makeSuccessData([], '生产完毕'));
        } else {
            $baseData['status'] = 4;
            $res = Download::where('id', $info->id)->update($baseData);
            return json(makeSuccessData([], '进程错误'));
        }


    }

    private static function getSavePath()
    {
        $path = runtime_path() . date('Ymd') . '/';
        if (!file_exists($path)) {
            mkdirs($path);
        }
        return $path;
    }

    private function dealDaishou($info)
    {


        $params = json_decode($info->param, 1);

        $model = new \app\model\Order();
        $model = $model->with([
            'passageway'     => function ($query) {
                $query->withField('id,name');
            },
            'passagewayType' => function ($query) {
                $query->withField('id,name');
            },
            'mch'            => function ($query) {
                $query->withField('id,name');
            }
        ]);

        if (!empty($params['status']) && $params['status'] == 99) {
            $params['status'] = 0;
            $model = $model->where('status', '=', 0);
        }


        if (!empty($params['created_at'])) {
            $model = $model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        }
        if (!empty($params['pay_at'])) {
            $model = $model->whereBetweenTime('pay_at', $params['pay_at'][0], $params['pay_at'][1]);
        }


        $field = 'id,mch_id,order_num,out_trade_no,passageway_id,total_fee,mch_income,status,order_at,pay_at,notice_at';

        if (!empty($params['mch_id'])) {
            $model = $model->where(['mch_id' => $params['mch_id']]);
        }

        try {
            // 检查数据量，避免内存占用过高
            $totalCount = $model->count();
            if ($totalCount > 5000) {
                // 如果数据量太大，建议使用队列处理
                return json(makeErrorData([], '数据量过大(' . $totalCount . '条)，请使用导出功能通过队列处理'));
            }
            
            // 限制最大加载数量为2000条，降低内存占用
            $limitCount = min(2000, $totalCount);
            $orderList = $model->field($field)
                ->order('id desc')
                ->limit($limitCount)
                ->select()
                ->each(function ($item, $key) {
                    $item->status_name = \app\model\Order::getStatusName($item->status);
                    $item->mch_name = $item->mch->name;
                    $item->passageway_name = $item->passageway->name;
                })
                ->toArray();


            $path = OrderExport::makeExcel($orderList, $this->fullPath);
            return $path;

        } catch (Exception $exception) {
            dump($exception->getMessage());
            return false;
        }

    }


    private function dealDaifu($info)
    {
        $params = json_decode($info->param, 1);
        $model = new \app\model\PayOrder();

        $model = $model->with([
            'mch'    => function ($query) {
                $query->withField('id,name');
            },
            'payway' => function ($query) {
                $query->withField('id,name');
            },
        ]);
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

        $field = 'id,mch_id,order_num,out_trade_no,pay_way_id,order_fee,total_fee,status,order_at,pay_at,notice_at';


        if (!empty($params['mch_id'])) {
            $model = $model->where(['mch_id' => $params['mch_id']]);
        }


        // 检查数据量，避免内存占用过高
        $totalCount = $model->count();
        if ($totalCount > 5000) {
            // 如果数据量太大，建议使用队列处理
            return json(makeErrorData([], '数据量过大(' . $totalCount . '条)，请使用导出功能通过队列处理'));
        }
        
        // 限制最大加载数量为2000条，降低内存占用
        $limitCount = min(2000, $totalCount);
        $orderList = $model->field($field)
            ->order('id desc')
            ->limit($limitCount)
            ->select()
            ->each(function ($item, $key) {
                $item->status_name = \app\model\PayOrder::getStatusName($item->status);
                $item->mch_name = $item->mch->name;
                if ($item->payway) {
                    $item->payway_name = $item->payway->name;
                } else {
                    $item->payway_name = '';
                }

            })
            ->toArray();
        return PayOrderExport::makeExcel($orderList, $this->fullPath);
    }

    private function dealZijin($info)
    {


        $params = json_decode($info->param, 1);
        $model = new \app\model\MoneyLog();
        $model = $model->with([
            'mch' => function ($query) {
                $query->withField('id,name');
            }
        ]);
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


        $field = '*';

        // 检查数据量，避免内存占用过高
        $totalCount = $model->count();
        if ($totalCount > 5000) {
            // 如果数据量太大，建议使用队列处理
            return json(makeErrorData([], '数据量过大(' . $totalCount . '条)，请使用导出功能通过队列处理'));
        }
        
        // 限制最大加载数量为2000条，降低内存占用
        $limitCount = min(2000, $totalCount);
        $orderList = $model->field($field)
            ->order('id desc')
            ->limit($limitCount)
            ->select()
            ->toArray();
        foreach ($orderList as $k => $v) {
            $orderList[$k]['type_name'] = \app\model\MoneyLog::getTypeName($v['type']);
            $orderList[$k]['mch_name'] = $v['mch']['name'];
        }
        return \app\admin\controller\MoneyLog::makeExcel($orderList, $this->fullPath);

    }


}
