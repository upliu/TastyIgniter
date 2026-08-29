const { request } = require('../../utils/request')
const { setContext, getContext } = require('../../utils/session')

Page({
  data: { stores: [], orderType: 'delivery' },
  onLoad(query) {
    this.setData({ orderType: query.orderType || 'delivery' })
    request('/dinein/locations').then((res) => this.setData({ stores: res.data || [] }))
  },
  pick(e) {
    const store = this.data.stores.find((s) => s.id === e.currentTarget.dataset.id)
    const ctx = Object.assign(getContext(), {
      orderType: this.data.orderType,
      locationId: store.id,
      locationName: store.name,
    })
    setContext(ctx)
    if (this.data.orderType === 'delivery') {
      wx.navigateTo({ url: '/pages/address/index' })
    } else {
      wx.navigateTo({ url: '/pages/pickup/index' })
    }
  },
})
