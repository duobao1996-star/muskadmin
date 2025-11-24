<?php

namespace app\model;

use app\exception\RunErrorException;
use app\factory\RedisFactory;
use RuntimeException;
use think\facade\Cache;
use think\Model;

class Mch extends Model
{

//    商户启用
    const STATUS_1 = 1;
//    商户禁用
    const STATUS_2 = 2;
//    protected $hidden='password';
    //商户初始密码常量
    const INIT_PASSWORD = 'qq123456';
    const ROLE_DAILI    = 'daili';
    const ROLE_MCH      = 'mch';

//    代理状态
    const DAILI_STATUS_1 = 1;

    public static function MoneyAction(int $mchId, $money, int $type, $remark, $workId = 0, $logExtend = [])
    {
        $startTime = microtime(true);
        //  使用更细粒度的锁键 + 增强重试机制
        $lockKey = "MCH:MoneyAction:".$mchId.":".thread_unique_id();
        $maxRetries = 5; // 🔧 增加重试次数从2到5
        $retryCount = 0;
        $lockAcquired = false;

        \think\facade\Log::info("开始商户资金操作: mchId={$mchId}, money={$money}, type={$type}");

        //  增强重试获取锁机制
        while ($retryCount <= $maxRetries) {
            $res = RedisFactory::getLockKey($lockKey, 20); // 🔧 增加超时时间从15到20秒
            
            if ($res) {
                $lockAcquired = true;
                \think\facade\Log::info("商户资金操作锁获取成功: mchId={$mchId}, retryCount={$retryCount}");
                break;
            }
            
            $retryCount++;
            if ($retryCount <= $maxRetries) {
                \think\facade\Log::warning("商户资金操作锁获取失败，准备重试: mchId={$mchId}, retryCount={$retryCount}");
                usleep(200000); // 🔧 增加等待时间从100ms到200ms
            }
        }

        if (!$lockAcquired) {
            \think\facade\Log::error("商户资金操作锁获取最终失败: mchId={$mchId}, maxRetries={$maxRetries}");
            throw new RunErrorException("系统繁忙，请稍后重试:".$mchId);
        }

        // 启动事务
        $beforeInfo = Mch::where('id', $mchId)->lock(true)->find();
        $moneyLog = [];
        $moneyLog['before_money'] = $beforeInfo->money;
        if ($money > 0) {
            $res = Mch::where('id', $mchId)->inc('money', abs($money))->update();
        } else {
            if ($beforeInfo->money < abs($money)) {
                throw new RunErrorException("本金金额小于要调整的金额");
            }
            $res = Mch::where('id', $mchId)->whereRaw('money - ' . abs($money) . ' >= 0')->dec('money', abs($money))->update();
        }
        try {
            if (!$res) {
                throw new RunErrorException("调整错误");
            }
            
            $moneyLog['action_money'] = $money;
            $moneyLog['after_money'] = Mch::getMchMoney($mchId);
            $moneyLog['mch_id'] = $mchId;
            $moneyLog['type'] = $type;
            $moneyLog['remark'] = $remark;
            $moneyLog['created_at'] = date('Y-m-d H:i:s');

            if (!empty($logExtend)) {
                $moneyLog['order_num'] = $logExtend['order_num'];
                $moneyLog['out_trade_no'] = $logExtend['out_trade_no'];
            }

            if (!empty($workId)) {
                $moneyLog['work_id'] = $workId;
            }
            
            MoneyLog::create($moneyLog);

        } catch (\Exception $e) {
            \think\facade\Log::error("商户资金操作异常: mchId={$mchId}, 错误={$e->getMessage()}");
            throw new RunErrorException("资金操作异常: ".$e->getMessage());
        } finally {
            //  确保锁被释放
            RedisFactory::delLock($lockKey);
            $duration = microtime(true) - $startTime;
            \think\facade\Log::info("商户资金操作完成: mchId={$mchId}, duration={$duration}s");
        }
    }

    public static function getMchMoney($mchId)
    {
        return self::where('id', $mchId)->value('money');
    }

    /**
     * @param $admin_id
     * @param $password
     * @return bool
     * 验证支付密码
     */
    public static function checkPayPassword($mchId, $password)
    {
        $dbPassword = self::where('id', $mchId)->value('pay_password');
        if (password_verify($password, $dbPassword)) {
            return true;
        } else {
            return false;
        }

    }

    public static function FreezeMoneyAction($mchId, float $money, int $type, string $remark, $workId = 0)
    {
        // 启动事务
        $beforeInfo = Mch::where('id', $mchId)->lock(true)->find();
        $moneyLog = [];
        $moneyLog['before_money'] = $beforeInfo->freeze_money;
        if ($money > 0) {
            $updateRes = Mch::where('id', $mchId)->inc('freeze_money', abs($money))->update();
        } else {
            $updateRes = Mch::where('id', $mchId)
                ->whereFieldRaw('freeze_money - ' . abs($money), '>=', '0')
                ->dec('freeze_money', abs($money))->update();
        }
        if (!$updateRes) {
            throw new RuntimeException('冻结账户变更错误');
        }
        $after = Mch::where('id', $mchId)->find();
        $moneyLog['action_money'] = $money;
        $moneyLog['after_money'] = $after->freeze_money;
        $moneyLog['mch_id'] = $mchId;
        $moneyLog['type'] = $type;
        $moneyLog['remark'] = $remark;
        $moneyLog['created_at'] = date('Y-m-d H:i:s');
        if (!empty($workId)) {
            $moneyLog['work_id'] = $workId;
        }
        FreezeMoneyLog::create($moneyLog);
    }

    public static function checkPassword($admin_id, $password)
    {
        $dbPassword = self::where('id', $admin_id)->value('password');
        if (password_verify($password, $dbPassword)) {
            return true;
        } else {
            return false;
        }

    }

    /**
     * 缓存获取商户信息
     * @param $mch_id
     */
    public static function getMchInfoById($mchId, $clearCache = false)
    {
        $mchCacheKey = 'mch:' . $mchId;
        $mchRes = Cache::get($mchCacheKey);
        if ($clearCache || empty($mchRes)) {
            $mchRes = Mch::findOrEmpty($mchId);
            Cache::set($mchCacheKey, $mchRes, 300);
        }
        return $mchRes;
    }

    /**
     * 更新商户IP白名单缓存
     * @param int $mchId 商户ID
     * @param string $apiAllowIp IP白名单内容
     */
    public static function updateApiAllowIpCache($mchId, $apiAllowIp)
    {
        Cache::set("MchapiAllowIP:" . $mchId, $apiAllowIp, 60);
        \think\facade\Log::info('已更新商户IP白名单缓存: 商户ID=' . $mchId . ', IP白名单=' . $apiAllowIp);
    }

    /**
     * 清除商户IP白名单缓存
     * @param int $mchId 商户ID
     */
    public static function clearApiAllowIpCache($mchId)
    {
        Cache::delete("MchapiAllowIP:" . $mchId);
        \think\facade\Log::info('已清除商户IP白名单缓存: 商户ID=' . $mchId);
    }

    public function daili()
    {
        return $this->hasOne(Mch::class, 'id', 'daili_id');
    }

    public function daishoulv()
    {
        return $this->hasOne(MchDaycout::class, 'mch_id', 'id')
            ->where('type', '=', 'daishou');
    }

    public function daifulv()
    {
        return $this->hasOne(MchDaycout::class, 'mch_id', 'id')
            ->where('type', '=', 'daifu');
    }


}
