<template>
  <div class="app-container">

    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          label="序号"
          prop="id"
          width="100"
        />
        <el-table-column
          label="作用"
          prop="remark"

        />
        <el-table-column
          label="key"
          prop="key"
          width="200"
        />
        <el-table-column
          label="值"
          prop="value"
          width="200"
        />

        <el-table-column label="操作" v-if="is_admin">
          <template slot-scope="scope">
            <div style="display: flex">
              <el-button

                size="mini"
                type="primary"
                @click="handleEdit(scope.$index, scope.row)"
              >编辑
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>
      <pagination
        v-show="last_page>1"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />

      <el-dialog
        :title="dialogTitle"
        :visible.sync="dialogAddVisible"
        width="60%"
      >
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="名称">
                <el-input v-model="addForm.remark" disabled />
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="值">
                <el-input v-model="addForm.value" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-form-item label="谷歌验证">
            <el-input v-model="addForm.google_code" />
          </el-form-item>
        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>

import { appConfig, appConfigEdit } from '@/api/config'
import { mapGetters } from 'vuex'
import Pagination from '@/components/Pagination'

import { Message } from 'element-ui'

export default {
  name: 'Product',
  components: { Pagination },
  data() {
    return {
      is_admin: false,
      tableData: [],
      total: 0,
      last_page: 0,
      dialogTitle: '',
      dialogAddVisible: false,
      addForm: {
        'id': 0,
        'name': '',
        'code': '',
        'status': 1,
        'channel_rate': '',
        'remark': '',
        'google_code': ''
      },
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
      const res = await appConfig(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleEdit(index, row) {
      this.addForm = row
      this.addForm.status = parseInt(this.addForm.status)
      this.dialogTitle = row.name
      this.dialogAddVisible = true
    },
    async onSubmitAdd() {
      const res = await appConfigEdit(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.dialogAddVisible = false
      this.getList()
      Message(option)
    },


  }

}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}
</style>
