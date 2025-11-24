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
      <el-table-column align="center" label="汽车之家反馈">
        <template slot-scope="scope">
          <span>{{ scope.row.qiche_rep }}</span>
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
      :before-close="handleClose"
      :visible.sync="dialogVisible"
      title="数据详情"
      width="70%"
    >
      <h3>反馈数据</h3>
      <json-viewer :value="detail.feedback" :expand-depth="4" copyable sort />
      <h3>汽车之家数据</h3>
      <json-viewer :value="detail.qiche_rep" :expand-depth="4" copyable sort />
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="dialogVisible = false">确 定</el-button>
      </span>
    </el-dialog>
  </div>
</template>

<script>
import { fetchList } from '@/api/mi'
import Pagination from '@/components/Pagination' // Secondary package based on el-pagination
import JsonViewer from 'vue-json-viewer'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'ArticleList',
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
      dialogVisible: false
    }
  },
  created() {
    this.getList()
  },
  methods: {
    showDetail(obj) {
      this.detail = obj
      this.dialogVisible = true
    },
    handleClose() {
    },
    getList() {
      this.listLoading = true
      fetchList(this.listQuery).then(response => {
        this.list = response.data.data
        this.total = response.data.total
        this.listLoading = false
      })
    }
  }
}
</script>

<style scoped>
  .edit-input {
    padding-right: 100px;
  }

  .cancel-btn {
    position: absolute;
    right: 15px;
    top: 10px;
  }
</style>
