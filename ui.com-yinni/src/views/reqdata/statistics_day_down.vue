<template>
  <div class="app-container">
    <el-row>
      <el-col :span="8">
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

      <el-col v-if="is_admin" :span="6">
        <el-select
          v-model="param.downstream_id"
          multiple
          placeholder="请选择媒体"
        >
          <el-option
            v-for="item in downstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="8">
        <el-button type="primary" @click="getList()">查询</el-button>
        <el-button type="reset" @click="resetParam()">重置</el-button>
        <!-- <el-button type="success" :loading="downloadLoading" @click="handleDownload()">导出</el-button> -->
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
      <!-- <el-table-column
        label="公司名称"
        prop="user_name"
      /> -->

      <el-table-column label="媒体">
        <template slot-scope="scope">
          <span>{{ scope.row.downstream_name }}</span>
        </template>
      </el-table-column>

      <el-table-column
        label="广告位"
        prop="ad_type_name"
        width="200"
      />
      <el-table-column
        v-if="is_admin"
        label="请求"
        prop="req_count"
      />
      <el-table-column
        v-if="is_admin"
        label="填充"
        prop="tianchong"
        width="100"
      />
      <el-table-column
        label="曝光"
        prop="view_count"
        width="100"
      />
      <el-table-column
        label="点击"
        prop="click_count"
        width="100"
      />
      <el-table-column
        label="CTR"

        width="100"
      >
        <template slot-scope="scope">
          <span v-if="scope.row.ctr > 0">{{ scope.row.ctr }}%</span>
          <span v-if="scope.row.ctr <= 0">0%</span>
        </template>
      </el-table-column>
      <!-- <el-table-column v-if="is_admin" align="center" label="点击率" width="100">
        <template slot-scope="scope">
          <span v-if="scope.row.view_count >0" class="adPosition_name">{{
            (scope.row.click_count / scope.row.view_count).toFixed(2) + "%"
          }}</span>
          <span v-if="scope.row.view_count <=0" class="adPosition_name" />0
        </template>
      </el-table-column> -->
      <!-- <el-table-column
        label="唤起"
        prop="dp_count"
        width="100"
      /> -->
      <el-table-column
        label="ECPM"

        width="100"
      >
        <template slot-scope="scope">
          <span v-if="scope.row.ecpm > 0">{{ scope.row.ecpm }}</span>
          <span v-if="scope.row.ecpm <= 0">0</span>
        </template>
      </el-table-column>
      <el-table-column
        label="ECPC"

        width="100"
      >
        <template slot-scope="scope">
          <span v-if="scope.row.ecpc > 0">{{ scope.row.ecpc }}</span>
          <span v-if="scope.row.ecpc <= 0">0</span>
        </template>
      </el-table-column>
      <el-table-column
        label="收益(元)"
        prop="consume"
        width="100"
      />
      <el-table-column v-if="is_admin" label="操作">
        <template slot-scope="scope">
          <el-button
            size="mini"
            type="primary"
            @click="handlePrice(scope.row)"
          >录入
          </el-button>
        </template>
      </el-table-column>
    </el-table>
    <pagination
      v-show="total>0"
      :limit.sync="listQuery.limit"
      :page.sync="listQuery.page"
      :total="total"
      @pagination="getList"
    />

    <el-dialog
      :visible.sync="dialogPriceVisible"
      title="录入"
      width="50%"
    >

      <Editprice
        :add-form="addForm"
      />
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogPriceVisible = false">取 消</el-button>
        <el-button type="primary" @click="onSubmitEditPrice">确 定</el-button>
      </span>
    </el-dialog>
  </div>
</template>

<script>

import { fetchAdPositionList, fetchDownstreamList, fetchUpstreamList } from '@/api/reqdata'
import { fetchStatistics, savePrice } from '@/api/reqdata_day_down'
import Pagination from '@/components/Pagination'
import { parseTime } from '@/utils'
import dayjs from 'dayjs'
import Editprice from './editPrice.vue'
import { mapGetters } from 'vuex'
import { Message } from 'element-ui'

export default {
  name: 'Statistics',
  components: { Editprice, Pagination },
  data() {
    return {
      is_admin: false,
      dialogPriceVisible: false,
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
      downloadLoading: false,
      addForm: {
        id: '',
        cpm: '',
        cpc: '',
        amount: ''
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  created() {
    this.is_admin = this.roles.includes('admin')
    // this.is_admin = true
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
    async onSubmitEditPrice() {
      const res = await savePrice(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
      this.getList()
      this.dialogPriceVisible = false
    },
    resetParam() {
      this.param = {}
      this.getList()
    },
    formatJson(filterVal, jsonData) {
      return jsonData.map(v => filterVal.map(j => {
        if (j === 'timestamp') {
          return parseTime(v[j])
        } else {
          return v[j]
        }
      }))
    },
    handlePrice(row) {
      this.dialogPriceVisible = true
      this.addForm = row
    },
    handleDownload() {
      this.downloadLoading = true
      this.filename = '数据导出' + dayjs().format('YYYY-MM-DD')
      import('@/vendor/Export2Excel').then(excel => {
        const tHeader = ['时间', '媒体', '广告位', '请求', '填充', '曝光', '点击', 'cpm', 'cpc', '收益']
        const filterVal = ['date', 'downstream_name', 'ad_type_name', 'req_count', 'tianchong', 'view_count', 'click_count', 'cpm', 'cpc', 'amount']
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
.my-select{
  width: 250px;
}
</style>
