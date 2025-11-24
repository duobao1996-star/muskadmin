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
        <el-input v-model="listQuery.supplier_number" placeholder="通道单号" clearable />
      </el-col>
      <el-col v-if="isAdminOrKefu" :span="4" :xs="{span: 12, offset: 0}">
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
      <el-col v-if="isAdminOrKefu" :span="2" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.passageway_id" filterable clearable placeholder="通道" class="my_select">
          <el-option
            v-for="item in passageway_list"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col v-if="isAdminOrKefu" :span="2" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.supplier_resp_error" placeholder="异常状态" class="my_select" clearable>
          <el-option
            v-for="item in supplier_resp_error_list"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col v-if="isAdminOrKefu" :span="2" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.dongjie_status" clearable placeholder="冻结状态" class="my_select">
          <el-option
            v-for="item in dongjie_status_list"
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
          <el-button type="success" size="mini" @click="dealEexport">导出</el-button>
          <el-button
            v-if="isAdminOrKefu"
            type="warning"
            size="mini"
            @click="dealNotice"
          >通知
          </el-button>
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
        <div>          订单交易总金额：
          <el-tag
            effect="dark"
            type="danger"
          >
            {{ formattedCountObj.total_fee }}
            <span v-if="formattedCountObj.formattedTotalFee" class="chinese-amount-inline">
              ({{ formattedCountObj.formattedTotalFee }})
            </span>
          </el-tag>
          手续费总额：
          <el-tag
            effect="dark"
          >
            {{ formattedCountObj.sum_cost }}
            <span v-if="formattedCountObj.formattedSumCost" class="chinese-amount-inline">
              ({{ formattedCountObj.formattedSumCost }})
            </span>
          </el-tag>
          总订单数：
          <el-tag
            effect="dark"
          >
            {{ formattedCountObj.total }}
          </el-tag>
        </div>

      </el-alert>
    </div>
    <template>

      <el-table
        v-loading="listLoading"
        :data="optimizedTableData"
        style="width: 100%"
        @selection-change="handleSelectionChange"
        :row-key="row => row.id"
        lazy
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
        >
          <template slot-scope="scope">
            <div class="amount-display">
              <div class="numeric-amount">{{ scope.row.total_fee }}</div>
              <div v-if="scope.row.formattedTotalFee" class="chinese-amount">
                {{ scope.row.formattedTotalFee }}
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="mch_income"
          label="入账金额"
        >
          <template slot-scope="scope">
            <div class="amount-display">
              <div class="numeric-amount">{{ scope.row.mch_income }}</div>
              <div v-if="scope.row.formattedMchIncome" class="chinese-amount">
                {{ scope.row.formattedMchIncome }}
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="scope.row.statusType === -2">
              <el-button size="mini" type="warning">订单过期</el-button>
            </div>
            <div v-if="scope.row.statusType === -1">
              <el-button size="mini" type="warning">支付失败</el-button>
            </div>

            <div v-if="scope.row.statusType === 0">
              <el-button size="mini" type="info">订单生成</el-button>
            </div>

            <div v-if="scope.row.statusType === 1">
              <el-button size="mini" type="info">支付中</el-button>
            </div>

            <div v-if="scope.row.statusType === 2">
              <el-button size="mini" type="primary">支付成功
                <span v-if="is_admin && scope.row.notice_times >1">({{ scope.row.notice_times }})</span>
              </el-button>
            </div>
            <div v-if="scope.row.statusType === 3">
              <el-button size="mini" type="success">业务完成
                <span v-if="is_admin && scope.row.notice_times >1">({{ scope.row.notice_times }})</span>
              </el-button>

            </div>

            <div v-if="scope.row.dongjieStatusType === 1">
              <el-button size="mini" type="danger">冻结</el-button>
            </div>

            <div v-if="scope.row.dongjieStatusType === 2">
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
              v-if="scope.row.supplierRespErrorType === 2"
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
        :page-sizes="[10,20,30,50,100]"
        :total="total"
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

    <el-dialog
      top="100px"
      title="多单号查询"
      :visible.sync="btach_query_visible"
      width="50%"
      :before-close="handleClose"
    >

      <el-tabs v-model="activeName">
        <el-tab-pane label="平台单号" name="first">

          <el-card class="box-card">

            <el-input
              v-model="listQuery.out_trade_no_string"
              type="textarea"
              :rows="10"
              placeholder="请输入平台单号一行一个最多500个"
            />
          </el-card>

        </el-tab-pane>
        <el-tab-pane label="商家单号" name="second">
          <el-card class="box-card">
            <el-input
              v-model="listQuery.order_num_string"
              type="textarea"
              :rows="10"
              placeholder="请输入商家单号一行一个最多500个"
            />
          </el-card>
        </el-tab-pane>
      </el-tabs>
      <span slot="footer" class="dialog-footer">
        <el-button @click="btach_query_visible = false">取 消</el-button>
        <el-button type="primary" @click="getList()">确 定</el-button>
      </span>
    </el-dialog>

  </div>
</template>

<script>
import { fetchList, getCount, OrderExport, postNotice, postSupNoticeApi } from '@/api/order'
import { fetchList as fetchConfig } from '@/api/config'

import Pagination from '@/components/Pagination'
import orderInfo from './orderInfo.vue'
import { mapGetters } from 'vuex'
import { formatAmountToChinese } from '@/utils/amount'
import timezoneMixin from '@/mixins/timezone'

export default {
  components: { Pagination, orderInfo },
  mixins: [timezoneMixin],
  data() {
    return {
      // 支付状态,-2-订单过期,-1-支付失败,0-订单生成,1-支付中,2-支付成功,3-业务处理完成
      showCount: false,
      statusList: [],
      initCreateAt: [], // 修复重复定义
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
      btach_query_visible: false,
      activeName: 'first',
      // 添加防抖和节流的定时器引用
      searchDebounceTimer: null,
      amountThrottleTimer: null,
      listQuery: {
        order_num_string: '',
        out_trade_no_string: '',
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
    // 清理所有定时器
    clearTimeout(this.timer)
    clearTimeout(this.searchDebounceTimer)
    clearTimeout(this.amountThrottleTimer)
    
    // 清理数据，释放内存
    this.tableData = []
    this.multipleSelection = []
    this.countObj = {}
    console.log('beforeDestroy')
  },
  beforeRouteLeave(to, from, next) {
    console.log('beforeRouteLeave')
    // 清理所有定时器
    clearTimeout(this.timer)
    clearTimeout(this.searchDebounceTimer)
    clearTimeout(this.amountThrottleTimer)
    next()
  },
  destroyed() {
    // 清理所有定时器
    clearTimeout(this.timer)
    clearTimeout(this.searchDebounceTimer)
    clearTimeout(this.amountThrottleTimer)
    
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
    },
    // 优化表格数据计算，添加缓存和预处理
    optimizedTableData() {
      return this.tableData.map(row => ({
        ...row,
        // 预计算状态类型，避免模板中重复计算
        statusType: parseInt(row.status),
        dongjieStatusType: parseInt(row.dongjie_status),
        supplierRespErrorType: parseInt(row.supplier_resp_error),
        // 预计算金额格式化，避免重复计算
        formattedTotalFee: row.total_fee ? this.formatAmountToChinese(row.total_fee) : '',
        formattedMchIncome: row.mch_income ? this.formatAmountToChinese(row.mch_income) : ''
      }))
    },
    // 预计算汇总数据的格式化
    formattedCountObj() {
      return {
        total_fee: this.countObj.total_fee,
        sum_cost: this.countObj.sum_cost,
        total: this.countObj.total,
        formattedTotalFee: this.countObj.total_fee ? this.formatAmountToChinese(this.countObj.total_fee) : '',
        formattedSumCost: this.countObj.sum_cost ? this.formatAmountToChinese(this.countObj.sum_cost) : ''
      }
    }
  },
  async created() {
    // 先加载配置，再加载数据，确保时间范围正确设置
    try {
      // 使用 Promise.all 并行加载，提高初始化速度
      await Promise.all([
        this.getConfig(),
        // 预加载一些静态数据可以并行进行
      ])
      
      // 延迟加载数据，避免阻塞页面渲染
      this.$nextTick(() => {
        this.getList()
      })
    } catch (error) {
      console.error('初始化失败:', error)
      this.$message.error('页面初始化失败，请刷新重试')
    }
  },
  methods: {
    // 使用全局工具函数
    formatAmountToChinese,
    // 防抖方法 - 优化版本
    debounce(func, wait) {
      let timeout
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout)
          timeout = null
          func.apply(this, args)
        }
        clearTimeout(timeout)
        timeout = setTimeout(later, wait)
      }
    },
    
    // 节流方法，用于限制频繁操作
    throttle(func, wait) {
      let inThrottle
      return function(...args) {
        if (!inThrottle) {
          func.apply(this, args)
          inThrottle = true
          setTimeout(() => inThrottle = false, wait)
        }
      }
    },
    
    showBtachQuery() {
      this.listQuery.order_num_string = ''
      this.listQuery.out_trade_no_string = ''
      this.btach_query_visible = true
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

    async postSupNotice() {
      const out_trade_nos = this.multipleSelection.map((item) => item.out_trade_no)
      for (let i = 0; i < out_trade_nos.length; i++) {
        const res = await postSupNoticeApi({ out_trade_no: out_trade_nos[i] })
        if (res.msg) {
          this.$notify({
            title: '补偿结果',
            message: res.msg
          })
        } else {
          this.$notify({
            title: '补偿失败',
            message: res.msg
          })
        }
      }
    },

    dealSupNotice() {
      if (this.multipleSelection.length <= 0) {
        this.$message('请选择需要通知的订单')
        return false
      }
      this.$confirm('此操作将补偿上游通知失败的订单, 是否继续?', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.postSupNotice()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消'
        })
      })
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
        order_num_string: '',
        out_trade_no_string: '',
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
      this.listQuery.created_at = this.initCreateAt

      this.getList()
    },

    async getConfig() {
      const res = await fetchConfig(this.listQuery)
      this.statusList = res.data.status_list
      this.supplier_resp_error_list = res.data.supplier_resp_error_list
      this.dongjie_status_list = res.data.dongjie_status_list
      this.passageway_list = res.data.passageway_list
      this.passageway_type_list = res.data.passageway_type_list
      this.initCreateAt = res.data.initCreateAt
      this.listQuery.created_at = this.initCreateAt
      this.mch_list = res.data.mch_list
    },
    
    // 通用金额格式化方法
    formatAmountInput(value) {
      // 只允许数字和一个小数点
      const cleanValue = value.replace(/[^\d.]/g, '')
      // 确保只有一个小数点
      const parts = cleanValue.split('.')
      if (parts.length > 2) {
        return parts[0] + '.' + parts.slice(1).join('')
      }
      // 限制小数点后最多2位
      if (parts.length === 2 && parts[1].length > 2) {
        return parts[0] + '.' + parts[1].substring(0, 2)
      }
      return cleanValue
    },
    
    // 处理最小金额输入 - 使用节流优化
    handleMinAmountInput: function(value) {
      return this.throttle(() => {
        this.listQuery.min_amount = this.formatAmountInput(value)
      }, 200)()
    },
    
    // 处理最大金额输入 - 使用节流优化
    handleMaxAmountInput: function(value) {
      return this.throttle(() => {
        this.listQuery.max_amount = this.formatAmountInput(value)
      }, 200)()
    },
    
    // 处理键盘输入，只允许数字、小数点和退格键
    handleNumberKeypress(event) {
      const char = String.fromCharCode(event.which)
      if (!/[0-9.]/.test(char) && event.which !== 8 && event.which !== 46) {
        event.preventDefault()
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
    // 使用防抖优化 getList 方法
    getList: function() {
      return this.debounce(this._getListInternal, 300)()
    },
    
    async _getListInternal() {
      try {
        // 避免重复请求
        if (this.listLoading) {
          return
        }
        
        this.listLoading = true
        
        // 使用 Promise.race 实现超时控制
        const timeoutPromise = new Promise((_, reject) => {
          setTimeout(() => reject(new Error('请求超时')), 30000)
        })
        
        const res = await Promise.race([
          fetchList(this.listQuery),
          timeoutPromise
        ])
        
        this.listLoading = false
        this.btach_query_visible = false
        
        // 优化数据处理，减少不必要的响应式更新
        this.$nextTick(() => {
          this.tableData = res.data.data || []
          if (res.data.total) {
            this.total = res.data.total || 0
            this.listQuery.page = res.data.current_page
            this.listQuery.limit = res.data.per_page
          } else {
            this.dealGetgetCountInfo('total')
          }
        })
        
      } catch (error) {
        this.listLoading = false
        console.error('获取列表数据失败:', error)
        
        // 优化错误提示
        const errorMsg = error.message === '请求超时' ? '请求超时，请重试' : '获取数据失败，请重试'
        this.$message.error(errorMsg)
      }
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.amount-display {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.numeric-amount {
  font-weight: bold;
  margin-bottom: 2px;
}

.chinese-amount {
  font-size: 11px;
  color: #FF0000;
  font-weight: bold;
  white-space: nowrap;
}

.chinese-amount-inline {
  font-size: 12px;
  color: #FF0000;
  font-weight: bold;
  margin-left: 5px;
}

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
