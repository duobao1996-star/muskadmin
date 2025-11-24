<template>
  <div class="app-container">
    <div>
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
          <el-button type="primary" @click="reSetParam()">重置</el-button>
        </el-col>
      </el-row>
    </div>
    <el-table v-loading="listLoading" :data="list" fit highlight-current-row style="width: 100%">
      <el-table-column align="center" label="ID">
        <template slot-scope="scope">
          <span>{{ scope.row.id }}</span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="request_id">
        <template slot-scope="scope">
          <span>{{ scope.row.request_id }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="广告位">
        <template slot-scope="scope">
          <span>{{ scope.row.adPosition_name }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="上游（预算方）">
        <template slot-scope="scope">
          <span>{{ scope.row.upstream_name }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="上游出价">
        <template slot-scope="scope">
          <div class="el-button--text">上游:{{ scope.row.chu_price }}</div>
          <div class="el-button--text">熊猫:{{ scope.row.pingtai_price }}</div>
          <div class="el-button--text">下游:{{ scope.row.downstream_price }}</div>
        </template>
      </el-table-column>
      <el-table-column align="center" label="耗时">
        <template slot-scope="scope">
          <div class="el-button--text">{{ scope.row.use_time }}ms</div>
        </template>
      </el-table-column>
      <el-table-column align="center" label="时间">
        <template slot-scope="scope">
          <div>请求:{{ formatTimezoneTime(scope.row.created_at) }}</div>
          <div>曝光:{{ formatTimezoneTime(scope.row.view_at) }}</div>
          <!-- <div>点击:{{ scope.row.click_at }}</div>
          <div>上报:{{ scope.row.shangbao_at }}</div> -->
        </template>
      </el-table-column>
      <el-table-column align="center" label="操作">
        <template slot-scope="scope">
          <el-button size="mini" type="primary" @click="showDetail(scope.row)">查看详情</el-button>
          <!-- <el-button size="mini" type="primary" @click="showCallback(scope.row)">查看回调</el-button> -->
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
      :before-close="handleClose"
      :visible.sync="dialogVisible"
      width="70%"
    >
      <h3>设备信息</h3>
      <json-viewer :expand-depth="4" :value="detail.device" copyable sort />
      <h3>app信息</h3>
      <json-viewer :expand-depth="4" :value="detail.app" copyable sort />
      <h3>请求广告信息</h3>
      <json-viewer :expand-depth="4" :value="detail.imps" copyable sort />
      <h3>返回广告</h3>
      <json-viewer :expand-depth="4" :value="detail.resp" copyable sort />
      <h3>回调点击信息</h3>
      <json-viewer :expand-depth="4" :value="detail.click_data" copyable sort />
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="dialogVisible = false">确 定</el-button>
      </span>
    </el-dialog>

    <el-dialog
      :before-close="handleCallbackClose"
      :visible.sync="dialogCallbackVisible"
      width="80%"
    >
      <callbackindex ref="callbackindex" />
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogCallbackVisible = false">取 消</el-button>
        <el-button type="primary" @click="dialogCallbackVisible = false">确 定</el-button>
      </span>
    </el-dialog>

  </div>
</template>
<script>
import { fetchAdPositionList, fetchDownstreamList, fetchList, fetchUpstreamList } from '@/api/reqdata'
import Pagination from '@/components/Pagination'
import callbackindex from './callbackindex'
import JsonViewer from 'vue-json-viewer'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'ArticleList',
  components: { Pagination, JsonViewer, callbackindex },
  mixins: [timezoneMixin],
  filters: {
    statusFilter(status) {
      const statusMap = {
        published: 'success',
        draft: 'info',
        deleted: 'danger'

      }
      return statusMap[status]
    }
  },
  data() {
    return {
      dialogCallbackVisible: false,
      list: null,
      downstreamList: [],
      upstreamList: [],
      adPositionList: [],
      detail: {},
      total: 0,
      listLoading: true,
      listQuery: {
        page: 1,
        limit: 20
      },
      param: {
        date: '',
        downstream_id: '',
        upstream_id: '',
        ad_position_id: ''
      },
      upstream_id: '',
      dialogVisible: false
    }
  },
  created() {
    this.getList()
    setInterval(() => {
      this.getList()
    }, 10000)
    this.getDownstreamList()
    this.getUpstreamList()
    this.getAdPositionList()
  },
  methods: {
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
    // 重置查询条件
    reSetParam() {
      this.param = {
        date: '',
        downstream_id: '',
        upstream_id: '',
        ad_position_id: ''
      }
      this.getList()
    },
    upstream(id) {
      this.getList()
    },
    showCallback(obj) {
      this.dialogCallbackVisible = true
      this.$nextTick(() => {
        console.log(obj.request_id)
        this.$refs.callbackindex.request_id = obj.request_id
        this.$refs.callbackindex.upstream_id = this.upstream_id
        this.$refs.callbackindex.getList()
      })
    },
    showDetail(obj) {
      this.detail = obj
      this.dialogVisible = true
    },
    handleCallbackClose() {
      this.dialogCallbackVisible = false
    },
    handleClose() {
      this.dialogVisible = false
    },
    async getList() {
      this.listLoading = true
      this.param = Object.assign(this.param, this.listQuery)
      const res = await fetchList(this.param)
      this.list = res.data.data
      this.total = res.data.total
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
      this.listLoading = false
    }
  }
}
</script>

<style scoped>
.text-red {
  color: red;
}
</style>
