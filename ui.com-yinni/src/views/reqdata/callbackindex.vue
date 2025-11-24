<template>
  <div class="app-container">
    <el-table v-loading="listLoading" :data="list" fit highlight-current-row style="width: 100%">
      <el-table-column align="center" label="ID" width="100">
        <template slot-scope="scope">
          <span>{{ scope.row.id }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="上报地址">
        <template slot-scope="scope">
          <span>{{ scope.row.url }}</span>
        </template>
      </el-table-column>
      <el-table-column align="center" label="类型" width="150">
        <template slot-scope="scope">
          <span v-if="scope.row.type === 'click'"><el-tag type="warning">点击</el-tag></span>
          <span v-if="scope.row.type === 'view'"><el-tag type="success">曝光</el-tag></span>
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
  </div>
</template>

<script>
import { callbackList } from '@/api/reqdata'
import Pagination from '@/components/Pagination' // Secondary package based on el-pagination
import JsonViewer from 'vue-json-viewer'

export default {
  name: 'Callbackindex',
  components: { Pagination, JsonViewer },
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
      req_ad_id: 0,
      request_id: '',
      upstream_id: 0,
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
  },
  methods: {

    getList() {
      this.listLoading = true
      this.listQuery.req_ad_id = this.req_ad_id
      this.listQuery.request_id = this.request_id
      this.listQuery.upstream_id = this.upstream_id
      callbackList(this.listQuery).then(response => {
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
