<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="3">
        <el-input v-model="listQuery.mch_id" placeholder="商户ID" />
      </el-col>
      <el-col :span="3">
        <el-input v-model="listQuery.tg_name" placeholder="名称" />
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="getList()">查询</el-button>
        <el-button type="primary" @click="reSetQuery()">重置</el-button>
        <!--        <el-button type="success" @click="showAdd">添加</el-button>-->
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
          label="TG用户id"
          prop="tg_user_id"
          width="200"
        />
        <el-table-column
          label="TG用户名称"
          prop="tg_name"
          width="200"
        />
        <el-table-column
          label="商户ID"
          prop="mch_id"
        />
        <el-table-column
          label="日期"
          prop="created_at"
        />

        <el-table-column
          label="状态"
          prop="type"
        >
          <template slot-scope="{row}">
            <el-button v-if="row.status == '-1'" type="info" size="mini">待审核</el-button>
            <el-button v-if="row.status == '1'" type="primary" size="mini">审核成功</el-button>
            <el-button v-if="row.status == '2'" type="warning" size="mini">审核失败</el-button>
          </template>
        </el-table-column>

        <el-table-column align="操作" class-name="small-padding fixed-width" label="操作">
          <template slot-scope="{row}">
            <el-button size="mini" type="primary" @click="handleUpdate(row)">
              修改
            </el-button>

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
    <el-dialog
      :append-to-body="true"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :visible.sync="dialogFormVisible"
      title="调整绑定状态"
    >
      <el-form :model="form">
        <el-form-item label="状态">

          <el-select v-model="form.status" class="my_select" clearable placeholder="订单状态">
            <el-option
              v-for="item in statusList"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>

        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="form.remark" autocomplete="off" />
        </el-form-item>
      </el-form>
      <div slot="footer" class="dialog-footer">
        <el-button @click="dialogFormVisible = false">取 消</el-button>
        <el-button type="primary" @click="changeStatus()">确 定</el-button>
      </div>
    </el-dialog>
  </div>

</template>

<script>

import { fetchList, edit } from '@/api/qunhao'
import Pagination from '@/components/Pagination'
import { mapGetters } from 'vuex'
import { Message } from 'element-ui'

export default {
  components: { Pagination },
  data() {
    return {
      form: {},
      dialogFormVisible: false,
      is_admin: false,
      tableData: [],
      statusList: [
        {
          value: -1,
          label: '待审核'
        },
        {
          value: 1,
          label: '审核成功'
        },
        {
          value: 2,
          label: '审核失败'
        }
      ],
      total: 0,
      listLoading: true,
      listQuery: {
        tg_name: '',
        mch_id: '',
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
    async changeStatus() {
      this.$prompt('你确定要执行状态审核操作?\n请输入管理密码', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(async(value) => {
        this.form.password = value.value

        const res = await edit(this.form)
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }

        Message(option)
        this.dialogFormVisible = false
        this.getList()
      }).catch((val) => {
        this.$message({
          type: 'info',
          message: '取消'
        })
      })
    },
    reSetQuery() {
      this.listQuery = {
        tg_name: '',
        mch_id: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },

    handleUpdate(row) {
      this.form = row // copy obj
      this.form.status = parseInt(this.form.status)
      this.dialogFormVisible = true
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
