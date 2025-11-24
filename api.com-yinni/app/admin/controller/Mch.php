<?php

namespace app\admin\controller;

use app\common\service\JwtAuth;
use app\exception\ApiValidateException;
use app\exception\RunErrorException;
use app\factory\Tgchat;
use app\model\Admin;
use app\model\AdminActionLog;
use app\model\MchActionLog;
use app\model\Mchapp;
use app\model\MchDaycout;
use app\model\MchEditLog;
use app\tgbot\logic\Action;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\response\Json;

class Mch extends AdminBase
{


    public function mchTodayCountApi()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $resData = [];
        $mchId = $params['id'];
        $resData['daishou_num'] = \app\model\Order::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->count();
        $resData['daifu_num'] = \app\model\PayOrder::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->count();
        $resData['daishou_ok_num'] = \app\model\Order::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->whereIn('status', [
                2,
                3
            ])
            ->count();
        $resData['daifu_ok_num'] = \app\model\PayOrder::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->whereIn('status', [
                2,
                3
            ])
            ->count();

        $resData['daishou_money'] = \app\model\Order::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->sum('total_fee');
        $resData['daifu_money'] = \app\model\PayOrder::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->sum('order_fee');

        $resData['daishou_ok_money'] = \app\model\Order::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->whereIn('status', [
                2,
                3
            ])
            ->sum('total_fee');
        $resData['daifu_ok_money'] = \app\model\PayOrder::where('mch_id', $mchId)
            ->whereTime('created_at', 'today')
            ->whereIn('status', [
                2,
                3
            ])
            ->sum('order_fee');


        if ($resData['daishou_num'] > 0) {
            $resData['daishou_lv'] = $resData['daishou_ok_num'] / $resData['daishou_num'] * 100;
        } else {
            $resData['daishou_lv'] = 0;
        }

        if ($resData['daifu_num'] > 0) {
            $resData['daifu_lv'] = $resData['daifu_ok_num'] / $resData['daifu_num'] * 100;
        } else {
            $resData['daifu_lv'] = 0;
        }

        return json(makeSuccessData($resData));


    }

    public function mchInfo()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'google_code' => $this->request->param('google_code', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        $hiddenArray = [
            'jwt_token',
            'jwt_expire_at',
            'password',
            'google_secret',
            'google_bind_at',
            'key',
            'pay_password'
        ];
        $mchId = $this->request->param('id');
        if ($this->role == 'mch') {
            $hiddenArray = [
                'jwt_token',
                'jwt_expire_at',
                'password',
                'key',
                'google_secret',
                'google_bind_at',
                'pay_password'
            ];

            if (!empty($params['google_code'])) {
                $this->checkMchGoogleCode($params['google_code']);
                $key = array_search('key', $hiddenArray);
                if ($key !== false) {
                    unset($hiddenArray[$key]);
                }
            }
            if ((int)$this->mch_id !== (int)$params['id']) {
                return json(makeErrorData([], '非法参数！' . $mchId));
            }
        }
//
        $info = $this->model->find($mchId)
            ->hidden($hiddenArray)
            ->toArray();
        if (empty($info['key'])) {
            $info['key'] = '请在商户后台查看';
        }
        return json(makeSuccessData($info, '获取成功'));

    }

    public function index()
    {
        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'name' => $this->request->param('name', null),
            'role' => $this->request->param('role', null),
            'mch_type' => $this->request->param('mch_type', null),
            'daili_id' => $this->request->param('daili_id', null),
            'id' => $this->request->param('id', null),

            'page_size' => $this->request->param('limit', 10),
            'order' => $this->request->param('order', 'id desc'),
            'fengzu_id' => $this->request->param('fengzu_id', null),
        ];
        $this->model = new \app\model\Mch();
        $params = array_filter($params);
        $eqKeyList = [
            'role',
            'daili_id',
            'id',
        ];
        if (!empty($params['fengzu_id'])) {
            $mchIds = \app\model\MchFengzu::getMchIdById($params['fengzu_id']);
            if (!empty($mchIds)) {
                $this->model = $this->model->whereIn('id', $mchIds);
            } else {
                $this->model = $this->model->whereIn('id', [-1]);
            }

        }
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }

        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }
        if (!empty($params['mch_type'])) {
            if ($params['mch_type'] === 'putong') {
                $this->model = $this->model->where('daili_id', '=', 0);
            }

            if ($params['mch_type'] === 'daili') {
                $this->model = $this->model->where('daili_id', '>', 0);
            }
        }
        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['id' => $mchId]);
        }

        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的信息
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where(['id' => $mchChild->mch_id]);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where(['id' => -1]);
            }
        }


        if (!empty($params['role']) && $params['role'] === 'mch') {
            if ($this->role === 'daili') {
                $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)
                    ->column('id');
                $this->model = $this->model->whereIn('id', $mchIds);
            }
        }
        if (!empty($params['role']) && $params['role'] === 'daili') {
            if ($this->role === 'daili') {
//                $mchIds = \app\model\Mch::where('id', '=', $this->mch_id)->column('id');
                $this->model = $this->model->where('id', $this->mch_id);
            }
        }

//        $field = '*';
        $field = 'id,role,name,money,freeze_money,status,created_at,daili_id,daishou_chenglv,daifu_chenglve,daili_mch_daishou_rate,daili_mch_daifu_rate,daifu_queren_times';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;

        $this->model = $this->model->with([
            'daili' => function ($query) {
                $query->withField('id,name,daili_daishou_rate,daili_daifu_rate');
            },
            'daishoulv' => function ($query) {
                $query->order('id', 'desc');
            },
            'daifulv' => function ($query) {
                $query->order('id', 'desc');
            },
        ]);

        $orderList = $this->model->field($field)
            ->order($params['order'])
            ->paginate([
                'page' => $page,
                'list_rows' => $limit
            ])
            ->each(function ($item) {
                if (empty($item['daili_mch_daishou_rate'])) {
                    $item['daili_mch_daishou_rate'] = 0;
                }
                if (empty($item['daili_mch_daifu_rate'])) {
                    $item['daili_mch_daifu_rate'] = 0;
                }
                $item['countout'] = [];
                $item['countin'] = [];
                return $item;
            })
            ->toArray();

        foreach ($orderList['data'] as &$item) {
            // 处理代收统计数据
            // 无论with关联是否返回数据，都重新查询最新数据以确保获取实时的成功率
            // 使用cache(false)禁用缓存，确保获取最新数据
            $daishoulv = MchDaycout::where('type', '=', 'daishou')
                ->where('mch_id', $item['id'])
                ->cache(false)
                ->order('id', 'desc')
                ->findOrEmpty();
            
            if (!$daishoulv->isEmpty()) {
                $item['daishoulv'] = $daishoulv->toArray();
            } else {
                // 如果查询不到数据，使用默认空数据
                $item['daishoulv'] = [
                    "id" => 0,
                    "created_at" => "0",
                    "updated_at" => null,
                    "today_sum_num" => "0",
                    "today_sum_money" => "0",
                    "today_pending_num" => "0.0000",
                    "today_pending_money" => "0.0000",
                    "today_ok_num" => "0.0000",
                    "today_ok_money" => "0.0000",
                    "day_lv" => "0.0000",
                    "type" => "daishou",
                    "mch_id" => 0
                ];
            }
            
            // 处理代付统计数据
            // 无论with关联是否返回数据，都重新查询最新数据以确保获取实时的成功率
            // 使用cache(false)禁用缓存，确保获取最新数据
            $daifulv = MchDaycout::where('type', '=', 'daifu')
                ->where('mch_id', $item['id'])
                ->cache(false)
                ->order('id', 'desc')
                ->findOrEmpty();
            
            if (!$daifulv->isEmpty()) {
                $item['daifulv'] = $daifulv->toArray();
            } else {
                // 如果查询不到数据，使用默认空数据
                $item['daifulv'] = [
                    "id" => 0,
                    "created_at" => "0",
                    "updated_at" => null,
                    "today_sum_num" => "0",
                    "today_sum_money" => "0",
                    "today_pending_num" => "0.0000",
                    "today_pending_money" => "0.0000",
                    "today_ok_num" => "0.0000",
                    "today_ok_money" => "0.0000",
                    "day_lv" => "0.0000",
                    "type" => "daifu",
                    "mch_id" => 0
                ];
            }

            // 格式化成功率百分比
            // 先保存原始的day_lv数值，因为后面要用它来计算daishou_chenglv和daifu_chenglve
            $daishouDayLv = isset($item['daishoulv']['day_lv']) ? $item['daishoulv']['day_lv'] : null;
            $daifuDayLv = isset($item['daifulv']['day_lv']) ? $item['daifulv']['day_lv'] : null;
            
            if (isset($item['daishoulv']['day_lv']) && !empty($item['daishoulv']['day_lv']) && $item['daishoulv']['day_lv'] != "0.0000") {
                $item['daishoulv']['day_lv'] = sprintf('%.2f%%', $item['daishoulv']['day_lv']);
            }
            if (isset($item['daifulv']['day_lv']) && !empty($item['daifulv']['day_lv']) && $item['daifulv']['day_lv'] != "0.0000") {
                $item['daifulv']['day_lv'] = sprintf('%.2f%%', $item['daifulv']['day_lv']);
            }
            
            // 使用最新的day_lv值来计算成功率，而不是使用数据库中可能过时的字段值
            if ($daishouDayLv && $daishouDayLv != "0.0000" && $daishouDayLv != 0) {
                $item['daishou_chenglv'] = sprintf('%.2f%%', $daishouDayLv);
            } else {
                // 如果没有day_lv数据，使用数据库中的值作为后备
                $item['daishou_chenglv'] = isset($item['daishou_chenglv']) && is_numeric($item['daishou_chenglv']) 
                    ? sprintf('%.2f%%', $item['daishou_chenglv']) 
                    : '0.00%';
            }
            
            if ($daifuDayLv && $daifuDayLv != "0.0000" && $daifuDayLv != 0) {
                $item['daifu_chenglve'] = sprintf('%.2f%%', $daifuDayLv);
            } else {
                // 如果没有day_lv数据，使用数据库中的值作为后备
                $item['daifu_chenglve'] = isset($item['daifu_chenglve']) && is_numeric($item['daifu_chenglve']) 
                    ? sprintf('%.2f%%', $item['daifu_chenglve']) 
                    : '0.00%';
            }
            
            // 代理信息已通过with关联加载，无需再次查询
            // daili_id为0时，关联查询会返回null，这是正常的

        }

        // 初始化统计信息
        $orderList['count']['sum_money'] = 0;
        $orderList['count']['sum_freeze_money'] = 0;
        
        // 根据不同条件计算统计数据
        if ($this->role === 'daili') {
            // 代理角色：统计所有下属商户
            $orderList['count']['sum_money'] = \app\model\Mch::where('daili_id', '=', $this->mch_id)->sum('money') ?: 0;
            $orderList['count']['sum_freeze_money'] = \app\model\Mch::where('daili_id', '=', $this->mch_id)->sum('freeze_money') ?: 0;
        } elseif (!empty($params['mch_type']) && $params['mch_type'] === 'daili') {
            // 筛选代理商户时
            $orderList['count']['sum_money'] = \app\model\Mch::where('daili_id', '>', 0)->sum('money') ?: 0;
            $orderList['count']['sum_freeze_money'] = \app\model\Mch::where('daili_id', '>', 0)->sum('freeze_money') ?: 0;
        } else {
            // 其他情况：统计当前查询条件的所有商户
            $countModel = new \app\model\Mch();
            // 应用相同的查询条件
            if (!empty($params['role']) && $params['role'] === 'mch') {
                if ($this->role === 'daili') {
                    $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
                    if (!empty($mchIds)) {
                        $countModel = $countModel->whereIn('id', $mchIds);
                    } else {
                        $countModel = $countModel->whereIn('id', [-1]);
                    }
                }
            }
            
            if (!empty($params['name'])) {
                $countModel = $countModel->where('name', 'like', '%' . $params['name'] . '%');
            }
            
            $orderList['count']['sum_money'] = $countModel->sum('money') ?: 0;
            $orderList['count']['sum_freeze_money'] = $countModel->sum('freeze_money') ?: 0;
        }

        return json(makeSuccessData($orderList));
    }

    public function getCountInfo()
    {
        $countData = [];
        $countData['sum_money'] = (new \app\model\Mch())->where('id', '>', 20005)
            ->sum('money');
        $countData['sum_freeze_money'] = (new \app\model\Mch())->where('id', '>', 20005)
            ->sum('freeze_money');
        return json(makeSuccessData($countData));
    }


    /**
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * 商户添加
     */
    public function add()
    {        // 获取参数
        $params = [
            'id' => $this->request->param('id', null),
            'name' => $this->request->param('name', ''),
            'refereeid' => $this->request->param('refereeid', null),
            'email' => $this->request->param('email', null),

            'phone' => $this->request->param('phone', null),
            'qq' => $this->request->param('qq', null),
            'remark' => $this->request->param('remark', null),
            'channel_rate' => $this->request->param('channel_rate', null),
            'allow_ip' => $this->request->param('allow_ip', null),
            'api_allow_ip' => $this->request->param('api_allow_ip', null),
            'admin_password' => $this->request->param('admin_password', ''),
            'min_withdraw_number' => $this->request->param('min_withdraw_number', ''),
            'role' => $this->request->param('role', 'mch'),
            'daili_id' => $this->request->param('daili_id', null),

            'money_status' => $this->request->param('money_status', ''),
            'login_status' => $this->request->param('login_status', ''),
            'daili_status' => $this->request->param('daili_status', ''),
            'status' => $this->request->param('status', ''),
            'google_code' => $this->request->param('google_code', ''),

            'daili_daishou_rate' => $this->request->param('daili_daishou_rate', null),
            'daili_daifu_rate' => $this->request->param('daili_daifu_rate', null),
            'daili_mch_daishou_rate' => $this->request->param('daili_mch_daishou_rate', null),
            'daili_mch_daifu_rate' => $this->request->param('daili_mch_daifu_rate', null),
            'pay_intercept_amount' => $this->request->param('pay_intercept_amount', null),
            'daifu_fengkong_number' => $this->request->param('daifu_fengkong_number', null),
            'daifu_fengkong_money' => $this->request->param('daifu_fengkong_money', null),

            'daifu_backurl' => $this->request->param('daifu_backurl', null),
            'daishou_backurl' => $this->request->param('daishou_backurl', null),
            'wallet_address' => $this->request->param('wallet_address', null),

            'daifu_queren_times' => $this->request->param('daifu_queren_times', 1),

        ];
        $rule = [
            'name' => 'require',
            'role' => "require|in:mch,daili",
            'admin_password|密码' => 'require',
//            'google_code|谷歌验证码' => 'require',
            //            'channel_rate|费率' => 'require',
//            'money_status|本金状态' => 'in:1,2',
//            'min_withdraw_number|最小提现金额' => 'require|>:0',
            //            'daifu_backurl|代付回调地址' => 'require|url',
            //            'daishou_backurl|代收回调地址' => 'require|url',
        ];
        $message = [

        ];
//        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if (!in_array($this->role, [
            'admin',
            'daili'
        ])) {
            return json(makeErrorData([], '无权操作'));
        }

        if ($this->role === 'admin') {
            // 所有管理员都可以进行开户和修改商户操作
            $this->checkActionAdminId();
            //   密码谷歌双验证     验证管理员密码
            $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
            if (!$resPassword) {
                return json(makeErrorData([], '管理员密码错误'));
            }
            $this->checkAdminGoogleCode($params['google_code']);

            unset($params['admin_password']);
            if (!empty($params['google_code'])) {
                unset($params['google_code']);
            }
            if (!empty($params['id']) && $params['id'] > 0) {
                unset($params['password']);

                $tgMessage = '管理员:' . $this->admin_id . "更新商户信息 商户：" . $params['id'];
                Action::sendYuJinMessage($tgMessage, $this->admin_id);

                $isSuperAdmin = $this->isSuperAdmin();
                $temp = true;
                if ($isSuperAdmin) {
                $temp = \app\model\Mch::where('id', $params['id'])
                    ->update($params);
                }
//                新增商户信息修改日志记录
                $editLog = [
                    'mch_id'    => $params['id'],
                    'admin_id1' => $this->admin_id,
                    'param'     => json_encode($params, JSON_UNESCAPED_UNICODE),
                ];
                if ($isSuperAdmin) {
                    $editLog['status']    = 2;
                    $editLog['admin_id2'] = $this->admin_id;
                    $editLog['review_at'] = date('Y-m-d H:i:s');
                    $editLog['remark']    = '超级管理员即时生效';
                } else {
                    $editLog['status'] = 1;
                    $editLog['remark'] = '待超级管理员审核';
                }
                MchEditLog::addLog($editLog);
//                新增商户信息修改日志记录

                if (!$isSuperAdmin) {
                    return json(makeSuccessData([], '已提交审核，请等待超级管理员处理'));
                }

//            更新缓存
                \app\model\Mch::getMchInfoById($params['id'], true);
                
                // 如果更新了IP白名单，立即更新缓存
                if (isset($params['api_allow_ip'])) {
                    \think\facade\Cache::set("MchapiAllowIP:" . $params['id'], $params['api_allow_ip'], 60);
                    \think\facade\Log::info('管理员更新商户IP白名单，已更新缓存: 商户ID=' . $params['id'] . ', IP白名单=' . $params['api_allow_ip']);
                }
                if ($temp) {
//                状态是正常的  //            把登录的错误 清除
                    if ((int)$params['login_status'] == 1) {
                        //            密码初始化
                        \app\model\LoginLog::where('mch_id', $params['id'])
                            ->where('res', 'error')
                            ->update(['res' => null]);
                    }
                    AdminActionLog::addLog($params['id'], $this->admin_id, '修改商户信息', json_encode($params));


                    return json(makeSuccessData([], '修改成功'));
                } else {
                    return json(makeErrorData([], '修改错误'));
                }
            } else {
                $temp = \app\model\Mch::where('name', $params['name'])
                    ->find();
                if ($temp) {
                    return json(makeErrorData([], '用户名称已存在请使用其他用户名称'));
                }

                $initPassword = \app\model\Mch::INIT_PASSWORD;

                $password = password_hash($initPassword, PASSWORD_DEFAULT);
                $params['password'] = $password;
                $params['pay_password'] = $password;
                $params['key'] = md5(uniqid());
                $params['created_at'] = date('Y-m-d H:i:s');
                $user = \app\model\Mch::create($params);
//        生成默认应用
                Mchapp::makeDefaultApp($user->id);
                
                // 准备Telegram群组创建
                try {
                    $groupResult = \app\service\TelegramGroupManager::prepareGroupForMerchant($user->id, $user->name);
                    if ($groupResult['success']) {
                        \think\facade\Log::write("商户 {$user->id} 的Telegram群组准备成功: " . json_encode($groupResult), 'info');
                    } else {
                        \think\facade\Log::write("商户 {$user->id} 的Telegram群组准备失败: " . $groupResult['error'], 'error');
                    }
                } catch (\Exception $e) {
                    \think\facade\Log::write("商户 {$user->id} 的Telegram群组准备异常: " . $e->getMessage(), 'error');
                }
                
                AdminActionLog::addLog(0, $this->admin_id, "添加新用户", json_encode($params));
                return json(makeSuccessData($user, '添加成功'));
            }
        }

        if ($this->role === 'daili') {
//            只能更新自己底下的商户
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            if (!in_array($params['id'], $mchIds)) {
                return json(makeErrorData([], '请核实您的商户ID'));
            }
            //  验证代理密码
            $passWordRes = $this->checkPassword($params['admin_password']);
            unset($params['admin_password']);
            if (!$passWordRes) {
                return json(makeErrorData([], '密码错误'));
            }

            if (!empty($params['id']) && $params['id'] > 0) {
                $updateData = [];
                $updateData['daili_mch_daifu_rate'] = $params['daili_mch_daifu_rate'];
                $updateData['daili_mch_daishou_rate'] = $params['daili_mch_daishou_rate'];

                $tgMessage = '代理:' . $this->mch_id . "更新商户信息 商户：" . $params['id'] . PHP_EOL . "内容：" . json_encode($updateData);
                $chatId = Tgchat::getWarnChatId(0, Tgchat::SUPPLIER_ERROR);
                Action::sendMessage($tgMessage, $chatId);


                $temp = \app\model\Mch::where('id', $params['id'])
                    ->update($updateData);
//            更新缓存
                \app\model\Mch::getMchInfoById($params['id'], true);
                
                // 如果更新了IP白名单，立即更新缓存
                if (isset($updateData['api_allow_ip'])) {
                    \think\facade\Cache::set("MchapiAllowIP:" . $params['id'], $updateData['api_allow_ip'], 60);
                    \think\facade\Log::info('代理更新商户IP白名单，已更新缓存: 商户ID=' . $params['id'] . ', IP白名单=' . $updateData['api_allow_ip']);
                }
                if ($temp) {
//                状态是正常的  //            把登录的错误 清除
                    if ((int)$params['login_status'] == 1) {
                        //            密码初始化
                        \app\model\LoginLog::where('mch_id', $params['id'])
                            ->where('res', 'error')
                            ->update(['res' => null]);
                    }
                    MchActionLog::addLog($params['id'], '修改商户信息', json_encode($params));
                    return json(makeSuccessData([], '修改成功'));
                } else {
                    return json(makeErrorData([], '修改错误'));
                }
            }
        }


    }

    /**
     * 普通商户
     * 绑定通道页面展示  通道信息
     */
    public function bindInfo()
    {

        $params = [
            'id' => $this->request->param('id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        $info = $this->model->with([
            'daili' => function ($query) {
                $query->withField('id,name,daili_daishou_rate,daili_daifu_rate');
            }
        ])
            ->field('id,name,daili_id,daili_mch_daishou_rate,daili_mch_daifu_rate')
            ->find($params['id'])
            ->toArray();
        $passagewayModel = new \app\model\Passageway();
//        所有的可用的通道Id
        $okPassWay = $passagewayModel->where('show', 1)
            ->with([
                'waytype' => function ($query) {
                    $query->withField('id,name,status');
                },
                'supplier' => function ($query) {
                    $query->withField('id,name,status');
                }
            ])
            ->select()
            ->toArray();
//        获取当前商户已绑定的
        $bindList = \app\model\MchPassageway::where('mch_id', $params['id'])
            ->column('created_at,id,mch_id,mch_rate,passageway_id,status,mch_rate_type,mch_money,mch_extend_cost', 'passageway_id');

        foreach ($okPassWay as &$item) {
            if (!empty($bindList[$item['id']])) {
                $item['bind'] = $bindList[$item['id']];
            } else {
                $tempInSertData = [
                    "passageway_id" => $item['id'],
                    "mch_id" => $params['id'],
                    "mch_rate_type" => 1,
                    "mch_money" => 0,
                    "created_at" => date('Y-m-d H:i:s'),
                    "mch_rate" => bcadd($item['cost_rate'], '0.1', 4),
                    "status" => 2,
                    "mch_extend_cost" => 0,
                ];
//                return json(makeSuccessData($tempInSertData, '获取成功'));
                $tempInSertData['id'] = \app\model\MchPassageway::insertGetId($tempInSertData);
                $item['bind'] = $tempInSertData;
            }
        }
        $resData = [];
        $resData['info'] = $info;
        $resData['bind_list'] = array_values($okPassWay);
        return json(makeSuccessData($resData, '获取成功'));
    }

    public function initPass()
    {

        $params = [
            'id' => $this->request->param('id', null),
            'type' => $this->request->param('type', null),
        ];
        $rule = [
            'id' => 'require|>:0',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        $mch = \app\model\Mch::findOrEmpty($params['id']);

        if ($mch->isEmpty()) {
            throw new ApiValidateException('未找到用户');
        }


        $password = password_hash(\app\model\Mch::INIT_PASSWORD, PASSWORD_DEFAULT);
        if ($params['type'] === 'login') {
            $mch->password = $password;
//            密码初始化
//            把登录的错误 清除
            \app\model\LoginLog::where('mch_id', $params['id'])
                ->where('res', 'error')
                ->update(['res' => null]);

        } else {
            $mch->pay_password = $password;
        }
        if ($mch->save()) {
            if ($this->role === 'mch') {
                AdminActionLog::addLog($mch->id, $this->admin_id, "商户密码初始化");
            }
            return json(makeSuccessData([], '操作成功'));
        } else {
            throw new RunErrorException("修改错误");
        }
    }


    /**
     * 代付通道
     */
    public function PaybindInfo()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        $info = $this->model->with([
            'daili' => function ($query) {
                $query->withField('id,name,daili_daishou_rate,daili_daifu_rate');
            }
        ])
            ->field('id,name,daili_id,daili_mch_daishou_rate,daili_mch_daifu_rate')
            ->find($params['id'])
            ->toArray();
        $payWayModel = new \app\model\PayWay();
//        所有的可用的通道Id
        $okPassWay = $payWayModel->where('show', 1)
            ->with([
                'waytype',
                'supplier'
            ])
            ->select()
            ->toArray();
//        获取当前商户已绑定的
        $bindList = \app\model\MchPayway::where('mch_id', $params['id'])
            ->column('id,pay_way_id,mch_id,created_at,mch_rate,status,mch_rate_type,mch_money,mch_extend_cost', 'pay_way_id');

        foreach ($okPassWay as &$item) {
            if (!empty($bindList[$item['id']])) {
                $item['bind'] = $bindList[$item['id']];
            } else {
                $tempInSertData = [
                    "pay_way_id" => $item['id'],
                    "mch_id" => $params['id'],
                    "created_at" => date('Y-m-d H:i:s'),
                    "mch_rate" => bcadd($item['cost_rate'], '0.1', 4),
                    "status" => 2,
                    "mch_extend_cost" => 0,
                ];
//                return json(makeSuccessData($tempInSertData, '获取成功'));
                $tempInSertData['id'] = \app\model\MchPayway::insertGetId($tempInSertData);
                $item['bind'] = $tempInSertData;
            }
        }
        $resData = [];
        $resData['info'] = $info;
        $resData['bind_list'] = array_values($okPassWay);
        return json(makeSuccessData($resData, '获取成功'));
    }

    /**
     * 谷歌码重新设置
     */
    public function resGoogle()
    {        // 获取参数
        $params = [
            'id' => $this->request->param('id', null),
            'admin_password' => $this->request->param('admin_password', ''),
        ];
        $rule = [
            'id' => 'require',
            'admin_password|密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        $temp = \app\model\Mch::where('id', $params['id'])
            ->findOrEmpty();
        if ($temp->isEmpty()) {
            return json(makeErrorData([], '未找到用户'));
        }
        $temp->google_secret = null;
        $temp->google_bind_at = null;
        $temp->save();
        AdminActionLog::addLog(0, $this->admin_id, "谷歌验证码重置", json_encode($params));
        return json(makeSuccessData([], '重置完整成功'));
    }

    /**
     * 谷歌码重新设置
     */
    public function intkey()
    {        // 获取参数
        $params = [
            'id' => $this->request->param('id', null),
            'admin_password' => $this->request->param('admin_password', ''),
        ];
        $rule = [
            'id' => 'require',
            'admin_password|密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        $temp = \app\model\Mch::where('id', $params['id'])
            ->findOrEmpty();
        if ($temp->isEmpty()) {
            return json(makeErrorData([], '未找到用户'));
        }
        $temp->key = md5(uniqid());
        $temp->save();
        AdminActionLog::addLog(0, $this->admin_id, "密钥重置", '');
        return json(makeSuccessData([], '密钥重置成功'));
    }

//    代付成功率
    public function countOutInfo()
    {

        $id = request()->param('id');
        $dayStart = date('Y-m-d 00:00:00', time());
        $item['count'] = [
            'day_sum_number' => (new \app\model\PayOrder())->where('mch_id', $id)
                ->where('created_at', '>', $dayStart)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
            'day_ok_number' => (new \app\model\PayOrder())->where('mch_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '>', $dayStart)
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
            'hour_sum_number' => (new \app\model\PayOrder())->where('mch_id', $id)
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
            'hour_ok_number' => (new \app\model\PayOrder())->where('mch_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))
                ->where('created_at', '<', date('Y-m-d H:i:s', time() - 300))
                ->count(),
        ];
        if ($item['count']['day_sum_number'] > 0) {
            $item['count']['day_lv'] = $item['count']['day_ok_number'] / $item['count']['day_sum_number'] * 100;

        } else {
            $item['count']['day_lv'] = 0;
        }

        if ($item['count']['hour_sum_number'] > 0) {
            $item['count']['hour_lv'] = $item['count']['hour_ok_number'] / $item['count']['hour_sum_number'] * 100;
        } else {
            $item['count']['hour_lv'] = 0;
        }
        $item['count']['day_lv'] = sprintf('%.2f%%', $item['count']['day_lv']);
        $item['count']['hour_lv'] = sprintf('%.2f%%', $item['count']['hour_lv']);
        return json(makeSuccessData($item, '成功'));
    }

//    代收成率
    public function countInInfo()
    {

        $id = request()->param('id');
        $item['count'] = [
            'day_sum_number' => (new \app\model\Order())->where('mch_id', $id)
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
                ->count(),
            'day_ok_number' => (new \app\model\Order())->where('mch_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 86400))
                ->count(),
            'hour_sum_number' => (new \app\model\Order())->where('mch_id', $id)
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))
                ->count(),
            'hour_ok_number' => (new \app\model\Order())->where('mch_id', $id)
                ->whereIn('status', [
                    \app\model\Order::STATUS_PAYED,
                    \app\model\Order::STATUS_FINISH
                ])
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - 3600))
                ->count(),
        ];
        if ($item['count']['day_sum_number'] > 0) {
            $item['count']['day_lv'] = $item['count']['day_ok_number'] / $item['count']['day_sum_number'] * 100;

        } else {
            $item['count']['day_lv'] = 0;
        }

        if ($item['count']['hour_sum_number'] > 0) {
            $item['count']['hour_lv'] = $item['count']['hour_ok_number'] / $item['count']['hour_sum_number'] * 100;
        } else {
            $item['count']['hour_lv'] = 0;
        }
        $item['count']['day_lv'] = sprintf('%.2f%%', $item['count']['day_lv']);
        $item['count']['hour_lv'] = sprintf('%.2f%%', $item['count']['hour_lv']);
        return json(makeSuccessData($item, '成功'));
    }

    public function getChenglvCount()
    {
        $id = $this->request->param('id');
        $ids = $this->request->param('ids'); // 新增：支持多个ID
        
        // 支持单个ID或批量ID
        $mchIds = [];
        if ($id) {
            $mchIds = [$id];
        } elseif ($ids) {
            $mchIds = is_array($ids) ? $ids : explode(',', $ids);
        }
        
        if (empty($mchIds)) {
            return json(makeErrorData([], '请提供商户ID'));
        }
        
        // 如果只有一个商户ID，保持原有返回格式
        if (count($mchIds) == 1) {
            return $this->getSingleMchChenglv($mchIds[0]);
        }
        
        // 多个商户ID，返回数组格式
        $result = [];
        foreach ($mchIds as $mchId) {
            $mchData = $this->getSingleMchChenglvData($mchId);
            $result[] = $mchData;
        }
        
        return json(makeSuccessData($result, '成功'));
    }
    
    /**
     * 获取单个商户的成功率数据（保持原有格式）
     */
    private function getSingleMchChenglv($mchId)
    {
        $resData = [];

        $resData['daishoulv'] = [
            "id" => 0,
            "created_at" => "0",
            "updated_at" => null,
            "today_sum_num" => "0",
            "today_sum_money" => "0",
            "today_pending_num" => "0.0000",
            "today_pending_money" => "0.0000",
            "today_ok_num" => "0.0000",
            "today_ok_money" => "0.0000",
            "day_lv" => "0.0000",
            "type" => "daishou",
            "mch_id" => 0
        ];
        $resData['daifulv'] = [
            "id" => 0,
            "created_at" => "0",
            "updated_at" => null,
            "today_sum_num" => "0",
            "today_sum_money" => "0",
            "today_pending_num" => "0.0000",
            "today_pending_money" => "0.0000",
            "today_ok_num" => "0.0000",
            "today_ok_money" => "0.0000",
            "day_lv" => "0.0000",
            "type" => "daifu",
            "mch_id" => 0
        ];

        $daishouTemp = MchDaycout::where('type', '=', 'daishou')
            ->where('mch_id', $mchId)
            ->cache(60)
            ->order('id', 'desc')
            ->findOrEmpty();
        if (!$daishouTemp->isEmpty()) {
            $resData['daishoulv'] = $daishouTemp->toArray();
        }

        $daifuTemp = MchDaycout::where('type', '=', 'daifu')
            ->where('mch_id', $mchId)
            ->cache(60)
            ->order('id', 'desc')
            ->findOrEmpty();
        if (!$daifuTemp->isEmpty()) {
            $resData['daifulv'] = $daifuTemp->toArray();
        }

        $resData['daishoulv']['daishou_chenglv'] = sprintf('%.2f%%', $resData['daishoulv']['day_lv']);
        $resData['daifulv']['daifu_chenglve'] = sprintf('%.2f%%', $resData['daifulv']['day_lv']);

        return json(makeSuccessData($resData, '成功'));
    }
    
    /**
     * 获取单个商户的成功率数据（用于批量查询）
     */
    private function getSingleMchChenglvData($mchId)
    {
        $resData = [
            'mch_id' => $mchId,
            'daishoulv' => [
                "id" => 0,
                "created_at" => "0",
                "updated_at" => null,
                "today_sum_num" => "0",
                "today_sum_money" => "0",
                "today_pending_num" => "0.0000",
                "today_pending_money" => "0.0000",
                "today_ok_num" => "0.0000",
                "today_ok_money" => "0.0000",
                "day_lv" => "0.0000",
                "type" => "daishou",
                "mch_id" => $mchId
            ],
            'daifulv' => [
                "id" => 0,
                "created_at" => "0",
                "updated_at" => null,
                "today_sum_num" => "0",
                "today_sum_money" => "0",
                "today_pending_num" => "0.0000",
                "today_pending_money" => "0.0000",
                "today_ok_num" => "0.0000",
                "today_ok_money" => "0.0000",
                "day_lv" => "0.0000",
                "type" => "daifu",
                "mch_id" => $mchId
            ]
        ];

        $daishouTemp = MchDaycout::where('type', '=', 'daishou')
            ->where('mch_id', $mchId)
            ->cache(60)
            ->order('id', 'desc')
            ->findOrEmpty();
        if (!$daishouTemp->isEmpty()) {
            $resData['daishoulv'] = $daishouTemp->toArray();
        }

        $daifuTemp = MchDaycout::where('type', '=', 'daifu')
            ->where('mch_id', $mchId)
            ->cache(60)
            ->order('id', 'desc')
            ->findOrEmpty();
        if (!$daifuTemp->isEmpty()) {
            $resData['daifulv'] = $daifuTemp->toArray();
        }

        $resData['daishoulv']['daishou_chenglv'] = sprintf('%.2f%%', $resData['daishoulv']['day_lv']);
        $resData['daifulv']['daifu_chenglve'] = sprintf('%.2f%%', $resData['daifulv']['day_lv']);

        return $resData;
    }

    /**
     * 验证谷歌验证码并执行RSA相关操作
     * POST /admin/mch/rsa/verify-google
     */
    public function rsaVerifyGoogle()
    {
        $params = [
            'code' => $this->request->param('code', null),
            'action' => $this->request->param('action', null),
        ];
        
        $rule = [
            'code' => 'require',
            'action' => 'require|in:generate,update,test,view,get_private_key',
        ];
        
        $message = [
            'code.require' => '谷歌验证码不能为空',
            'action.require' => '操作类型不能为空',
            'action.in' => '操作类型无效',
        ];

        // 基础数据验证
        $this->validate($params, $rule, $message);

        try {
            // 验证谷歌验证码
            $googleCode = new \app\admin\logic\GoogleCode();
            
            if ($this->role === 'mch' || $this->role === 'daili') {
                $googleCode->checkMchGoogleCode($this->mch_id, $params['code'], 'mch');
            } else {
                $googleCode->checkMchGoogleCode($this->admin_id, $params['code'], 'admin');
            }

            // 根据操作类型执行相应的RSA操作
            switch ($params['action']) {
                case 'generate':
                    return $this->rsaGenerateKeys();
                case 'update':
                    return $this->rsaUpdatePublicKey();
                case 'test':
                    return $this->rsaTestSignature();
                case 'view':
                    return $this->rsaGetAllKeys();
                case 'get_private_key':
                    return $this->rsaGetPrivateKey(true);
                default:
                    throw new RunErrorException('不支持的操作类型');
            }

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 获取完整RSA密钥信息（包括私钥）
     * 通过 rsaVerifyGoogle 接口的 view 操作调用
     */
    private function rsaGetAllKeys()
    {
        try {
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = \app\model\Mch::find($mchId);
            
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            // 检查密钥对状态
            $hasPublicKey = !empty($mch['rsa_public_key']);
            $hasPrivateKey = !empty($mch['rsa_private_key']);
            
            if (!$hasPublicKey) {
                return json(makeSuccessData([
                    'has_rsa_key' => false,
                    'has_public_key' => false,
                    'has_private_key' => false,
                    'key_status' => 'not_generated',
                    'rsa_public_key' => null,
                    'rsa_public_key_pem' => null,
                    'rsa_private_key' => null,
                    'rsa_private_key_pem' => null,
                    'message' => '未生成RSA密钥对',
                    'show_generate_button' => true,
                    'show_view_button' => false,
                    'show_private_key_button' => false,
                ], '未配置RSA密钥'));
            }

            // 构建PEM格式的公钥和私钥
            $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                           chunk_split($mch['rsa_public_key'], 64, "\n") . 
                           "-----END PUBLIC KEY-----";
            
            $privateKeyPem = '';
            if ($hasPrivateKey) {
                $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                                chunk_split($mch['rsa_private_key'], 64, "\n") . 
                                "-----END PRIVATE KEY-----";
            }

            // 记录私钥获取日志（安全审计）
            \think\facade\Log::info('商户完整密钥获取', [
                'mch_id' => $mchId,
                'ip' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'timestamp' => date('Y-m-d H:i:s')
            ]);

            // 根据私钥存在情况确定状态
            $keyStatus = $hasPrivateKey ? 'complete' : 'generated';
            $message = $hasPrivateKey ? 'RSA密钥对完整' : 'RSA密钥对已生成';

            return json(makeSuccessData([
                'has_rsa_key' => true,
                'has_public_key' => $hasPublicKey,
                'has_private_key' => $hasPrivateKey,
                'key_status' => $keyStatus,
                'rsa_public_key' => $mch['rsa_public_key'],
                'rsa_public_key_pem' => $publicKeyPem,
                'rsa_private_key' => $hasPrivateKey ? $mch['rsa_private_key'] : null,
                'rsa_private_key_pem' => $hasPrivateKey ? $privateKeyPem : null,
                'message' => $message,
                'show_generate_button' => false, // 已生成密钥对，不显示生成按钮
                'show_view_button' => true,      // 显示查看按钮
                'show_private_key_button' => false, // 不显示获取私钥按钮（平台不保存私钥）
                'warning' => $hasPrivateKey ? '请妥善保管私钥，私钥泄露可能导致安全风险' : 'RSA密钥对已生成。私钥由用户自行保管，平台不保存商户私钥。如私钥丢失，请重新生成密钥对',
                'get_time' => date('Y-m-d H:i:s')
            ], '获取成功'));

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 获取RSA公钥信息
     * GET /admin/mch/rsa/public-key
     */
    public function rsaGetPublicKey()
    {
        try {
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = \app\model\Mch::find($mchId);
            
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            if (empty($mch['rsa_public_key'])) {
                return json(makeSuccessData([
                    'has_rsa_key' => false,
                    'rsa_public_key' => null,
                    'rsa_public_key_pem' => null,
                ], '未配置RSA密钥'));
            }

            $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                           chunk_split($mch['rsa_public_key'], 64, "\n") . 
                           "-----END PUBLIC KEY-----";

            return json(makeSuccessData([
                'rsa_public_key' => $mch['rsa_public_key'],
                'rsa_public_key_pem' => $publicKeyPem,
                'has_rsa_key' => true,
            ], '获取成功'));

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 生成RSA密钥对
     */
    private function rsaGenerateKeys()
    {
        try {
            // 生成RSA密钥对
            $config = [
                "digest_alg" => "sha256",
                "private_key_bits" => 2048,
                "private_key_type" => OPENSSL_KEYTYPE_RSA,
            ];
            
            $res = openssl_pkey_new($config);
            if (!$res) {
                throw new RunErrorException('RSA密钥生成失败');
            }

            // 获取私钥
            openssl_pkey_export($res, $privateKey);
            
            // 获取公钥
            $keyDetails = openssl_pkey_get_details($res);
            $publicKey = $keyDetails["key"];
            
            // 提取公钥内容（去除PEM头尾）
            $publicKeyContent = str_replace([
                "-----BEGIN PUBLIC KEY-----",
                "-----END PUBLIC KEY-----",
                "\n",
                "\r"
            ], "", $publicKey);

            // 更新商户RSA密钥
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = \app\model\Mch::find($mchId);
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            // 提取私钥内容（去除PEM头尾）
            $privateKeyContent = str_replace([
                "-----BEGIN PRIVATE KEY-----",
                "-----END PRIVATE KEY-----",
                "\n",
                "\r"
            ], "", $privateKey);
            
            $mch->rsa_public_key = $publicKeyContent;
            $mch->rsa_private_key = $privateKeyContent;
            $mch->rsa_public_key_pem = $publicKey;
            $mch->rsa_private_key_pem = $privateKey;
            $mch->sign_type = 'RSA';
            $mch->save();

            // 记录操作日志
            \app\model\MchActionLog::addLog($mchId, "生成RSA密钥对");

            return json(makeSuccessData([
                'rsa_public_key' => $publicKeyContent,
                'rsa_public_key_pem' => $publicKey,
                'rsa_private_key' => $privateKeyContent,
                'rsa_private_key_pem' => $privateKey,
                'warning' => '私钥仅显示一次，请妥善保存'
            ], 'RSA密钥对生成成功'));

        } catch (\Exception $e) {
            throw new RunErrorException('RSA密钥生成失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新RSA公钥
     */
    private function rsaUpdatePublicKey()
    {
        $params = [
            'rsa_public_key' => $this->request->param('rsa_public_key', null),
        ];
        
        $rule = [
            'rsa_public_key' => 'require',
        ];
        
        $message = [
            'rsa_public_key.require' => 'RSA公钥不能为空',
        ];

        $this->validate($params, $rule, $message);

        try {
            // 验证公钥格式
            $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                           chunk_split($params['rsa_public_key'], 64, "\n") . 
                           "-----END PUBLIC KEY-----";
            
            $res = openssl_pkey_get_public($publicKeyPem);
            if (!$res) {
                throw new RunErrorException('RSA公钥格式无效');
            }

            // 更新商户RSA公钥
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = \app\model\Mch::find($mchId);
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            $mch->rsa_public_key = $params['rsa_public_key'];
            $mch->sign_type = 'RSA';
            $mch->save();

            // 记录操作日志
            \app\model\MchActionLog::addLog($mchId, "更新RSA公钥");

            return json(makeSuccessData([
                'rsa_public_key' => $params['rsa_public_key'],
                'rsa_public_key_pem' => $publicKeyPem,
            ], 'RSA公钥更新成功'));

        } catch (\Exception $e) {
            throw new RunErrorException('RSA公钥更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 测试RSA签名
     */
    private function rsaTestSignature()
    {
        $params = [
            'test_data' => $this->request->param('test_data', null),
            'private_key' => $this->request->param('private_key', null),
        ];
        
        $rule = [
            'test_data' => 'require|array',
            'private_key' => 'require',
        ];
        
        $message = [
            'test_data.require' => '测试数据不能为空',
            'test_data.array' => '测试数据格式错误',
            'private_key.require' => '私钥不能为空',
        ];

        $this->validate($params, $rule, $message);

        try {
            // 生成测试签名
            $testParams = $params['test_data'];
            $testParams['sign_type'] = 'RSA';
            
            // 生成签名
            $signature = $this->rsaMakeSign($testParams, $params['private_key']);
            $testParams['sign'] = $signature;

            return json(makeSuccessData([
                'test_params' => $testParams,
                'signature' => $signature,
                'note' => '请使用这些参数测试RSA签名验证'
            ], 'RSA签名测试成功'));

        } catch (\Exception $e) {
            throw new RunErrorException('RSA签名测试失败: ' . $e->getMessage());
        }
    }

    /**
     * 生成RSA签名
     */
    private function rsaMakeSign($data, $privateKey)
    {
        // 移除sign字段
        unset($data['sign']);
        
        // 按键名排序
        ksort($data);
        
        // 构建签名字符串
        $signString = http_build_query($data);
        
        // 准备私钥 - 智能判断格式并修复换行
        if (strpos($privateKey, '-----BEGIN PRIVATE KEY-----') !== false) {
            // 已经是PEM格式，但需要确保换行正确
            $privateKeyPem = $privateKey;
            
            // 如果没有换行，添加换行
            if (strpos($privateKey, "\n") === false) {
                // 移除头尾标识
                $keyContent = str_replace([
                    "-----BEGIN PRIVATE KEY-----",
                    "-----END PRIVATE KEY-----"
                ], "", $privateKey);
                
                // 重新构建正确的PEM格式
                $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                                chunk_split(trim($keyContent), 64, "\n") . 
                                "-----END PRIVATE KEY-----";
            }
        } else {
            // 原始格式，添加PEM头尾
            $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                            chunk_split($privateKey, 64, "\n") . 
                            "-----END PRIVATE KEY-----";
        }
        
        // 生成签名
        $signature = '';
        $res = openssl_sign($signString, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        
        if (!$res) {
            throw new RunErrorException('RSA签名生成失败');
        }
        
        return base64_encode($signature);
    }

    /**
     * 设置平台RSA公钥
     * POST /admin/mch/rsaSetPlatformPublicKey
     */
    public function rsaSetPlatformPublicKey()
    {
        $params = [
            'public_key' => $this->request->param('public_key', null),
        ];
        
        $rule = [
            'public_key' => 'require',
        ];
        
        $message = [
            'public_key.require' => '平台公钥不能为空',
        ];

        // 基础数据验证
        $this->validate($params, $rule, $message);

        try {
            // 设置平台RSA公钥到配置表
            $result = \app\model\Config::setValueByKey('platform_rsa_public_key', $params['public_key']);
            
            if ($result) {
                return json(makeSuccessData([], '平台RSA公钥设置成功'));
            } else {
                // 如果更新失败，可能是配置项不存在，需要先插入
                $config = new \app\model\Config();
                $config->key = 'platform_rsa_public_key';
                $config->value = $params['public_key'];
                $config->remark = '平台RSA公钥';
                $config->created_at = date('Y-m-d H:i:s');
                $config->updated_at = date('Y-m-d H:i:s');
                
                if ($config->save()) {
                    return json(makeSuccessData([], '平台RSA公钥设置成功'));
                } else {
                    throw new RunErrorException('平台RSA公钥设置失败');
                }
            }

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 安全获取商户私钥
     * POST /admin/mch/rsaGetPrivateKey 或通过 rsaVerifyGoogle 调用
     */
    public function rsaGetPrivateKey($skipValidation = false)
    {
        if (!$skipValidation) {
            $params = [
                'code' => $this->request->param('code', null),
            ];
            
            $rule = [
                'code' => 'require',
            ];
            
            $message = [
                'code.require' => '谷歌验证码不能为空',
            ];

            // 基础数据验证
            $this->validate($params, $rule, $message);

            try {
                // 验证谷歌验证码
                $googleCode = new \app\admin\logic\GoogleCode();
                if ($this->role === 'mch' || $this->role === 'daili') {
                    $googleCode->checkMchGoogleCode($this->mch_id, $params['code'], 'mch');
                } else {
                    $googleCode->checkMchGoogleCode($this->admin_id, $params['code'], 'admin');
                }
            } catch (\Exception $e) {
                return json(makeErrorData([], $e->getMessage()));
            }
        }

        try {

            // 获取商户信息
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = \app\model\Mch::find($mchId);
            
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            if (empty($mch['rsa_private_key'])) {
                throw new RunErrorException('请先生成RSA密钥对');
            }

            // 记录私钥获取日志（安全审计）
            \think\facade\Log::info('商户私钥获取', [
                'mch_id' => $mchId,
                'ip' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'timestamp' => date('Y-m-d H:i:s')
            ]);

            return json(makeSuccessData([
                'rsa_private_key' => $mch['rsa_private_key'],
                'rsa_private_key_pem' => $mch['rsa_private_key_pem'],
                'rsa_public_key' => $mch['rsa_public_key'],
                'rsa_public_key_pem' => $mch['rsa_public_key_pem'],
                'warning' => '请妥善保管私钥，私钥泄露可能导致安全风险',
                'get_time' => date('Y-m-d H:i:s')
            ], '获取成功'));

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    /**
     * 获取接口数据
     * GET /admin/mch/rsaGetInterfaceData
     */
    public function rsaGetInterfaceData()
    {
        try {
            $mchId = $this->role === 'mch' || $this->role === 'daili' ? $this->mch_id : $this->admin_id;
            $mch = \app\model\Mch::find($mchId);
            
            if (!$mch) {
                throw new RunErrorException('商户信息不存在');
            }

            if (empty($mch['rsa_public_key'])) {
                throw new RunErrorException('请先配置RSA公钥');
            }

            // 平台公钥（从数据库配置表获取）
            $platformPublicKey = \app\model\Config::getCacheValueByKey('platform_rsa_public_key', false);
            
            $timestamp = time() * 1000;
            
            // 将商户公钥转换为PEM格式
            $merchantPublicKeyPem = '';
            if (!empty($mch['rsa_public_key'])) {
                $merchantPublicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . 
                                      chunk_split($mch['rsa_public_key'], 64, "\n") . 
                                      "-----END PUBLIC KEY-----";
            }

            return json(makeSuccessData([
                'platform_public_key' => $platformPublicKey,
                'merchant_public_key' => $merchantPublicKeyPem,
                'merchant_public_key_raw' => $mch['rsa_public_key'], // 保留原始格式供程序使用
                'timestamp' => $timestamp,
                'has_platform_key' => !empty($platformPublicKey),
                'has_merchant_key' => !empty($mch['rsa_public_key']),
            ], '获取成功'));

        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\Mch();
    }


}
