<template>
  <div>
    <el-dialog
      title="审核"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
      :visible.sync="dialogVerifyVisible"
      width="50%"
    >
      <el-form ref="form" :model="verifyForm" label-width="80px">
        <el-form-item label="地址" label-width="100px">
          <div style="display: flex">
            <el-input v-model="address" readonly />
            <el-button type="primary" :data-key="address" size="mini" @click="handleCopy(address,$event)">复制</el-button>
          </div>

        </el-form-item>
        <el-form-item label="审核结果" label-width="100px">
          <el-radio-group v-model="verifyForm.status">
            <el-radio :label="-1">驳回</el-radio>
            <el-radio :label="2">通过</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="审核意见" label-width="100px">
          <el-input v-model="verifyForm.verify_text" />
        </el-form-item>
        <el-form-item label="密码" label-width="100px">
          <el-input v-model="verifyForm.password" show-password />
        </el-form-item>
      </el-form>
      <el-button @click="dialogVerifyVisible = false">取 消</el-button>
      <el-button type="primary" @click="onSubmitVerify">确 定</el-button>
    </el-dialog>
  </div>

</template>
<script>
import { withdrawVerify } from '@/api/money'
import { Message } from 'element-ui'
import clip from '@/utils/clipboard'

export default {
  name: 'Verify',
  data() {
    return {
      address: '',
      dialogVerifyVisible: false,
      // 提现审核
      verifyForm: {
        id: 0,
        verify_text: '',
        status: ''
      }
    }
  },
  methods: {
    handleCopy(text, event) {
      clip(text, event)
    },
    async onSubmitVerify() {
      const res = await withdrawVerify(this.verifyForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.$emit('refreshList')
      this.dialogVerifyVisible = false
      Message(option)
    }
  }

}
</script>

<style scoped>

</style>
