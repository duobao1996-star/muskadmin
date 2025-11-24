<template>
  <div :class="className" :style="{height:height,width:width}" />
</template>

<script>
import echarts from 'echarts'
require('echarts/theme/macarons') // echarts theme
import resize from '@/views/dashboard/admin/components/mixins/resize'
import { downstreamReqCountByDayV2 } from '@/api/req_count'

export default {
  mixins: [resize],
  props: {
    className: {
      type: String,
      default: 'chart'
    },
    width: {
      type: String,
      default: '100%'
    },
    height: {
      type: String,
      default: '200px'
    },
    autoResize: {
      type: Boolean,
      default: true
    }
  },
  data() {
    return {
      downstreamId: 0,
      day: '',
      chartData: null,
      chart: null,
      requestType: 0

      // dataX: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
    }
  },
  watch: {
    chartData: {
      deep: true,
      handler(val) {
        this.setOptions(val)
      }
    }
  },
  created() {
    // this.day = new Date()
  },
  mounted() {
    this.$nextTick(() => {
      this.downstreamReqCountByDayV2()
    })
  },
  beforeDestroy() {
    if (!this.chart) {
      return
    }
    this.chart.dispose()
    this.chart = null
  },
  methods: {
    async downstreamReqCountByDayV2() {
      const params = {
        day: this.day,
        downstream_id: this.downstreamId,
        type: this.requestType
      }
      const res = await downstreamReqCountByDayV2(params)
      this.chartData = res.data
      this.initChart()
    },
    initChart() {
      console.log(this.chartData.time_hour)
      this.chart = echarts.init(this.$el, 'macarons')
      this.$nextTick(() => {
        this.setOptions(
          this.chartData.q,
          this.chartData.time_hour,
          this.chartData.series
        )
      })
    },
    setOptions(qData, time_hour, series) {
      this.chart.setOption({
        xAxis: {
          type: 'category',
          // data: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
          // data: ['00:00:00', '01:00:00', '02:00:00', '03:00:00', '04:00:00', '05:00:00', '06:00:00', '07:00:00', '08:00:00', '09:00:00', '10:00:00', '11:00:00', '12:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00', '18:00:00', '19:00:00', '20:00:00', '21:00:00', '22:00:00', '23:00:00'],
          data: time_hour,
          boundaryGap: false,
          axisTick: {
            show: false
          }
        },
        grid: {
          left: 10,
          right: 10,
          bottom: 20,
          top: 30,
          containLabel: true
        },
        tooltip: {
          trigger: 'axis',
          axisPointer: {
            type: 'cross'
          },
          padding: [5, 10]
        },
        yAxis: {
          axisTick: {
            show: false
          }
        },
        legend: {
          data: qData
          // data: ['头条', '快手', '喜马拉雅']
        },
        series: series
      })
    }
  }
}
</script>
