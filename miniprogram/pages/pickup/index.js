const { getContext, setContext } = require('../../utils/session')

Page({
  data: { locationName: '', telephone: '13800138000', time: '' },
  onLoad() {
    const ctx = getContext()
    const now = new Date(Date.now() + 20 * 60 * 1000)
    const hh = `${now.getHours()}`.padStart(2, '0')
    const mm = `${now.getMinutes()}`.padStart(2, '0')
    this.setData({ locationName: ctx.locationName || '', time: `${hh}:${mm}` })
  },
  onPhone(e) { this.setData({ telephone: e.detail.value }) },
  onTime(e) { this.setData({ time: e.detail.value }) },
  confirm() {
    const ctx = getContext()
    const today = new Date().toISOString().slice(0, 10)
    ctx.telephone = this.data.telephone
    ctx.pickupAt = `${today} ${this.data.time}`
    setContext(ctx)
    wx.navigateTo({ url: '/pages/menu/index' })
  },
})
