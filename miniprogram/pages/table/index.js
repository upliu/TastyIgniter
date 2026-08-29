const { request, ensureLogin } = require('../../utils/request')
const { setContext } = require('../../utils/session')

Page({
  data: {
    location: {},
    table: {},
    guestCount: 2,
    counts: [1, 2, 3, 4, 5, 6, 7, 8],
    locationId: 1,
    tableId: 1,
  },
  onLoad(query) {
    this.setData({
      locationId: Number(query.location_id || 1),
      tableId: Number(query.table_id || 1),
    })
    request(`/dinein/bootstrap?location_id=${this.data.locationId}&table_id=${this.data.tableId}`).then((res) => {
      this.setData({ location: res.location || {}, table: res.table || { name: 'A1' } })
    })
  },
  setGuests(e) {
    this.setData({ guestCount: e.currentTarget.dataset.n })
  },
  async confirm() {
    await ensureLogin()
    const res = await request('/dinein/session', {
      method: 'POST',
      data: {
        location_id: this.data.locationId,
        table_id: this.data.tableId,
        guest_count: this.data.guestCount,
      },
    })
    setContext({
      orderType: 'dinein',
      locationId: res.location.id,
      locationName: res.location.name,
      tableId: res.table.id,
      tableName: res.table.name,
      sessionId: res.session.id,
      guestCount: res.session.guest_count,
    })
    wx.navigateTo({ url: '/pages/menu/index' })
  },
})
