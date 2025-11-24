<template>
  <div class="app-container">
    <template>
      <el-button @click="getList()">刷新</el-button>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="admin_id"
          label="账号"
          width=""
        />
        <el-table-column
          prop="created_at"
          label="登录时间"
          width=""
        />
        <el-table-column
          prop="address"
          label="登录地点"
        />
        <el-table-column
          prop="ip"
          label="ip"
        />
      </el-table>

      <pagination
        v-show="total>0"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />
    </template>

  </div>
</template>

<script>
import { fetchList } from '@/api/login_log'
import Pagination from '@/components/Pagination'
export default {
  components: { Pagination },
  data() {
    return {
      tableData: [],
      total: 0,
      listLoading: true,
      listQuery: {
        name: '',
        page: 1,
        limit: 10
      }
    }
  },

  created() {
    this.getList()
  },
  methods: {

    handleEdit(obj) {
      console.log(obj)
      console.log(obj)
      console.log(obj)
      console.log(obj)
      this.dialogVisible = true
      this.$nextTick(() => {
        this.$refs.orderInfo.orderInfo = obj
      })
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>

</style>
