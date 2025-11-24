<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="6">
        <el-button type="primary" @click="getList()">刷新</el-button>
        <!--        <el-button type="primary" @click="reSetQuery()">重置</el-button>-->
        <el-button type="success" @click="showAdd">添加</el-button>
      </el-col>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          label="id"
          prop="id"
        />
        <el-table-column
          label="名称"
          prop="name"
        />
        <el-table-column
          label="角色"
          prop="role"
        >
          <template slot-scope="{row}">
            <div v-if="row.roleList.includes('kefu') ">客服</div>
            <div v-if="row.roleList.includes('kefu_zuzhang') ">客服组长</div>
            <div v-if="row.roleList.includes('admin') ">管理员</div>
          </template>
        </el-table-column>
        <el-table-column
          label="状态"
          prop="type"
        >
          <template slot-scope="{row}">
            <el-switch
              v-model="row.status"
              active-color="#13ce66"
              active-text="正常"
              active-value="1"
              disabled
              inactive-color="#ff4949"
              inactive-text="封禁"
              inactive-value="2"
              style="display: block"
            />
          </template>
        </el-table-column>
        <el-table-column
          label="ip"
          prop="ip"
        />
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              icon="el-icon-edit"
              size="mini"
              type="primary"
              @click="handleEdit(scope.row)"
            />
            <el-popconfirm
              v-if="parseInt(scope.row.status) === 2"
              title="你确定要删除吗？"
              @onConfirm="handleDel(scope.row)"
            >
              <el-button slot="reference" type="danger" size="mini">删除</el-button>
            </el-popconfirm>
            <el-popconfirm
              title="你确定要执行用户强制下线吗？"
              @onConfirm="handleOut(scope.row)"
            >
              <el-button slot="reference" type="danger" size="mini">踢下线</el-button>
            </el-popconfirm>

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
    </template>
    <AddForm ref="addForm" @actionSuccess="getList()" />
  </div>
</template>

<script>

import { delUserApi, delUserOutApi, fetchList } from '@/api/superadmin'
import Pagination from '@/components/Pagination'
import { fetchList as fetchConfig } from '@/api/config'
import { mapGetters } from 'vuex'
import AddForm from './addFrom.vue'

export default {
  components: { Pagination, AddForm },
  data() {
    return {
      is_admin: false,
      tableData: [],
      mch_list: [],
      dailiList: [],
      typeList: [],
      total: 0,
      listLoading: true,
      listQuery: {
        page: 1,
        limit: 10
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

    showAdd() {
      this.$refs.addForm.formReSet()
      this.$refs.addForm.dialogTitle = '添加用户'
      this.$refs.addForm.dialogAddVisible = true
    },

    async handleDel(obj) {
      console.log(obj)
      console.log(obj)
      const param = {
        id: obj.id
      }
      await delUserApi(param)
      this.$message({
        message: '操作完毕',
        type: 'success'
      })
      this.getList()
    },

    async handleOut(obj) {
      console.log(obj)
      console.log(obj)
      const param = {
        id: obj.id
      }
      await delUserOutApi(param)
      this.$message({
        message: '操作完毕',
        type: 'success'
      })
      this.getList()
    },

    async handleEdit(row) {
      this.$refs.addForm.addForm = row
      this.$refs.addForm.addForm.status = parseInt(row.status)
      this.$refs.addForm.dialogTitle = row.name
      this.$refs.addForm.dialogAddVisible = true
    },

    reSetQuery() {
      this.listQuery = {
        type: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total || 0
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
