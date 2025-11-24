<template>
  <el-form ref="form" :model="user" :rules="rules" class="from" label-position="right" label-width="200px">
    <el-form-item label="原始密码" prop="old_password">
      <el-input v-model="user.old_password" />
    </el-form-item>
    <el-form-item label="新密码" prop="new_password">
      <el-input v-model="user.new_password" />
    </el-form-item>
    <el-form-item label="确认密码" prop="re_new_password">
      <el-input v-model="user.re_new_password" />
    </el-form-item>

    <el-form-item>
      <el-button type="primary" @click.native.prevent="Submit">修改提交</el-button>
      <el-button>取消</el-button>
    </el-form-item>
  </el-form>
</template>
<script>
import { reSetPassWord } from '@/api/user'
import { Message } from 'element-ui'

export default {
  name: 'Password',
  data() {
    return {
      user: {
        old_password: '',
        new_password: '',
        re_new_password: ''
      },
      rules: {
        old_password: [{ required: true, trigger: 'blur', message: '请输入原始密码' }],
        new_password: [{ required: true, trigger: 'blur', message: '请输入密码' }],
        re_new_password: [{ required: true, trigger: 'blur', message: '请输入确认密码' }]
      }
    }
  },
  methods: {
    reSetUser() {
      this.user = {
        old_password: '',
        new_password: '',
        re_new_password: ''
      }
    },
    Submit() {
      this.$refs['form'].validate((valid) => {
        if (valid) {
          if (this.user.new_password !== this.user.re_new_password) {
            Message({
              // message: res.message || 'Error',
              message: '确认密码错误',
              type: 'error',
              duration: 5 * 1000
            })
            return false
          }
          reSetPassWord(this.user).then((res) => {
            this.reSetUser()
            this.$notify({
              title: 'Success',
              message: res.msg,
              type: 'success',
              duration: 2000
            })
          })
        } else {
          console.log('error submit!!')
          return false
        }
      })
    }
  }
}
</script>

<style scoped>
.from {
  max-width: 500px;
  margin: 20px auto;
}
</style>
