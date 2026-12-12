# 易支付 v1.0.3

[下载 easy_pay_gateway_1.0.3.zip](https://github.com/006IDC/v10-easypay-gateway-public/releases/download/v1.0.3/easy_pay_gateway_1.0.3.zip) · [安装说明](https://github.com/006IDC/v10-easypay-gateway-public/blob/v1.0.3/docs/INSTALLATION.md) · [兼容范围](https://github.com/006IDC/v10-easypay-gateway-public/blob/v1.0.3/docs/COMPATIBILITY.md)

发起付款前校验单笔金额上限。收银台配置变更后，已发起的交易仍按签名和原支付快照核验。重复通知保留首次入账时间和流水号。

## 安装与升级

下载上面的插件 ZIP，跳过 GitHub 自动生成的 Source code。将插件目录放在 `public/plugins/gateway/easy_pay_gateway/`，在原生管理页安装并启用，按需分配权限。压缩包自带 gateway 目录，解压到 public/plugins/。配置 HTTPS 收银台、回调地址、商户和支付方式。仅支持 CNY。

从 1.0.2 升级时，先备份原目录和数据库，再替换文件并执行原生本地升级。升级无需卸载。历史数据不会自动补发或重算。

## 本版验证

在 V10 10.7.5、PHP 7.4.34、MySQL 5.7.44 隔离环境完成安装、升级、启停、卸载重装和入口检查。使用合成签名通知调用原生入账流程。同一笔 100 元支付重复通知，只记一条流水，首次入账时间不变。未连接真实商户或执行资金划转。 其他宿主构建及第三方主题需单独验证。

SHA-256 `9c4b1e945f35835dc0e92496324911596b430fca31bef910ddf5028abddaa642`
