# 小吒发卡（XiaoZha Faka）

一个零框架、单文件可部署的轻量自助发卡商城。PHP 8 + MySQL 原生实现，只依赖 PHP 标准扩展，无 Composer、无第三方框架。后台配置商品、分类、卡密与支付渠道，买家自助下单后自动或人工发货。

## 在线演示

- 演示站：[https://zhashop.xyz](https://zhashop.xyz)
- 演示订单与卡密仅用于功能体验，支付走「收款码 + 人工核单」模式，不会产生真实扣款。

## 功能特性

- **商品与卡密**：商品分类、批量导入卡密、库存/销量自动维护、下单原子取卡（事务 + 行锁防超卖）。卡密支持两种模式：**一次性**（每单取一张独立卡、卖出即扣库存）与**固定卡密可复用**（所有买家收到同一张卡、不消耗库存，适合共享账号/通用链接）。
- **订单管理**：订单查询、补发、退款标记、详情查看；重复回调/重复发货自动拦截；支持按小时数一键清空超时未支付的订单（可先预览数量），已付款订单不受影响。
- **多支付渠道**，六种模式随心组合：
  | 模式 | 说明 | 是否需要资质 |
  |---|---|---|
  | `epay` 易支付 | 聚合支付，MD5 签名，支持支付宝/微信等 | 需易支付商户 |
  | `qrcode` 收款码 | 上传支付宝/微信收款码，买家付款后后台人工核单发货 | 无门槛 |
  | `usdt` USDT | TRC20（TronGrid）/ ERC20（Etherscan V2）链上到账自动发货，含 cron 兜底 | 无门槛，ERC20 需 Etherscan API Key |
  | `paypal` PayPal REST | Orders v2 + Client ID/Secret，OAuth2 自动发货 | 需 PayPal 开发者账号 |
  | `paypal_classic` PayPal 经典 | NVP/SOAP Express Checkout + API用户名/密码/签名，自动发货 | 个人账户可用（老接口，官方仅兼容维护） |
  | `alipay` 支付宝当面付 | 官方预下单 + RSA2 签名 + 回调验签自动发货 | 需支付宝当面付签约 |
  | `wxpay` 微信 Native | 微信支付 v3 Native + 平台证书验签 + AES-GCM 解密自动发货 | 需微信商户号 |
- **前台体验**：响应式布局，明暗主题切换（localStorage 记忆），二维码支付页自动轮询查单。顶部公告栏可在后台自定义内容与开关；下单页单一邮箱输入框，查单支持订单号、邮箱、买家输入项。
- **邮件通知**：后台配置 SMTP（SSL / STARTTLS / 无加密），发货时自动把卡密发送到买家邮箱，附带测试邮件按钮与发送日志。未填邮箱的订单仅在前台展示卡密。
- **后台管理**：独立登录、网站信息（含邮件配置）、支付渠道、商品/分类/卡密/订单全套管理，同样支持明暗主题，并内置「帮助中心」完整使用手册。

## 环境要求

- PHP 8.0+（推荐 8.1+），扩展 `pdo_mysql`、`openssl`、`curl`、`gd`
- MySQL 5.7+ / MariaDB 10.2+
- Web 服务器（nginx / Apache 均可），需可写 `uploads/` 目录（收款码图片）

## 安装部署

1. 将代码上传至站点根目录，确保 `uploads/` 存在且 Web 用户可写。
2. 编辑 `config.php`，填写数据库名、账号、密码与表前缀。
3. 浏览器访问 `https://你的域名/install.php`，设置管理员账号密码，完成建表。
4. **安装后立即删除 `install.php`**，避免被他人重装。
5. 访问 `/admin/` 登录后台，配置网站信息与支付渠道即可开始使用。
6. 如需邮件发货通知，在「网站设置 → 邮件通知」启用 SMTP 并点「发送测试邮件」验证；发送记录见 `uploads/mail.log`。后台「帮助中心」有每种支付渠道的取证与配置步骤。

## 支付回调配置

各渠道回调地址（在对应平台后台填写）：

| 渠道 | 回调地址 |
|---|---|
| 易支付 | `https://你的域名/notify.php` |
| 支付宝当面付 | `https://你的域名/notify_alipay.php` |
| 微信 Native | `https://你的域名/notify_wxpay.php` |
| PayPal REST / 经典 | 后台「支付接口」中配置返回地址 `/paypal_capture.php`（两种模式共用） |

USDT 需配置定时任务（每分钟检测链上到账并自动发货）：

```bash
* * * * * /usr/bin/php /站点路径/cron_usdt.php >> /站点路径/usdt_cron.log 2>&1
```

## 目录结构

```
├── config.php          # 数据库配置（安装前必填）
├── install.php         # 安装入口（装完删除）
├── install.sql         # 建表 SQL
├── index.php           # 前台首页
├── order.php           # 下单页
├── query.php           # 查单页
├── api.php             # 下单/支付/查单 API
├── notify*.php         # 各渠道支付回调
├── cron_usdt.php       # USDT 到账检测定时任务
├── admin/              # 后台管理（需登录）
├── includes/           # 公共库（db/pay/deliver/mail/alipay/wxpay/paypal/usdt）
└── assets/             # 前后台样式与脚本
```

## 安全说明

- `config.php` 含数据库连接信息，请勿提交真实凭据到公开仓库（本仓库为占位示例）。
- 安装后务必删除 `install.php`。
- 后台支付密钥（RSA 私钥、APIv3 密钥等）存于数据库 `extra` 字段，请保护数据库访问。
- 官方支付回调均已实现签名验签与金额校验，勿关闭相关校验逻辑。
- `uploads/mail.log` 记录邮件发送结果与邮箱地址，请勿公开；`uploads/` 需可写但应禁止脚本执行。

## 技术栈

PHP 8（原生 PDO，零框架）· MySQL · 原生 JavaScript · CSS 变量主题 · 无前端构建步骤

## License

MIT License，详见 [LICENSE](LICENSE)。
