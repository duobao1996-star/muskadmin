<template>
  <div class="app-container">
    <el-row>
      <el-col :span="6">
        <div class="block">
          <el-date-picker
            v-model="param.date"
            type="daterange"
            value-format="yyyy-MM-dd"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
          />
        </div>
      </el-col>
      <el-col :span="4">
        <el-select v-model="param.upstream_id" placeholder="请选择上游">
          <el-option
            v-for="item in upstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="4">
        <el-select v-model="param.downstream_id" placeholder="请选择媒体">
          <el-option
            v-for="item in downstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="4">
        <el-select v-model="param.ad_position_id" placeholder="请选择广告位">
          <el-option
            v-for="item in adPositionList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="getList()">查询</el-button>
        <el-button type="success" :loading="downloadLoading" @click="handleDownload()">导出</el-button>
      </el-col>
    </el-row>

    <el-table
      :data="tableData"
      style="width: 100%"
    >
      <el-table-column
        label="时间"
        prop="date"
      />
      <el-table-column
        label="请求"
        prop="req_count"
      />
      <el-table-column
        label="填充"
        prop="tianchong"
      />
      <el-table-column
        label="曝光"
        prop="view_count"
      />
      <el-table-column
        label="点击"
        prop="click_count"
      />
      <el-table-column
        label="唤起"
        prop="dp_count"
      />
      <!--      <el-table-column-->
      <!--        label="上报"-->
      <!--        prop="shangbao_count"-->
      <!--      />-->
    </el-table>
    <pagination
      v-show="total>0"
      :limit.sync="listQuery.limit"
      :page.sync="listQuery.page"
      :total="total"
      @pagination="getList"
    />
  </div>
</template>

<script>

import { fetchAdPositionList, fetchDownstreamList, fetchUpstreamList } from '@/api/reqdata'
import { fetchStatistics } from '@/api/reqdata_day'
import Pagination from '@/components/Pagination'
import { parseTime } from '@/utils'
import dayjs from 'dayjs'

export default {
  name: 'Statistics',
  components: { Pagination },
  data() {
    return {
      tableData: [],
      downstreamList: [],
      upstreamList: [],
      adPositionList: [],
      param: {
        date: '',
        downstream_id: '',
        upstream_id: '',
        ad_position_id: ''
      },
      total: 0,
      listLoading: true,
      listQuery: {
        page: 1,
        limit: 20
      },
      filename: '',
      autoWidth: true,
      bookType: 'xlsx',
      downloadLoading: false
    }
  },
  created() {
    const downstream_id = this.$route.query.downstream_id
    const ad_position_id = this.$route.query.ad_position_id
    const upstream_id = this.$route.query.upstream_id
    if (downstream_id) {
      this.param.downstream_id = downstream_id
    }
    if (ad_position_id) {
      this.param.ad_position_id = ad_position_id
    }
    if (upstream_id) {
      this.param.upstream_id = upstream_id
    }
    this.getList()
    this.getDownstreamList()
    this.getUpstreamList()
    this.getAdPositionList()
  },
  methods: {
    formatJson(filterVal, jsonData) {
      return jsonData.map(v => filterVal.map(j => {
        if (j === 'timestamp') {
          return parseTime(v[j])
        } else {
          return v[j]
        }
      }))
    },
    handleDownload() {
      this.downloadLoading = true
      this.filename = '数据导出' + dayjs().format('YYYY-MM-DD')
      import('@/vendor/Export2Excel').then(excel => {
        const tHeader = ['时间', '请求', '填充', '曝光', '点击']
        const filterVal = ['date', 'req_count', 'tianchong', 'view_count', 'click_count']
        const list = this.tableData
        const data = this.formatJson(filterVal, list)
        excel.export_json_to_excel({
          header: tHeader,
          data,
          filename: this.filename,
          autoWidth: this.autoWidth,
          bookType: this.bookType
        })
        this.downloadLoading = false
      })
    },
    async getDownstreamList() {
      const res = await fetchDownstreamList()
      this.downstreamList = res.data.items
    },
    async getUpstreamList() {
      const res = await fetchUpstreamList()
      this.upstreamList = res.data.items
    },
    async getAdPositionList() {
      const res = await fetchAdPositionList()
      this.adPositionList = res.data.items
    },

    async getList() {
      this.param = Object.assign(this.param, this.listQuery)
      const res = await fetchStatistics(this.param)
      this.tableData = res.data.items

      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
      this.listLoading = false
    }
  }
}
</script>

<style scoped>

</style>
