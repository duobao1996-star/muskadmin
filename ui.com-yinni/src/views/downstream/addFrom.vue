<template>
  <div>
    <!--      添加商户-->
    <el-dialog
      top="5vh"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      width="70%"
    >
      <div v-if="addForm.id > 0">
        <el-button
          v-if="roles.includes('admin') ||roles.includes('daili') "
          type="danger"
          @click="dealInitPass('login')"
        >登录密码初始化
        </el-button>
        <el-button v-if="roles.includes('admin') ||roles.includes('daili') " type="danger" @click="dealInitPass('pay')">
          支付密码初始化
        </el-button>
        <el-button v-if="roles.includes('admin') ||roles.includes('daili') " type="danger" @click="dealInitGoogle()">
          谷歌验证重绑
        </el-button>

        <el-button
          v-if="roles.includes('admin') ||roles.includes('daili') "
          type="danger"
          @click="dealInitKey()"
        >密钥重置
        </el-button>
        <hr>
      </div>
      <el-form ref="form" :model="addForm" label-width="100px">

        <el-row v-if="is_admin" :gutter="20">
          <el-col :span="8">
            <el-form-item label="用户角色">
              <el-radio v-model="addForm.role" label="mch" ::disabled="addForm.id>0">商户</el-radio>
              <el-radio v-if="!roles.includes('mch')" v-model="addForm.role" label="daili" :disabled="addForm.id>0">
                代理
              </el-radio>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row v-if="is_admin && addForm.role =='mch'" :gutter="20">
          <el-col :span="8">
            <el-form-item label="代理Id">
              <el-select v-model="addForm.daili_id" placeholder="代理商">
                <el-option
                  v-for="item in dailiList"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                >
                  <span style="float: left">{{ item.name }}</span>
                  <span style="float: right; color: #8492a6; font-size: 13px">{{ item.id }}</span>
                </el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col v-if="addForm.daili_id && !roles.includes('mch')" :span="8">
            <el-form-item label="代理">
              <el-input v-model="addForm.daili_id" :readonly="addForm.daili_id>0" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col v-if="addForm.id > 0" :span="6">
            <el-form-item label="商户Id">
              <el-input v-model="addForm.id" :readonly="addForm.id>0" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="名称">
              <el-input v-model.trim="addForm.name" />
            </el-form-item>
          </el-col>

          <el-col :span="6">
            <el-form-item label="最小提现金额">
              <el-input v-model="addForm.min_withdraw_number" />
            </el-form-item>
          </el-col>
          <el-col v-if="addForm.role =='mch'" :span="6">
            <el-form-item label="代付预警">
              <el-input v-model="addForm.pay_intercept_amount" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="6">
            <el-form-item label="代付通知确认人数">
              <el-input v-model.trim="addForm.daifu_queren_times" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row v-if="addForm.id >0" :gutter="20">
          <el-col :span="6">
            <el-form-item label="交易状态">
              <el-radio v-model="addForm.status" :label="1">开启</el-radio>
              <el-radio v-model="addForm.status" :label="2" class="text-red">禁止下单</el-radio>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="登录控制">
              <el-radio v-model="addForm.login_status" :label="1">正常</el-radio>
              <el-radio v-model="addForm.login_status" :label="2" class="text-red">禁止登录</el-radio>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="本金控制">
              <el-radio v-model="addForm.money_status" :label="1">正常</el-radio>
              <el-radio v-model="addForm.money_status" :label="2" class="text-red">禁止提现</el-radio>
            </el-form-item>
          </el-col>
          <el-col v-if="addForm.role=='daili'" :span="6">
            <el-form-item label="代理控制">
              <el-radio v-model="addForm.daili_status" :label="1">正常</el-radio>
              <el-radio v-model="addForm.daili_status" :label="2" class="text-red">停止代理</el-radio>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="10">
            <el-form-item label="Email">
              <el-input v-model="addForm.email" />
            </el-form-item>

          </el-col>
          <el-col :span="10">
            <el-form-item label="电话">
              <el-input v-model="addForm.phone" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="10">
            <el-form-item label="代付风控一分钟笔数">
              <el-input v-model="addForm.daifu_fengkong_number" />
            </el-form-item>

          </el-col>
          <el-col :span="10">
            <el-form-item label="代付风控一分钟金额">
              <el-input v-model="addForm.daifu_fengkong_money" />
              <div v-if="daifuFengkongMoneyChinese" class="chinese-amount-display">
                <span class="amount-chinese">{{ daifuFengkongMoneyChinese }}</span>
              </div>
            </el-form-item>
          </el-col>
        </el-row>

        <!--        <el-row :gutter="20">-->
        <!--          <el-col :span="8">-->
        <!--            <el-form-item label="代收回调地址">-->
        <!--              <el-input v-model="addForm.daishou_backurl" />-->
        <!--            </el-form-item>-->

        <!--          </el-col>-->
        <!--          <el-col :span="8">-->
        <!--            <el-form-item label="代付回调地址">-->
        <!--              <el-input v-model="addForm.daifu_backurl" />-->
        <!--            </el-form-item>-->
        <!--          </el-col>-->
        <!--        </el-row>-->

        <el-row :gutter="20">
          <el-col :span="10">
            <el-form-item label="登录IP白名单">
              <el-input
                v-model="addForm.allow_ip"
                :rows="5"
                type="textarea"
              />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item label="接口IP白名单">
              <el-input
                v-model="addForm.api_allow_ip"
                :rows="5"
                type="textarea"
              />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="下发地址">
          <el-input v-model="addForm.wallet_address" type="textarea" :rows="5" />
        </el-form-item>
        <el-form-item v-if="roles.includes('admin')" label="备注">
          <el-input v-model="addForm.remark" />
        </el-form-item>
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item v-if="roles.includes('admin') ||roles.includes('daili') " label="管理员密码">
              <el-input v-model="addForm.admin_password" show-password />
            </el-form-item>

          </el-col>
          <el-col :span="8">

            <el-form-item v-if="roles.includes('admin')" label="谷歌验证码">
              <el-input v-model="addForm.google_code" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item v-if="!addForm.id" label="初始密码">
              新增用户初始密码qq123456
            </el-form-item>
          </el-col>
        </el-row>

      </el-form>

      <el-button @click="dialogAddVisible = false">取 消</el-button>
      <el-button v-if="roles.includes('admin')" type="primary" @click="onSubmitAdd">确 定
      </el-button>
    </el-dialog>
  </div>

</template>

<script>

import { add, InitGoogle, initPass, postInitKey } from '@/api/shanghu'
import { Message } from 'element-ui'
import { mapGetters } from 'vuex'
import { fetchList as fetchConfig } from '@/api/config'
import { formatAmountToChinese } from '@/utils/amount'

export default {
  name: 'AddForm',
  data() {
    return {
      is_admin: false,
      dialogTitle: '添加用户',
      dailiList: [],
      dialogAddVisible: false,
      addForm: {
        daili_id: null,
        pay_intercept_amount: null,
        name: '',
        role: 'mch',
        refereeid: '',
        email: '',
        phone: '',
        qq: '',
        weixin: '',
        admin_password: '',
        remark: '',
        channel_rate: '',
        allow_ip: '',
        daili_daishou_rate: '0.005',
        daili_daifu_rate: '0.003',
        daili_mch_daishou_rate: '0.008',
        daili_mch_daifu_rate: '0.005',
        google_code: ''
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ]),
    // 代付风控一分钟金额的中文显示
    daifuFengkongMoneyChinese() {
      return formatAmountToChinese(this.addForm.daifu_fengkong_money)
    }
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
    this.getConfig()
  },
  methods: {
    async getConfig() {
      const res = await fetchConfig()
      this.dailiList = res.data.daili_list
    },

    async dealPostInitKey() {
      const res = await postInitKey(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },
    async postInitGoogle() {
      const res = await InitGoogle(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },

    dealInitGoogle() {
      const message = '此操作将解除商户谷歌验证器绑定，您确定要执行吗?请输入管理密码'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then((value) => {
        this.addForm.admin_password = value.value
        this.postInitGoogle()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    dealInitKey() {
      const message = '此操作重新设置密钥，商户在其后台查看密钥'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then((value) => {
        console.log(value)
        console.log(value)
        console.log(value)
        this.addForm.admin_password = value.value
        this.dealPostInitKey()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },

    dealInitPass(type) {
      let message = '此操作初始化用户的登录密码。密码为qq123456?'

      if (type === 'pay') {
        message = '此操作初始化用户的支付密码。密码为qq123456?'
      }

      this.$confirm(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.postInitPass(type)
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    async postInitPass(type) {
      this.addForm.type = type
      const res = await initPass(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },
    formReSet() {
      this.addForm = {
        name: '',
        refereeid: '',
        email: '',
        phone: '',
        role: 'mch',
        qq: '',
        weixin: '',
        admin_password: '',
        remark: '',
        channel_rate: '',
        allow_ip: '',
        daili_daishou_rate: '0.005',
        daili_daifu_rate: '0.003',
        daili_mch_daishou_rate: '0.008',
        daili_mch_daifu_rate: '0.005',
        pay_intercept_amount: null
      }
    },
    async onSubmitAdd() {
      const res = await add(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }

      this.dialogAddVisible = false
      Message(option)
      this.$emit('actionSuccess', 1)
    }
  }
}
</script>

<style scoped>
.text-red {
  color: red;
}

.chinese-amount-display {
  margin-top: 5px;
  padding: 5px 8px;
  background-color: #f0f9ff;
  border: 1px solid #e0f2fe;
  border-radius: 4px;
  font-size: 12px;
}

.amount-chinese {
  color: #059669;
  font-weight: 600;
}
</style>
