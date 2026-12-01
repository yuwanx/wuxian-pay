# 回调接口

## 采集端上报

以下两个入口接受相同格式的请求：

- `POST /mepay_notify.php`
- `POST /api/report/index.php`

使用 `Content-Type: application/json`，UTF-8 请求体上限为 16 KiB。

```json
{
  "version": 2,
  "uid": 123,
  "event_id": "collector-event-id",
  "transaction_id": "provider-receipt-id",
  "timestamp": 1796000000,
  "paid_at": 1796000000,
  "trade_no": "2026113000000000001",
  "amount": "12.34",
  "pay_type": "alipay",
  "status": "SUCCESS"
}
```

示例时间戳仅展示格式，发送时使用实际秒级 Unix 时间。

| 字段 | 格式与含义 |
| --- | --- |
| `version` | 整数，固定为 `2` |
| `uid` | 整数，采集配置对应的商户标识；全局收款范围使用 `0` |
| `event_id` | 稳定事件 ID，1—128 位 ASCII 字母、数字或 `._:-` |
| `transaction_id` | 支付流水标识，格式与事件 ID 相同，重复发送时保持一致 |
| `timestamp` | 本次发送时间，过去 300 秒以内，未来最多 60 秒 |
| `paid_at` | 实际支付时间，未来最多 60 秒、最大延迟 24 小时，并在订单有效期内 |
| `trade_no` | 已有的 19 位站点订单号 |
| `amount` | 以元为单位的两位小数字符串，范围 `0.01`—`99999999.99` |
| `pay_type` | `alipay`、`wxpay` 或 `qqpay`，与订单方式一致 |
| `status` | 固定为 `SUCCESS` |

仅发送表中字段。`uid`、`version`、`timestamp` 和 `paid_at` 使用 JSON 整数。

## 请求签名

后台采集配置提供对应回调密钥。密钥字符串原样按 UTF-8 使用，按以下方式计算请求头：

```text
X-Mepay-Signature: lowercase_hex(HMAC-SHA256(KEY, "mepay.v2\n" + RAW_HTTP_BODY))
```

先生成完整请求体，再计算签名并发送相同字节。PHP 采集端示例：

```php
$body = json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$signature = hash_hmac('sha256', "mepay.v2\n" . $body, $callbackKey);
// 使用 HTTPS 发送 $body，并设置 X-Mepay-Signature 请求头。
```

重复发送可更新 `timestamp` 并重新签名，其余业务字段、实际支付时间、事件 ID 与流水标识保持一致。按订单收款范围使用对应的全局或商户密钥。

## 响应

| HTTP | 含义 |
| --- | --- |
| `200`，`{"code":0,"msg":"success"}` | 事件处理完成或重复确认 |
| `400 / 405 / 413 / 415` | 字段、方法、大小或媒体类型错误 |
| `401` | 签名或时间窗错误 |
| `403 / 409` | 收款配置、订单、金额、支付方式或状态冲突 |
| `429` | 请求频率超过限额 |
| `503` | 服务暂未完成处理，可按退避策略重试 |

## 商户通知

配置 HTTPS 通知地址，接收端按订单号或事件 ID 处理重复投递。确认响应为 `success` 或 `{"code":0,"msg":"success"}`。

通知请求提供稳定的 `Idempotency-Key` 和 `X-Payment-Event-ID`。队列状态、任务重试和运行检查见 [运行管理](OPERATIONS.md)。
