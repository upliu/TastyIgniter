const { login } = require('./utils/request')

App({
  globalData: {
    token: '',
    points: 0,
  },
  onLaunch() {
    login('mock-launch').catch(() => {})
  },
})
