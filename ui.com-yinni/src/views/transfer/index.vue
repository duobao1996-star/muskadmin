<template>
  <div class="app-container">

    <el-row :gutter="20">
      <el-col :span="4">
        <el-input v-model="listQuery.transfer_no" placeholder="单号" clearable />
      </el-col>

      <el-col :span="8">
        <el-date-picker
          v-model="listQuery.created_at"
          value-format="yyyy-MM-dd HH:mm:ss"
          format="yyyy-MM-dd HH:mm:ss"
          type="datetimerange"
          range-separator="至"
          start-placeholder="发起开始日期"
          end-placeholder="发起结束日期"
        />

      </el-col>
      <el-col :span="8">

        <el-date-picker
          v-model="listQuery.pay_at"
          format="yyyy-MM-dd HH:mm:ss"
          value-format="yyyy-MM-dd HH:mm:ss"
          type="datetimerange"
          range-separator="至"
          start-placeholder="付款开始日期"
          end-placeholder="付款结束日期"
        />
      </el-col>
    </el-row>
    <br>
    <el-row :gutter="20">
      <el-col :span="3">
        <el-input v-model="listQuery.from_id" placeholder="发起商户号" clearable />
      </el-col>
      <el-col :span="3">
        <el-input v-model="listQuery.to_id" placeholder="接收商户号" clearable />
      </el-col>
      <el-col :span="4">
        <el-select v-model="listQuery.status" placeholder="订单状态" class="my_select" clearable>
          <el-option
            v-for="item in statusList"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="doQuery()">查询</el-button>
        <el-button type="primary" @click="reSet">重置</el-button>

      </el-col>
    </el-row>
    <el-tabs v-model="activeName" @tab-click="handleClick">
      <el-tab-pane label="发起转账" name="first">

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
              prop="transfer_no"
              label="单号"
            />
            <el-table-column
              prop="from_id"
              label="发起人"
              width="100"
            />
            <el-table-column
              prop="to_id"
              label="接收人"
              width="100"
            />
            <el-table-column
              prop="action_money"
              label="金额"
              width="150"
            />
            <el-table-column
              prop="remark"
              label="备注"
              width="150"
            />
            <el-table-column
              label="状态"
              prop="name"
            >
              <template slot-scope="scope">
                <div>
                  <el-button v-if=" scope.row.status ==='default'" type="info" size="mini">待确认</el-button>
                  <el-button v-if=" scope.row.status ==='confirmed'" type="success" size="mini">已确认</el-button>
                  <el-button v-if=" scope.row.status ==='cancel'" type="danger" size="mini">已取消</el-button>
                  <el-button v-if=" scope.row.status ==='finish'" type="primary" size="mini">完成</el-button>
                </div>
              </template>
            </el-table-column>
            <el-table-column
              prop="created_at"
              label="时间"
              width="250"
            >
              <template slot-scope="scope">
                <div>发起：{{ formatTimezoneTime(scope.row.created_at) }}</div>
                <div>确认：{{ formatTimezoneTime(scope.row.confirm_at) }}
                  <span v-if="scope.row.confirm_user">({{ scope.row.confirm_user }})</span>
                </div>
                <div>出款：{{ formatTimezoneTime(scope.row.pay_at) }}</div>
              </template>
            </el-table-column>
            <el-table-column label="操作">

              <template slot-scope="scope">
                <div v-if="roles.includes('mch')">
                  <el-button
                    v-if="scope.row.status ==='confirmed'"
                    size="mini"
                    type="success"
                    class="del-btn"
                    @click="handlePay(scope.row)"
                  >出款</el-button>
                  <el-button
                    v-if=" (scope.row.status === 'default') || (scope.row.status === 'confirmed')"
                    size="mini"
                    type="danger"
                    class="del-btn"
                    @click="handleCancel(scope.row)"
                  >取消</el-button>
                </div>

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
      </el-tab-pane>
      <el-tab-pane label="接收转账" name="second">
        <template>
          <el-table
            :data="getTableData"
            style="width: 100%"
          >
            <el-table-column
              prop="id"
              label="序号"
              width="100"
            />
            <el-table-column
              prop="transfer_no"
              label="单号"
            />
            <el-table-column
              prop="from_id"
              label="发起人"
              width="100"
            />
            <el-table-column
              prop="to_id"
              label="接收人"
              width="100"
            />
            <el-table-column
              prop="action_money"
              label="金额"
              width="150"
            />
            <el-table-column
              prop="remark"
              label="备注"
              width="150"
            />
            <el-table-column
              label="状态"
              prop="name"
            >
              <template slot-scope="scope">
                <div>
                  <el-button v-if=" scope.row.status ==='default'" type="info" size="mini">待确认</el-button>
                  <el-button v-if=" scope.row.status ==='confirmed'" type="success" size="mini">已确认</el-button>
                  <el-button v-if=" scope.row.status ==='cancel'" type="danger" size="mini">已取消</el-button>
                  <el-button v-if=" scope.row.status ==='finish'" type="primary" size="mini">完成</el-button>
                </div>
              </template>
            </el-table-column>
            <el-table-column
              prop="created_at"
              label="时间"
              width="250"
            >
              <template slot-scope="scope">
                <div>发起：{{ formatTimezoneTime(scope.row.created_at) }}</div>
                <div>确认：{{ formatTimezoneTime(scope.row.confirm_at) }}
                  <span v-if="scope.row.confirm_user">({{ scope.row.confirm_user }})</span>
                </div>
                <div>出款：{{ formatTimezoneTime(scope.row.pay_at) }}</div>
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
      </el-tab-pane>

    </el-tabs>
  </div>
</template>

<script>
import { fetchList, payApi, cancelApi, fetchGetMoneyList } from '@/api/transfer'
import { Message } from 'element-ui'
import { fetchList as fetchConfig } from '@/api/config'
import { mapGetters } from 'vuex'
import Pagination from '@/components/Pagination/index.vue'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Jd',
  components: { Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      activeName: 'first',
      statusList: [],
      getTableData: [],
      listQuery: {
        from_id: '',
        to_id: '',
        transfer_no: '',
        created_at: '',
        pay_at: '',
        // 状态
        status: null,
        page: 1,
        limit: 10
      },
      total: 0,
      tableData: []
    }
  },

  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  async created() {
    await this.getConfig()
    this.getList()
    this.getMoneyList()
  },
  methods: {
    handleClick(tab, event) {
      this.activeName = tab.name
      if (this.activeName === 'first') {
        this.getList()
      }
      if (this.activeName === 'second') {
        this.getMoneyList()
      }
    },
    doQuery() {
      if (this.activeName === 'first') {
        this.getList()
      }
      if (this.activeName === 'second') {
        this.getMoneyList()
      }
    },
    reSet() {
      this.listQuery = {
        supplier_resp_error: null,
        mch_id: '',
        order_num: '',
        out_trade_no: '',
        created_at: '',
        pay_at: '',
        // 通道
        passageway_id: null,
        dongjie_status: null,
        // 通道类型
        passageway_type_id: null,
        // 状态
        status: null,
        page: 1,
        limit: 20
      }

      this.listQuery.created_at = this.initCreateAt
      if (this.activeName === 'first') {
        this.getList()
      }
      if (this.activeName === 'second') {
        this.getMoneyList()
      }
    },
    async getConfig() {
      const res = await fetchConfig()
      this.statusList = res.data.transferStatuslist
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.listQuery.page = res.data.current_page
    },
    async getMoneyList() {
      const res = await fetchGetMoneyList(this.listQuery)
      this.getTableData = res.data.data
      this.total = res.data.total
      this.listQuery.page = res.data.current_page
    },

    handleCancel(row) {
      const message = '此操作将取消打款,您确定要执行吗?请输入商户谷歌验证（此操作不可逆请谨慎操作）'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(async(value) => {
        const tempParam = {
          id: row.id,
          google_code: value.value
        }
        const res = await cancelApi(
          tempParam
        )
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
    handlePay(row) {
      const message = '此操作将移打款到对方账户,您确定要执行吗?请输入商户谷歌验证（此操作不可逆请谨慎操作）'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(async(value) => {
        const tempParam = {
          id: row.id,
          google_code: value.value
        }
        const res = await payApi(
          tempParam
        )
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
