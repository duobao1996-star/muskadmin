<template>
  <div>
    <!--      添加商户-->
    <el-dialog
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      top="5vh"
      width="70%"
    >
      <div v-if="addForm.id > 0">
        <el-button
          v-if="roles.includes('admin') ||roles.includes('daili') "
          type="danger"
          @click="dealInitPass('login')"
        >登录密码初始化
        </el-button>
        <el-button v-if="roles.includes('admin') ||roles.includes('daili') " type="danger" @click="dealInitGoogle()">
          谷歌验证重绑
        </el-button>
        <hr>
      </div>
      <el-form ref="form" :model="addForm" label-width="100px">
        <el-row :gutter="20">

          <el-col :span="10">
            <el-form-item label="名称">
              <el-input v-model.trim="addForm.name" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="24">
            <el-form-item label="角色">
              <el-checkbox-group v-model="addForm.roleList">
                <el-checkbox label="kefu">客服</el-checkbox>
                <el-checkbox label="kefu_zuzhang">客服组长</el-checkbox>
                <el-checkbox label="admin">管理员</el-checkbox>
              </el-checkbox-group>
            </el-form-item>
            <!--            <el-form-item label="角色">-->
            <!--              <el-radio v-model="addForm.role" label="kefu">客服</el-radio>-->
            <!--              <el-radio v-model="addForm.role" label="admin" class="text-red">管理员</el-radio>-->
            <!--            </el-form-item>-->
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="10">
            <el-form-item label="状态">
              <el-radio v-model="addForm.status" :label="1">正常</el-radio>
              <el-radio v-model="addForm.status" :label="2" class="text-red">封禁</el-radio>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">

          <el-col :span="10">
            <el-form-item label="登录IP白名单">
              <el-input
                v-model="addForm.ip"
                :rows="5"
                type="textarea"
              />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col>
            <el-form-item v-if="roles.includes('admin') ||roles.includes('daili') " label="管理员密码">
              <el-input v-model="addForm.admin_password" show-password />
            </el-form-item>

          </el-col>
        </el-row>
        <el-row :gutter="20">
          <el-col>
            <el-form-item v-if="roles.includes('admin')" label="谷歌验证码">
              <el-input v-model="addForm.google_code" />
            </el-form-item>
          </el-col>
        </el-row>

      </el-form>

      <el-button @click="dialogAddVisible = false">取 消</el-button>
      <el-button v-if="roles.includes('admin')" type="primary" @click="onSubmitAdd">确 定
      </el-button>
    </el-dialog>
  </div>

</template>

<script>

import { add, InitGoogle, initPass } from '@/api/superadmin'
import { Message } from 'element-ui'
import { mapGetters } from 'vuex'
import { fetchList as fetchConfig } from '@/api/config'

export default {
  name: 'AddForm',
  data() {
    return {
      is_admin: false,
      dialogTitle: '添加用户',
      dailiList: [],
      dialogAddVisible: false,
      addForm: {
        admin_password: '',
        google_code: '',
        roleList: ['kefu']
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('super_admin')
  },
  methods: {
    async getConfig() {
      const res = await fetchConfig()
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
      const message = '此操作将解除管理员谷歌验证器绑定，您确定要执行吗?请输入管理密码'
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
      const message = '此操作初始化用户的登录密码。密码为qq123456?请输入管理密码'

      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then((value) => {
        this.postInitPass(value.value)
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    async postInitPass(admin_password) {
      this.addForm.admin_password = admin_password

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
        role: 'admin',
        roleList: ['kefu'],
        ip: '',
        status: 1,
        admin_password: '',
        google_code: ''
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
