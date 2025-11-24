<template>
  <div class="app-container">
    <el-row>
      <el-button type="success" @click="showAdd">添加</el-button>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="id"
          label="序号"
          width="180"
        />
        <el-table-column
          prop="name"
          label="名称"
          width="180"
        />
        <el-table-column
          prop="email"
          label="邮箱"
          width=""
        />
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              @click="handleEdit(scope.$index, scope.row)"
            >编辑
            </el-button>
            <template>
              <el-popconfirm
                title="你确定要密码初始化"
                @onConfirm="handlePassInit(scope.$index,scope.row)"
              >
                <el-button
                  slot="reference"
                  size="mini"
                >密码初始化
                </el-button>
              </el-popconfirm>
            </template>

          </template>
        </el-table-column>
      </el-table>
      <el-dialog
        title="添加商户用户"
        :visible.sync="dialogAddVisible"
        width="30%"
      >
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-form-item label="登录账号">
            <el-input v-model="addForm.name" />
          </el-form-item>
          <el-form-item label="邮箱">
            <el-input v-model="addForm.email" />
          </el-form-item>
          <el-form-item label="手机">
            <el-input v-model="addForm.phone" />
          </el-form-item>
        </el-form>
        <div>
          默认初始密码:downstream147258
        </div>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>
      <el-dialog
        :title="dialogTitle"
        :visible.sync="dialogVisible"
        width="30%"
        :before-close="handleClose"
      >
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-form-item label="登录账号">
            <el-input v-model="addForm.name" />
          </el-form-item>
          <el-form-item label="邮箱">
            <el-input v-model="addForm.email" />
          </el-form-item>
          <el-form-item label="手机号">
            <el-input v-model="addForm.phone" />
          </el-form-item>
        </el-form>
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>
    </template>
  </div>
</template>

<script>
import { fetchList, add, editUser, PassInit } from '../../api/shanghu'
import { Message } from 'element-ui'

export default {
  name: 'Jd',
  data() {
    return {
      addForm: {
        name: '',
        email: '',
        remark: '',
        password: 'downstream147258',
        type: 'downstream',
        phone: ''
      },
      form: {
        name: ''
      },
      dialogTitle: '添加',
      param: {
        'type': 'downstream'
      },
      dialogVisible: false,
      dialogAddVisible: false,
      tableData: []
    }
  },
  created() {
    this.getList()
  },
  methods: {
    async handlePassInit(index, row) {
      row.password = 'downstream147258'
      const res = await PassInit(row)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },
    showAdd() {
      this.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.param)
      this.tableData = res.data.item
    },
    async onSubmitAdd() {
      if (!this.addForm.id) {
        const res = await add(this.addForm)
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }
        Message(option)
      } else {
        const res = await editUser(this.addForm)
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }
        Message(option)
      }

      this.getList()
      this.dialogAddVisible = false
      this.dialogVisible = false
    },
    handleEdit(index, row) {
      this.addForm = row
      this.dialogTitle = row.name
      this.dialogVisible = true
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}
</style>
