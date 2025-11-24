<template>
  <div>
    <el-drawer
      :before-close="handleClose"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      direction="rtl"
      :with-header="false"
      :close-on-press-escape="false"
      :wrapper-closable="false"
      size="700px"
    >
      <div class="form-warp">
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="商户">
                <el-select v-model="addForm.mch_id" placeholder="请选择商户">
                  <el-option
                    v-for="item in mch_list"
                    :key="item.id"
                    :label="item.name"
                    :value="item.id"
                  >
                    <span style="float: left">{{ item.name }}</span>
                    <span style="float: right; color: #8492a6; font-size: 13px">{{ item.id }}</span>
                  </el-option>
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="24">
              <el-form-item label="状态" label-width="120px">
                <el-radio v-model="addForm.status" :label="1">开启</el-radio>
                <el-radio v-model="addForm.status" :label="2" class="text-red">禁用</el-radio>
              </el-form-item>
            </el-col>

          </el-row>

          <el-form-item label-width="120px" label="备注">
            <el-input v-model="addForm.remark" />
          </el-form-item>

          <el-form-item label-width="120px" label="谷歌验证">
            <el-input v-model="addForm.google_code" />
          </el-form-item>

        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
      </div>
    </el-drawer>
  </div>

</template>
<script>

import { indexAll } from '@/api/passagewaytype'
import { fetchList as fetchConfig } from '@/api/config'
import { mapGetters } from 'vuex'
import { add } from '@/api/passageway'
import { Message } from 'element-ui'
import { bindMch } from '@/api/tgbot'

export default {
  name: 'Product',

  data() {
    return {
      is_admin: false,
      mch_list: [],
      typeList: [],
      dialogTitle: '',
      dialogAddVisible: false,
      addForm: {
        'id': 0,
        'suppler_id': null,
        'name': '',
        'type_id': null,
        'weight': 1,
        'income_type': 2,
        'income_value': '100-500',
        'cost_rate': 0.003,
        'withdraw_cost_type': 1,
        'withdraw_cost_value': 10,
        'status': 2,
        'password': ''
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
    this.getAllTypeList()
    this.getConfig()
  },
  methods: {
    async getConfig() {
      const res = await fetchConfig()
      this.mch_list = res.data.mch_list
    },
    // supplerList

    async getAllTypeList() {
      const res = await indexAll(this.listQuery)
      this.typeList = res.data
    },
    async onSubmitAdd() {
      const res = await bindMch(this.addForm)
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
      this.$emit('addSuccess', 1)
    },
    addFormInit() {
      this.addForm = {
        'id': 0,
        'name': '',
        'suppler_id': null,
        'type_id': null,
        'weight': 1,
        'income_type': 2,
        'income_value': '100-500',
        'cost_rate': 0.003,
        'withdraw_cost_type': 1,
        'withdraw_cost_value': 10,
        'status': 1,
        'password': ''
      }
    },
    handleClose() {

    }
  }
}
</script>
<style scoped>
.form-warp {
  padding: 20px;
  box-sizing: border-box;
}
.tip-text{
  color: red;
  line-height: 20px;
  font-size: 12px;
}
</style>
