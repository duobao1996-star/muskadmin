<template>
  <div class="app-container">
    <el-row>

      <!-- <el-col :span="4">
        <el-table
          :data="meitiTableData"
          style="width: 100%"
        >
          <el-table-column align="center" label="媒体名称">
            <template slot-scope="scope">
              <div :class="currentDownStream.id == scope.row.id ? 'selected' : '' " @click="changeDownStream(scope.row)">{{ scope.row.name }}</div>
            </template>
          </el-table-column>

        </el-table>
      </el-col> -->

      <el-col :span="24">
        <el-row style="background:#fff;padding:16px 16px 0;margin-bottom:32px;">
          <el-row>
            <el-col :span="4"><h2>资源数据报表<span v-if="currentDownStream.name">({{ currentDownStream.name }})</span></h2></el-col>
            <!-- <el-col :span="6"> -->
            <!-- <el-button type="primary" size="mini" @click="changeChartType('time')">分时</el-button> -->
            <!-- <el-button type="success" size="mini" @click="changeChartType('day')">分日</el-button> -->
            <!-- </el-col> -->
            <!-- <el-date-picker
              v-model="chartDay"
              value-format="yyyy-MM-dd HH:mm:ss"
              align="right"
              type="date"
              placeholder="选择日期"
              :picker-options="pickerOptions"
              @change="changeDate"
            /> -->

          </el-row>
          <el-row style="margin-bottom:32px;">
            <el-col :span="3">
              <font color="white">  .   </font>
            </el-col>
            <el-col :span="18"><!-- :span="8" -->
              <el-date-picker
                v-model="chartDay"
                type="daterange"
                value-format="yyyy-MM-dd"
                range-separator="至"
                start-placeholder="开始日期"
                end-placeholder="结束日期"
                @change="changeDate"
              />
            </el-col>
            <!-- <el-col :span="2" style="margin-right:5px">
                <el-input placeholder="媒体ID" v-model="downstream_id"/>
              </el-col>
              <el-col :span="2" style="margin-right:5px">
                <el-input placeholder="广告位ID" v-model="ad_position_id"/>
              </el-col>

              <el-col :span="6">
                 <el-button type="primary" size="medium" >搜索</el-button>

              </el-col> -->
            <el-col :span="2">
              <el-button type="success" size="medium" @click="downstreamClick()">查看媒体报表</el-button>
            </el-col>

          </el-row>
          <!-- <line-chart v-if="chartType != 'day'" ref="lineChart" />  -->
          <LineChartDay v-if="chartType == 'day'" ref="lineChartDay" />

          <el-table
            :data="countTableData"
            style="width: 100%"
          >
            <!-- <el-table-column align="center" label="操作">
              <template slot-scope="scope">
                <span v-if="scope.row.date != '合计'">
                  <el-button type="primary" @click="onSubmitAdd">查看推广位</el-button>
                </span>
              </template>
            </el-table-column> -->
            <el-table-column align="center" label="日期">
              <template slot-scope="scope">
                <span>{{ scope.row.date }}</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="请求">
              <template slot-scope="scope">
                <span>{{ scope.row.req_count }}</span>
              </template>
            </el-table-column>
            <el-table-column align="center" label="填充">
              <template slot-scope="scope">
                <span>{{ scope.row.tianchong }}</span>
              </template>
            </el-table-column>
            <el-table-column align="center" label="曝光">
              <template slot-scope="scope">
                <span>{{ scope.row.view_count }}</span>
              </template>
            </el-table-column>
            <el-table-column align="center" label="点击">
              <template slot-scope="scope">
                <span>{{ scope.row.click_count }}</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="CTR">
              <template slot-scope="scope">
                <span>{{ scope.row.ctr }}%</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="ECPM">
              <template slot-scope="scope">
                <span>{{ scope.row.ecpm }}</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="ECPC">
              <template slot-scope="scope">
                <span>{{ scope.row.ecpc }}</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="收入（元）">
              <template slot-scope="scope">
                <span>{{ scope.row.recovery }}</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="支出（元）">
              <template slot-scope="scope">
                <span>{{ scope.row.consume }}</span>
              </template>
            </el-table-column>

            <el-table-column align="center" label="利润（元）">
              <template slot-scope="scope">
                <span>{{ scope.row.profit }}</span>
              </template>
            </el-table-column>

          </el-table>
        </el-row>
      </el-col>
    </el-row>
  </div>
</template>

<script>
// import LineChart from './components/LineChart.vue'
import LineChartDay from './components/LineChartDay.vue'
import { fetchList as fetchMeitiList, fetchMeitiBaoBiaoList } from '@/api/downstream'

export default {
  name: 'MeitiBaobiao',
  components: { LineChartDay },
  data() {
    return {
      countTableData: [],
      chartType: 'day',
      currentDownStream: {},
      meitiTableData: [],
      chartDay: '',
      downstreamId: 0,
      pickerOptions: {
        disabledDate(time) {
          return time.getTime() > Date.now()
        },
        shortcuts: [{
          text: '今天',
          onClick(picker) {
            picker.$emit('pick', new Date())
          }
        }, {
          text: '昨天',
          onClick(picker) {
            const date = new Date()
            date.setTime(date.getTime() - 3600 * 1000 * 24)
            picker.$emit('pick', date)
          }
        }, {
          text: '一周前',
          onClick(picker) {
            const date = new Date()
            date.setTime(date.getTime() - 3600 * 1000 * 24 * 7)
            picker.$emit('pick', date)
          }
        }]
      },
      downstream_id: '', // 媒体（下游）ID,
      ad_position_id: ''// 广告位ID
    }
  },
  created() {
    // this.chartDay = new Date()
    this.getMeitiList()
    this.getMeitiBaobiaoList()
  },
  methods: {

    async getMeitiBaobiaoList() {
      const param = {
        day: this.chartDay,
        downstream_id: this.downstreamId
      }
      const res = await fetchMeitiBaoBiaoList(param)
      this.countTableData = res.data.items
    },
    async getMeitiList() {
      const res = await fetchMeitiList(this.param)
      this.meitiTableData = res.data.data
    },
    // 分时 分日
    changeChartType(type) {
      this.chartType = type
      console.log(this.chartType)
      if (this.chartType === 'day') {
        this.shouDayChart()
      } else {
        this.showTimeChart()
      }
    },
    showTimeChart() {
      console.log(this.chartDay)
      this.$nextTick(() => {
        this.$refs.lineChart.day = this.chartDay
        this.$refs.lineChart.downstreamId = this.downstreamId

        this.$refs.lineChart.getdownstreamReqCountByHour()
        this.$refs.lineChart.initChart()
      })
    },
    shouDayChart() {
      this.$nextTick(() => {
        this.$refs.lineChartDay.day = this.chartDay
        this.$refs.lineChartDay.downstreamId = this.downstreamId
        const params = {
          day: this.day,
          downstream_id: this.downstreamId
        }
        this.$refs.lineChartDay.downstreamReqCountByDayV2(params)
        this.$refs.lineChartDay.initChart()
      })
    },
    // 切换媒体
    changeDownStream(obj) {
      this.currentDownStream = obj
      this.downstreamId = obj.id

      if (this.chartType === 'day') {
        this.shouDayChart()
      } else {
        this.showTimeChart()
      }
    },
    async changeDate(e) {
      // console.log(e)
      console.log(this.chartDay)
      if (this.chartType === 'day') {
        this.shouDayChart()
        const param = {
          day: this.chartDay
        // downstream_id: this.downstreamId
        }
        const res = await fetchMeitiBaoBiaoList(param)
        this.countTableData = res.data.items
      } else {
        this.showTimeChart()
      }
    },
    downstreamClick() {
      this.$router.push('/reqdata/downstream_data_day')
    }

  }
}
</script>

<style scoped>
.selected{
  background: #e7dda0;
}
</style>
