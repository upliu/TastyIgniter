const { request, ensureLogin } = require('../../utils/request')

Page({
  data: { order: {} },
  async onLoad(query) {
    await ensureLogin()
    const res = await request(`/dinein/orders/${query.id}`)
    this.setData({ order: res.order })
  },
  again() {
    wx.navigateTo({ url: '/pages/menu/index' })
  },
  orders() {
    wx.switchTab({ url: '/pages/orders/index' })
  },
})
