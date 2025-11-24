<template>
  <div>
    <!--      添加商户-->
    <el-dialog
      top="5vh"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      title="修改审核"
      :visible.sync="dialogAddVisible"
      width="70%"
    >
      <el-form ref="form" :model="addForm" label-width="100px">
        <el-row v-if="is_admin" :gutter="20">
          <el-col :span="8">
            <el-form-item label="用户角色">
              <el-radio v-model="addForm.role" label="mch" ::disabled="addForm.id>0" disabled>商户</el-radio>
              <el-radio v-if="!roles.includes('mch')" v-model="addForm.role" label="daili" :disabled="true">
                代理
              </el-radio>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row v-if="is_admin && addForm.role =='mch'" :gutter="20">
          <el-col :span="8">
            <el-form-item label="代理Id">
              <el-select v-model="addForm.daili_id" placeholder="代理商" disabled>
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
              <el-input v-model="addForm.daili_id" disabled :readonly="addForm.daili_id>0" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col v-if="addForm.id > 0" :span="6">
            <el-form-item label="商户Id">
              <el-input v-model="addForm.id" disabled :readonly="addForm.id>0" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="名称">
              <el-input v-model.trim="addForm.name" disabled />
            </el-form-item>
          </el-col>

          <el-col :span="6">
            <el-form-item label="最小提现金额">
              <el-input v-model="addForm.min_withdraw_number" disabled />
            </el-form-item>
          </el-col>
          <el-col v-if="addForm.role =='mch'" :span="6">
            <el-form-item label="代付预警">
              <el-input v-model="addForm.pay_intercept_amount" disabled />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row v-if="addForm.id >0" :gutter="20">
          <el-col :span="6">
            <el-form-item label="交易状态">
              <el-radio v-model="addForm.status" :label="1" disabled>开启</el-radio>
              <el-radio v-model="addForm.status" :label="2" class="text-red" disabled>禁止下单</el-radio>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="登录控制">
              <el-radio v-model="addForm.login_status" :label="1" disabled>正常</el-radio>
              <el-radio v-model="addForm.login_status" :label="2" class="text-red" disabled>禁止登录</el-radio>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="本金控制">
              <el-radio v-model="addForm.money_status" :label="1" disabled>正常</el-radio>
              <el-radio v-model="addForm.money_status" :label="2" class="text-red" disabled>禁止提现</el-radio>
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
              <el-input v-model="addForm.email" disabled />
            </el-form-item>

          </el-col>
          <el-col :span="10">
            <el-form-item label="电话">
              <el-input v-model="addForm.phone" disabled />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="10">
            <el-form-item label="代付风控一分钟笔数">
              <el-input v-model="addForm.daifu_fengkong_number" disabled />
            </el-form-item>

          </el-col>
          <el-col :span="10">
            <el-form-item label="代付风控一分钟金额">
              <el-input v-model="addForm.daifu_fengkong_money" disabled />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="10">
            <el-form-item label="登录IP白名单">
              <el-input
                v-model="addForm.allow_ip"
                disabled
                :rows="4"
                type="textarea"
              />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item label="接口IP白名单">
              <el-input
                v-model="addForm.api_allow_ip"
                disabled
                :rows="4"
                type="textarea"
              />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="下发地址">
          <el-input v-model="addForm.wallet_address" disabled type="textarea" :rows="4" />
        </el-form-item>
        <el-form-item v-if="roles.includes('admin')" label="备注">
          <el-input v-model="addForm.remark" disabled />
        </el-form-item>
        <hr>
        <el-form-item v-if="roles.includes('admin')" label="审核意见">
          <el-input v-model="postParma.reject_remark" />
        </el-form-item>

        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item v-if="roles.includes('admin')" label="管理员密码">
              <el-input v-model="postParma.admin_password" show-password />
            </el-form-item>
          </el-col>
          <el-col :span="8">

            <el-form-item v-if="roles.includes('admin')" label="谷歌验证码">
              <el-input v-model="postParma.google_code" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item v-if="!addForm.id" label="初始密码">
              新增用户初始密码qq123456
            </el-form-item>
          </el-col>
        </el-row>

      </el-form>

      <div slot="footer" class="dialog-footer">
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="logStatus === 1" type="danger" @click="delReject">驳回
        </el-button>
        <el-button v-if="logStatus === 1" type="primary" @click="delPass">通过
        </el-button>
      </div>
    </el-dialog>
  </div>

</template>

<script>

import { add, passEditLog, rejectEditLog } from '@/api/mch_edit_log'
import { Message } from 'element-ui'
import { mapGetters } from 'vuex'
import { fetchList as fetchConfig } from '@/api/config'

export default {
  name: 'AddForm',
  data() {
    return {
      is_admin: false,
      dialogTitle: '添加用户',
      dailiList: [],
      dialogAddVisible: false,
      logStatus: 1,
      postParma: {
        id: 0,
        reject_remark: '',
        admin_password: '',
        google_code: ''
      },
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
    ])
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
    async delPass() {
      const res = await passEditLog(this.postParma)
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
    },

    async delReject() {
      const res = await rejectEditLog(this.postParma)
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
</style>
