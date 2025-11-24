
<template>
  <div>
    <el-dialog
      title="打款"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
      :visible.sync="dialogPayVisible"
      width="50%"
    >

      <el-form ref="form" :model="addPayForm" label-width="80px">
        <el-form-item label="上传凭证" label-width="100px">
          <el-upload
            class="avatar-uploader"
            :action="postUrl"
            name="image[]"
            :headers="headers"
            :show-file-list="false"
            :on-success="handleAvatarSuccess"
            :before-upload="beforeAvatarUpload"
          >
            <img v-if="imageUrl" :src="imageUrl" class="avatar">
            <i v-else class="el-icon-plus avatar-uploader-icon" />
          </el-upload>
        </el-form-item>
        <el-form-item label="地址" label-width="100px">
          <div style="display: flex">
            <el-input v-model="address" readonly />
            <el-button type="primary" :data-key="address" size="mini" @click="handleCopy(address,$event)">复制</el-button>
          </div>
        </el-form-item>
        <el-form-item label="打款备注" label-width="100px">
          <el-input v-model="addPayForm.pay_remark" />
        </el-form-item>
        <el-form-item label="密码" label-width="100px">
          <el-input v-model="addPayForm.password" show-password />
        </el-form-item>
      </el-form>
      <el-button @click="dialogPayVisible = false">取 消</el-button>
      <el-button type="primary" @click="onSubmitPay">确 定</el-button>
    </el-dialog>
  </div>

</template>

<script>
import { withdrawPay } from '@/api/money'
import { Message } from 'element-ui'
import { getToken } from '@/utils/auth'
import clip from '@/utils/clipboard'
import CryptoJS from 'crypto-js'

export default {
  name: 'PayVerify',
  data() {
    return {
      address: '',
      postUrl: '',
      headers: { },
      imageUrl: '',
      // 审核窗口
      dialogPayVisible: false,
      addPayForm: {
        edit: 0,
        id: 0,
        pay_remark: '',
        pay_img: '',
        password: ''
      }
    }
  },
  mounted() {
    const baseUrl = process.env.VUE_APP_BASE_API
    this.postUrl = baseUrl + '/admin/Upload/up'

    const CryptoJS = require('crypto-js')
    const timestamp = Date.now()
    this.headers['timestamp'] = timestamp.toString()
    this.headers['sign'] = CryptoJS.MD5(timestamp.toString() + 'dalaohu').toString()
    this.headers['Authorization'] = getToken()
  },
  methods: {
    handleCopy(text, event) {
      clip(text, event)
    },
    reSetForm() {
      this.addPayForm = {
        edit: 0,
        id: 0,
        pay_remark: '',
        pay_img: '',
        password: ''
      }
    },

    handleAvatarSuccess(res, file) {
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (parseInt(res.code) !== 200) {
        option.type = 'error'
        Message(option)
      } else {
      // this.imageUrl = URL.createObjectURL(file.raw)
        this.imageUrl = res.data[0].url
        this.addPayForm.pay_img = res.data[0].path
      }
    },
    beforeAvatarUpload(file) {
      const isLt2M = file.size / 1024 / 1024 < 5
      if (!['image/jpeg', 'image/jpg', 'image/png'].includes(file.type)) {
        this.$message.error('上传头像图片只能是png,jpg,jpeg 格式!')
        return false
      }
      if (!isLt2M) {
        this.$message.error('上传头像图片大小不能超过 5MB!')
        return false
      }
      return true
    },

    // 打款提交
    async onSubmitPay() {
      const res = await withdrawPay(this.addPayForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.$emit('refreshList')
      this.dialogPayVisible = false
      Message(option)
    }
  }
}
</script>

<style scoped>
.avatar-uploader {
  border: 1px dashed #d9d9d9;
  border-radius: 6px;
  cursor: pointer;
  position: relative;
  overflow: hidden;
  margin-bottom: 20px;
}
.avatar-uploader:hover {
  border-color: #409EFF;
}
.avatar-uploader-icon {
  font-size: 28px;
  color: #8c939d;
  width: 178px;
  height: 178px;
  line-height: 178px;
  text-align: center;
}
.avatar {
  width: 178px;
  height: 178px;
  display: block;
}
</style>
