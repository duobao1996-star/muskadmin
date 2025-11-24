<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-input v-model="listQuery.out_trade_no" placeholder="平台订单号" clearable />
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-input v-model="listQuery.order_num" placeholder="商户订单号" clearable />
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.mch_id" filterable placeholder="商户号" class="my_select" clearable>
          <el-option
            v-for="item in mch_list"
            :key="item.id"
            :label="'('+ item.id +')' + item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.status" placeholder="订单状态" class="my_select" clearable>
          <el-option
            v-for="item in statusList"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.passageway_type_id" filterable clearable placeholder="通道类型" class="my_select">
          <el-option
            v-for="item in passageway_type_list"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.dongjie_status" clearable placeholder="冻结状态" class="my_select">
          <el-option
            v-for="item in dongjie_status_list"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
    </el-row>
    <br>
    <el-row :gutter="20" :xs="{span: 24, offset: 0}">
      <el-col :span="6" :xs="{span: 24, offset: 0}">
        <el-date-picker
          v-model="listQuery.created_at"
          value-format="yyyy-MM-dd HH:mm:ss"
          format="yyyy-MM-dd HH:mm:ss"
          type="datetimerange"
          range-separator="至"
          start-placeholder="下单开始日期"
          end-placeholder="下单结束日期"
        />
      </el-col>
      <el-col :span="6" :xs="{span: 24, offset: 0}">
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
      <el-col v-if="isAdminOrKefu" :span="3" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.passageway_id" filterable clearable placeholder="通道" class="my_select">
          <el-option
            v-for="item in passageway_list"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col v-if="isAdminOrKefu" :span="3" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.supplier_resp_error" placeholder="异常状态" class="my_select" clearable>
          <el-option
            v-for="item in supplier_resp_error_list"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="6" :xs="{span: 12, offset: 0}">
        <div class="amount-range-container">
          <el-input
            v-model="listQuery.min_amount"
            placeholder="最小金额"
            class="amount-input-left"
            @input="handleMinAmountInput"
            @keypress="handleNumberKeypress"
          />
          <span class="amount-separator">至</span>
          <el-input
            v-model="listQuery.max_amount"
            placeholder="最大金额"
            class="amount-input-right"
            @input="handleMaxAmountInput"
            @keypress="handleNumberKeypress"
          />
        </div>
      </el-col>
    </el-row>
    <br>
    <el-row :gutter="20" :xs="{span: 24, offset: 0}">
      <el-col :span="24" :xs="{span: 24, offset: 0}">
        <div class="button-group button-group-right">
          <el-button type="primary" size="mini" @click="getList">查询</el-button>
          <el-button type="primary" size="mini" @click="reSet">重置</el-button>
          <el-button type="warning" size="mini" @click="getCountInfo()">汇总</el-button>
          <el-button v-if="isAdminOrMch" type="success" size="mini" @click="showBtachQuery()">多单号</el-button>
          <el-button v-if="isAdmin" type="primary" size="mini" @click="dealSupNotice()">补偿通知</el-button>
        </div>
      </el-col>
    </el-row>
    <hr>
    <!--    统计区域-->
    <div v-if="showCount" style="margin: 5px 0;">
      <el-alert
        type="success"
        effect="dark"
        @close="showCount=false"
      >
        <div>订单交易总金额：
          <el-tag
            effect="dark"
            type="danger"
          >
            {{ countObj.total_fee }}
          </el-tag>
          手续费总额：
          <el-tag
            effect="dark"
          >
            {{ countObj.sum_cost }}
          </el-tag>
          总订单数：
          <el-tag
            effect="dark"
          >
            {{ countObj.total }}
          </el-tag>
        </div>

      </el-alert>
    </div>
    <template>

      <el-table
        v-loading="listLoading"
        :data="tableData"
        style="width: 100%"
        @selection-change="handleSelectionChange"
      >
        <el-table-column
          v-if="isAdminOrKefu"
          type="selection"
          width="55"
        />
        <el-table-column
          prop="id"
          label="序号"
          width="100"
        />

        <el-table-column
          label="商户"
          prop="out_trade_no"
          width="150"
        >
          <template slot-scope="scope">
            <div>
              <span>{{ scope.row.mch_id }}</span>
            </div>
            <div>
              <span>{{ scope.row.mch.name }}</span>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          label="单号"
          prop="out_trade_no"
          width="330"
        >
          <template slot-scope="scope">
            <div>
              <span>平台:{{ scope.row.out_trade_no }}</span>
            </div>
            <div>
              <span>商户:{{ scope.row.order_num }}</span>
            </div>
            <div>
              <span>通道:{{ scope.row.supplier_number }}</span>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          v-if="isAdminOrKefu"
          prop="passageway.name"
          label="通道"
        />

        <el-table-column
          prop="total_fee"
          label="支付金额"
        />
        <el-table-column
          prop="mch_income"
          label="入账金额"
        />
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="getStatusType(scope.row.status) === -2">
              <el-button size="mini" type="warning">订单过期</el-button>
            </div>
            <div v-if="getStatusType(scope.row.status) === -1">
              <el-button size="mini" type="warning">支付失败</el-button>
            </div>

            <div v-if="getStatusType(scope.row.status) === 0">
              <el-button size="mini" type="info">订单生成</el-button>
            </div>

            <div v-if="getStatusType(scope.row.status) === 1">
              <el-button size="mini" type="info">支付中</el-button>
            </div>

            <div v-if="getStatusType(scope.row.status) === 2">
              <el-button size="mini" type="primary">支付成功
                <span v-if="is_admin && scope.row.notice_times >1">({{ scope.row.notice_times }})</span>
              </el-button>
            </div>
            <div v-if="getStatusType(scope.row.status) === 3">
              <el-button size="mini" type="success">业务完成
                <span v-if="is_admin && scope.row.notice_times >1">({{ scope.row.notice_times }})</span>
              </el-button>

            </div>

            <div v-if="getDongjieStatusType(scope.row.dongjie_status) === 1">
              <el-button size="mini" type="danger">冻结</el-button>
            </div>

            <div v-if="getDongjieStatusType(scope.row.dongjie_status) === 2">
              <el-button size="mini" type="primary">解冻</el-button>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          prop="created_at"
          label="时间"
          width="250"
        >

          <template slot-scope="scope">
            <div>创建：{{ formatTimezoneTime(scope.row.created_at) }}</div>
            <div>付款：{{ formatTimezoneTime(scope.row.pay_at) }}</div>
            <div>通知：{{ formatTimezoneTime(scope.row.notice_at) }}</div>
          </template>

        </el-table-column>

        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              v-if="getSupplierRespErrorType(scope.row.supplier_resp_error) === 2"
              size="mini"
              type="danger"
              @click="handleEdit(scope.row)"
            >查看
            </el-button>
            <el-button
              v-else
              size="mini"
              type="primary"
              @click="handleEdit(scope.row)"
            >查看
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <pagination
        v-show="total>0"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        :page-sizes="[10,20,30,50,100]"
        @pagination="getList"
      />
    </template>

    <el-dialog
      title="订单详情"
      top="5vh"
      :visible.sync="dialogVisible"
      width="75%"
    >
      <div>
        <orderInfo ref="orderInfo" @refreshList="getList" />
      </div>
    </el-dialog>

  </div>
</template>

<script>
import { fetchList, getCount, OrderExport, postNotice } from '@/api/order_dongjie'
import { fetchList as fetchConfig } from '@/api/config'

import Pagination from '@/components/Pagination'
import orderInfo from './orderInfo.vue'
import { mapGetters } from 'vuex'
import timezoneMixin from '@/mixins/timezone'

export default {
  components: { Pagination, orderInfo },
  mixins: [timezoneMixin],
  data() {
    return {

      // 支付状态,-2-订单过期,-1-支付失败,0-订单生成,1-支付中,2-支付成功,3-业务处理完成
      showCount: false,
      statusList: [],
      initCreateAt: [],
      passageway_type_list: [],
      passageway_list: [],
      supplier_resp_error_list: [],
      dongjie_status_list: [],
      dialogVisible: false,
      tableData: [],
      countObj: {
        'sum_cost': 0,
        'total': 0,
        'total_fee': 0
      },
      is_admin: false,
      total: 0,
      listLoading: false,
      multipleSelection: [],
      freshTime: 0,
      timer: null,
      mch_list: [],
      listQuery: {
        mch_id: '',
        order_num: '',
        out_trade_no: '',
        created_at: '',
        pay_at: '',
        // 通道
        passageway_id: null,
        // 通道类型
        passageway_type_id: null,
        // 状态
        status: null,
        // 金额区间
        min_amount: null,
        max_amount: null,
        page: 1,
        limit: 20
      }
    }
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  beforeDestroy() {
    clearTimeout(this.timer)
    // 清理数据，释放内存
    this.tableData = []
    this.multipleSelection = []
    this.countObj = {}
    console.log('beforeDestroy')
  },
  beforeRouteLeave(to, from, next) {
    console.log('beforeRouteLeave')
    clearTimeout(this.timer)
    next()
  },
  destroyed() {
    clearTimeout(this.timer)
    // 最终清理
    this.tableData = null
    this.multipleSelection = null
    this.countObj = null
  },
  computed: {
    ...mapGetters([
      'roles'
    ]),
    // 权限计算属性，避免模板中重复计算
    isAdmin() {
      return this.roles.includes('admin')
    },
    isKefu() {
      return this.roles.includes('kefu')
    },
    isMch() {
      return this.roles.includes('mch')
    },
    isAdminOrKefu() {
      return this.isAdmin || this.isKefu
    },
    isAdminOrMch() {
      return this.isAdmin || this.isMch
    }
  },
  async created() {
    // 先加载配置，再加载数据，确保时间范围正确设置
    try {
      await this.getConfig()
      this.getList()
    } catch (error) {
      console.error('初始化失败:', error)
      this.$message.error('页面初始化失败，请刷新重试')
    }
  },
  methods: {
    // 防抖方法
    debounce(func, wait) {
      let timeout
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout)
          func.apply(this, args)
        }
        clearTimeout(timeout)
        timeout = setTimeout(later, wait)
      }
    },
    
    // 状态判断方法，避免模板中重复parseInt计算
    getStatusType(status) {
      return parseInt(status)
    },
    
    getDongjieStatusType(dongjieStatus) {
      return parseInt(dongjieStatus)
    },
    
    getSupplierRespErrorType(supplierRespError) {
      return parseInt(supplierRespError)
    },
    
    countInit() {
      this.countObj = {
        'sum_cost': 0,
        'total': 0,
        'total_fee': 0
      }
    },
    setRefresh() {
      this.$prompt('请输入刷新间隔(0为关闭)', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消'

      }).then(({ value }) => {
        this.freshTime = parseInt(value)
        if (this.freshTime < 60) {
          this.$message({
            type: 'info',
            message: '刷新间隔必须大于60'
          })
          return
        }

        clearTimeout(this.timer)
        if (this.freshTime > 0) {
          this.timer = setInterval(() => {
            this.getList()
          }, this.freshTime * 1000)
        }
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '取消'
        })
      })
    },
    async dealGetgetCountInfo(key) {
      const param = JSON.parse(JSON.stringify(this.listQuery))
      param.count_key = key
      // eslint-disable-next-line prefer-const
      const res = await getCount(param)
      console.log(res.data.count)
      this.countObj[key] = res.data.count[key]
      this[key] = res.data.count[key]
    },
    async getCountInfo() {
      this.showCount = true
      this.countInit()
      this.dealGetgetCountInfo('sum_cost')
      this.dealGetgetCountInfo('total_fee')
      this.dealGetgetCountInfo('total')
    },
    async postNotice() {
      const Ids = this.multipleSelection.map((item) => item.id)
      const IdsString = Ids.join(',')
      const res = await postNotice({ ids: IdsString })
    },

    dealNotice() {
      if (this.multipleSelection.length <= 0) {
        this.$message('请选择需要通知的订单')
        return false
      }
      this.$confirm('此操作将批量发送通知, 是否继续?', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.postNotice()

        this.$message({
          type: 'success',
          message: '通知队列添加成功!'
        })
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消'
        })
      })
    },
    handleSelectionChange(val) {
      this.multipleSelection = val
    },
    // 导出数据
    async dealEexport() {
      this.$prompt('你确定要执行导出操作?\n请输入管理密码', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(async(value) => {
        this.listQuery.password = value.value
        const res = await OrderExport(this.listQuery)
      }).catch((val) => {
        this.$message({
          type: 'info',
          message: val.message
        })
      })
    },

    handleEdit(obj) {
      console.log(obj)
      this.dialogVisible = true
      this.$nextTick(() => {
        this.$refs.orderInfo.orderInfo = obj
        this.$refs.orderInfo.getInfo()
      })
    },
    reSet() {
      this.listQuery = {
        mch_id: '',
        order_num: '',
        out_trade_no: '',
        created_at: '',
        pay_at: '',
        // 通道
        passageway_id: null,
        // 通道类型
        passageway_type_id: null,
        // 状态
        status: null,
        // 金额区间
        min_amount: null,
        max_amount: null,
        page: 1,
        limit: 20
      }
      // this.listQuery.created_at = this.initCreateAt

      this.getList()
    },

    async getConfig() {
      try {
        const res = await fetchConfig(this.listQuery)
        this.statusList = res.data.status_list
        this.supplier_resp_error_list = res.data.supplier_resp_error_list
        this.dongjie_status_list = res.data.dongjie_status_list
        this.passageway_list = res.data.passageway_list
        this.passageway_type_list = res.data.passageway_type_list
        this.initCreateAt = res.data.initCreateAt
        // this.listQuery.created_at = this.initCreateAt
        this.mch_list = res.data.mch_list
      } catch (error) {
        console.error('获取配置失败:', error)
        this.$message.error('获取配置失败，请重试')
      }
    },
    
    // 处理最小金额输入
    handleMinAmountInput(value) {
      // 只允许数字和一个小数点
      const cleanValue = value.replace(/[^\d.]/g, '')
      // 确保只有一个小数点
      const parts = cleanValue.split('.')
      if (parts.length > 2) {
        this.listQuery.min_amount = parts[0] + '.' + parts.slice(1).join('')
      } else {
        this.listQuery.min_amount = cleanValue
      }
      // 限制小数点后最多2位
      if (parts.length === 2 && parts[1].length > 2) {
        this.listQuery.min_amount = parts[0] + '.' + parts[1].substring(0, 2)
      }
    },
    
    // 处理最大金额输入
    handleMaxAmountInput(value) {
      // 只允许数字和一个小数点
      const cleanValue = value.replace(/[^\d.]/g, '')
      // 确保只有一个小数点
      const parts = cleanValue.split('.')
      if (parts.length > 2) {
        this.listQuery.max_amount = parts[0] + '.' + parts.slice(1).join('')
      } else {
        this.listQuery.max_amount = cleanValue
      }
      // 限制小数点后最多2位
      if (parts.length === 2 && parts[1].length > 2) {
        this.listQuery.max_amount = parts[0] + '.' + parts[1].substring(0, 2)
      }
    },
    
    // 处理键盘输入，只允许数字、小数点和退格键
    handleNumberKeypress(event) {
      const char = String.fromCharCode(event.which)
      if (!/[0-9.]/.test(char) && event.which !== 8 && event.which !== 46) {
        event.preventDefault()
      }
    },
    
    async getList() {
      try {
        this.listLoading = true
        // 优化超时时间，从60秒减少到30秒
        const timeoutId = setTimeout(() => {
          this.listLoading = false
        }, 30000)
        
        const res = await fetchList(this.listQuery)
        clearTimeout(timeoutId)
        this.listLoading = false
        this.tableData = res.data.data
        if (res.data.total) {
          this.total = res.data.total || 0
          this.listQuery.page = res.data.current_page
          this.listQuery.limit = res.data.per_page
        } else {
          this.dealGetgetCountInfo('total')
        }
      } catch (error) {
        this.listLoading = false
        console.error('获取列表数据失败:', error)
        this.$message.error('获取数据失败，请重试')
      }
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.amount-range-container {
  display: flex;
  align-items: center;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  background-color: #fff;
  height: 32px;
  width: 100%;
}

.amount-input-left {
  flex: 1;
  border: none !important;
}

.amount-input-left .el-input__inner {
  border: none !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  background: transparent !important;
}

.amount-input-left .el-input__inner:focus {
  border: none !important;
  box-shadow: none !important;
}

.amount-separator {
  padding: 0 8px;
  color: #606266;
  font-size: 14px;
  white-space: nowrap;
  border-left: 1px solid #dcdfe6;
  border-right: 1px solid #dcdfe6;
  height: 100%;
  display: flex;
  align-items: center;
  background-color: #f5f7fa;
}

.amount-input-right {
  flex: 1;
  border: none !important;
}

.amount-input-right .el-input__inner {
  border: none !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  background: transparent !important;
}

.amount-input-right .el-input__inner:focus {
  border: none !important;
  box-shadow: none !important;
}

.button-group {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
}

.button-group .el-button {
  margin: 0;
}

.button-group-right {
  justify-content: flex-end;
}

/* 响应式设计 */
@media (max-width: 768px) {
  .amount-range-container {
    flex-direction: column;
    height: auto;
  }
  
  .amount-separator {
    border-left: none;
    border-right: none;
    border-top: 1px solid #dcdfe6;
    border-bottom: 1px solid #dcdfe6;
    padding: 4px 8px;
    height: auto;
  }
  
  .button-group {
    justify-content: center;
  }
}
</style>
