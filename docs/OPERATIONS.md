# 运行管理

## 服务状态

```bash
docker compose ps -a
docker compose logs --tail=100 php outbox nginx
```

`seed` 为一次性初始化任务，完成后退出属于正常状态。

## 通知队列

```bash
docker compose exec -T outbox php /var/www/html/payment-outbox.php --health
docker compose exec -T outbox php /var/www/html/payment-outbox.php --status
```

保持 `outbox` 服务持续运行，关注待投递任务年龄、失败状态及需要人工处理的任务。

人工核对后可重试一条 `dead` 任务：

```bash
docker compose exec -T outbox php /var/www/html/payment-outbox.php --retry ID
```

将 `ID` 替换为任务编号。需要资金复核的任务由管理人员核对，不通过通知重试执行资金操作。

## 备份

备份数据库、`.env`、上传文件及其他业务数据。备份文件存放在仓库忽略的目录或独立备份存储中。

```bash
mkdir -p backups
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" "$MYSQL_DATABASE"' > backups/database.sql
```

## 更新

在维护窗口更新代码，保留数据库卷及现有 `.env`。

```bash
git pull --ff-only
docker compose build php
docker compose run --rm seed php -d open_basedir= /opt/security-migrate.php
docker compose up -d php outbox nginx
```

完成后检查网站、后台登录、数据库连接和通知队列，并核对支付通道配置。

## 测试

```bash
php tests/unit.php
php tests/self-hosted.php
python tests/run.py
```

Docker 集成测试使用独立网络和临时数据库。测试镜像配置见 `tests/run.py`。
