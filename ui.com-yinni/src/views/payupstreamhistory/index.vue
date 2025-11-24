<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-input v-model="listQuery.out_trade_no" clearable placeholder="平台订单号" />
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-input v-model="listQuery.order_num" clearable placeholder="商户订单号" />
      </el-col>
      <el-col v-if="roles.includes('admin') || roles.includes('kefu')" :span="4" :xs="{span: 12, offset: 0}">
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
        <el-select v-model="listQuery.status" class="my_select" placeholder="订单状态" clearable>
          <el-option
            v-for="item in statusList"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.bank_number" class="my_select" placeholder="支付类型" clearable>
          <el-option
            v-for="item in bankNumberList"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="4" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.interceptStatus" class="my_select" placeholder="拦截状态" clearable>
          <el-option
            v-for="item in interceptList.filter(item => item.label !== '全部')"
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
          end-placeholder="下单结束日期"
          format="yyyy-MM-dd HH:mm:ss"
          range-separator="至"
          start-placeholder="下单开始日期"
          type="datetimerange"
          value-format="yyyy-MM-dd HH:mm:ss"
        />
      </el-col>
      <el-col :span="6" :xs="{span: 24, offset: 0}">
        <el-date-picker
          v-model="listQuery.pay_at"
          end-placeholder="付款结束日期"
          format="yyyy-MM-dd HH:mm:ss"
          range-separator="至"
          start-placeholder="付款开始日期"
          type="datetimerange"
          value-format="yyyy-MM-dd HH:mm:ss"
        />
      </el-col>
      <el-col v-if="roles.includes('admin') || roles.includes('kefu')" :span="2" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.pay_way_id" clearable placeholder="通道" class="my_select">
          <el-option
            v-for="item in payway_list"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col v-if="roles.includes('admin') || roles.includes('kefu')" :span="2" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.supplier_resp_error" clearable placeholder="下单状态" class="my_select">
          <el-option
            v-for="item in supplier_resp_error_list.filter(item => item.label !== '全部')"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="8" :xs="{span: 12, offset: 0}">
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
          <el-button size="mini" type="primary" @click="getList">查询</el-button>
          <el-button size="mini" type="primary" @click="reSet">重置</el-button>
          <el-button v-if="roles.includes('admin') || roles.includes('mch')" size="mini" type="success" @click="dealEexport">导出</el-button>
          <el-button type="warning" size="mini" @click="getCountInfo()">汇总</el-button>
        </div>
      </el-col>
    </el-row>

    <!--    统计区域-->
    <div style="margin: 5px 0;">
      <el-alert
        effect="dark"
        type="success"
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
          v-if="roles.includes('admin') || roles.includes('kefu')"
          type="selection"
          width="55"
        />
        <el-table-column
          label="序号"
          prop="id"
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
          v-if="roles.includes('admin') || roles.includes('kefu')"
          label="通道"
          prop="payway.name"
        />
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
          label="支付金额"
          prop="order_fee"
        />
        <el-table-column
          label="总金额"
          prop="total_fee"
        />
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===-1">
              <el-button size="mini" type="danger">处理失败</el-button>
            </div>

            <div v-if="parseInt(scope.row.status) ===0">
              <el-button size="mini" type="info">待付款</el-button>
            </div>

            <div v-if="parseInt(scope.row.status) ===1">
              <el-button size="mini" type="info">支付中</el-button>
            </div>

            <div v-if="parseInt(scope.row.status) ===2">
              <el-button size="mini" type="primary">支付成功</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===3">
              <el-button size="mini" type="primary">处理成功</el-button>
            </div>
            <br>
            <div v-if="is_admin && parseInt(scope.row.supplier_notice_status) === -1">
              <el-button size="mini" type="success">通知失败未处理</el-button>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="bank_number"
          label="类型"
          width="100"
        />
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
              v-if="parseInt(scope.row.supplier_resp_error) === 2"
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
            <br>
            <el-button
              size="mini"
              ype="primary"
              @click="showEvidence(scope.row)"
            >凭证
            </el-button>
            <br>
            <br>

            <el-button
              v-if="scope.row.intercept_at && !scope.row.action_at && parseInt(scope.row.status) < 3"
              size="mini"
              type="primary"
              @click="handleIntercept(scope.row)"
            >拦截
            </el-button>

          </template>
        </el-table-column>
      </el-table>

      <pagination
        v-show="total>0"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :page-sizes="[20,30,50,100,200,500]"
        :total="total"
        @pagination="getList"
      />
    </template>

    <el-dialog
      :visible.sync="dialogVisible"
      top="5vh"
      title="订单详情"
      width="75%"
    >
      <div>
        <orderInfo ref="orderInfo" @refreshList="getList" />
      </div>
    </el-dialog>

    <intercept ref="intercept" />

    <!--  任务办理 -->
    <el-dialog id="completeDialog" title="支付凭证" :visible.sync="dialogshowEvidence" width="75%" top="5px">
      <div
        id="completeDiv"
        v-loading="loading"
        element-loading-text="拼命加载中"
      >
        <a v-if="evidenceUrl" :href="evidenceUrl" target="_blank">新窗口打开</a>

        <iframe
          v-if="evidenceUrl"
          ref="Iframe"
          :src="evidenceUrl"
          height="800px"
          width="100%"
        />
        <h2 v-else>{{ tipMessage }}</h2>
      </div>
    </el-dialog>

    <!--  任务办理 -->
    <el-dialog
      title="批量订单失败确认页面"
      :visible.sync="dialogpaction"
      width="85%"
      top="5px"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
    >
      <div>
        <h3 style="color: red">代付订单失败，将直接退款到商户余额,请谨慎确认订单状态</h3>
        <div v-if="showButton">
          <template>
            <el-popconfirm
              confirm-button-text="开始"
              cancel-button-text="取消"
              icon="el-icon-info"
              icon-color="red"
              title="请务必清楚当前操作带来的影响，才开始处理哦！"
              @confirm="sureDoFail"
              @onConfirm="sureDoFail"
            >
              <el-button slot="reference" type="danger">开始处理</el-button>
            </el-popconfirm>
          </template>
        </div>
        <div v-else>
          请在进程结束关闭页面
        </div>
        <el-table
          :data="multipleSelection"
          style="width: 100%"
        >
          <el-table-column
            label="序号"
            prop="id"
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
            v-if="roles.includes('admin') || roles.includes('kefu')"
            label="通道"
            prop="payway.name"
          />
          <el-table-column
            label="单号"
            prop="out_trade_no"
            width="300"
          >
            <template slot-scope="scope">
              <div>
                <span>平台:{{ scope.row.out_trade_no }}</span>
              </div>
              <div>
                <span>商户:{{ scope.row.order_num }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column
            label="支付金额"
            prop="order_fee"
          />
          <el-table-column
            label="总金额"
            prop="total_fee"
          />
          <el-table-column label="状态">
            <template slot-scope="scope">
              <div v-if="parseInt(scope.row.status) ===-1">
                <el-button size="mini" type="danger">处理失败</el-button>
              </div>

              <div v-if="parseInt(scope.row.status) ===0">
                <el-button size="mini" type="info">待付款</el-button>
              </div>

              <div v-if="parseInt(scope.row.status) ===1">
                <el-button size="mini" type="info">支付中</el-button>
              </div>

              <div v-if="parseInt(scope.row.status) ===2">
                <el-button size="mini" type="primary">支付成功</el-button>
              </div>
              <div v-if="parseInt(scope.row.status) ===3">
                <el-button size="mini" type="primary">处理成功</el-button>
              </div>
              <br>
              <div v-if="is_admin && parseInt(scope.row.supplier_notice_status) === -1">
                <el-button size="mini" type="success">通知失败未处理</el-button>
              </div>
            </template>
          </el-table-column>
          <el-table-column
            prop="created_at"
            label="时间"
            width="250"
          >
            <template slot-scope="scope">
              <div>创建：{{ scope.row.created_at }}</div>
              <div>付款：{{ scope.row.pay_at }}</div>
              <div>通知：{{ scope.row.notice_at }}</div>
            </template>
          </el-table-column>

          <el-table-column label="进度">
            <template slot-scope="scope">
              <div v-if="scope.row.resMsg">{{ scope.row.resMsg }}</div>
              <div v-else>处理中</div>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </el-dialog>

  </div>
</template>

<script>
import { dealNotice, fetchList, getCount, OrderExport, postToFail, queryEvidence } from '@/api/payorderhistory'
import { fetchList as fetchConfig } from '@/api/config'

import Pagination from '@/components/Pagination'
import orderInfo from './orderInfo.vue'
import intercept from './intercept.vue'
import { mapGetters } from 'vuex'
import { Message } from 'element-ui'
import timezoneMixin from '@/mixins/timezone'

export default {
  components: { Pagination, orderInfo, intercept },
  mixins: [timezoneMixin],
  data() {
    return {
      showButton: true,
      dialogpaction: false,
      multipleSelection: [],
      loading: false,
      tipMessage: '正在查询',
      dialogshowEvidence: false,
      evidenceUrl: '',
      // evidenceUrl: 'https://api.winpay.site/payment/br/voucher.webapp?casOrdNo=A20241109232610006258zLiHcmYxk',
      // 支付状态,-2-订单过期,-1-支付失败,0-订单生成,1-支付中,2-支付成功,3-业务处理完成
      statusList: [],
      bankNumberList: [],
      initCreatedAt: [],
      interceptList: [],
      passageway_type_list: [],
      supplier_resp_error_list: [],
      payway_list: [],
      mch_list: [],
      password: 'qwer123456',
      dialogVisible: false,
      tableData: [],
      countObj: {},
      is_admin: false,
      total: 0,
      listLoading: false,
      freshTime: 0,
      timer: null,
      initCreateAt: '',
      listQuery: {
        supplier_resp_error: null,
        interceptStatus: null,
        mch_id: '',
        bank_number: '',
        order_num: '',
        out_trade_no: '',
        created_at: '',
        pay_at: '',
        history: 1,
        // 通道
        passageway_id: null,
        // 通道类型
        passageway_type_id: null,
        // 状态
        status: null,
        page: 1,
        limit: 20
      }
    }
  },
  beforeDestroy() {
    clearTimeout(this.timer)
    console.log('beforeDestroy')
  },
  beforeRouteLeave(to, from, next) {
    console.log('beforeRouteLeave')
    clearTimeout(this.timer)
    next()
  },
  destroyed() {
    clearTimeout(this.timer)
  },
  async created() {
    // const today = dayjs().startOf('day')
    // const tomorrow = dayjs().add(1, 'day')
    // // const dayjs = require('dayjs');
    // this.initCreateAt = [
    //   today.format('YYYY-MM-DD HH:mm:ss'),
    //   tomorrow.format('YYYY-MM-DD 00:00:00')
    // ]
    // this.listQuery.created_at = this.initCreateAt
    await this.getConfig()
    this.getList()
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },

  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {
    setRefresh() {
      this.$prompt('请输入刷新间隔(0为关闭)', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消'

      }).then(({ value }) => {
        this.freshTime = parseInt(value)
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
    dealPSuccess() {

    },

    async sureDoFail() {
      this.showButton = false
      for (let i = 0; i < this.multipleSelection.length; i++) {
        this.multipleSelection[i].resMsg = ''
        const res = await this.toFail(this.multipleSelection[i].id)
        this.multipleSelection[i].resMsg = res.msg
        this.multipleSelection[i].status = res.data.status
        this.$forceUpdate()
      }
    },

    // 订单转退回处理
    async toFail(id) {
      return postToFail({ id: id, password: this.password })
    },
    // 批量失败操作
    async dealPFailShow() {
      if (this.multipleSelection.length <= 0) {
        this.$message('请选择批量操作的订单')
        return false
      }
      for (let i = 0; i < this.multipleSelection.length; i++) {
        if (parseInt(this.multipleSelection[i].status) !== 1) {
          this.$message('请重新查询,确保所有订单都是支付中的状态')
          return false
        }
      }

      this.$prompt('你确定要执行代付订单退回操作?\n请输入管理员密码', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then((value) => {
        this.password = value.value

        this.dialogpaction = true
        this.showButton = true
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },

    iframeLoad() {
      this.$nextTick(() => {
        this.loading = true
        const iframe = this.$refs.Iframe
        if (iframe.attachEvent) { // IE
          iframe.attachEvent('onload', () => {
            this.loading = false
          })
        } else { // 非IE
          iframe.onload = () => {
            this.loading = false
          }
        }
      })
    },
    async queryEvidence(obj) {
      const res = await queryEvidence({ id: obj.id })

      this.evidenceUrl = res.data.evidence
      if (this.evidenceUrl) {
        this.iframeLoad()
      } else {
        this.tipMessage = '未找到凭证'
      }
    },
    // 看凭证
    showEvidence(obj) {
      this.dialogshowEvidence = true
      this.evidenceUrl = obj.evidence
      if (!this.evidenceUrl) {
        this.queryEvidence(obj)
      } else {
        this.iframeLoad()
      }
    },
    async postNotice() {
      const Ids = this.multipleSelection.map((item) => item.id)
      const IdsString = Ids.join(',')
      const res = await dealNotice({ ids: IdsString })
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
    handleIntercept(obj) {
      this.$nextTick(() => {
        this.$refs.intercept.drawer = true
        this.$refs.intercept.orderInfo = obj
        this.$refs.intercept.getInfo()
      })
    },
    reSet() {
      this.listQuery = {
        supplier_resp_error: null,
        mch_id: '',
        bank_number: null,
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

    async getConfig() {
      const res = await fetchConfig(this.listQuery)
      this.statusList = res.data.pay_status_list
      this.bankNumberList = res.data.bankNumberList
      this.payway_list = res.data.payway_list
      this.supplier_resp_error_list = res.data.supplier_resp_error_list
      this.passageway_type_list = res.data.passageway_type_list
      this.interceptList = res.data.intercept_list
      this.initCreateAt = res.data.initCreateAt
      this.listQuery.created_at = this.initCreateAt
      this.mch_list = res.data.mch_list
    },
    async getList() {
      this.listLoading = true

      setTimeout(() => {
        this.listLoading = false
      }, 3000)
      const res = await fetchList(this.listQuery)
      this.listLoading = false
      this.tableData = res.data.data
      // this.countObj = res.data.count
      this.total = res.data.total || 0
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
      this.getCountInfo()
    },

    async getCountInfo() {
      const res = await getCount(this.listQuery)
      this.countObj = res.data.count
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
