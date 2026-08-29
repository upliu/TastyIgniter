const { request, ensureLogin } = require('../../utils/request')

Page({
  data: { list: [], type: '' },
  onShow() { this.load() },
  filter(e) {
    this.setData({ type: e.currentTarget.dataset.t })
    this.load()
  },
  async load() {
    await ensureLogin()
    const q = this.data.type ? `?order_type=${this.data.type}` : ''
    const res = await request('/dinein/orders' + q)
    this.setData({ list: res.data || [] })
  },
})
