<template>
  <div>
    <el-drawer
      :before-close="handleClose"
      :close-on-press-escape="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"

      :wrapper-closable="false"
      direction="rtl"
      size="700px"
    >
      <!--      :with-header="false"-->
      <div class="form-warp">
        <el-form ref="form" :model="addForm" label-width="80px">

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="控制器名称" label-width="120px">
                <el-input v-model="addForm.controller" />

              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="上游商户id" label-width="120px">
                <el-input v-model="addForm.memberid" />
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="上游通道编码" label-width="120px">
                <el-input v-model="addForm.way_code" />
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="API_KEY" label-width="120px">
                <el-input v-model="addForm.api_key" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="下单网关" label-width="120px">
                <el-input v-model="addForm.add_url" />

              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="查询网关" label-width="120px">
                <el-input v-model="addForm.query_url" />

              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="支付回调地址" label-width="120px">
                <el-input v-model="addForm.notify_url" />

              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="支付跳转地址" label-width="120px">
                <el-input v-model="addForm.callback_url" />

              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="回调ip" label-width="120px">
                <el-input v-model="addForm.backip" type="textarea" />
                <span>多个请使用“|”分割</span>
              </el-form-item>

            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="应用公钥" label-width="120px">
                <el-input v-model="addForm.pub_key" />
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label="应用私钥" label-width="120px">
                <el-input v-model="addForm.private_key" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-form-item label="备注" label-width="120px">
            <el-input v-model="addForm.remark" />
          </el-form-item>
          <el-form-item label="谷歌验证码" label-width="120px">
            <el-input
              ref="google_code"
              v-model="addForm.google_code"
              autocomplete="on"
              name="google_code"
              placeholder="谷歌验证码"
              tabindex="1"
              type="text"
            />
          </el-form-item>
        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
      </div>
    </el-drawer>
  </div>

</template>
<script>

import { devEdit, devInfo } from '@/api/passageway'

import { mapGetters } from 'vuex'
import { Message } from 'element-ui'

export default {
  name: 'DevForm',

  data() {
    return {
      is_admin: false,
      dialogTitle: '开发配置',
      dialogAddVisible: false,
      addForm: {
        'passageway_id': 0,
        'id': 0,
        'created_at': null,
        'updated_at': null,
        'controller': null,
        'add_url': '',
        'query_url': '',
        'backip': null,
        'memberid': '',
        'api_key': '',
        'pub_key': null,
        'private_key': null,
        'way_code': '',
        'google_code': null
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
    handleClose(done) {
      done()
    },
    async getDevInfo() {
      const res = await devInfo(this.addForm)
      this.addForm = res.data
    },
    async onSubmitAdd() {
      const res = await devEdit(this.addForm)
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
    }
  }
}
</script>
<style scoped>
.form-warp {
  padding: 20px;
  box-sizing: border-box;
  height: 90vh;
  overflow: scroll;
}

.tip-text {
  color: red;
  line-height: 20px;
  font-size: 12px;
}
</style>
