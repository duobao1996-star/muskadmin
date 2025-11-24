<template>
  <div class="app-container">
    <div class="box">
      <div class="tip">
        默认支付密码与登录密码相同
      </div>
      <el-input placeholder="请输入原支付密码" v-model="form.old_password" show-password>
        <template slot="prepend">原支付密码:</template>
      </el-input>
      <br>
      <br>
      <el-input placeholder="请输入新支付密码:" v-model="form.password" show-password>
        <template slot="prepend">新支付密码:</template>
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
        "type":"pay"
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
          "type":"pay"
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

<style  lang="scss" scoped>
.app-container{
  display: flex;
  justify-content: center;
  align-items: center;
  .box{
    width: 350px;
  }
  .tip{
    margin-top: 5px;
    font-size: 12px;
    color: red;

  }
}
</style>
