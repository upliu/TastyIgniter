const { request, ensureLogin } = require('../../utils/request')

Page({
  data: { balance: {}, rules: {}, ledger: [] },
  async onShow() {
    await ensureLogin()
    const [balance, ledger] = await Promise.all([
      request('/loyalty/balance'),
      request('/loyalty/ledger'),
    ])
    this.setData({
      balance,
      rules: balance.rules || {},
      ledger: ledger.data || [],
    })
  },
})
