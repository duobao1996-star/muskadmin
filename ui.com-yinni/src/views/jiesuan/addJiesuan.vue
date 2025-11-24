<template>
  <div>
    <el-dialog
      title="申请结算"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
      :visible.sync="dialogAddVisible"
      width="30%"
    >
      <h3 class="text">汇率实时更新，请先咨询客服后，再提交申请!</h3>
      <h3 class="text">汇率实时更新，请先咨询客服后，再提交申请!</h3>
      <h3 class="text">汇率实时更新，请先咨询客服后，再提交申请!</h3>
      <!--      <div class="show-money" style="display: flex;align-items: center;justify-content: space-between"><div>-->
      <!--                                                                                                         当前汇率: <span class="text">{{ addForm.exchange_rate }}</span>-->
      <!--                                                                                                       </div>-->
      <!--        <el-button type="primary" round @click="refresh()">刷新</el-button>-->

      <!--      </div>-->
      <div class="show-money">当前可提现金额: <span class="text">{{ userInfo.money }}</span></div>
      <div class="show-money">最小提现金额: <span>{{ userInfo.min_withdraw_number }}</span></div>
      <el-form ref="form" :model="addForm" label-width="80px" :rules="rules" autocomplete="off">

        <el-form-item label="提现金额" label-width="100px" prop="money">
          <el-input v-model="addForm.money" />
        </el-form-item>

        <el-form-item label="地址" label-width="100px" prop="address">

          <el-select v-model="addForm.address" placeholder="请选择地址" style="width: 100%">
            <el-option
              v-for="item in (initAddress || '').split('\n')"
              :key="item"
              :label="item"
              :value="item"
            />
          </el-select>
          <div>
            <span v-if="!initAddress" style="color: red">请提前绑定下发地址</span>
            <span v-else style="color: red">如果您的下发地址发生变化。请联系客服重置后，再次绑定！</span>
          </div>
        </el-form-item>

        <el-form-item label="支付密码" label-width="100px" prop="password">
          <el-input v-model="addForm.password" show-password />
        </el-form-item>
        <el-form-item label="谷歌验证码" label-width="100px" prop="code">
          <el-input v-model="addForm.code" />
        </el-form-item>
      </el-form>
      <el-button @click="dialogAddVisible = false">取 消</el-button>
      <el-button
        v-if="addForm.money >= userInfo.min_withdraw_number"
        type="primary"
        :loading="loading"
        @click="onSubmitAdd"
      >确 定
      </el-button>
    </el-dialog>
  </div>

</template>

<script>
import { getInfo } from '@/api/user'
import { withdrawAdd } from '@/api/money'
import { Message } from 'element-ui'
import { fetchList as fetchConfig } from '@/api/config'

const CryptoJS = require('crypto-js')

export default {
  name: 'AddJiesuan',
  data() {
    return {
      dialogAddVisible: false,
      loading: false,
      userInfo: {
        mch: {},
        money: ''
      },
      initAddress: '',
      addForm: {
        exchange_rate: '',
        password: '',
        address: '',
        money: '',
        code: ''
      },
      rules: {
        code: [
          { required: true, message: '请输入谷歌验证码', trigger: 'blur' },
          { min: 6, max: 6, message: '谷歌验证码错误', trigger: 'blur' }
        ],
        address: [
          { required: true, message: '请输入地址', trigger: 'blur' }
        ],
        money: [
          { required: true, message: '请输入结算金额', trigger: 'blur' }
        ],
        password: [
          { required: true, message: '请输入支付密码', trigger: 'blur' }
        ]
      }
    }
  },
  mounted() {
    this.reSetForm()
    this.refresh()
  },
  methods: {
    refresh() {
      this.getUserInfo()
      this.getConfig()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.addForm.exchange_rate = res.data.exchange_rate
    },
    reSetForm(address) {
      this.addForm.money = ''
      this.addForm.password = ''
      this.addForm.code = ''
      this.addForm.address = ''
      this.initAddress = address
    },
    generateMD5Signature(data) {
      const dataStr = JSON.stringify(data) // 将数据转为字符串
      // 生成 MD5 哈希值
      return CryptoJS.MD5(CryptoJS.MD5(dataStr).toString(CryptoJS.enc.Base64)).toString(CryptoJS.enc.Base64)
    },
    showAdd() {
      this.dialogAddVisible = true
    },
    async getUserInfo() {
      const res = await getInfo()
      this.userInfo = res.data.mch
    },
    async onSubmitAdd() {
      this.$refs.form.validate(async valid => {
        if (valid) {
          this.addForm.time = Math.floor(Date.now() / 1000)
          this.addForm.sign = this.generateMD5Signature(this.addForm)

          this.loading = true
          setTimeout(() => {
            this.loading = false
          }, 60000)
          const res = await withdrawAdd(this.addForm)

          const option = {
            message: res.msg,
            type: 'success',
            duration: 5 * 1000
          }
          if (res.data.code === 20000) {
            option.type = 'error'
          }
          this.$emit('refreshList')
          this.dialogAddVisible = false
          Message(option)
        } else {
          // this.$message.error('表单验证失败');
          return false
        }
      })
    }
  }
}
</script>

<style scoped>
.show-money {
  margin-bottom: 20px;
}

.text {
  color: red;
  font-weight: 800;
}
</style>
