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
          width="150"
        />
        <el-table-column
          prop="key"
          label="key"
        />
        <el-table-column
          prop="category"
          label="类型"
        />
        <el-table-column label="商务">
          <template slot-scope="scope">
            <div>{{ scope.row.shangwu.name }}</div>
            <div>{{ scope.row.shangwu.phone }}</div>
          </template>
        </el-table-column>
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1"><el-button type="success" size="mini">正常</el-button></div>
            <div v-if="parseInt(scope.row.status) ===0"><el-button type="primary" size="mini">未审核</el-button></div>
            <div v-if="parseInt(scope.row.status) ===2"><el-button type="danger" size="mini">禁用</el-button></div>
          </template>
        </el-table-column>
        <el-table-column
          prop="finance"
          label="金额"
        />
        <!--        <el-table-column-->
        <!--          prop="created_at"-->
        <!--          label="添加时间"-->
        <!--          width="180"-->
        <!--        />-->
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              ype="primary"
              @click="handleEdit(scope.$index, scope.row)"
            >查看秘钥</el-button>

            <el-button
              size="mini"
              type="info"
              @click="handleShowCount(scope.$index, scope.row)"
            >查看统计</el-button>

            <el-popconfirm
              confirm-button-text="确定"
              cancel-button-text="取消"
              icon="el-icon-info"
              icon-color="red"
              title="你确定要删除该下游吗？"
              @onConfirm="handleDelete(scope.$index, scope.row)"
            >
              <el-button
                size="mini"
                type="danger"
                class="del-btn"
              >删除</el-button>
            </el-popconfirm>

          </template>
        </el-table-column>
      </el-table>
      <el-dialog
        title="添加商户"
        :visible.sync="dialogAddVisible"
        width="30%"
      >
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-form-item label="商务">
            <el-select v-model="addForm.shangwu_id" placeholder="请选择商务">
              <el-option
                v-for="item in shangwuList"
                :key="item.id"
                :label="item.name"
                :value="item.id"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="媒体类型">
            <el-select v-model="addForm.category" placeholder="请选择媒体类型">
              <el-option
                v-for="item in typeList"
                :key="item"
                :label="item"
                :value="item"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="名称">
            <el-input v-model="addForm.name" />
          </el-form-item>
          <el-form-item label="备注">
            <el-input v-model="addForm.remark" />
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
        <el-form ref="form" :model="form" label-width="80px">
          <el-form-item label="名称">
            <el-input v-model="form.name" />
          </el-form-item>
          <el-form-item label="key" v>
            <el-input v-model="form.key" disabled />
          </el-form-item>
          <el-form-item label="秘钥">
            <el-input v-model="form.secret" disabled />
          </el-form-item>
        </el-form>
        <el-button @click="dialogVisible = false">取 消</el-button>
        <!--        <el-button type="primary" @click="onSubmit">确 定</el-button>-->
      </el-dialog>
      <el-dialog
        title="统计数据"
        :visible.sync="dialogCountVisible"
        width="60%"
        :before-close="handleClose"
      >
        <div>
          <count ref="count" />
        </div>
        <el-button @click="dialogCountVisible = false">取 消</el-button>
      </el-dialog>
    </template>
  </div>
</template>

<script>
import { fetchList, addDownstream, delDownstream } from '@/api/downstream'
import { fetchList as ShangwuList } from '@/api/shanghu'
import { Message } from 'element-ui'
import count from '../ad_position/count'
import { mapGetters } from 'vuex'

export default {
  name: 'Jd',
  components: { count },
  data() {
    return {
      is_admin: false,
      addForm: {
        name: '',
        remark: ''
      },
      form: {
        name: ''
      },
      shangwuList: [],
      typeList: [
        '游戏',
        '资讯',
        '视频',
        '小说'
      ],
      dialogTitle: '添加商户',
      param: {},
      dialogVisible: false,
      dialogAddVisible: false,
      dialogCountVisible: false,
      tableData: []
    }
  },
  created() {
    this.is_admin = this.roles.includes('admin')
    this.getList()
    this.getShangwuList()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {
    async getShangwuList() {
      const res = await ShangwuList(this.param)
      this.shangwuList = res.data.item
    },
    handleShowCount(index, row) {
      this.dialogCountVisible = true
      this.$nextTick(() => {
        this.$refs.count.downstream_id = row.id
      })
    },
    showAdd() {
      this.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.param)
      this.tableData = res.data.data
    },
    async onSubmitAdd() {
      const res = await addDownstream(this.addForm)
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
    handleEdit(index, row) {
      this.form = row
      this.dialogTitle = row.name
      this.dialogVisible = true
      console.log(index, row)
    },
    async handleDelete(index, row) {
      const res = await delDownstream({ id: row.id })
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.getList()
      Message(option)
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
