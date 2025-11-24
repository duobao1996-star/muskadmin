<?php


namespace app\job;

use app\model\Supplier;
use app\supplier\logic\Balance;
use Exception;
use think\facade\Log;
use think\queue\Job;

/**
 * 代付通知
 * 消费者类
 * 用于处理队列中的任务
 */
class SupBlance
{


// /usr/bin/php think queue:work --queue  SupBlance

//# linux上以守护进程方式运行
//nohup php think queue:work  --daemon --queue cron_job_queue &


    /**
     * fire是消息队列默认调用的方法
     * @param Job $job 当前的任务对象
     * @param array|mixed $data 发布任务时自定义的数据
     */
    public function fire(Job $job, $data)
    {
        // 记录任务开始
        Log::info("SupBlance队列任务开始: ID=" . ($data['id'] ?? 'unknown') . ", 尝试次数=" . $job->attempts());
        
        //检查任务重试次数
        if ($job->attempts() >= 3) { // 增加重试次数
            Log::error("SupBlance队列已达最大重试次数停止: ID=" . ($data['id'] ?? 'unknown'));
            $job->delete(); // 删除任务
            return;
        }
        
        Log::info('SupBlance队列任务开始处理: ' . json_encode($data));
        if (empty($data)) {
            Log::error('SupBlance队列无消息数据');
            return;
        }
        
        //有效消息到达消费者时可能已经不再需要执行了
        if ($this->checkJob($data)) {
            Log::info("SupBlance队列任务完成通知停止: ID=" . $data['id']);
            $job->delete();
            return;
        }

        //执行业务处理
        if ($this->doJob($data)) {
            $job->delete();//任务执行成功后删除
            Log::info("SupBlance队列任务执行成功并删除: ID=" . $data['id']);
        } else {
            Log::warning("SupBlance队列任务执行失败，重试次数: " . $job->attempts() . ", ID=" . $data['id']);
            Log::info("SupBlance队列任务准备重试: ID=" . $data['id']);
            $job->release(30 * $job->attempts()); // 减少重试间隔
        }
    }

    /**
     * 消息在到达消费者时可能已经不需要执行了
     * @param array|mixed $data 发布任务时自定义的数据
     * @return boolean 任务执行的结果
     */
    private function checkJob($data)
    {
        $updatedAt = Supplier::where('id', $data['id'])->value('updated_at');
        $timeDiff = time() - strtotime($updatedAt);
        Log::info('SupBlance队列验证任务是否需要执行: ID=' . $data['id'] . ', updated_at=' . $updatedAt . ', 时间差=' . $timeDiff . '秒');

        // 暂时禁用时间差检查，强制执行任务
        Log::info('SupBlance队列强制执行任务，忽略时间差检查');
        return false; // 总是返回false，让任务继续执行
    }

    /**
     * 根据消息中的数据进行实际的业务处理
     */
    private function doJob($data)
    {
        // 实际业务流程处理
        Log::info('SupBlance队列开始执行业务流程处理: ' . ($data['msg'] ?? '实际业务流程处理Action::SupBlance'));
        Log::info('SupBlance队列开始更新供应商余额: ID=' . $data['id']);
        
        try {
            $res = (new Balance())->updateBalance($data['id']);
            Log::info('SupBlance队列业务执行结果: ' . date('Y-m-d H:i:s') . ', 结果: ' . json_encode($res));
            return $res;
        } catch (Exception $exception) {
            Log::error('SupBlance队列业务执行异常: ' . $exception->getMessage());
            Log::error('SupBlance队列异常文件: ' . $exception->getFile());
            Log::error('SupBlance队列异常行号: ' . $exception->getLine());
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

