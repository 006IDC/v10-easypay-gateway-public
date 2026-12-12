# 易支付：安装与使用

# 易支付 1.0.3：安装与功能范围

目标目录：`public/plugins/gateway/easy_pay_gateway`。将安装ZIP解压到空目录，按顶层结构放置插件，再从原生插件管理安装、启用并分配权限；数字菜单ID使用本机原生导航。升级须先保存源码和数据库恢复物，再走原生本地升级，核旧业务，不用卸载重装代替升级。易支付ZIP含gateway外层，避免重复嵌套目录。

先配置商户地址、PID、签名密钥及支付方式。真实商户通道、真实资金及原路退款未据此宣称通过。

本轮仅支持声明已验的指定10.7.5与PC链路。本版在启用 ONLY_FULL_GROUP_BY 和 STRICT_TRANS_TABLES 的 MySQL 5.7.44 上验证；包不会修改目标MySQL设置。目标站的依赖与原生设置须另核，不能把该原包结果外推其他构建或主题。

安装字节与对应原生验收制品一致；真实渠道结果与具体部署需单独核实。历史只读检查先按准确实例授权，不自动补账、补发、迁码或重放付款。原生补丁不在本插件ZIP内，也不会由安装时偷偷应用。

## 下载与升级

安装包：[easy_pay_gateway_1.0.3.zip](https://github.com/006IDC/v10-easypay-gateway-public/releases/download/v1.0.3/easy_pay_gateway_1.0.3.zip)。SHA256 `9c4b1e945f35835dc0e92496324911596b430fca31bef910ddf5028abddaa642`。

同一公开系列旧版使用原生本地升级并核旧业务，先备份，不用卸载重装代替升级；其他旧身份、整合版和不同账本不自动迁移，不能直接覆盖。

具体兼容范围见[COMPATIBILITY](COMPATIBILITY.md)。
