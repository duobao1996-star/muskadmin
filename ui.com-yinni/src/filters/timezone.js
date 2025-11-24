import { formatTimeByTimezone, formatDateByTimezone } from '@/utils/timezone'

/**
 * 时区时间过滤器
 * @param {string|number|Date} time - 时间
 * @param {string} format - 格式，默认 'YYYY-MM-DD HH:mm:ss'
 * @returns {string}
 */
export function timezoneTimeFilter(time, format = 'YYYY-MM-DD HH:mm:ss') {
  if (!time) return ''
  return formatTimeByTimezone(time, format)
}

/**
 * 时区日期过滤器
 * @param {string|number|Date} time - 时间
 * @param {string} format - 格式，默认 'YYYY-MM-DD'
 * @returns {string}
 */
export function timezoneDateFilter(time, format = 'YYYY-MM-DD') {
  if (!time) return ''
  return formatDateByTimezone(time, format)
}

/**
 * 相对时间过滤器（带时区）
 * @param {string|number|Date} time - 时间
 * @returns {string}
 */
export function timezoneRelativeFilter(time) {
  if (!time) return ''
  
  const now = new Date()
  const targetTime = new Date(time)
  const diff = now - targetTime
  
  const minutes = Math.floor(diff / (1000 * 60))
  const hours = Math.floor(diff / (1000 * 60 * 60))
  const days = Math.floor(diff / (1000 * 60 * 60 * 24))
  
  if (minutes < 1) return '刚刚'
  if (minutes < 60) return `${minutes}分钟前`
  if (hours < 24) return `${hours}小时前`
  if (days < 7) return `${days}天前`
  
  return formatTimeByTimezone(time, 'YYYY-MM-DD')
}
