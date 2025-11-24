/**
 * 多窗口管理工具
 * 用于管理多个浏览器窗口之间的状态同步
 */

class MultiWindowManager {
  constructor() {
    this.windowId = this.generateWindowId()
    this.windows = new Set([this.windowId])
    this.listeners = {
      userStateChange: [],
      windowListChange: []
    }
    
    this.init()
  }

  /**
   * 生成窗口唯一ID
   */
  generateWindowId() {
    return `window_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`
  }

  /**
   * 初始化多窗口管理
   */
  init() {
    // 监听其他窗口的消息
    window.addEventListener('storage', this.handleStorageChange.bind(this))
    
    // 监听窗口关闭
    window.addEventListener('beforeunload', () => {
      this.removeWindow(this.windowId)
    })
    
    // 注册当前窗口
    this.registerWindow(this.windowId)
    
    // 定期同步窗口列表
    this.syncWindowList()
    setInterval(() => this.syncWindowList(), 5000)
  }

  /**
   * 注册窗口
   */
  registerWindow(windowId) {
    const windows = this.getWindowList()
    if (!windows.includes(windowId)) {
      windows.push(windowId)
      this.saveWindowList(windows)
      this.notifyWindowListChange(windows)
    }
  }

  /**
   * 移除窗口
   */
  removeWindow(windowId) {
    const windows = this.getWindowList()
    const index = windows.indexOf(windowId)
    if (index > -1) {
      windows.splice(index, 1)
      this.saveWindowList(windows)
      this.notifyWindowListChange(windows)
    }
  }

  /**
   * 获取窗口列表
   */
  getWindowList() {
    try {
      const list = localStorage.getItem('multiWindowList')
      return list ? JSON.parse(list) : []
    } catch (e) {
      console.error('获取窗口列表失败:', e)
      return []
    }
  }

  /**
   * 保存窗口列表
   */
  saveWindowList(windows) {
    try {
      localStorage.setItem('multiWindowList', JSON.stringify(windows))
    } catch (e) {
      console.error('保存窗口列表失败:', e)
    }
  }

  /**
   * 同步窗口列表
   */
  syncWindowList() {
    const windows = this.getWindowList()
    const currentWindows = new Set(windows)
    
    // 检查是否有窗口已关闭（通过心跳检测）
    const now = Date.now()
    windows.forEach(windowId => {
      const heartbeatKey = `window_heartbeat_${windowId}`
      const lastHeartbeat = localStorage.getItem(heartbeatKey)
      
      if (lastHeartbeat) {
        const timeSinceLastHeartbeat = now - parseInt(lastHeartbeat)
        // 如果超过10秒没有心跳，认为窗口已关闭
        if (timeSinceLastHeartbeat > 10000) {
          currentWindows.delete(windowId)
        }
      }
    })
    
    // 更新窗口列表
    if (currentWindows.size !== windows.length) {
      this.saveWindowList(Array.from(currentWindows))
      this.notifyWindowListChange(Array.from(currentWindows))
    }
    
    // 发送心跳
    this.sendHeartbeat()
  }

  /**
   * 发送心跳
   */
  sendHeartbeat() {
    try {
      const heartbeatKey = `window_heartbeat_${this.windowId}`
      localStorage.setItem(heartbeatKey, Date.now().toString())
    } catch (e) {
      console.error('发送心跳失败:', e)
    }
  }

  /**
   * 处理 localStorage 变化（跨窗口通信）
   */
  handleStorageChange(e) {
    if (e.key === 'multiWindowList') {
      const windows = this.getWindowList()
      this.notifyWindowListChange(windows)
    } else if (e.key === 'userStateChange') {
      try {
        const userState = JSON.parse(e.newValue || '{}')
        this.notifyUserStateChange(userState)
      } catch (e) {
        console.error('解析用户状态失败:', e)
      }
    }
  }

  /**
   * 通知用户状态变化
   */
  notifyUserStateChange(userState) {
    this.listeners.userStateChange.forEach(callback => {
      try {
        callback(userState)
      } catch (e) {
        console.error('用户状态变化回调执行失败:', e)
      }
    })
  }

  /**
   * 通知窗口列表变化
   */
  notifyWindowListChange(windows) {
    this.windows = new Set(windows)
    
    // 触发自定义事件
    const event = new CustomEvent('windowListChanged', {
      detail: { windowList: windows }
    })
    window.dispatchEvent(event)
    
    // 调用回调
    this.listeners.windowListChange.forEach(callback => {
      try {
        callback(windows)
      } catch (e) {
        console.error('窗口列表变化回调执行失败:', e)
      }
    })
  }

  /**
   * 监听用户状态变化
   */
  onUserStateChange(callback) {
    if (typeof callback === 'function') {
      this.listeners.userStateChange.push(callback)
      
      // 返回取消监听的函数
      return () => {
        const index = this.listeners.userStateChange.indexOf(callback)
        if (index > -1) {
          this.listeners.userStateChange.splice(index, 1)
        }
      }
    }
  }

  /**
   * 监听窗口列表变化
   */
  onWindowListChange(callback) {
    if (typeof callback === 'function') {
      this.listeners.windowListChange.push(callback)
      
      // 返回取消监听的函数
      return () => {
        const index = this.listeners.windowListChange.indexOf(callback)
        if (index > -1) {
          this.listeners.windowListChange.splice(index, 1)
        }
      }
    }
  }

  /**
   * 获取当前窗口ID
   */
  getWindowId() {
    return this.windowId
  }

  /**
   * 获取窗口数量
   */
  getWindowCount() {
    return this.windows.size
  }

  /**
   * 检查是否是多窗口模式
   */
  isMultiWindow() {
    return this.windows.size > 1
  }

  /**
   * 广播用户状态变化
   */
  broadcastUserStateChange(userState) {
    try {
      localStorage.setItem('userStateChange', JSON.stringify({
        ...userState,
        timestamp: Date.now(),
        windowId: this.windowId
      }))
      // 立即删除，避免重复触发
      setTimeout(() => {
        localStorage.removeItem('userStateChange')
      }, 100)
    } catch (e) {
      console.error('广播用户状态失败:', e)
    }
  }
}

// 创建全局多窗口管理器实例
const multiWindowManager = new MultiWindowManager()

/**
 * 监听用户状态变化的便捷函数
 */
function onUserStateChange(callback) {
  return multiWindowManager.onUserStateChange(callback)
}

export {
  multiWindowManager,
  onUserStateChange
}

export default multiWindowManager

