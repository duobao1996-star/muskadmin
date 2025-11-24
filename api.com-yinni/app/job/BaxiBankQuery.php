<?php


namespace app\job;

use app\model\Order;
use app\model\PayOrder;
use app\supplier\factory\SupplierFactory;
use Exception;
use think\facade\Log;
use think\queue\Job;

/**
 * 代付通知
 * 消费者类
 * 用于处理队列中的任务
 */
class BaxiBankQuery
{


//巴西以银行结果查询
// /usr/bin/php think queue:work --queue BaxiBankQuery
//
//php think queue:listen --daemon --queue helloJobQueue
//
//# linux上以守护进程方式运行
//nohup php think queue:work  --daemon --queue cron_job_queue &
    const DAISHOU = 'daishou';
    const DAIFU   = 'daifu';

    /**
     * fire是消息队列默认调用的方法
     * @param Job $job 当前的任务对象
     * @param array|mixed $data 发布任务时自定义的数据
     */
    public function fire(Job $job, $data)
    {
        print_r("尝试次数" . $job->attempts());
        //检查任务重试次数
        if ($job->attempts() >= 10) {
            Log::channel('job')->record("已达最大重试次数停止");
            $job->delete(); // 删除任务
            return;
        }

        Log::channel('job')->info('一条测试日志' . json_encode($data));
        if (empty($data)) {
            Log::channel('job')->error(sprintf('[%s][%s] 队列无消息', __CLASS__, __FUNCTION__));
            return;
        }

        //有效消息到达消费者时可能已经不再需要执行了
        if ($this->checkJob($data)) {
            Log::channel('job')->record("完成通知停止");
            $job->delete();
            return;
        }

        //执行业务处理
        if ($this->doJob($data)) {
            $job->delete();//任务执行成功后删除
            Log::channel('job')->record("job has been down and deleted");
        } else {
            Log::channel('job')->record("job has been" . $job->attempts());

            Log::channel('job')->record("重试");
            $job->release(120);

        }
    }

    /**
     * 消息在到达消费者时可能已经不需要执行了
     * @param array|mixed $data 发布任务时自定义的数据
     * @return boolean 任务执行的结果
     */
    private function checkJob($data)
    {

        Log::channel('job')->record('验证任务是否需要执行');
        if ($data['type'] === self::DAISHOU) {
            return Order::queryPayed($data['out_trade_no']);
        }
        if ($data['type'] === self::DAISHOU) {
            return PayOrder::queryPayed($data['out_trade_no']);
        }
    }

    /**
     * 根据消息中的数据进行实际的业务处理
     */
    private function doJob($data)
    {
        // 实际业务流程处理
        print_r($data['msg'] ?? '实际业务流程处理 BaxiBankQuery()');
        Log::channel('job')->record('实际业务流程处理');
        try {
            $appApiDomain = SupplierFactory::getBackUrl(SupplierFactory::DAISHOU);
            $url = $appApiDomain . '/supplier/BaXiBank/transactions?id=' . $data['supplier_number'];
            file_get_contents($url);
        } catch (Exception $exception) {
            return false;
        }

    }


    public function failed($data)
    {
        // ...任务达到最大重试次数后，失败了
        Log::channel('job')->error('任务达到最大重试次数后，失败了');
    }

}

