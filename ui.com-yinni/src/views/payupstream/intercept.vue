<template>
  <div>
    <el-drawer
      :append-to-body="true"
      :before-close="handleClose"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :direction="direction"
      :visible.sync="drawer"
      size="800px"
      title="代付拦截"
    >
      <div style="padding: 20px;max-height:90vh;overflow: auto">
        <el-form :model="orderInfo" class="demo-ruleForm" label-width="100px">
          <el-form-item label="平台订单号" prop="out_trade_no">
            <el-input v-model="orderInfo.out_trade_no" readonly />
          </el-form-item>
          <el-form-item label="商户单号" prop="order_num">
            <el-input v-model="orderInfo.order_num" readonly />
          </el-form-item>
          <el-form-item label="代付金额" prop="order_fee">
            <el-input v-model="orderInfo.order_fee" readonly />
          </el-form-item>
          <el-form-item label="预警金额" prop="pay_intercept_amount">
            <el-input v-model="orderInfo.pay_intercept_amount" readonly />
          </el-form-item>
          <el-form-item label="拦截时间" prop="created_at">
            <el-input v-model="orderInfo.intercept_at" readonly />
          </el-form-item>
          <el-divider content-position="left">操作</el-divider>
          <div v-if="orderInfo.action_at">

            <el-form-item label="操作时间" prop="created_at">
              <el-input v-model="orderInfo.action_at" readonly />
            </el-form-item>
            <el-form-item label="执行人" prop="created_at">
              <el-input v-model="orderInfo.intercept_action_name" readonly />
            </el-form-item>
            <el-form-item label="确认动作" prop="created_at">
              <el-button v-if="orderInfo.intercept_action_type === 'reject'" type="danger">驳回</el-button>
              <el-button v-if="orderInfo.intercept_action_type === 'agree'" type="success">放行</el-button>
            </el-form-item>
          </div>
          <div v-else>
            <h3>待确认</h3>
            <el-button v-if="is_admin && parseInt(orderInfo.status) === 1" type="primary" @click="sendIntercept">
              拦截补发
            </el-button>
            <div>
              <h3>手动确认</h3>
              <el-button v-if="parseInt(orderInfo.status) === 1" type="success" @click="handagree">手动放行
              </el-button>
              <el-button v-if="parseInt(orderInfo.status) === 1" type="danger" @click="handreject">手动拦截
              </el-button>
            </div>
          </div>

        </el-form>
      </div>
    </el-drawer>
  </div>
</template>

<style scoped>
.res-box {
  word-wrap: break-word;
}

</style>

<script>
import { fetchInfo, handInterceptApi, sendInterceptApi } from '@/api/payorder'
import { mapGetters } from 'vuex'

export default {
  name: 'Notice',
  data() {
    return {
      is_admin: false,
      activeNames: 0,
      drawer: false,
      direction: 'rtl',
      orderInfo: {},
      interceptInfo: {}
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  created() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {
    async handagree() {
      this.$prompt('你确定要执行代付订单放行操作吗', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(async(value) => {
        const param = {
          id: this.orderInfo.id,
          action: 'agree',
          intercept_token: this.orderInfo.intercept_token
        }
        const res = await handInterceptApi(param)
        this.getInfo()
        this.$message({
          type: 'success',
          message: res.msg
        })
      }).catch((val) => {
        this.$message({
          type: 'info',
          message: val.message
        })
      })
    },

    async handreject() {
      this.$prompt('你确定要执行代付订单驳回操作吗', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(async(value) => {
        const param = {
          id: this.orderInfo.id,
          action: 'reject',
          intercept_token: this.orderInfo.intercept_token
        }

        const res = await handInterceptApi(param)
        this.getInfo()
        this.$message({
          type: 'success',
          message: res.msg
        })
      }).catch((val) => {
        this.$message({
          type: 'info',
          message: val.message
        })
      })
    },

    // 拦截补发
    async sendIntercept() {
      this.$prompt('你确定要执行导出操作?\n请输入管理密码', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(async(value) => {
        const res = await sendInterceptApi({ id: this.orderInfo.id })
        this.$message({
          type: 'success',
          message: res.msg
        })
      }).catch((val) => {
        this.$message({
          type: 'info',
          message: val.message
        })
      })
    },
    handleChange(val) {
      console.log(val)
    },
    async getInfo() {
      const res = await fetchInfo({ id: this.orderInfo.id })
      this.orderInfo = res.data
    },
    handleClose(done) {
      done()
    }
  }
}
</script>
