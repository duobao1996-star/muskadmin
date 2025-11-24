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
              <el-form-item label-width="120px" label="供应商">
                <el-select v-model="addForm.supplier_id" placeholder="请选择供应商">
                  <el-option
                    v-for="item in supplerList"
                    :key="item.id"
                    :label="item.name"
                    :value="item.id"
                  />
                </el-select>
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="通道类型">
                <el-select v-model="addForm.pay_way_type_id" placeholder="请选择">
                  <el-option
                    v-for="item in typeList"
                    :key="item.id"
                    :label="item.name"
                    :value="item.id"
                  />
                </el-select>
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="通道名称">
                <el-input v-model="addForm.name" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-card shadow="hover">
            <el-form-item label="通道收费方式" label-width="120px">
              <el-radio-group v-model="addForm.cost_type">
                <el-radio :label="1">按金额收费</el-radio>
                <el-radio :label="2">按笔收费</el-radio>
              </el-radio-group>
            </el-form-item>

            <div v-if="parseInt(addForm.cost_type) === 1">

              <el-form-item label-width="120px" label="通道费率">
                <el-input v-model="addForm.cost_rate" />
                <div class="tip-text">
                  <div>使用小数表示，例如：0.003表示千3，0.035表示百3.5</div>
                </div>
              </el-form-item>

              <el-form-item label-width="120px" label="单笔加收">
                <el-input v-model="addForm.extend_cost" />
              </el-form-item>
            </div>
            <div v-if="parseInt(addForm.cost_type) === 2">

              <el-form-item label="每笔金额" label-width="120px">
                <el-input v-model="addForm.cost_money" />
                <div class="tip-text">
                  <div>每笔收费金额单位是元 1表示1元0.01表示1分</div>
                </div>
              </el-form-item>

            </div>

          </el-card>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="收款方式">
                <el-radio-group v-model="addForm.income_type">
                  <el-radio :label="1">固定金额</el-radio>
                  <el-radio :label="2">区间范围</el-radio>
                </el-radio-group>
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="收款规则">
                <el-input v-model="addForm.income_value" />
                <div class="tip-text">
                  <div>区间范围，例如：100-5000</div>
                  <div>固定金额，例如：499|599|699|799</div>
                </div>
              </el-form-item>
            </el-col>
          </el-row>

          <el-form-item label-width="120px" label="通道状态">
            <el-radio-group v-model="addForm.status">
              <el-radio :label="1">开启</el-radio>
              <el-radio :label="2">关闭</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="权重">
                <el-input v-model="addForm.weight" />
              </el-form-item>
            </el-col>
          </el-row>
          <el-form-item label-width="120px" label="控制器">
            <el-input v-model="addForm.controller" />
            <div style="color:red;">技术填写！技术填写！技术填写！</div>
          </el-form-item>
          <el-form-item label-width="120px" label="备注">
            <el-input v-model="addForm.remark" />
          </el-form-item>
          <el-form-item label-width="120px" label="管理员密码">
            <el-input v-model="addForm.password" />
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
import { add } from '@/api/payway'
import { Message } from 'element-ui'

export default {
  name: 'Product',

  data() {
    return {
      is_admin: false,
      supplerList: [],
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
    // this.getAllTypeList()
    this.getConfig()
  },
  methods: {
    async getConfig() {
      const res = await fetchConfig()
      this.supplerList = res.data.suppler_list
      this.typeList = res.data.payway_type_list
    },
    // supplerList

    // async getAllTypeList() {
    //   const res = await indexAll(this.listQuery)
    //   this.typeList = res.data
    // },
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
  max-height: 95vh;
  overflow: auto;
  padding: 20px;
  box-sizing: border-box;
}
.tip-text{
  color: red;
  line-height: 20px;
  font-size: 12px;
}
</style>
