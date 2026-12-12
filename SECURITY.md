# Security Policy

## Supported version

| Version | Supported |
|---|---|
| 1.0.x | Yes |

## Reporting a vulnerability

请使用仓库 Security 页面的私密漏洞报告功能。不要在公开 Issue 中提交尚未修复的漏洞。

报告建议包含：

- 受影响的插件、V10、PHP 和 MySQL 版本。
- 影响、触发条件和最小复现步骤。
- 已脱敏的请求、回调或日志摘要。
- 可能的缓解或修复建议。

不得提交商户密钥、真实支付者信息、会话、生产数据库、服务器凭据或未脱敏日志。

## Credential incident

如果怀疑商户密钥泄漏，应立即在支付服务商处轮换密钥，更新 V10 后台配置，复核收款和回调记录，验证新密钥后再恢复网关。

## 提交与发布前检查

推送分支、提交 PR 和发布版本时，GitHub Actions 用 Gitleaks 检查当前提交可达的代码历史、提交说明及工作目录。验包时检查 ZIP 内容和文档，发布时在签名与上传前再检查最终附件。命中规则或扫描失败会中止相应检查。公开日志不输出命中值。

推送到公开分支后才运行的检查无法撤回已经公开的数据。请在本机使用 Gitleaks 8.30.1，提交前运行 `gitleaks git --pre-commit --staged --config .github/privacy.toml --redact=100 --ignore-gitleaks-allow`，完整克隆中可运行 `bash .github/privacy.sh source`，打包后运行 `bash .github/privacy.sh package`。请使用虚构测试数据和 example.invalid 邮箱。已公开的真实凭据应立即撤销或轮换。
