<template>
  <div class="app-container">
    <el-row>
      <el-button v-if="is_admin" type="success" @click="showAdd">添加</el-button>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="id"
          label="序号"
          width="100"
        />
        <el-table-column
          prop="name"
          label="名称"
          width=""
        />
        <el-table-column
          prop="channel_rate"
          label="通道费率"
          width=""
        />

        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button type="success" size="mini">开启</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===2">
              <el-button type="danger" size="mini">关闭</el-button>
            </div>
          </template>
        </el-table-column>

        <el-table-column label="操作">
          <template slot-scope="scope">
            <div style="display: flex">
              <el-button
                size="mini"
                type="primary"
                @click="handleEdit(scope.$index, scope.row)"
              >查看编辑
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
          <el-row :gutter="20" v-if="addForm.id > 0">
            <el-col :span="12">
              <el-form-item label="商户Id">
                <el-input v-model="addForm.id"/>
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="名称">
                <el-input v-model="addForm.name"/>
              </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="通道编码">
                <el-input v-model="addForm.code"/>
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="通道费率">
                <el-input v-model="addForm.channel_rate"/>
              </el-form-item>

            </el-col>
          </el-row>
          <el-form-item label="通道状态">
            <el-radio-group v-model="addForm.status">
              <el-radio :label="1">开启</el-radio>
              <el-radio :label="2">关闭</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item label="备注">
            <el-input v-model="addForm.remark"/>
          </el-form-item>
          <el-form-item label="管理员密码">
            <el-input v-model="addForm.password"/>
          </el-form-item>
        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>

import { fetchList, add } from '@/api/product'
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
        'password': ''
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
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleEdit(index, row) {
      this.addForm = row
      this.dialogTitle = row.name
      this.dialogAddVisible = true
    },
    async onSubmitAdd() {
      const res = await add(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.getList()
      this.dialogAddVisible = false
      Message(option)
    },
    showAdd() {
      this.dialogTitle = '添加产品'
      this.dialogAddVisible = true
    }

  }

}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}
</style>
