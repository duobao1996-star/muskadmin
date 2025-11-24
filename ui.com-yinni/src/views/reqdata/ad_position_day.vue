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
            <el-col :span="4"><h2>广告位数据报表<span v-if="currentDownStream.name">({{ currentDownStream.name }})</span></h2></el-col>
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
            <el-col :span="7" style="margin-right:20px;">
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
            <el-col :span="2" style="margin-right:10px;">
              <el-select v-model="downstream_id" filterable clearable placeholder="请选择媒体" @change="changeDate">
                <el-option
                  v-for="item in downstream_array"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-col>
            <el-col :span="2">
              <el-select v-model="ad_position_id" filterable clearable placeholder="请选择广告位" @change="changeDate">
                <el-option
                  v-for="item in ad_position_array"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-col>

          </el-row>
          <!-- <line-chart v-if="chartType != 'day'" ref="lineChart" />  -->
          <!-- <LineChartDay v-if="chartType == 'day'" ref="lineChartDay" /> -->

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
            <el-table-column align="center" label="媒体">
              <template slot-scope="scope">
                <span>{{ scope.row.downstream_name }}</span>
              </template>
            </el-table-column>
            <el-table-column align="center" label="广告位">
              <template slot-scope="scope">
                <span>{{ scope.row.ad_position_name }}</span>
              </template>
            </el-table-column>
            <el-table-column align="center" label="广告方">
              <template slot-scope="scope">
                <span>{{ scope.row.upstreams_name }}</span>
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
          <pagination
            v-show="total>0"
            :limit.sync="listQuery.limit"
            :page.sync="listQuery.page"
            :total="total"
            @pagination="getMeitiBaobiaoList"
          />
        </el-row>
      </el-col>
    </el-row>
  </div>
</template>

<script>
// import LineChart from './components/LineChart.vue'
// import LineChartDay from './components/LineChartDay.vue'
import { fetchList as fetchMeitiList, mediaDataReport, mediaAdPosition } from '@/api/downstream'
import Pagination from '@/components/Pagination'
export default {
  name: 'MeitiBaobiao',
  components: { Pagination },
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
      ad_position_id: '', // 广告位ID
      requestType: 4,
      total: 0,
      listQuery: {
        page: 1,
        limit: 10
      },
      downstream_array: [],
      ad_position_array: []
    }
  },
  created() {
    // this.chartDay = new Date()
    this.getMeitiList()
    this.getMeitiBaobiaoList()
    this.getDownstreamList()
    this.getAdPositionList()
  },
  methods: {

    async getMeitiBaobiaoList() {
      const param = {
        day: this.chartDay,
        downstream_id: this.downstream_id,
        ad_position_id: this.ad_position_id,
        type: this.requestType,
        page: this.listQuery.page,
        limit: this.listQuery.limit
      }
      const res = await mediaDataReport(param)
      this.countTableData = res.data.items
      this.total = res.data.total
      this.listQuery.limit = res.data.limit
      this.listQuery.page = res.data.page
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
        // this.shouDayChart()
        const param = {
          day: this.chartDay,
          downstream_id: this.downstream_id,
          ad_position_id: this.ad_position_id,
          type: this.requestType,
          page: this.listQuery.page,
          limit: this.listQuery.limit
        }
        const res = await mediaDataReport(param)
        this.countTableData = res.data.items
        this.total = res.data.total
        this.listQuery.limit = res.data.limit
        this.listQuery.page = res.data.page
      } else {
        this.showTimeChart()
      }
    },
    async getDownstreamList() { // 获取媒体
      const param = {
        type: 1
      }
      const res = await mediaAdPosition(param)
      this.downstream_array = res.data
    },
    async getAdPositionList() { // 获取广告位
      const param = {
        type: 2
      }
      const res = await mediaAdPosition(param)
      this.ad_position_array = res.data
    }

  }
}
</script>

<style scoped>
.selected{
  background: #e7dda0;
}
</style>
