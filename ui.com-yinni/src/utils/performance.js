import Vue from 'vue'
import settings from '@/settings'

/**
 * 性能监控工具
 * 用于监控页面加载、接口请求等性能指标
 */

class PerformanceMonitor {
  constructor() {
    this.monitors = new Map()
  }

  /**
   * 开始监控登录性能
   * @returns {Object} 监控对象，包含 end 方法
   */
  monitorLoginPerformance() {
    const startTime = performance.now()
    const monitorId = `login_${Date.now()}`
    
    const monitor = {
      id: monitorId,
      startTime,
      end: () => {
        const endTime = performance.now()
        const duration = endTime - startTime
        this.logPerformance('login', duration, { monitorId })
        this.monitors.delete(monitorId)
      }
    }
    
    this.monitors.set(monitorId, monitor)
    return monitor
  }

  /**
   * 开始监控页面加载性能
   * @param {string} pageName 页面名称
   * @returns {Object} 监控对象
   */
  monitorPageLoad(pageName) {
    const startTime = performance.now()
    const monitorId = `page_${pageName}_${Date.now()}`
    
    const monitor = {
      id: monitorId,
      startTime,
      pageName,
      end: () => {
        const endTime = performance.now()
        const duration = endTime - startTime
        this.logPerformance('page_load', duration, { pageName, monitorId })
        this.monitors.delete(monitorId)
      }
    }
    
    this.monitors.set(monitorId, monitor)
    return monitor
  }

  /**
   * 开始监控 API 请求性能
   * @param {string} apiName API 名称
   * @returns {Object} 监控对象
   */
  monitorApiRequest(apiName) {
    const startTime = performance.now()
    const monitorId = `api_${apiName}_${Date.now()}`
    
    const monitor = {
      id: monitorId,
      startTime,
      apiName,
      end: () => {
        const endTime = performance.now()
        const duration = endTime - startTime
        this.logPerformance('api_request', duration, { apiName, monitorId })
        this.monitors.delete(monitorId)
      }
    }
    
    this.monitors.set(monitorId, monitor)
    return monitor
  }

  /**
   * 记录性能数据
   * @param {string} type 性能类型
   * @param {number} duration 耗时（毫秒）
   * @param {Object} extra 额外信息
   */
  logPerformance(type, duration, extra = {}) {
    // 只在开发环境或配置了性能监控时记录
    if (process.env.NODE_ENV === 'development' || settings.performanceLog) {
      console.log(`[Performance] ${type}:`, {
        duration: `${duration.toFixed(2)}ms`,
        ...extra,
        timestamp: new Date().toISOString()
      })
    }

    // 可以在这里添加发送到后端的逻辑
    // 例如：发送到分析服务、记录到日志等
  }

  /**
   * 获取页面性能指标
   * @returns {Object} 性能指标
   */
  getPagePerformance() {
    if (typeof window === 'undefined' || !window.performance) {
      return null
    }

    const timing = window.performance.timing
    const navigation = window.performance.navigation

    return {
      // DNS 查询耗时
      dns: timing.domainLookupEnd - timing.domainLookupStart,
      // TCP 连接耗时
      tcp: timing.connectEnd - timing.connectStart,
      // 请求耗时
      request: timing.responseStart - timing.requestStart,
      // 响应耗时
      response: timing.responseEnd - timing.responseStart,
      // DOM 解析耗时
      domParse: timing.domInteractive - timing.responseEnd,
      // DOM 加载耗时
      domLoad: timing.domComplete - timing.domInteractive,
      // 页面加载总耗时
      load: timing.loadEventEnd - timing.navigationStart,
      // 白屏时间
      whiteScreen: timing.responseStart - timing.navigationStart,
      // 首屏时间
      firstScreen: timing.domContentLoadedEventEnd - timing.navigationStart
    }
  }
}

// 创建全局性能监控实例
const performanceMonitor = new PerformanceMonitor()

// 将性能监控器添加到 Vue 原型，方便组件访问
Vue.prototype.$performanceMonitor = performanceMonitor

// 在 Vue 组件选项中添加性能监控器
Vue.mixin({
  beforeCreate() {
    // 为每个组件实例添加性能监控器引用
    this.$options.performanceMonitor = performanceMonitor
  }
})

// 在开发环境下，自动记录页面性能
if (process.env.NODE_ENV === 'development') {
  Vue.mixin({
    mounted() {
      // 组件挂载后记录性能（可选）
      if (this.$options.name) {
        const pageMonitor = performanceMonitor.monitorPageLoad(this.$options.name)
        this.$nextTick(() => {
          pageMonitor.end()
        })
      }
    }
  })
}

export default performanceMonitor

