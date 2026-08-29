const { ensureLogin, request } = require('../../utils/request')

Page({
  data: { points: null },
  onShow() {
    ensureLogin()
      .then(() => request('/loyalty/balance'))
      .then((res) => this.setData({ points: res.available }))
      .catch(() => {})
  },
  goDinein() {
    wx.navigateTo({ url: '/pages/landing/index' })
  },
  goDelivery() {
    wx.navigateTo({ url: '/pages/stores/index?orderType=delivery' })
  },
  goCollection() {
    wx.navigateTo({ url: '/pages/stores/index?orderType=collection' })
  },
})
