import { formatTimeByTimezone, formatDateByTimezone } from '@/utils/timezone'

// 时区时间指令
export const timezoneTime = {
  bind(el, binding) {
    updateTime(el, binding.value, binding.arg || 'YYYY-MM-DD HH:mm:ss')
  },
  update(el, binding) {
    updateTime(el, binding.value, binding.arg || 'YYYY-MM-DD HH:mm:ss')
  },
  componentUpdated(el, binding) {
    updateTime(el, binding.value, binding.arg || 'YYYY-MM-DD HH:mm:ss')
  }
}

// 时区日期指令
export const timezoneDate = {
  bind(el, binding) {
    updateDate(el, binding.value, binding.arg || 'YYYY-MM-DD')
  },
  update(el, binding) {
    updateDate(el, binding.value, binding.arg || 'YYYY-MM-DD')
  },
  componentUpdated(el, binding) {
    updateDate(el, binding.value, binding.arg || 'YYYY-MM-DD')
  }
}

function updateTime(el, time, format) {
  if (!time) {
    el.textContent = ''
    return
  }
  el.textContent = formatTimeByTimezone(time, format)
}

function updateDate(el, time, format) {
  if (!time) {
    el.textContent = ''
    return
  }
  el.textContent = formatDateByTimezone(time, format)
}
