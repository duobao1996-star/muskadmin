import { getCurrentTimezone, setTimezone } from '@/utils/timezone'
import dayjs from 'dayjs'
import utc from 'dayjs/plugin/utc'
import timezone from 'dayjs/plugin/timezone'

// 扩展dayjs插件
dayjs.extend(utc)
dayjs.extend(timezone)

export default {
  data() {
    return {
      currentTimezone: getCurrentTimezone()
    }
  },
  created() {
    // 监听时区变更事件
    this.$root.$on('timezone-changed', this.onTimezoneChanged)
  },
  beforeDestroy() {
    // 移除事件监听
    this.$root.$off('timezone-changed', this.onTimezoneChanged)
  },
  methods: {
    onTimezoneChanged(timezone) {
      this.currentTimezone = timezone
      // 更新最后刷新时间
      if (this.lastTime) {
        this.lastTime = this.getCurrentTime()
      }
      // 强制更新组件
      this.$forceUpdate()
    },
    // 格式化时间（根据当前时区，默认北京时间）
    formatTimezoneTime(time, format = 'YYYY-MM-DD HH:mm:ss') {
      if (!time) return ''
      // 如果后端返回的是北京时间，需要正确处理
      if (this.currentTimezone === 'Asia/Shanghai') {
        // 北京时间：直接格式化，假设后端时间就是北京时间
        return dayjs(time).format(format)
      } else {
        // 其他时区：从北京时间转换到目标时区
        return dayjs.tz(time, 'Asia/Shanghai').tz(this.currentTimezone).format(format)
      }
    },
    // 格式化日期（根据当前时区）
    formatTimezoneDate(time, format = 'YYYY-MM-DD') {
      if (!time) return ''
      // 如果后端返回的是北京时间，需要正确处理
      if (this.currentTimezone === 'Asia/Shanghai') {
        // 北京时间：直接格式化，假设后端时间就是北京时间
        return dayjs(time).format(format)
      } else {
        // 其他时区：从北京时间转换到目标时区
        return dayjs.tz(time, 'Asia/Shanghai').tz(this.currentTimezone).format(format)
      }
    },
    // 获取当前时区的当前时间
    getCurrentTime(format = 'YYYY-MM-DD HH:mm:ss') {
      return dayjs().tz(this.currentTimezone).format(format)
    }
  }
}
