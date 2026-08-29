function cartKey() {
  const ctx = getContext()
  if (ctx.orderType === 'dinein') return `cart:dinein:${ctx.tableId}`
  return `cart:${ctx.orderType}:${ctx.locationId}`
}

function getContext() {
  return wx.getStorageSync('orderContext') || {}
}

function setContext(ctx) {
  wx.setStorageSync('orderContext', ctx)
}

function getCart() {
  return wx.getStorageSync(cartKey()) || []
}

function setCart(items) {
  wx.setStorageSync(cartKey(), items)
}

function cartTotals(items) {
  const list = items || getCart()
  return list.reduce(
    (acc, item) => {
      acc.count += item.qty
      acc.amount += item.price * item.qty
      return acc
    },
    { count: 0, amount: 0 }
  )
}

function addItem(item) {
  const items = getCart()
  const key = JSON.stringify({ id: item.menu_id, options: item.options || [] })
  const found = items.find((row) => JSON.stringify({ id: row.menu_id, options: row.options || [] }) === key)
  if (found) {
    found.qty += item.qty || 1
  } else {
    items.push({ ...item, qty: item.qty || 1 })
  }
  setCart(items)
  return items
}

function updateQty(index, qty) {
  const items = getCart()
  if (qty <= 0) items.splice(index, 1)
  else items[index].qty = qty
  setCart(items)
  return items
}

module.exports = {
  getContext,
  setContext,
  getCart,
  setCart,
  addItem,
  updateQty,
  cartTotals,
}
