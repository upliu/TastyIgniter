const { getBaseUrl } = require('./config')

function request(path, options = {}) {
  const app = getApp()
  return new Promise((resolve, reject) => {
    wx.request({
      url: getBaseUrl() + path,
      method: options.method || 'GET',
      data: options.data || {},
      header: {
        'Content-Type': 'application/json',
        Authorization: app.globalData.token ? `Bearer ${app.globalData.token}` : '',
      },
      success(res) {
        if (res.statusCode >= 200 && res.statusCode < 300) {
          resolve(res.data)
        } else {
          reject(res.data || { message: '请求失败' })
        }
      },
      fail: reject,
    })
  })
}

async function login(code) {
  const app = getApp()
  const data = await request('/wechat/login', {
    method: 'POST',
    data: { code: code || 'mock-miniprogram' },
  })
  app.globalData.token = data.token
  app.globalData.points = data.points
  wx.setStorageSync('token', data.token)
  return data
}

function ensureLogin() {
  const app = getApp()
  const cached = wx.getStorageSync('token')
  if (cached) {
    app.globalData.token = cached
    return Promise.resolve()
  }
  return login('mock-miniprogram')
}

module.exports = { request, login, ensureLogin }
