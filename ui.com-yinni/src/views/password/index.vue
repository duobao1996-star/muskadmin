<template>
  <div class="app-container">
    <div class="box">

      <el-input placeholder="请输入原登录密码" v-model="form.old_password" show-password>
        <template slot="prepend">原登录密码:</template>
      </el-input>
      <br>
      <br>
      <el-input placeholder="请输入新登录密码:" v-model="form.password" show-password>
        <template slot="prepend">新登录密码:</template>
      </el-input>
      <br>
      <br>
      <el-input placeholder="确认新密码" v-model="form.password_confirm" show-password>
        <template slot="prepend">重复新密码:</template>
      </el-input>
      <br>
      <br>
      <el-button type="success" @click="submitPass">提交</el-button>

    </div>

  </div>
</template>

<script>
import { Message } from 'element-ui'
import { pwreset } from '@/api/password'

export default {
  name: 'Guide',
  data() {
    return {
      form:{
        "old_password":"",
        "password":"",
        "password_confirm":"",
        "type":"login"
      }

    }
  },
  mounted() {

  },
  methods: {
    reSetForm(){
      this.form = {
        "old_password":"",
        "password":"",
        "password_confirm":"",
        "type":"login"
      }
    },
     async submitPass(){
       const res = await pwreset({ ...this.form })

       if (res.code === 200) {
         this.reSetForm()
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

<style  lang="scss" scoped >
.app-container{
  display: flex;
  justify-content: center;
  align-items: center;
  .box{
    width: 350px;
  }
}
</style>
