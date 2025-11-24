<?php
declare (strict_types=1);

namespace app\command;

use app\model\Download;
use app\model\Mch;
use app\model\MoneyLog;
use app\model\MoneyLogHistory;
use app\model\Order;
use app\model\OrderHistory;
use app\model\Passageway;
use app\model\PayOrder;
use app\model\PayOrderHistory;
use app\model\PayWay;
use Exception;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class exportXLSX extends Command
{
//php think  exportxlxs
//   /usr/bin/php /www/wwwroot/apib.musk.org/think  exportxlxs
    /**
     * @var string
     */
    private $fullPath;
    /**
     * @var string
     */
    private $path;

    protected function configure()
    {
        // 指令配置
        $this->setName('app\command\exportxlsx')
            ->setDescription('the app\command\exportxlsx command');
    }

    protected function executeback(Input $input, Output $output)
    {

        $field = 'id,mch_id,order_num,out_trade_no,passageway_id,total_fee,mch_income,status,created_at,pay_at,notice_at';
        $fileHandle = fopen('data.csv', 'a');
        Order::field($field)->where('id', '<', 100)->chunk(1000, function ($items) use ($fileHandle) {
            foreach ($items as $user) {
                $temp = $user->toArray();
                fputcsv($fileHandle, $temp);
                // 处理user模型对象
//                dump($user);
//                Log::write(json_encode($user), 'info');
            }
        });
        fclose($fileHandle);
        $output->writeln("over");
//
//        $orderList = $model->field($field)
//            ->order('id desc')
////            ->limit(60000)
//            ->limit(10)
//            ->select()
//            ->each(function ($item, $key) {
//                $temp = Mch::getMchInfoById($item->mch_id);
//                $passagewayInfo = Passageway::getInfoById($item->passageway_id);
//                $item->status_name = Order::getStatusName($item->status);
//                $item->mch_name = $temp['name'];
//                $item->passageway_name = $passagewayInfo['name'];
//            })
//            ->toArray();
//        var_dump($orderList[0]);
//        Log::write(json_encode($orderList), 'info');

//        $output->writeln(json_encode($orderList));
    }

    protected function execute(Input $input, Output $output)
    {

        $output->writeln('app\command\exportxlsx 开始执行任务');
        $info = Download::where('status', '1')
            ->findOrEmpty();
        if ($info->isEmpty()) {
            $output->writeln('app\command\exportxlsx 当前无任务');
            // return "当前无任务";
        }
//        TODO 临时注释
        $res = Download::where('id', $info->id)->where('status', '1')->update(['status' => 2]);
        if (!$res) {
            $output->writeln('app\command\exportxlsx 当前任务正在处理');
            return false;
            // return "当前任务正在处理";
        }

        set_time_limit(7200); // 将脚本执行时间限制设置为 2小时
//        临时配置
        ini_set('memory_limit', '512M'); // 512MB - 已使用chunk分块处理，不需要过高的内存限制

        $path = '';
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
//            return json(makeSuccessData([], '生产完毕'));
            // 指令输出
            $output->writeln('app\command\exportxlsx 生产完毕');
        } else {
            $baseData['status'] = 4;
            $res = Download::where('id', $info->id)->update($baseData);
//            return json(makeSuccessData([], '进程错误'));
            $output->writeln('app\command\exportxlsx 进程错误');
        }


    }

    private function dealDaishou($info)
    {

        $this->path = self::getSavePath();
        $this->fullPath = $this->path . $info->name;
        $this->fullPath = str_replace('xlsx', 'csv', $this->fullPath);

        $params = json_decode($info->param, true);

        if (empty($params['history'])) {
            $model = new Order();
        } else{
            $model = new OrderHistory();
        }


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

        $field = 'id,mch_id,order_num,out_trade_no,passageway_id,total_fee,mch_income,status,created_at,pay_at,notice_at';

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
            // '通道',
        ];
        if ($info->role ==='admin'){
            $keyField[] = '通道';
        }
        try {
            $fileHandle = fopen($this->fullPath, 'a');

            fputcsv($fileHandle,$keyField );
            $model->field($field)
                ->order('id desc')
                ->chunk(2000, function ($items) use ($fileHandle,$info) {
                    foreach ($items as $item) {
                        $mchInfo = Mch::getMchInfoById($item->mch_id);
                        $item->status_name = Order::getStatusName($item->status);
                        $item->mch_name = $mchInfo['name'];
                        if ($info->role ==='admin'){
                            $passagewayInfo = Passageway::getInfoById($item->passageway_id);
                            $item->passageway_name = $passagewayInfo['name'];
                        }
                        $temp = $item->toArray();
                        unset($temp['passageway_id']);
                        unset($temp['status']);
                        fputcsv($fileHandle, $temp);
                    }
                });
            fclose($fileHandle);
            return $this->fullPath;
        } catch (Exception $exception) {
            dump($exception->getMessage());
            return false;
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

    private function dealDaifu($info)
    {
        $params = json_decode($info->param, true);
        if (empty($params['history'])) {
            $model = new PayOrder();
        } else{
            $model = new PayOrderHistory();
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

        $field = 'id,mch_id,order_num,out_trade_no,pay_way_id,order_fee,total_fee,status,created_at,pay_at,notice_at';

        if (!empty($params['mch_id'])) {
            $model = $model->where(['mch_id' => $params['mch_id']]);
        }

        $this->path = self::getSavePath();
        $this->fullPath = $this->path . $info->name;
        $this->fullPath = str_replace('xlsx', 'csv', $this->fullPath);
        $fileHandle = fopen($this->fullPath, 'a');
        $keyFiled = [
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
            // '通道',
        ];

        if ($info->role ==='admin'){
            $keyFiled[] = '通道';
        }
        fputcsv($fileHandle, $keyFiled);


        $model->field($field)
            ->order('id desc')
            ->chunk(2000, function ($items) use ($fileHandle,$info) {
                foreach ($items as $item) {
                    $mchInfo = Mch::getMchInfoById($item->mch_id);
                    $item->status_name = Order::getStatusName($item->status);
                    $item->mch_name = $mchInfo['name'];
                    //            管理员才能添加通道
                    if ($info->role ==='admin'){
                        $paywayInfo = Payway::getInfoById($item->pay_way_id);
                        $item->payway_name = $paywayInfo['name'];
                    }

                    $temp = $item->toArray();
                    unset($temp['pay_way_id']);
                    unset($temp['status']);
                    fputcsv($fileHandle, $temp);
                }
            });
        fclose($fileHandle);
        return $this->fullPath;
    }

    private function dealZijin($info)
    {
        $this->path = self::getSavePath();
        $this->fullPath = $this->path . $info->name;
        $this->fullPath = str_replace('xlsx', 'csv', $this->fullPath);


        $params = json_decode($info->param, true);

        if (empty($params['history'])) {
            $model = new MoneyLog();
        } else{
            $model = new MoneyLogHistory();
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
                    $mchInfo = Mch::getMchInfoById($item->mch_id);
                    $item->mch_name = $mchInfo['name'];
                    $item->type_name = MoneyLog::getTypeName($item->type);
//                    $item->type_name = MoneyLog::getTypeName($item->type);
                    $temp = $item->toArray();
                    unset($temp['type']);
                    fputcsv($fileHandle, $temp);
                }
            });
        fclose($fileHandle);
        return $this->fullPath;

    }

}
