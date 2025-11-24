<?php


namespace app\job;

use app\model\PayOrder;
use Exception;
use think\facade\Log;
use think\queue\Job;

/**
 * 订单异步更新队列
 */
class PayUpDate
{


// /usr/bin/php think queue:work --queue PayUpDate
//
//php think queue:listen --daemon --queue helloJobQueue
//
//# linux上以守护进程方式运行
//nohup php think queue:work  --daemon --queue cron_job_queue &


    /**
     * fire是消息队列默认调用的方法
     * @param Job $job 当前的任务对象
     * @param array|mixed $data 发布任务时自定义的数据
     */
    public function fire(Job $job, $data)
    {

        print_r("尝试次数" . $job->attempts());
        //检查任务重试次数
        if ($job->attempts() >= 5) {
            Log::channel('job')->record("已达最大重试次数停止");
            $job->delete(); // 删除任务
            return;
        }

        Log::channel('job')->info('更新数据' . json_encode($data));
        if (empty($data)) {
            Log::channel('job')->error(sprintf('[%s][%s] 队列无消息', __CLASS__, __FUNCTION__));
            return;
        }

        //有效消息到达消费者时可能已经不再需要执行了
        if ($this->checkJob($data)) {
            Log::channel('job')->record("完成数据更新");
            $job->delete();
            return;
        }

        //执行业务处理
        if ($this->doJob($data)) {
            $job->delete();//任务执行成功后删除
            Log::channel('job')->record("数据更新完成删除队列");
        } else {
            Log::channel('job')->record("尝试次数" . $job->attempts());
            $job->release(60 * $job->attempts());

        }
    }

    /**
     * 消息在到达消费者时可能已经不需要执行了
     * @param array|mixed $data 发布任务时自定义的数据
     * @return boolean 任务执行的结果
     */
    private function checkJob($data)
    {
        if (array_key_exists('id', $data)) {
            $process_end_at = PayOrder::where('id', $data['id'])->value('process_end_at');
            if (!empty($process_end_at)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 根据消息中的数据进行实际的业务处理
     */
    private function doJob($data)
    {
        // 实际业务流程处理
        print_r($data['msg'] ?? '实际业务流程处理PayOrder::PayUpDate()');
        Log::channel('job')->record('实际业务流程处理');
        try {
            return PayOrder::updateRedisToDb($data['id'], $data);
        } catch (Exception $exception) {
            return false;
        }
    }

    function task1()
    {
        print_r("task 1");
    }


    public function failed($data)
    {
        // ...任务达到最大重试次数后，失败了
        Log::channel('job')->error('任务达到最大重试次数后，失败了');
    }

}

