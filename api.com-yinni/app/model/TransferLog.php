<?php

namespace app\model;

use app\exception\RunErrorException;
use Exception;
use think\facade\Db;
use think\Model;

class TransferLog extends Model
{

    //    发起转账
    const ACTION_TYPE_AGREE  = 'transferagree';
    const ACTION_TYPE_REJECT = 'transferreject';

    const DEFAULT            = 'default';
    const CONFIRMED          = 'confirmed';
    const CANCEL             = 'cancel';
    const FINISH             = 'finish';

    //    转账单动作

    public static function tgMessageAction($action, $id, $fromId, string $actionUser)
    {

        $orderData = self::where('id', $id)->where('from_id', $fromId)->findOrEmpty();
        if ($orderData->isEmpty()) {
            return "未找到操作订单,请联系客服";
        } else {
            $transferNo = $orderData['transfer_no'];

            if ($orderData['status'] === self::CANCEL) {
                return "单号: " . $transferNo . "状态:转账已取消,无需任何操作";
            }

            if ($orderData['status'] === self::CONFIRMED) {
                return "单号: " . $transferNo . "状态:转账已确认,无需任何操作";
            }
            if ($orderData['status'] === self::FINISH) {
                return "单号: " . $transferNo . "状态:转账完成,无需任何操作";
            }

            if ($orderData['status'] === self::DEFAULT) {
                $updateData = [];
                $updateData['confirm_at'] = date('Y-m-d H:i:s');
                $updateData['confirm_user'] = $actionUser;
                if ($action === self::ACTION_TYPE_REJECT) {
                    $updateData['status'] = self::CANCEL;
                }

                if ($action === self::ACTION_TYPE_AGREE) {
                    $updateData['status'] = self::CONFIRMED;
                }
                if ($action === self::ACTION_TYPE_AGREE) {
                    $updateRes = self::where('id', $id)
                        ->where('from_id', $fromId)
                        ->whereNull('confirm_at')
                        ->update($updateData);
                    if ($updateRes) {
                        return "转账单号: " . $orderData['transfer_no'] . ":执行确认";
                    } else {
                        return "转账单号: " . $orderData['transfer_no'] . ":执行操作失败,请联系客服#01";
                    }
                }
                if ($action === self::ACTION_TYPE_REJECT) {
                    $updateRes = self::cancelWithMoney($id, $actionUser);
                    if ($updateRes) {
                        return "转账单号: " . $orderData['transfer_no'] . ":执行取消";
                    } else {
                        return "转账单号: " . $orderData['transfer_no'] . ":执行操作失败,请联系客服";
                    }
                }
            } else {
                return "转账单号: " . $orderData['transfer_no'] . ":执行操作失败,请联系客服#02";
            }

        }
    }

//    取消转账金额退回
    public static function cancelWithMoney($id, $actionUser = '')
    {


        $params = self::where('id', $id)->findOrEmpty();
        if ($params->isEmpty()) {
            return "未找到操作订单,请联系客服";
        }
        // 启动事务
        Db::startTrans();
        try {
            $updateData = [];
            $updateData['confirm_at'] = date('Y-m-d H:i:s');
            $updateData['status'] = self::CANCEL;
            if (!empty($actionUser)) {
                $updateData['confirm_user'] = $actionUser;
            }

            $updateRes = self::where('id', $id)
                ->whereIn('status', [
                    self::DEFAULT,
                    self::CONFIRMED
                ])
                ->update($updateData);
            if ($updateRes) {
                $logExtend = [];
                $logExtend['order_num'] = $params['transfer_no'];
                $logExtend['out_trade_no'] = $params['transfer_no'];
                //            取消转账金额退回
                Mch::MoneyAction($params->from_id, $params['action_money'], MoneyLog::TYPE_7, "转账取消", $id, $logExtend);
                // 提交事务
                Db::commit();
                return true;
            } else {
                Db::rollback();
                return false;
            }


        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            throw new RunErrorException($e->getMessage());
        }

    }
}
