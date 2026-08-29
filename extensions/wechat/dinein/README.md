# 微信扫码点餐（Wechat.Dinein）

为 TastyIgniter 提供微信小程序 BFF：

- 堂食扫码开台（`dinein` 订单类型）
- 外卖 / 自取报价与下单
- 菜品名称搜索
- 微信登录与 mock/JSAPI 支付
- 会员积分入账与抵扣

小程序目录：仓库根目录 `miniprogram/`。

主要接口前缀 `/api`：

- `POST /wechat/login`
- `GET /dinein/bootstrap|locations|menus?q=`
- `POST /dinein/session|quote|checkout`
- `GET /dinein/orders`
- `GET /loyalty/balance|ledger`

开发默认 `WECHAT_PAY_MOCK=true`，无需商户号即可联调。
