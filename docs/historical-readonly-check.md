# 历史易支付订单只读核查

用专门的只读数据库账号准备受控 INI 文件（权限仅管理员可读）：

```ini
dsn="mysql:host=127.0.0.1;port=3306;dbname=YOUR_DB;charset=utf8mb4"
user="READ_ONLY_USER"
password="READ_ONLY_PASSWORD"
prefix="YOUR_TABLE_PREFIX"
```

在隔离或授权的数据库副本执行：`php tools/historical_readonly_check.php --config /secure/read-only.ini`。脚本只发 SELECT，并将 MySQL 会话设为只读；输出计数及最多 100 个支付意图 ID，不输出账号、姓名、商户密钥或交易号。

`stale_initiated` 是超过 24 小时仍未标记完成的支付意图，包含客户未付款、回调失败等多种情况，**不能据此认定客户已付款**。`paid_without_matching_transaction` 是本地标记已付但缺同网关、同订单交易的待核记录。先按意图 ID 在官方订单及实际支付平台只读核对，脚本不会自动改账、重放回调或追扣。运行账号需能读取插件意图表和原生 `transaction` 表。
