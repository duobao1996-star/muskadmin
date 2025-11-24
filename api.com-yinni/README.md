后台进程
## 订单成功通知
/usr/bin/php think queue:work --queue OrderNotice
## 代付通知
/usr/bin/php think queue:work --queue PayNotice
## 查询余额队列
/usr/bin/php think queue:work --queue SupBlance
## 机器人队列
/usr/bin/php think queue:work --queue TgMessage
## 数据更新
/usr/bin/php think queue:work --queue PayNotice
/usr/bin/php think queue:work --queue OrderUpDate


## 定时更新余额
curl /api/Balance/query
## 定时驳回代付
curl /api/Intercept/autoAction
## 定时更新昨天的业绩
curl /api/yeji/auto
## 机器人获取消息（仅在 mode=polling 时使用）
# 若配置 `config/telegram.php` 中 `mode = polling`，可使用轮询：
curl /tgbot/Demo/getUpdates
# 生产环境推荐使用 Webhook（无需此定时任务），路由见 `route/app.php` -> `tgbot/Webhook/index`
## 业绩简报定时推送
curl /api/report/index
## 处理下载任务
/usr/bin/php /www/wwwroot/apib.musk.org/think exportxlxs
## 成功率统计
/api/report/saveTodb
## 更新汇率   20分钟一次
/api/huilv/index?key=huilvupdate
## 数据转移到历史数据
/api/ToHistory/order
## 代收通知补偿
/api/OrderNotice/index
## 代付通知补偿
/api/PayOrderNotice/index
## 清除数据
/api/ClearDate/index
## 下载任务
/usr/bin/php /www/wwwroot/apib.musk.org/think  exportxlxs