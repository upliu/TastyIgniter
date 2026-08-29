function getBaseUrl() {
  return wx.getStorageSync('apiBase') || 'http://127.0.0.1:8000/api'
}

module.exports = { getBaseUrl }
