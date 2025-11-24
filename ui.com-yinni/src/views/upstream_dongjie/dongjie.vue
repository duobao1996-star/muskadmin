<template>
  <div>
    <el-drawer
      title="冻结操作"
      :visible.sync="drawer"
      :direction="direction"
      :before-close="handleClose"
      :append-to-body="true"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
      with="700px"
    >
      <div style="padding: 20px;max-height:90vh;overflow: auto">
        <el-form ref="form" :model="orderInfo" label-width="80px">
          <el-row v-if="parseInt(orderInfo.dongjie_status) === -1" :gutter="20">
            <el-form-item label="冻结备注">
              <el-input v-model="remark" />
            </el-form-item>
          </el-row>
          <el-row v-if="parseInt(orderInfo.dongjie_status) === 1" :gutter="20">
            <el-form-item label="解冻备注">
              <el-input v-model="remark" />
            </el-form-item>
          </el-row>
          <el-form-item label="密码">
            <el-input v-model="password" show-password />
          </el-form-item>
        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="parseInt(orderInfo.dongjie_status) === -1" type="primary" @click="postDongjie('dongjie')">提交冻结</el-button>
        <el-button v-if="parseInt(orderInfo.dongjie_status) === 1" type="primary" @click="postDongjie('jiedong')">提交解冻</el-button>
      </div>
    </el-drawer>
  </div>
</template>

<script>
import { handToDongjie } from '@/api/order_dongjie'
import { Message } from 'element-ui'

export default {
  name: 'Notice',
  data() {
    return {
      remark: '',
      password: '',
      drawer: false,
      direction: 'rtl',
      orderInfo: {}
    }
  },
  methods: {
    async postDongjie(type) {
      const param = {
        id: this.orderInfo.id,
        type,
        remark: this.remark,
        password: this.password
      }
      const res = await handToDongjie(param)
      if (res.code === 200) {
        this.drawer = false
        this.$emit('postOk')
      }
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      Message(option)
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.res-box{
  word-wrap: break-word;
}

</style>
