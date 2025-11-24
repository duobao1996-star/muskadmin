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
          prop="phone"
          label="电话"
        />
        <el-table-column
          prop="created_at"
          label="添加时间"
          width="180"
        />
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              @click="handleEdit(scope.$index, scope.row)"
            >编辑</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-dialog
        title="添加商务"
        :visible.sync="dialogAddVisible"
        width="30%"
      >
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-form-item label="名称">
            <el-input v-model="addForm.name" />
          </el-form-item>
          <el-form-item label="手机">
            <el-input v-model="addForm.phone" />
          </el-form-item>
        </el-form>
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
          <el-form-item label="名称">
            <el-input v-model="addForm.name" />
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
import { fetchList, add, editUser } from '../../api/shanghu'
import { Message } from 'element-ui'
export default {
  name: 'Jd',
  data() {
    return {
      addForm: {
        name: '',
        remark: '',
        password: '135246',
        type: 'shangwu',
        phone: ''
      },
      form: {
        name: ''
      },
      dialogTitle: '添加',
      param: {
        'type': 'shangwu'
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
         if (parseInt(res.data.code) !== 200) {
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
         if (parseInt(res.data.code) !== 200) {
          option.type = 'error'
        }
        Message(option)
      }

      this.getList()
      this.dialogAddVisible = false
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
.del-btn{
  margin-left: 5px;
}
</style>
