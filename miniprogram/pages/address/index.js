const { request, ensureLogin } = require('../../utils/request')
const { getContext, setContext } = require('../../utils/session')

Page({
  data: {
    list: [],
    form: { contact_name: '演示顾客', telephone: '13800138000', address: '徐汇区淮海中路 100 号' },
  },
  async onShow() {
    await ensureLogin()
    const res = await request('/dinein/addresses')
    this.setData({ list: res.data || [] })
  },
  onField(e) {
    this.setData({ [`form.${e.currentTarget.dataset.k}`]: e.detail.value })
  },
  useAddress(e) {
    const addr = this.data.list.find((a) => a.id === e.currentTarget.dataset.id)
    this.apply(addr)
  },
  async save() {
    await ensureLogin()
    const addr = (await request('/dinein/addresses', { method: 'POST', data: this.data.form })).address
    this.apply(addr)
  },
  apply(addr) {
    const ctx = getContext()
    ctx.addressId = addr.id
    ctx.address = addr.address
    ctx.telephone = addr.telephone
    ctx.contactName = addr.contact_name
    setContext(ctx)
    wx.navigateTo({ url: '/pages/menu/index' })
  },
})
