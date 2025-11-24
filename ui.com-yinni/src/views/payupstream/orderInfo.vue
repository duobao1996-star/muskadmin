<template>
  <div class="app-container">
    <el-row type="flex" class="row-bg">
      <el-col :xs="{span: 24, offset: 0}" :span="8">      <div>
        <div v-if="parseInt(orderInfo.status) ===-2">
          <el-button size="mini" type="warning">订单过期</el-button>
        </div>
        <div v-if="parseInt(orderInfo.status) ===-1">
          <el-button size="mini" type="danger">处理失败</el-button>
        </div>

        <div v-if="parseInt(orderInfo.status) ===0">
          <el-button size="mini" type="info">订单生成</el-button>
        </div>

        <div v-if="parseInt(orderInfo.status) ===1">
          <el-button size="mini" type="info">支付中</el-button>
        </div>

        <div v-if="parseInt(orderInfo.status) ===2">
          <el-button size="mini" type="primary">支付成功</el-button>
        </div>
        <div v-if="parseInt(orderInfo.status) ===3">
          <el-button size="mini" type="success">业务处理完成</el-button>
        </div>
      </div></el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="16">      <div>
        <el-button v-if=" is_admin " type="success" @click="showSuppOrder">
          供应商下单信息
        </el-button>

        <el-button v-if=" is_admin && parseInt(orderInfo.status) !== -1" type="primary" @click="handleToFail()">
          退回
        </el-button>

        <el-button v-if=" is_admin && parseInt(orderInfo.status) === 1" type="danger" @click="dialogFormVisible = true">
          手动成功
        </el-button>
        <!--        v-if=" parseInt(orderInfo.status) === 2"-->

        <el-button type="success" @click="showNotice">
          下游通知
        </el-button>
        <el-button v-if="is_admin " type="danger" @click="showSuppNotice">
          上游通知
        </el-button>
      </div></el-col>
    </el-row>

    <hr>
    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="mchId" readonly>
          <template slot="prepend">
            <div class="key-name">商户Id
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="7">
        <el-input v-model="mchName" readonly>
          <template slot="prepend">
            <div class="key-name">商户
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="3">
        <div v-if="hasDaili" style="color: red">代理商户:{{ orderInfo.mch.daili_id }}</div>
        <div v-else>普通商户</div>
      </el-col>
    </el-row>
    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="orderInfo.order_num" readonly>
          <template slot="prepend">
            <div class="key-name">商户订单号
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="orderInfo.out_trade_no" readonly>
          <template slot="prepend">
            <div class="key-name">平台订单号
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="orderInfo.currency" readonly>
          <template slot="prepend">
            <div class="key-name">
              货币
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="orderInfo.product_id" readonly>
          <template slot="prepend">
            <div class="key-name">产品Id
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-divider content-position="left">费用</el-divider>

    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.order_fee" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">代付金额
            </div>
          </template>
          <template slot="append">
            <div v-if="orderInfo.order_fee" class="chinese-amount">
              {{ formatAmountToChinese(orderInfo.order_fee) }}
            </div>
          </template>
        </el-input>
      </el-col>

    </el-row>
    <div v-if="roles.includes('admin') ||roles.includes('daili') ">
      <el-row :gutter="20" class="item-line">
        <el-col :xs="{span: 24, offset: 0}" :span="8" >
          <el-input v-model="orderInfo.channel_rate" readonly>
            <template slot="prepend">
              <div class="key-name">通道费率
              </div>
            </template>
          </el-input>
        </el-col>
        <el-col :xs="{span: 24, offset: 0}" :span="8" >
          <el-input v-model="orderInfo.channel_cost" readonly>
            <template slot="prepend">
              <div class="key-name">通道手续费
              </div>
            </template>
            <template slot="append">
              <div v-if="orderInfo.channel_cost" class="chinese-amount">
                {{ formatAmountToChinese(orderInfo.channel_cost) }}
              </div>
            </template>
          </el-input>
        </el-col>
      </el-row>
    </div>
    <el-row v-if="hasDaili" :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.daili_rate" readonly>
          <template slot="prepend">
            <div class="key-name">代理费率
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.daili_cost" readonly>
          <template slot="prepend">
            <div class="key-name">代理手续费
            </div>
          </template>
          <template slot="append">
            <div v-if="orderInfo.daili_cost" class="chinese-amount">
              {{ formatAmountToChinese(orderInfo.daili_cost) }}
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.daili_income" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">代理入账
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.mch_rate" readonly>
          <template slot="prepend">
            <div class="key-name">商户费率
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.mch_cost" readonly>
          <template slot="prepend">
            <div class="key-name">商户手续费
            </div>
          </template>
          <template slot="append">
            <div v-if="orderInfo.mch_cost" class="chinese-amount">
              {{ formatAmountToChinese(orderInfo.mch_cost) }}
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.total_fee" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">商户出账
            </div>
          </template>
          <template slot="append">
            <div v-if="orderInfo.total_fee" class="chinese-amount">
              {{ formatAmountToChinese(orderInfo.total_fee) }}
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>
    <el-row v-if="is_admin" :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="16">
        <el-input v-model="orderInfo.profit_rate" readonly>
          <template slot="prepend">
            <div class="key-name">利润率
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.profit" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">利润
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <div v-if="is_admin" style="margin: 5px 0; line-height: 25px">
      <div>代理商户：利润 =  代理手续费- 通道手续费</div>
      <div>普通商户：利润 =  商户手续费- 通道手续费</div>
    </div>

    <el-divider content-position="left">通知</el-divider>
    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="24">
        <el-input v-model="orderInfo.notify_url" readonly>
          <template slot="prepend">
            <div class="key-name">通知地址
            </div>
          </template>
          <!--          完成支付状态才能发通知-->
          <template v-if="is_admin " slot="append">
            <div style="color: red;font-weight: 600;cursor: pointer" @click="sendNotice()">
              模拟通知
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="orderInfo.spbill_create_ip" readonly>
          <template slot="prepend">
            <div class="key-name">商户终端Ip
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="12">
        <el-input v-model="orderInfo.mch_ip" readonly>
          <template slot="prepend">
            <div class="key-name">商户下单ip
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.order_at" readonly>
          <template slot="prepend">
            <div class="key-name">商户提交下单时间
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.created_at" readonly>
          <template slot="prepend">
            <div class="key-name">系统下单时间
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.pay_at" readonly>
          <template slot="prepend">
            <div class="key-name">支付时间
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.notice_at" readonly>
          <template slot="prepend">
            <div class="key-name">最后通知
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.notice_times" readonly>
          <template slot="prepend">
            <div class="key-name">通知次数
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :xs="{span: 24, offset: 0}" :span="8" >
        <el-input v-model="orderInfo.notice_res" readonly>
          <template slot="prepend">
            <div class="key-name">通知结果
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-dialog
      :append-to-body="true"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :visible.sync="dialogFormVisible"
      title="手动支付成功"
    >
      <el-form :model="form">
        <el-form-item label="管理员密码">
          <el-input v-model="form.password" autocomplete="off" show-password />
        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="form.remark" autocomplete="off" />
        </el-form-item>
      </el-form>
      <div slot="footer" class="dialog-footer">
        <el-button @click="dialogFormVisible = false">取 消</el-button>
        <el-button type="primary" @click="postChangeToPay()">确 定</el-button>
      </div>
    </el-dialog>
    <Notice ref="Notice" />
    <SuppOrde ref="SuppOrde" />
    <SuppNotice ref="SuppNotice" />
  </div>

</template>

<style lang="scss" scoped>

.item-line {
  margin-bottom: 5px
}


.key-name {
  min-width: 100px;
}

.chinese-amount {
  font-size: 12px;
  color: #67C23A;
  font-weight: bold;
  white-space: nowrap;
  padding: 0 5px;
}
@media(max-width: 768px){
  .key-name {
    min-width: 50px;
  }


  ::v-deep .el-input-group__prepend{
    padding: 0 10px;
  }
}

.important-text {
  ::v-deep .el-input__inner {
    font-weight: 650;
    color: #ff043d;
  }
}

.tip-text {
  ::v-deep .el-input__inner {
    font-weight: 650;
    color: #00ff2c;
  }
}

.action-line {
  display: flex;
  justify-content: space-between;
}
</style>
<script>
import { fetchInfo, handNotice, handTopay, postToFail } from '@/api/payorder'
import { Message } from 'element-ui'
import { mapGetters } from 'vuex'
import Notice from './notice.vue'
import SuppOrde from './supp.vue'
import SuppNotice from './suppnotice.vue'
import { formatAmountToChinese } from '@/utils/amount'

export default {
  components: { Notice, SuppOrde, SuppNotice },
  data() {
    return {
      is_admin: false,

      orderInfo: {
        'id': 0,
        status: 0,
        passagewayType: {},
        passageway: {},
        mch: {
          id: '',
          name: '',
          daili_id: 0
        }
      },
      form: {
        id: '',
        remark: '',
        password: ''
      },
      dialogFormVisible: false,
      dialogSuppVisible: false
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ]),
    mchId() {
      return this.orderInfo.mch ? this.orderInfo.mch.id : ''
    },
    mchName() {
      return this.orderInfo.mch ? this.orderInfo.mch.name : ''
    },
    hasDaili() {
      return this.orderInfo.mch && this.orderInfo.mch.daili_id > 0
    }
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {
    // 使用全局工具函数
    formatAmountToChinese,
    handleToFail() {
      this.$prompt('你确定要执行代付订单退回操作?\n请输入管理员密码', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then((value) => {
        // console.log(value)
        this.toFail(value.value)
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    // 订单转退回处理
    async toFail(password) {
      const res = await postToFail({ id: this.orderInfo.id, password })
      console.log(res)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.code !== 200) {
        option.type = 'error'
      } else {
        this.orderInfo.status = 2
      }

      this.dialogFormVisible = false
      setTimeout(() => {
        this.getInfo()
      }, 500)

      this.$emit('refreshList')
      Message(option)
    },

    async getInfo() {
      const res = await fetchInfo({ id: this.orderInfo.id })
      this.orderInfo = res.data
    },
    // 展示通知抽屉
    showSuppOrder() {
      this.$refs.SuppOrde.drawer = true
      this.$refs.SuppOrde.orderInfo = this.orderInfo
    },
    showNotice() {
      this.$refs.Notice.drawer = true
      this.$refs.Notice.orderInfo = this.orderInfo
      this.$refs.Notice.getNotice()
    },
    async postChangeToPay() {
      this.form.id = this.orderInfo.id

      const res = await handTopay({ ...this.form })
      console.log(res)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.code !== 200) {
        option.type = 'error'
      } else {
        this.orderInfo.status = 2
      }

      this.dialogFormVisible = false
      setTimeout(() => {
        this.getInfo()
      }, 500)

      this.$emit('refreshList')
      Message(option)
    },
    // 上游通知展示
    showSuppNotice() {
      this.$refs.SuppNotice.drawer = true
      this.$refs.SuppNotice.orderInfo = this.orderInfo
      this.$refs.SuppNotice.getNotice()
    },

    async sendNotice() {
      this.form.id = this.orderInfo.id
      const param = { id: this.orderInfo.id }
      const res = await handNotice(param)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.code !== 200) {
        option.type = 'error'
      }

      Message(option)
    }
  }
}
</script>

