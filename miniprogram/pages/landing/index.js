Page({
  scan() {
    wx.scanCode({
      onlyFromCamera: false,
      success: (res) => {
        const url = res.path || res.result || ''
        if (url.indexOf('table') !== -1) {
          wx.navigateTo({ url: url.startsWith('/') ? url : `/${url}` })
        } else {
          this.demo()
        }
      },
      fail: () => this.demo(),
    })
  },
  demo() {
    wx.navigateTo({ url: '/pages/table/index?location_id=1&table_id=1' })
  },
})
