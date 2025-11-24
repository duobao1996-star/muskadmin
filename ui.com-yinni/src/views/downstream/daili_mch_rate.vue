<template>
  <div>
    <!--      添加商户-->
    <el-dialog
      top="5vh"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      width="70%"
    >
      <el-form ref="form" :model="addForm" label-width="100px">
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="代收代理费率">
              <div>{{ addForm.daili && addForm.daili.daili_daishou_rate || '' }}</div>
            </el-form-item>

          </el-col>
          <el-col :span="8">
            <el-form-item label="代付代理费率">
              <div>{{ addForm.daili && addForm.daili.daili_daifu_rate || '' }}</div>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="代收商户费率">
              <el-input-number
                v-model="addForm.daili_mch_daishou_rate"
                :step="0.001"
                size="mini"
                :min="parseFloat(addForm.daili && addForm.daili.daili_daishou_rate || 0)"
                :max="1"
                label="代收代理费率"
              />

            </el-form-item>

          </el-col>
          <el-col :span="8">
            <el-form-item label="代付商户费率">
              <el-input-number
                v-model="addForm.daili_mch_daifu_rate"
                :step="0.001"
                size="mini"
                :min="parseFloat(addForm.daili && addForm.daili.daili_daifu_rate || 0)"
                :max="1"
                label="代收代理费率"
              />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="代收利差率">
              <div style="color:red;font-size: 28px;">{{ mathSub(addForm.daili_mch_daishou_rate, addForm.daili && addForm.daili.daili_daishou_rate || 0) }}</div>
            </el-form-item>

          </el-col>
          <el-col :span="8">
            <el-form-item label="代付利差率">
              <div style="color:red;font-size: 28px;">{{ mathSub(addForm.daili_mch_daifu_rate, addForm.daili && addForm.daili.daili_daifu_rate || 0) }}</div>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item v-if="roles.includes('admin') ||roles.includes('daili') " label="管理员密码">
              <el-input v-model="addForm.admin_password" show-password />
            </el-form-item>

          </el-col>

          <el-col :span="8">
            <el-form-item v-if="roles.includes('admin') ||roles.includes('daili') " label="谷歌验证">
              <el-input v-model="addForm.google_code" show-password />
            </el-form-item>

          </el-col>

        </el-row>
      </el-form>
      <el-button @click="dialogAddVisible = false">取 消</el-button>
      <el-button v-if="roles.includes('admin') ||roles.includes('daili') " type="primary" @click="onSubmitAdd">确 定
      </el-button>
    </el-dialog>
  </div>

</template>

<script>

import { add, InitGoogle, initPass } from '@/api/shanghu'
import { Message } from 'element-ui'
import { mapGetters } from 'vuex'
import Decimal from 'decimal.js'

export default {
  name: 'AddForm',
  data() {
    return {
      is_admin: false,
      dialogTitle: '添加用户',
      dialogAddVisible: false,
      addForm: {
        daili_id: null,
        name: '',
        role: 'mch',
        refereeid: '',
        email: '',
        phone: '',
        qq: '',
        weixin: '',
        admin_password: '',
        remark: '',
        channel_rate: '',
        allow_ip: '',
        daili_daishou_rate: 0.005,
        daili_daifu_rate: 0.003,
        daili_mch_daishou_rate: 0.008,
        daili_mch_daifu_rate: 0.005,
        google_code: ''
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {
    mathSub(a, b) {
      return Decimal(a).sub(Decimal(b))
    },
    async postInitGoogle() {
      const res = await InitGoogle(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },

    dealInitGoogle() {
      const message = '此操作将解除商户谷歌验证器绑定，您确定要执行吗?请输入管理密码'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then((value) => {
        this.addForm.admin_password = value.value
        this.postInitGoogle()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },

    dealInitPass(type) {
      let message = '此操作初始化用户的登录密码。密码为qq123456?'

      if (type === 'pay') {
        message = '此操作初始化用户的支付密码。密码为qq123456?'
      }

      this.$confirm(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        this.postInitPass(type)
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    async postInitPass(type) {
      this.addForm.type = type
      const res = await initPass(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },
    formReSet() {
      this.addForm = {
        name: '',
        refereeid: '',
        email: '',
        phone: '',
        role: 'mch',
        qq: '',
        weixin: '',
        admin_password: '',
        remark: '',
        channel_rate: '',
        allow_ip: '',
        daili_daishou_rate: '0.005',
        daili_daifu_rate: '0.003',
        daili_mch_daishou_rate: '0.008',
        daili_mch_daifu_rate: '0.005'
      }
    },
    async onSubmitAdd() {
      const res = await add(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }

      this.dialogAddVisible = false
      Message(option)
      this.$emit('actionSuccess', 1)
    }
  }
}
</script>

<style scoped>
.text-red {
  color: red;
}
</style>
