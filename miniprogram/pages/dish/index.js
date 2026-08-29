const { request } = require('../../utils/request')
const { addItem } = require('../../utils/session')

Page({
  data: { dish: null, selected: {} },
  onLoad(query) {
    request('/dinein/menus').then((res) => {
      const items = (res.categories || []).flatMap((c) => c.items)
      const dish = items.find((i) => String(i.id) === String(query.id))
      const selected = {}
      ;(dish?.options || []).forEach((opt) => {
        if (opt.values && opt.values[0]) selected[opt.id] = opt.values[0].id
      })
      this.setData({ dish, selected })
    })
  },
  pick(e) {
    this.setData({ [`selected.${e.currentTarget.dataset.oid}`]: e.currentTarget.dataset.vid })
  },
  add() {
    const dish = this.data.dish
    const options = (dish.options || []).map((opt) => ({
      option_id: opt.id,
      value_ids: this.data.selected[opt.id] ? [this.data.selected[opt.id]] : [],
    }))
    let extra = 0
    dish.options.forEach((opt) => {
      const val = opt.values.find((v) => v.id === this.data.selected[opt.id])
      extra += val ? Number(val.price || 0) : 0
    })
    addItem({
      menu_id: dish.id,
      name: dish.name,
      price: Number(dish.price) + extra,
      qty: 1,
      options,
      emoji: dish.emoji,
    })
    wx.showToast({ title: '已加购', icon: 'success' })
    setTimeout(() => wx.navigateBack(), 400)
  },
})
