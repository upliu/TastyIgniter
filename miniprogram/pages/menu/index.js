const { request } = require('../../utils/request')
const { getContext, addItem, getCart, cartTotals } = require('../../utils/session')

let timer = null

Page({
  data: {
    header: '',
    q: '',
    categories: [],
    resultItems: [],
    active: 0,
    totals: { count: 0, amount: 0 },
  },
  onShow() {
    const ctx = getContext()
    const header = ctx.orderType === 'dinein'
      ? `${ctx.locationName || ''} · ${ctx.tableName || ''}桌`
      : `${ctx.locationName || ''} · ${ctx.orderType === 'delivery' ? '外卖' : '自取'}`
    this.setData({ header, totals: cartTotals(getCart()) })
    this.loadMenus('')
  },
  loadMenus(q) {
    request('/dinein/menus' + (q ? `?q=${encodeURIComponent(q)}` : '')).then((res) => {
      const categories = res.categories || []
      const resultItems = q ? categories.flatMap((c) => c.items) : []
      this.setData({
        categories,
        resultItems,
        active: categories[0] ? categories[0].id : 0,
      })
    })
  },
  onSearch(e) {
    const q = e.detail.value
    this.setData({ q })
    clearTimeout(timer)
    timer = setTimeout(() => this.loadMenus(q.trim()), 300)
  },
  switchCat(e) {
    this.setData({ active: e.currentTarget.dataset.id })
  },
  addOrOpen(e) {
    const item = e.currentTarget.dataset.item
    if (item.has_options) {
      wx.navigateTo({ url: `/pages/dish/index?id=${item.id}` })
      return
    }
    addItem({ menu_id: item.id, name: item.name, price: item.price, qty: 1, options: [], emoji: item.emoji })
    this.setData({ totals: cartTotals(getCart()) })
    wx.showToast({ title: '已加购', icon: 'success' })
  },
  checkout() {
    if (!this.data.totals.count) return
    wx.navigateTo({ url: '/pages/confirm/index' })
  },
})
