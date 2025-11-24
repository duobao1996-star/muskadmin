import dayjs from 'dayjs'
import utc from 'dayjs/plugin/utc'
import timezone from 'dayjs/plugin/timezone'

// 扩展dayjs插件
dayjs.extend(utc)
dayjs.extend(timezone)

// 时区配置
export const TIMEZONES = {
  BEIJING: {
    name: '北京时区',
    value: 'Asia/Shanghai',
    offset: '+08:00'
  }
}

// 获取当前时区设置（默认为北京时间）
export function getCurrentTimezone() {
  const stored = localStorage.getItem('timezone')
  if (!stored) {
    localStorage.setItem('timezone', TIMEZONES.BEIJING.value)
    return TIMEZONES.BEIJING.value
  }
  return stored
}

// 设置时区
export function setTimezone(timezone) {
  localStorage.setItem('timezone', timezone)
}

// 格式化时间（根据当前时区）
export function formatTimeByTimezone(time, format = 'YYYY-MM-DD HH:mm:ss') {
  const currentTimezone = getCurrentTimezone()
  
  // 后端统一返回北京时间，根据用户选择进行转换
  if (currentTimezone === 'Asia/Shanghai') {
    // 北京时间：直接格式化
    return dayjs(time).format(format)
  } else {
    // 其他时区：从北京时间转换到目标时区
    const beijingTime = dayjs.tz(time, 'Asia/Shanghai')
    return beijingTime.tz(currentTimezone).format(format)
  }
}

// 格式化日期（根据当前时区）
export function formatDateByTimezone(time, format = 'YYYY-MM-DD') {
  const currentTimezone = getCurrentTimezone()
  // 直接解析时间并转换到目标时区，不假设后端时区
  return dayjs(time).tz(currentTimezone).format(format)
}

// 获取时区显示名称
export function getTimezoneDisplayName() {
  const currentTimezone = getCurrentTimezone()
  const timezoneConfig = Object.values(TIMEZONES).find(tz => tz.value === currentTimezone)
  return timezoneConfig ? timezoneConfig.name : '未知时区'
}

// 转换时间到指定时区
export function convertToTimezone(time, targetTimezone) {
  return dayjs(time).tz(targetTimezone)
}

// 获取当前时区的当前时间
export function getCurrentTime(format = 'YYYY-MM-DD HH:mm:ss') {
  const currentTimezone = getCurrentTimezone()
  return dayjs().tz(currentTimezone).format(format)
}
