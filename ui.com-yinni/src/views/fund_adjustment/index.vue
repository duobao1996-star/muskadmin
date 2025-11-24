<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="4">
        <el-select v-model="listQuery.mch_id" filterable placeholder="商户号" class="my_select" clearable>
          <el-option
            v-for="item in mch_list"
            :key="item.id"
            :label="'('+ item.id +')' + item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3">
        <el-select v-model="listQuery.status" placeholder="订单状态" class="my_select" clearable>
          <el-option
            v-for="item in statusList"
            :key="item.value"
            :label="item.name"
            :value="item.value"
          />
        </el-select>
      </el-col>

      <el-col :span="6">
        <el-button type="primary" size="mini" @click="getList()">查询</el-button>
        <el-button type="primary" size="mini" @click="reSetQuery()">重置</el-button>
        <!--        <el-button type="success" @click="showAdd">添加</el-button>-->
      </el-col>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="id"
          label="id"
        />
        <el-table-column
          prop="mch.id"
          label="商户ID"
          width="150"
        />
        <el-table-column
          prop="mch.name"
          label="名称"
          width="150"
        />
        <el-table-column
          prop="money"
          label="金额"
        >

          <template slot-scope="scope">
            <div v-if="scope.row.money >=0" style="color: red">
              {{ scope.row.money }}
            </div>
            <div v-else style="color:green;">
              {{ scope.row.money }}
            </div>

          </template>

        </el-table-column>
        <el-table-column
          prop="remark"
          label="备注"
        />
        <el-table-column
          prop="created_at"
          label="日期"
          width="200"
        >
          <template slot-scope="{row}">
            {{ formatTimezoneTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column
          prop="admin_id"
          label="操作人ID"
          width="80"
        />
        <el-table-column
          prop="type"
          label="状态"
        >
          <template slot-scope="scope">
            <span v-if="parseInt(scope.row.status) === 1">待审核</span>
            <span v-if="parseInt(scope.row.status) === -1">驳回</span>
            <span v-if="parseInt(scope.row.status) === 2">通过</span>
          </template>
        </el-table-column>

        <el-table-column label="操作">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) === 1">
              <el-button type="warning" size="mini" @click="actionDeal(scope.row,-1)">驳回</el-button>
              <el-button type="success" size="mini" @click="actionDeal(scope.row,2)">通过</el-button>
            </div>
          </template>
        </el-table-column>
        </el-table-column></el-table>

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

import { fetchList, actionDealApi } from '@/api/zijin'
import Pagination from '@/components/Pagination'
import { fetchList as fetchConfig } from '@/api/config'
import { mapGetters } from 'vuex'
import { Message } from 'element-ui'
import timezoneMixin from '@/mixins/timezone'
export default {
  components: { Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,
      tableData: [],
      mch_list: [],
      dailiList: [],
      statusList: [
        {
          value: -1,
          name: '驳回'
        },
        {
          value: 1,
          name: '待审核'
        },
        {
          value: 2,
          name: '通过'
        }
      ],
      total: 0,
      listLoading: true,
      listQuery: {
        mch_id: '',
        status: null,
        page: 1,
        limit: 10
      }
    }
  },

  created() {
    this.is_admin = this.roles.includes('admin')
    this.getList()
    this.getConfig()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {

    async  actionDeal(obj, status) {
      const message = '此操作将调整商家本金，您确定要执行吗?请输入谷歌验证码'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(async(value) => {
        const param = {
          id: obj.id,
          google_code: value.value,
          status
        }
        const res = await actionDealApi(param)
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }
        Message(option)
        this.getList()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    reSetQuery() {
      this.listQuery = {
        name: '',
        daili_name: '',
        daili_id: '',
        type: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.dailiList = res.data.daili_list
      this.mch_list = res.data.mch_list
    },
    handleEdit(obj) {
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
