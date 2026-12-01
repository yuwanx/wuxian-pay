# 部署配置

## 安装

项目使用 Docker Compose 管理 MySQL、PHP、Nginx、初始化任务和通知 worker。安装方式见根目录 README。

首次安装时，`install.sh` 生成数据库口令、站点 `.env` 和后台初始账号。已有 `.env` 会继续使用，数据库通过持久卷保存。

## 环境变量

```dotenv
HTTP_PORT=18080
APP_DEPLOYMENT_MODE=self_hosted
APP_HOST=pay.example.com
LICENSE_HOST=pay.example.com

MYSQL_DATABASE=zfxt
MYSQL_USER=zfxt
MYSQL_ROOT_PASSWORD=
MYSQL_PASSWORD=
```

使用安装脚本时数据库口令自动生成；手动准备 `.env` 时请自行填写。

| 参数 | 说明 |
| --- | --- |
| `HTTP_PORT` | 宿主机的应用端口 |
| `APP_HOST` | 实际访问域名，使用非默认端口时需包含端口 |
| `LICENSE_HOST` | 与实际访问 Host 保持一致 |
| `APP_DEPLOYMENT_MODE` | 按示例指定运行配置 |
| `MYSQL_DATABASE` | 数据库名称 |
| `MYSQL_USER` | 应用数据库用户 |
| `MYSQL_PASSWORD` | 应用数据库口令 |
| `MYSQL_ROOT_PASSWORD` | MySQL 管理口令 |

更改 `.env` 后，执行 `docker compose up -d` 应用配置。更改数据库账号口令时，应同时更新数据库内对应账号。

## 反向代理

以端口 `18080` 为例，同机上游地址为 `http://127.0.0.1:18080`。在反向代理中配置域名与 HTTPS，并将原始 Host 传递给后端。

应用端口监听宿主机回环地址，外部通过反向代理访问。

## 初始账号

首次安装的后台账号、登录密码及口令写入 `private/bootstrap/INSTALL-CREDENTIALS.txt`。登录后更新账号设置，并将该文件妥善保管。

## 支付与通知配置

在后台配置支付通道、商户参数和收款方式。使用采集端上报时，按 [回调接口](docs/CALLBACKS.md) 配置对应参数。

`outbox` 服务负责商户通知和邮件投递，应持续运行。通知接收地址使用 HTTPS；接收端按事件或订单处理重复投递。

若启用地图组件，在部署端填写地图服务 Key 并配置使用域名。

## 数据目录

- MySQL 数据保存在 Compose 持久卷中。
- `www/data/`：运行数据。
- `www/includes/cache/`：应用缓存。
- `www/includes/logs/`：应用日志。
- `www/assets/uploads/`：上传文件。
- `private/bootstrap/`：初始化账号信息。
- `private/trust/`：按运行配置使用的公钥文件。

更新部署时保留 `.env`、数据库卷和业务文件。例行更新与备份操作见 [运行管理](docs/OPERATIONS.md)。
