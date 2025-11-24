<template>
  <div class="app-container">
    <div v-loading="loading" class="content">

      <el-form ref="form" :rules="rules" :model="form" label-width="80px">

        <el-form-item label="下发金额" prop="order_fee_org">
          <el-input v-model="form.order_fee_org" />
        </el-form-item>
        <el-form-item label="密码" prop="admin_password">
          <el-input v-model="form.admin_password" type="password" show-password />
        </el-form-item>
        <el-form-item label="谷歌验证" prop="google_code">
          <el-input v-model="form.google_code" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="bindAction()">提交下发</el-button>
        </el-form-item>
      </el-form>

      <br>
      <div>
        {{ postres }}
      </div>
    </div>
  </div>
</template>

<script>

import { daifuFormhand } from '@/api/daifuformhand'
import { Message, MessageBox } from 'element-ui'

export default {
  name: 'Guide',
  data() {
    return {
      loading: false,
      form: {
        order_fee_org: '',
        order_fee: '',
        google_code: '',
        admin_password: ''
      },
      postres: null,
      rules: {
        order_fee_org: [
          { required: true, message: '请输入下发金额', trigger: 'blur' }
        ],
        admin_password: [
          { required: true, message: '请输入管理员密码', trigger: 'blur' }
        ],
        google_code: [
          { required: true, message: '请输入谷歌验证码', trigger: 'blur' }
        ]
      }
    }
  },
  mounted() {

  },
  methods: {
    async bindAction() {
      this.$refs[`form`].validate((valid) => {
        if (valid) {
          this.dopost()
        } else {
          console.log('error submit!!')
          return false
        }
      })
    },
    async dopost() {
      this.loading = true
      this.form.order_fee = this.form.order_fee_org * 100
      const res = await daifuFormhand(this.form)
      this.loading = false
      this.postres = res
      this.google_bind_at = res.data.google_bind_at
      if (res.code === 200) {
        Message({
          // message: error.message,
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        })
      }
    }
  }
}
</script>

<style lang="scss" scoped>
.app-container {
  .content {
    width: 800px;
    margin: 0 auto;
  }
}
</style>
