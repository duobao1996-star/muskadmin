<template>
  <div class="timezone-selector">
    <el-select
      v-model="currentTimezone"
      placeholder="选择时区"
      size="small"
      @change="handleTimezoneChange"
    >
      <el-option
        v-for="timezone in timezoneOptions"
        :key="timezone.value"
        :label="timezone.name"
        :value="timezone.value"
      >
        <span style="float: left">{{ timezone.name }}</span>
        <span style="float: right; color: #8492a6; font-size: 12px">{{ timezone.offset }}</span>
      </el-option>
    </el-select>
  </div>
</template>

<script>
import { TIMEZONES, getCurrentTimezone, setTimezone } from '@/utils/timezone'
import { Message } from 'element-ui'

export default {
  name: 'TimezoneSelector',
  data() {
    return {
      currentTimezone: getCurrentTimezone(),
      timezoneOptions: Object.values(TIMEZONES)
    }
  },
  methods: {
    handleTimezoneChange(timezone) {
      setTimezone(timezone)
      this.currentTimezone = timezone
      
      // 提示用户时区已切换
      const timezoneName = this.timezoneOptions.find(tz => tz.value === timezone)?.name
      Message({
        message: `时区已切换为：${timezoneName}`,
        type: 'success',
        duration: 2000
      })
      
      // 触发全局时区变更事件
      this.$root.$emit('timezone-changed', timezone)
      
      // 通知所有组件更新
      this.$nextTick(() => {
        this.$root.$forceUpdate()
      })
    }
  }
}
</script>

<style scoped>
.timezone-selector {
  display: inline-block;
}

.timezone-selector .el-select {
  width: 140px;
}
</style>
