# 无限支付

无限支付是基于 PHP 和 MySQL 的支付平台，提供管理后台、商户中心、订单接口及支付通道插件，支持使用 Docker Compose 部署。

## 功能概览

- 管理后台：商户、订单、通道及站点配置管理。
- 商户中心：订单查询、账户信息与业务配置。
- 支付接口：订单创建、支付结果查询和商户通知。
- 通道插件：通过插件配置不同支付方式与收款通道。
- 任务处理：订单通知、邮件投递与队列管理。

实际可用的支付方式以后台配置及通道接入情况为准。

## 运行环境

- Linux 服务器
- Docker Engine 和 Docker Compose v2
- 容器内使用 PHP 8.1、MySQL 5.7 和 Nginx
- 部分 PHP 模块使用 SourceGuardian，加载器随项目提供

## 快速开始

```bash
git clone https://github.com/yuwanx/wuxian-pay.git
cd wuxian-pay

APP_DEPLOYMENT_MODE=self_hosted \
APP_HOST=pay.example.com \
HTTP_PORT=18080 \
bash install.sh
```

将 `pay.example.com` 替换为实际域名。首次安装会生成 `.env`、初始化数据库，并创建后台账号。

- 反向代理上游：`http://127.0.0.1:18080`。
- 后台入口：`/admin/`。
- 初始账号信息：`private/bootstrap/INSTALL-CREDENTIALS.txt`。

配置域名、HTTPS、支付通道与通知参数后即可开展接入测试。

## 目录结构

```text
www/          网站程序、管理后台、商户中心与插件
php/          PHP 镜像、加载器和初始化脚本
nginx/        Web 服务配置
mysql/init/   数据库初始化文件
private/      部署端配置目录
tests/        自动化测试
docs/         接口与运行说明
```

## 文档

- [部署配置](DEPLOYMENT.md)
- [回调接口](docs/CALLBACKS.md)
- [运行管理](docs/OPERATIONS.md)

## 开发测试

```bash
php tests/unit.php
php tests/self-hosted.php
python tests/run.py
```

集成测试使用独立 Docker 网络和临时数据库。运行前需准备测试脚本中指定的镜像。
