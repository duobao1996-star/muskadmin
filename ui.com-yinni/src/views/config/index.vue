<template>
  <div class="app-container">
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="id"
          label="序号"
        />
        <el-table-column
          prop="name"
          label="名称"
        />
        <el-table-column
          prop="key"
          label="key"
        />
        <el-table-column
          prop="value"
          label="值"
        />
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              type="success"
              class="del-btn"
              @click="handleEdit(scope.row)"
            >修改</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-dialog
        title="修改配置"
        :visible.sync="dialogVisible"
        width="30%"
        :before-close="handleClose"
      >
        <el-form ref="form" :model="form" label-width="80px">
          <el-form-item label="名称">
            <el-input v-model="form.name" />
          </el-form-item>
          <el-form-item label="key">
            <el-input v-model="form.key" disabled />
          </el-form-item>
          <el-form-item label="值">
            <el-input v-model="form.value" />
          </el-form-item>
          <el-form-item label="remark">
            <el-input v-model="form.remark" />
          </el-form-item>
        </el-form>
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="onEditConfig">确 定</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>
import { fetchList, editConfig } from '@/api/config'
import { Message } from 'element-ui'

export default {
  name: 'Jd',
  components: { },
  data() {
    return {
      addForm: {
        name: '',
        remark: ''
      },
      form: {
        name: ''
      },
      dialogVisible: false,
      tableData: []
    }
  },
  computed: {

  },
  created() {
    this.getList()
  },
  methods: {
    async getList() {
      const res = await fetchList(this.param)
      this.tableData = res.data.items
    },
    async onEditConfig() {
      const res = await editConfig(this.form)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.getList()
      this.dialogVisible = false
      Message(option)
    },
    handleEdit(row) {
      this.form = row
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
