<template>
  <div class="app-container">
    <el-row>
      <el-col :span="4">
        <div class="block">
          <el-date-picker
            v-model="param.date"
            placeholder="选择日期"
            type="date"
            value-format="yyyy-MM-dd"
          />
        </div>
      </el-col>
      <el-col :span="4">
        <div class="block">
          <el-time-select
            v-model="param.hour"
            format="HH:mm:ss"
            :picker-options="{
              start: '00:00',
              step: '1:00',
              end: '23:00',
            }"
            placeholder="选择时间"
          />
        </div>
      </el-col>
      <el-col :span="3">
        <el-select v-model="param.upstream_id" placeholder="请选择上游">
          <el-option
            v-for="item in upstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3">
        <el-select
          v-model="param.downstream_id"
          placeholder="请选择媒体"
          multiple
          @change="downstreamChange"
        >
          <el-option
            v-for="item in downstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3">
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
        <el-button type="warning" @click="resetSearch()">重置</el-button>
        <!-- <el-button type="success" @click="handleDownload()">导出当前页</el-button> -->
      </el-col>
    </el-row>

    <el-table :data="tableData" style="width: 100%">
      <el-table-column label="时间" prop="date" />

      <el-table-column align="center" label="上游">
        <template slot-scope="scope">
          <span class="adPosition_name" @click="selectUpstream(scope.row)">{{
            scope.row.upstream_name
          }}</span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="下游">
        <template slot-scope="scope">
          <span class="adPosition_name" @click="selectDownstream(scope.row)">{{
            scope.row.downstream_name
          }}</span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="广告位">
        <template slot-scope="scope">
          <span class="adPosition_name" @click="selectPosition(scope.row)">{{
            scope.row.adPosition_name
          }}</span>
        </template>
      </el-table-column>

      <!-- <el-table-column
        label="请求"
        prop="req_count"
      /> -->
      <!-- <el-table-column
        label="填充"
        prop="tianchong"
      /> -->
      <el-table-column align="center" label="请求">
        <template slot-scope="scope">
          <span>{{ scope.row.req_count }}</span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="填充">
        <template slot-scope="scope">
          <span @click="tFun(1)">{{ scope.row.tianchong }}</span>
        </template>
      </el-table-column>

      <el-table-column v-if="is_t == true" align="center" label="填充率">
        <template slot-scope="scope">
          <span
            v-if="scope.row.tianchong > 0"
          >{{
            ((scope.row.tianchong / scope.row.req_count) * 100).toFixed(2)
          }}%</span>
          <span v-if="scope.row.tianchong == 0"> 0.00% </span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="曝光">
        <template slot-scope="scope">
          <span @click="tFun(2)">{{ scope.row.view_count }}</span>
        </template>
      </el-table-column>

      <el-table-column v-if="is_b == true" align="center" label="曝光率">
        <template slot-scope="scope">
          <span
            v-if="scope.row.view_count > 0 && scope.row.tianchong > 0"
          >{{
            ((scope.row.view_count / scope.row.tianchong) * 100).toFixed(2)
          }}%</span>
          <span v-if="scope.row.view_count == 0 || scope.row.tianchong == 0"> 0.00% </span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="点击">
        <template slot-scope="scope">
          <span @click="tFun(3)">{{ scope.row.click_count }}</span>
        </template>
      </el-table-column>

      <el-table-column v-if="is_d == true" align="center" label="点击率">
        <template slot-scope="scope">
          <span
            v-if="scope.row.click_count > 0 && scope.row.view_count > 0"
          >{{
            ((scope.row.click_count / scope.row.view_count) * 100).toFixed(2)
          }}%</span>
          <span v-if="scope.row.click_count == 0 || scope.row.view_count == 0"> 0.00% </span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="唤起">
        <template slot-scope="scope">
          <span @click="tFun(4)">{{ scope.row.dp_count }}</span>
        </template>
      </el-table-column>

      <el-table-column v-if="is_h == true" align="center" label="唤起率">
        <template slot-scope="scope">
          <span
            v-if="scope.row.dp_count > 0 && scope.row.click_count > 0"
          >{{
            ((scope.row.dp_count / scope.row.click_count) * 100).toFixed(2)
          }}%</span>
          <span v-if="scope.row.dp_count == 0 || scope.row.click_count == 0"> 0.00% </span>
        </template>
      </el-table-column>

      <!--      <el-table-column-->
      <!--        label="上报"-->
      <!--        prop="shangbao_count"-->
      <!--      />-->
    </el-table>
    <pagination
      v-show="total > 0"
      :limit.sync="listQuery.limit"
      :page.sync="listQuery.page"
      :total="total"
      @pagination="getList"
    />
  </div>
</template>

<script>
import {
  fetchAdPositionList,
  fetchDownstreamList,
  fetchStatistics,
  fetchUpstreamList
} from '@/api/reqdata'
import Pagination from '@/components/Pagination'
import dayjs from 'dayjs'
import { parseTime } from '@/utils'

export default {
  name: 'Statistics',
  components: { Pagination },
  data() {
    return {
      tableData: [],
      downstreamList: [],
      upstreamList: [],
      adPositionList: [],
      select_downstream_ids: [],
      param: {
        date: '',
        hour: '',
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
      is_t: false,
      is_b: false,
      is_d: false,
      is_h: false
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
    tFun(status) {
      if (status === 1) {
        this.is_t = this.is_t !== true
      }
      if (status === 2) {
        this.is_b = this.is_b !== true
      }
      if (status === 3) {
        this.is_d = this.is_d !== true
      }
      if (status === 4) {
        this.is_h = this.is_h !== true
      }
    },
    // 媒体选择发生变化
    downstreamChange(e) {
      this.select_downstream_ids = e
      this.getAdPositionList()
    },
    formatJson(filterVal, jsonData) {
      return jsonData.map((v) =>
        filterVal.map((j) => {
          if (j === 'timestamp') {
            return parseTime(v[j])
          } else {
            return v[j]
          }
        })
      )
    },
    handleDownload() {
      this.downloadLoading = true
      this.filename = '数据导出' + dayjs().format('YYYY-MM-DD')
      import('@/vendor/Export2Excel').then((excel) => {
        const tHeader = ['广告位', '时间', '请求', '填充', '曝光', '点击']
        const filterVal = [
          'adPosition_name',
          'date',
          'req_count',
          'tianchong',
          'view_count',
          'click_count'
        ]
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
    adPositionSelect(obj) {
      this.param.ad_position_id = obj.ad_position_id
      this.getList()
    },
    resetSearch() {
      this.param = {
        date: '',
        downstream_id: '',
        upstream_id: '',
        ad_position_id: ''
      }
      this.getList()
    },
    selectUpstream(row) {
      this.param.upstream_id = row.upstream_id
      this.getList()
    },
    selectDownstream(row) {
      this.param.downstream_id = row.downstream_id
      this.getList()
    },
    selectPosition(row) {
      this.param.ad_position_id = row.ad_position_id
      this.getList()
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
      const param = {}
      param.downstream_ids = this.select_downstream_ids
      const res = await fetchAdPositionList(param)
      this.adPositionList = res.data.items
    },

    async getList() {
      this.param = Object.assign(this.param, this.listQuery)
      const res = await fetchStatistics(this.param)
      this.tableData = res.data.data
      this.total = res.data.total

      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
      this.listLoading = false
    }
  }
}
</script>

<style scoped>
.adPosition_name {
  cursor: pointer;
  font-weight: 600;
}
.adPosition_name:hover {
  color: red;
}
</style>
