<template>
  <div class="app-container">
    <el-row class="row-bg" type="flex">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <div style="display: flex">
          <div v-if="parseInt(orderInfo.status) ===-2">
            <el-button size="mini" type="warning">订单过期</el-button>
          </div>
          <div v-if="parseInt(orderInfo.status) ===-1">
            <el-button size="mini" type="danger">支付失败</el-button>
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

          <div v-if="parseInt(orderInfo.dongjie_status) ===1">
            <el-button size="mini" type="warning">冻结</el-button>
          </div>
          <div v-if="parseInt(orderInfo.dongjie_status) ===2">
            <el-button size="mini" type="primary">解冻</el-button>
          </div>
        </div>
      </el-col>
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <div>
          <!--          冻结后只能去列表中操作-->
          <el-button v-if="is_admin && parseInt(orderInfo.dongjie_status) < 0" type="primary" @click="showDongjie">
            冻结操作
          </el-button>

          <el-button v-if="is_admin" type="success" @click="showSuppOrder">
            供应商下单信息
          </el-button>
          <el-button
            v-if="is_admin && parseInt(orderInfo.status) === 1"
            type="danger"
            @click="dialogFormVisible = true"
          >
            手动成功
          </el-button>
          <!--        v-if=" parseInt(orderInfo.status) === 2"-->

          <el-button v-if="parseInt(orderInfo.status) >= 2" type="success" @click="showNotice">
            下游通知
          </el-button>
          <el-button v-if="is_admin " type="danger" @click="showSuppNotice">
            上游通知
          </el-button>
        </div>

      </el-col>

    </el-row>
    <hr>
    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.mch.id" readonly>
          <template slot="prepend">
            <div class="key-name">商户Id
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="7" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.mch && orderInfo.mch.name" readonly>
          <template slot="prepend">
            <div class="key-name">商户
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="3" :xs="{span: 24, offset: 0}">
        <div v-if="orderInfo.mch && orderInfo.mch.daili_id > 0" style="color: red">代理商户:{{ orderInfo.mch.daili_id }}</div>
        <div v-else>普通商户</div>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.order_num" readonly>
          <template slot="prepend">
            <div class="key-name">商户订单号
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.out_trade_no" readonly>
          <template slot="prepend">
            <div class="key-name">平台订单号
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.passagewayType && orderInfo.passagewayType.name" readonly>
          <template slot="prepend">
            <div class="key-name">
              通道类型
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col v-if="is_admin" :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.passageway && orderInfo.passageway.name" readonly>
          <template slot="prepend">
            <div class="key-name">通道
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.currency" readonly>
          <template slot="prepend">
            <div class="key-name">
              货币
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.product_id" readonly>
          <template slot="prepend">
            <div class="key-name">产品Id
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>
    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.subject" readonly>
          <template slot="prepend">
            <div class="key-name">订单名称
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.detail" readonly>
          <template slot="prepend">
            <div class="key-name">订单详情
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>
    <el-row :gutter="20" class="item-line">
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.user_info_type" readonly>
          <template slot="prepend">
            <div class="key-name">证件类型
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.user_info_no" readonly>
          <template slot="prepend">
            <div class="key-name">证件号码
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.user_info_name" readonly>
          <template slot="prepend">
            <div class="key-name">姓名
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-divider content-position="left">费用</el-divider>

    <el-row :gutter="20" class="item-line">
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.total_fee" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">下单金额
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
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.supplier_cost_type_name" readonly>
          <template slot="prepend">
            <div class="key-name">通道收费方式
            </div>
          </template>
        </el-input>
      </el-col>

      <template v-if="orderInfo.supplier_cost_type === 1">
        <el-col :span="8" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.channel_rate" readonly>
            <template slot="prepend">
              <div class="key-name">通道费率
              </div>
            </template>
          </el-input>
        </el-col>

        <el-col :span="8" :xs="{span: 24, offset: 0}">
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
      </template>
      <template v-if="orderInfo.supplier_cost_type === 2">

        <el-col :span="8" :xs="{span: 24, offset: 0}">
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
      </template>

    </el-row>
    <div v-if="roles.includes('admin') ||roles.includes('daili') ">
      <el-row v-if="orderInfo.mch && orderInfo.mch.daili_id > 0" :gutter="20" class="item-line">
        <el-col :span="8" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.daili_rate" readonly>
            <template slot="prepend">
              <div class="key-name">代理费率
              </div>
            </template>
          </el-input>
        </el-col>
        <el-col :span="8" :xs="{span: 24, offset: 0}">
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
        <el-col :span="8" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.daili_income" class="important-text" readonly>
            <template slot="prepend">
              <div class="key-name">代理入账
              </div>
            </template>
          </el-input>
        </el-col>
      </el-row>

    </div>

    <el-row :gutter="20" class="item-line">
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.mch_cost_type_name" readonly>
          <template slot="prepend">
            <div class="key-name">商家收费方式
            </div>
          </template>
        </el-input>
      </el-col>
      <template v-if="orderInfo.mch_cost_type === 1">
        <el-col :span="8" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.mch_rate" readonly>
            <template slot="prepend">
              <div class="key-name">商户手续费率
              </div>
            </template>
          </el-input>
        </el-col>
      </template>

      <el-col :span="8" :xs="{span: 24, offset: 0}">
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
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.mch_income" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">商户入账
            </div>
          </template>
          <template slot="append">
            <div v-if="orderInfo.mch_income" class="chinese-amount">
              {{ formatAmountToChinese(orderInfo.mch_income) }}
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>
    <el-row v-if="is_admin" :gutter="20" class="item-line">
      <!--      <el-col :span="16" :xs="{span: 24, offset: 0}">-->
      <!--        <el-input v-model="orderInfo.profit_rate" readonly>-->
      <!--          <template slot="prepend">-->
      <!--            <div class="key-name">利润率-->
      <!--            </div>-->
      <!--          </template>-->
      <!--        </el-input>-->
      <!--      </el-col>-->
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.profit" class="important-text" readonly>
          <template slot="prepend">
            <div class="key-name">利润
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <!--    <div v-if="is_admin" style="margin: 5px 0; line-height: 25px">-->
    <!--      <div>代理商户：利润 = 代理手续费- 通道手续费</div>-->
    <!--      <div>普通商户：利润 = 商户手续费- 通道手续费</div>-->
    <!--    </div>-->

    <el-divider content-position="left">通知</el-divider>

    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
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
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.return_url" readonly>
          <template slot="prepend">
            <div class="key-name">跳转地址
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.spbill_create_ip" readonly>
          <template slot="prepend">
            <div class="key-name">商户终端Ip
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="12" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.mch_ip" readonly>
          <template slot="prepend">
            <div class="key-name">商户下单ip
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.order_at" readonly>
          <template slot="prepend">
            <div class="key-name">商户提交下单时间
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.created_at" readonly>
          <template slot="prepend">
            <div class="key-name">系统下单时间
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.pay_at" readonly>
          <template slot="prepend">
            <div class="key-name">支付时间
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="item-line">
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.notice_at" readonly>
          <template slot="prepend">
            <div class="key-name">最后通知
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.notice_times" readonly>
          <template slot="prepend">
            <div class="key-name">通知次数
            </div>
          </template>
        </el-input>
      </el-col>
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-input v-model="orderInfo.notice_res" readonly>
          <template slot="prepend">
            <div class="key-name">通知结果
            </div>
          </template>
        </el-input>
      </el-col>
    </el-row>
    <div v-if="orderInfo.dongjie_status >0">
      <el-divider content-position="left">冻结</el-divider>

      <el-row :gutter="20" class="item-line">
        <el-col :span="6" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.jiedong_at" readonly>
            <template slot="prepend">
              <div class="key-name">冻结时间
              </div>
            </template>
          </el-input>
        </el-col>
        <el-col :span="6" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.jiedong_at" readonly>
            <template slot="prepend">
              <div class="key-name">解冻时间
              </div>
            </template>
          </el-input>
        </el-col>
        <el-col :span="6" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.dongjie_mark" readonly>
            <template slot="prepend">
              <div class="key-name">冻结备注
              </div>
            </template>
          </el-input>
        </el-col>
        <el-col :span="6" :xs="{span: 24, offset: 0}">
          <el-input v-model="orderInfo.jiedong_mark" readonly>
            <template slot="prepend">
              <div class="key-name">解冻备注
              </div>
            </template>
          </el-input>
        </el-col>
      </el-row>
    </div>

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
    <Dongjie ref="Dongjie" @postOk="dongjieOk" />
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

@media(max-width: 768px) {
  .key-name {
    min-width: 50px;
  }

  ::v-deep .el-input-group__prepend {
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
import { fetchInfo, handNotice, handTopay } from '@/api/order'
import { Message } from 'element-ui'
import { mapGetters } from 'vuex'
import Notice from '@/views/upstream/notice.vue'
import SuppOrde from '@/views/upstream/supp.vue'
import SuppNotice from './suppnotice.vue'
import Dongjie from './dongjie.vue'
import { formatAmountToChinese } from '@/utils/amount'

export default {
  components: { Notice, SuppOrde, SuppNotice, Dongjie },

  data() {
    return {
      is_admin: false,

      orderInfo: {
        'id': 0,
        status: 0,
        mch: {},
        passagewayType: {},
        passageway: {}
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
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {
    // 使用全局工具函数
    formatAmountToChinese,
    // 上游通知展示
    showSuppNotice() {
      this.$refs.SuppNotice.drawer = true
      this.$refs.SuppNotice.orderInfo = this.orderInfo
      this.$refs.SuppNotice.getNotice()
    },
    async getInfo() {
      const res = await fetchInfo({ id: this.orderInfo.id })
      this.orderInfo = res.data
    },
    dongjieOk() {
      this.getInfo()
      this.$emit('refreshList')
    },
    // 冻结操作展示
    showDongjie() {
      this.$refs.Dongjie.drawer = true
      this.$refs.Dongjie.orderInfo = this.orderInfo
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
      } else {
        this.orderInfo.status = 3
      }

      Message(option)
    }
  }
}
</script>

