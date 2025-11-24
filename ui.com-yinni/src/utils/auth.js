import Cookies from 'js-cookie'

// 生成标签页唯一标识符（用于调试和状态管理）
function getTabId() {
  let tabId = sessionStorage.getItem('tab-id')
  if (!tabId) {
    tabId = 'tab_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
    sessionStorage.setItem('tab-id', tabId)
  }
  return tabId
}

const TokenKey = 'Admin-Token'

// 多窗口共享token - 使用统一的token key
export function getToken() {
  // 优先从共享token获取
  const sharedToken = Cookies.get(TokenKey)
  if (sharedToken) {
    return sharedToken
  }
  
  // 兼容旧版本：从标签页特定token获取
  const tabId = getTabId()
  const tabToken = Cookies.get(`${TokenKey}_${tabId}`)
  if (tabToken) {
    // 迁移到共享token
    setToken(tabToken)
    Cookies.remove(`${TokenKey}_${tabId}`)
    return tabToken
  }
  
  return null
}

export function setToken(token) {
  // 设置共享token
  Cookies.set(TokenKey, token, { 
    expires: 7, // 7天过期
    secure: false, // 根据实际情况设置
    sameSite: 'Lax'
  })
  
  // 同时设置到当前标签页（兼容性）
  const tabId = getTabId()
  Cookies.set(`${TokenKey}_${tabId}`, token, { 
    expires: 7,
    secure: false,
    sameSite: 'Lax'
  })
}

export function removeToken() {
  // 清理共享token
  Cookies.remove(TokenKey)
  
  // 清理当前标签页token
  const tabId = getTabId()
  Cookies.remove(`${TokenKey}_${tabId}`)
}

// 清理所有标签页的token（用于全局登出）
export function removeAllTokens() {
  // 清理共享token
  Cookies.remove(TokenKey)
  
  // 清理所有标签页特定token
  const allCookies = document.cookie.split(';')
  allCookies.forEach(cookie => {
    const [name] = cookie.trim().split('=')
    if (name.startsWith(TokenKey + '_tab_')) {
      Cookies.remove(name)
    }
  })
}

// 获取当前标签页ID（用于调试或其他用途）
export function getCurrentTabId() {
  return getTabId()
}

// 检查token是否有效
export function isTokenValid() {
  const token = getToken()
  if (!token) return false
  
  try {
    // 简单的token格式检查（可以根据实际token格式调整）
    const parts = token.split('.')
    return parts.length === 3
  } catch {
    return false
  }
}

// 监听token变化（用于多窗口同步）
export function onTokenChange(callback) {
  // 使用storage事件监听多窗口变化
  window.addEventListener('storage', (e) => {
    if (e.key === TokenKey) {
      callback(e.newValue, e.oldValue)
    }
  })
  
  // 使用自定义事件监听同窗口变化
  window.addEventListener('tokenChanged', (e) => {
    callback(e.detail.newToken, e.detail.oldToken)
  })
}

// 触发token变化事件
export function triggerTokenChange(newToken, oldToken) {
  window.dispatchEvent(new CustomEvent('tokenChanged', {
    detail: { newToken, oldToken }
  }))
}
