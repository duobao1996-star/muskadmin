<template>
  <div class="app-container">
    <el-table v-loading="listLoading" :data="list" fit highlight-current-row style="width: 100%">
      <el-table-column align="center" label="ID">
        <template slot-scope="scope">
          <span>{{ scope.row.id }}</span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="反馈时间">
        <template slot-scope="scope">
          <span>{{ formatTimezoneTime(scope.row.created_at) }}</span>
        </template>
      </el-table-column>

      <el-table-column align="center" label="imei">
        <template slot-scope="scope">
          <span>{{ scope.row.feedback.imei }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="响应">
        <template slot-scope="scope">
          <span>{{ scope.row.rep_data }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="操作">
        <template slot-scope="scope">
          <el-button type="primary" @click="showDetail(scope.row)">查看详情</el-button>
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
      :modal="false"
      :before-close="handleClose"
      :visible.sync="dialogVisible"
      title="数据详情"
      width="70%"
    >
      <h3>反馈数据</h3>
      <json-viewer :expand-depth="4" :value="detail.feedback" copyable sort />
      <h3>响应数据</h3>
      <json-viewer :expand-depth="4" :value="detail.rep_data" copyable sort />
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="dialogVisible = false">确 定</el-button>
      </span>
    </el-dialog>
  </div>
</template>

<script>
import { reqList } from '@/api/transfer'
import Pagination from '@/components/Pagination' // Secondary package based on el-pagination
import JsonViewer from 'vue-json-viewer'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Mi',
  components: { Pagination, JsonViewer },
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
      list: null,
      detail: {},
      total: 0,
      listLoading: true,
      listQuery: {
        page: 1,
        limit: 20
      },
      transfer_id: '',
      dialogVisible: false
    }
  },
  created() {

  },
  methods: {
    showDetail(obj) {
      this.detail = obj
      this.dialogVisible = true
    },
    handleClose() {
      this.dialogVisible = false
    },
    getList() {
      this.listLoading = true
      reqList({ transfer_id: this.transfer_id }).then(response => {
        this.list = response.data.data
        this.total = response.data.total
        this.listLoading = false
      })
    }
  }
}
</script>

<style scoped>

</style>
