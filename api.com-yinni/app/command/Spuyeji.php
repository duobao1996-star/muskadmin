<?php
declare (strict_types=1);

namespace app\command;

use app\model\MchYeji;
use app\model\Order;
use app\model\Passageway;
use app\model\PayOrder;
use app\model\PayWay;
use app\model\Supplier;
use app\model\SupplierYeji;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class Spuyeji extends Command
{
//sudo -u root  php think supyeji
//  sudo -u root  /usr/bin/php /www/wwwroot/apib.musk.org/think    supyeji
//   exportxlxs
    /**
     * @var string
     */
    private $fullPath;
    /**
     * @var string
     */
    private $path;

    private $okStatus = [
        Order::STATUS_PAYED,
        Order::STATUS_FINISH,
    ];

    protected function configure()
    {
        // 指令配置
        $this->setName('app\command\supyeji')
            ->setDescription('the app\command\supyeji command');
    }

    public function dealData($day)
    {
        $this->makeLogId($day);
//        获取昨天最小的跟新记录
        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $tempInfo = SupplierYeji::where('day', $daySting)
            ->where('type', MchYeji::TYPE_DAISHOU)
            ->order('updated_at', 'asc')
            ->findOrEmpty();
        if (!$tempInfo->isEmpty()) {
            $this->dealSupplierDaishou($daySting, $tempInfo->supplier_id);
        }



        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $tempInfo = SupplierYeji::where('day', $daySting)
            ->where('type', MchYeji::TYPE_DAIFU)
            ->order('updated_at', 'asc')
            ->findOrEmpty();
        if (!$tempInfo->isEmpty()) {
            $this->dealSupplierDaifu($daySting, $tempInfo->supplier_id);
        }
    }

    protected function execute(Input $input, Output $output)
    {

        $output->writeln('app\command\exportxlsx 开始执行任务');
        set_time_limit(7200); // 将脚本执行时间限制设置为 2小时
//        临时配置
        ini_set('memory_limit', '512M'); // 512MB - 使用聚合查询，不需要过高的内存限制
        
        // 先更新所有没有 updated_at 的记录
        $this->updateMissingTimestamps($output);
        
        $list = [0,1];
        foreach ($list as $day) {
            $this->dealData($day);
        }
    }
    
    /**
     * 更新所有没有 updated_at 的记录
     */
    private function updateMissingTimestamps($output)
    {
        $output->writeln('检查并更新缺失的更新时间...');
        
        try {
            // 查找所有 updated_at 为 null 的记录
            $records = SupplierYeji::where('updated_at', null)->select();
            
            if (count($records) > 0) {
                $output->writeln('找到 ' . count($records) . ' 条需要更新的记录');
                
                $updatedCount = 0;
                foreach ($records as $record) {
                    // 将 updated_at 设置为 created_at 的值
                    $record->updated_at = $record->created_at;
                    $record->save();
                    $updatedCount++;
                }
                
                $output->writeln("更新完成！共更新了 {$updatedCount} 条记录");
            } else {
                $output->writeln('没有需要更新的记录');
            }
            
        } catch (\Exception $e) {
            $output->writeln("更新失败: " . $e->getMessage());
        }
    }

    public function makeLogId($day)
    {
        $daySting = date('Y-m-d', (time() - 86400 * $day));
        $passagewayIds = Order::whereIn('status', $this->okStatus)
            ->whereDay('created_at', $daySting)
            ->where('passageway_id', '>', 0)
            ->distinct(true)
            ->column('passageway_id');

        $supplierIds = Passageway::whereIn('id', $passagewayIds)
            ->distinct(true)
            ->column('supplier_id');
        foreach ($supplierIds as $supplierId) {
            // 处理代收业绩
            $tempInfo = SupplierYeji::where(['supplier_id' => $supplierId])
                ->where('day', $daySting)
                ->where('type', MchYeji::TYPE_DAISHOU)
                ->findOrEmpty();
            if ($tempInfo->isEmpty()) {
                $update['supplier_id'] = $supplierId;
                $update['supplier_name'] = Supplier::where('id', $supplierId)
                    ->value('name');
                $update['type'] = MchYeji::TYPE_DAISHOU;
                $update['updated_at'] = date('Y-m-d H:i:s', time());
                $update['created_at'] = date('Y-m-d H:i:s', time());
                $update['day'] = date('Y-m-d', strtotime($daySting));
                $update['month'] = date('m', strtotime($daySting));
                $update['year'] = date('Y', strtotime($daySting));
                SupplierYeji::insert($update);
            }

            // 处理代付业绩
            $tempInfo = SupplierYeji::where(['supplier_id' => $supplierId])
                ->where('day', $daySting)
                ->where('type', MchYeji::TYPE_DAIFU)
                ->findOrEmpty();
            if ($tempInfo->isEmpty()) {
                $update['supplier_id'] = $supplierId;
                $update['supplier_name'] = Supplier::where('id', $supplierId)
                    ->value('name');
                $update['type'] = MchYeji::TYPE_DAIFU;
                $update['updated_at'] = date('Y-m-d H:i:s', time());
                $update['created_at'] = date('Y-m-d H:i:s', time());
                $update['day'] = date('Y-m-d', strtotime($daySting));
                $update['month'] = date('m', strtotime($daySting));
                $update['year'] = date('Y', strtotime($daySting));
                SupplierYeji::insert($update);
            }
        }

    }


    /**
     * 处理业绩
     * @param $daySting
     * @param $supplierId
     */
    public function dealSupplierDaishou($daySting, $supplierId)
    {
        $tempPassagewayIds = Passageway::where('supplier_id', $supplierId)
            ->distinct(true)
            ->column('id');
        $update = [];
        $update['money'] = Order::whereIn('status', $this->okStatus)
            ->whereIn('passageway_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->sum('total_fee');
        $update['order_number'] = Order::whereIn('passageway_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->count();
        $update['order_ok_number'] = Order::whereIn('status', $this->okStatus)
            ->whereIn('passageway_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->count();
        if (bccomp((string)$update['money'], '0', 6) > 0) {
//                $update['supplier_cost'] = \app\model\Order::whereIn('status', $this->okStatus)
//                    ->whereIn('passageway_id', $tempPassagewayIds)
//                    ->whereDay('created_at', $daySting)
//                    ->sum('channel_cost');
            $update['channel_cost'] = Order::whereIn('status', $this->okStatus)
                ->whereIn('passageway_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->sum('channel_cost');

            $update['supplier_cost'] = $update['channel_cost'];

            $update['profit'] = Order::whereIn('status', $this->okStatus)
                ->whereIn('passageway_id', $tempPassagewayIds)
                ->whereDay('created_at', $daySting)
                ->sum('profit');

            $tempInfo = SupplierYeji::where(['supplier_id' => $supplierId])
                ->where('day', $daySting)
                ->where('type', MchYeji::TYPE_DAISHOU)
                ->findOrEmpty();

            dump($update);
            if ($tempInfo->isEmpty()) {
                $update['supplier_id'] = $supplierId;
                $update['supplier_name'] = Supplier::where('id', $supplierId)
                    ->value('name');
                $update['type'] = MchYeji::TYPE_DAISHOU;
                $update['created_at'] = date('Y-m-d H:i:s', time());
                $update['day'] = date('Y-m-d', strtotime($daySting));
                $update['month'] = date('m', strtotime($daySting));
                $update['year'] = date('Y', strtotime($daySting));
                SupplierYeji::insert($update);

            } else {
                $update['updated_at'] = date('Y-m-d H:i:s', time());

                SupplierYeji::where(['supplier_id' => $supplierId])
                    ->where('day', $daySting)
                    ->where('type', MchYeji::TYPE_DAISHOU)
                    ->update($update);
            }
        }
    }

    private function dealSupplierDaifu($daySting, $supplierId)
    {
        $tempPassagewayIds = PayWay::whereIn('supplier_id', $supplierId)
            ->distinct(true)
            ->column('id');

        $update = [];
        $update['money'] = PayOrder::whereIn('status', $this->okStatus)
            ->whereIn('pay_way_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->sum('total_fee');

        $update['order_number'] = PayOrder::whereIn('pay_way_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->count();
        $update['order_ok_number'] = PayOrder::whereIn('status', $this->okStatus)
            ->whereIn('pay_way_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->count();
        $update['channel_cost'] = PayOrder::whereIn('status', $this->okStatus)
            ->whereIn('pay_way_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->sum('channel_cost');
        $update['supplier_cost'] = $update['channel_cost'];
        $update['profit'] = PayOrder::whereIn('status', $this->okStatus)
            ->whereIn('pay_way_id', $tempPassagewayIds)
            ->whereDay('created_at', $daySting)
            ->sum('profit');
        $tempInfo = SupplierYeji::where(['supplier_id' => $supplierId])
            ->where('day', $daySting)
            ->where('type', MchYeji::TYPE_DAIFU)
            ->findOrEmpty();
        dump($update);
        if ($tempInfo->isEmpty()) {
            $update['supplier_id'] = $supplierId;
            $update['supplier_name'] = Supplier::where('id', $supplierId)
                ->value('name');
            $update['type'] = MchYeji::TYPE_DAIFU;
            $update['created_at'] = date('Y-m-d H:i:s', time());
            $update['day'] = date('Y-m-d', strtotime($daySting));
            $update['month'] = date('m', strtotime($daySting));
            $update['year'] = date('Y', strtotime($daySting));
            SupplierYeji::insert($update);

        } else {
            $update['updated_at'] = date('Y-m-d H:i:s', time());
            SupplierYeji::where(['supplier_id' => $supplierId])
                ->where('day', $daySting)
                ->where('type', MchYeji::TYPE_DAIFU)
                ->update($update);
        }
    }
}
