# V10 易支付 V1 网关插件（开源版）

**发行版本：** [v1.0.3](https://github.com/006IDC/v10-easypay-gateway-public/releases/tag/v1.0.3)。[安装与升级](docs/INSTALLATION.md) · [兼容范围](docs/COMPATIBILITY.md) · [发行验证](docs/RELEASE-1.0.3.md)。

**[下载安装包 easy_pay_gateway_1.0.3.zip](https://github.com/006IDC/v10-easypay-gateway-public/releases/download/v1.0.3/easy_pay_gateway_1.0.3.zip)**　[本版改动与验证](docs/RELEASE-1.0.3.md)

请下载上方 ZIP，跳过 GitHub 自动生成的 Source code。解压后的插件目录为 `public/plugins/gateway/easy_pay_gateway/`。压缩包自带 gateway 目录，解压到 public/plugins/。配置 HTTPS 收银台、回调地址、商户和支付方式。仅支持 CNY。

支持指定10.7.5原包；官方默认 PC 主题同时提供响应式手机 H5。具体已验业务见兼容范围，10.4.6、独立 mobile 与第三方主题未验。同公开旧版走原生本地升级，不用卸载重装代替。


适用于 ZJMF-CBAP V10 的易支付 V1 聚合支付网关，支持自行配置 HTTPS 收银台地址。

[使用文档](docs/repository-guide.md) · [部署说明](docs/DEPLOYMENT.md) · [版本下载](https://github.com/006IDC/v10-easypay-gateway-public/releases) · [更新记录](CHANGELOG.md)



## 主要功能

- 易支付 V1 签名、HTTPS POST 提交，支持聚合或固定通道。
- 支付金额、商户、订单和通道快照，以及异步通知校验。
- MySQL 命名锁与 V10 原生 `order_pay_handle()` 入账；同步返回不入账。

## 安装与升级

已验环境：指定V10 10.7.5、PHP7.4.34、MySQL5.7.44，其他版本未外推。

1. 从 [Releases](https://github.com/006IDC/v10-easypay-gateway-public/releases) 下载 `easy_pay_gateway_1.0.3.zip`，按[部署说明](docs/DEPLOYMENT.md)解压至 V10 `public/plugins/`。
2. 在后台安装、配置并启用。插件身份保持 `gateway / EasyPayGateway / easy_pay_gateway`；配置与升级要求见[使用文档](docs/repository-guide.md)。

> GitHub 自动源码 ZIP 不是安装包；示例域名不能用于真实收款。

## 版本与兼容性

- 仅覆盖指定V10 10.7.5与所列PC场景，其他实例按兼容范围核对。
- 仅支持 CNY，不声明自动退款能力；V1 的 MD5 拼接密钥属于历史兼容算法。
- 2026-10-22 维护了 GitHub Actions 依赖，仅更新工作流与说明，保留当前公开发行版本。完整变化见[更新记录](CHANGELOG.md)。

## 许可证与维护

由[零零陆云计算（006IDC）](https://github.com/006IDC)独立维护。采用 [MIT License](LICENSE)；第三方边界见[第三方声明](THIRD_PARTY_NOTICES.md)，风险说明见[安全策略](SECURITY.md)。
