<template>
  <div class="app-container">
    <el-row :gutter="20">

      <el-col :span="6">
        <el-button type="primary" @click="getList()">查询</el-button>
<!--        <el-button type="primary" @click="reSetQuery()">重置</el-button>-->
        <!--        <el-button type="success" @click="showAdd">添加</el-button>-->
      </el-col>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >

        <el-table-column
          label="名称"
          prop="name"

        />
        <el-table-column
          label="key"
          prop="key"

        />
        <el-table-column
          label="待处理"
          prop="number"

        />
      </el-table>
      <pagination
        v-show="last_page>1"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />
    </template>
  </div>
</template>

<script>

import { fetchList } from '@/api/job'
import { mapGetters } from 'vuex'
import Pagination from '@/components/Pagination'



export default {
  name: 'Product',
  components: { Pagination },
  data() {
    return {
      is_admin: false,
      tableData: [],
      total: 0,
      last_page: 0,

      listLoading: true,
      listQuery: {
        name: '',
        page: 1,
        limit: 20
      }
    }
  },
  created() {
    this.is_admin = this.roles.includes('admin')

    this.getList()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {

    async getList() {
      const res = await fetchList()
      this.tableData = res.data.data
    }
  }
}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}
</style>
