const { request, ensureLogin } = require('../../utils/request')
const { getContext, getCart, setCart } = require('../../utils/session')

Page({
  data: { ctx: {}, quote: {}, header: '', usePoints: false, comment: '' },
  onShow() {
    this.refresh()
  },
  payload(usePoints) {
    const ctx = getContext()
    return {
      order_type: ctx.orderType,
      location_id: ctx.locationId,
      session_id: ctx.sessionId,
      address_id: ctx.addressId,
      address: ctx.address,
      telephone: ctx.telephone,
      contact_name: ctx.contactName,
      pickup_at: ctx.pickupAt,
      points: usePoints ? 999999 : 0,
      comment: this.data.comment,
      items: getCart().map((i) => ({
        menu_id: i.menu_id,
        qty: i.qty,
        options: i.options || [],
      })),
    }
  },
  async refresh() {
    await ensureLogin()
    const ctx = getContext()
    const header = ctx.orderType === 'dinein'
      ? `${ctx.locationName} · ${ctx.tableName}桌 · ${ctx.guestCount}人`
      : `${ctx.locationName} · ${ctx.orderType === 'delivery' ? '外卖' : '自取'}`
    const quote = await request('/dinein/quote', { method: 'POST', data: this.payload(this.data.usePoints) })
    this.setData({ ctx, quote, header })
  },
  onComment(e) { this.setData({ comment: e.detail.value }) },
  togglePoints(e) {
    this.setData({ usePoints: e.detail.value })
    this.refresh()
  },
  async pay() {
    await ensureLogin()
    try {
      const res = await request('/dinein/checkout', { method: 'POST', data: this.payload(this.data.usePoints) })
      const payment = res.payment || {}
      const go = () => {
        setCart([])
        wx.redirectTo({ url: `/pages/result/index?id=${res.order.id}` })
      }
      if (payment.mock) {
        go()
        return
      }
      wx.requestPayment({
        timeStamp: payment.timeStamp,
        nonceStr: payment.nonceStr,
        package: payment.package,
        signType: payment.signType,
        paySign: payment.paySign,
        success: go,
        fail: () => wx.showToast({ title: '支付未完成', icon: 'none' }),
      })
    } catch (err) {
      wx.showToast({ title: err.message || '下单失败', icon: 'none' })
    }
  },
})
