<template>
  <div class="app-container">
    <div>
      <div v-if="google_bind_at">
        <h2>您已经完成谷歌绑定 绑定时间:{{ formatTimezoneTime(google_bind_at) }}</h2>
      </div>
      <div v-else>
        <div>请用谷歌验证器扫描二维码完成完成绑定</div>
        <img
          v-if="qrcode_url"
          :src="qrcode_url"
          alt=""
          class="img"
        >
        <div v-if="!qrcode_url" class="loading" />
        <div />
        <el-input v-model="code" placeholder="请输入验证码完成绑定">
          <template slot="prepend">验证码</template>
        </el-input>
        <br>
        <br>
        <el-button type="success" @click="bindAction">提交</el-button>
      </div>
    </div>
  </div>
</template>

<script>

import { bindInfo, bind } from '@/api/google_code'
import { fetchList } from '@/api/order'
import { Message, MessageBox } from 'element-ui'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Guide',
  mixins: [timezoneMixin],
  data() {
    return {
      google_bind_at: null,
      qrcode_url: null,
      code: ''
    }
  },
  mounted() {
    this.getQrCode()
  },
  methods: {

    async getQrCode() {
      const res = await bindInfo()
      if (res.data.google_bind_at) {
        this.google_bind_at = res.data.google_bind_at
      } else {
        this.qrcode_url = res.data.qrcode_url
      }
    },
    async bindAction() {
      const res = await bind({ code: this.code })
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
  display: flex;
  justify-content: center;
  align-items: center;

  .img {
    display: block;
    margin: 20px auto;
  }

  .loading {
    width: 200px;
    height: 200px;
  }
}
</style>
