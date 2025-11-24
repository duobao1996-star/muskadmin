<template>
  <div>

    <el-drawer
      :close-on-click-modal="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      direction="rtl"
      size="900px"
    >
      <div class="warp">
        <div style="color: red">
          请注意:通道状态与通道商户费率分开处理，分别保存！
        </div>
        <el-tabs v-model="activeName" @tab-click="handleClick">
          <el-tab-pane label="通道状态" name="first">
            <el-form ref="form" :model="addForm" label-width="120px">
              <el-row :gutter="20">
                <el-col :span="24">
                  <el-form-item label-width="120px" label="操作通道">
                    <el-select v-model="addForm.passageway_id" placeholder="请选择操作通道" @change="passagewayChange">
                      <el-option
                        v-for="item in passageway_list"
                        :key="item.id"
                        :label="item.name"
                        :value="item.id"
                      >
                        <span style="float: left">{{ item.name }}</span>
                        <span style="float: right; color: #8492a6; font-size: 13px">{{ item.cost_rate }}</span>
                      </el-option>
                    </el-select>
                  </el-form-item>
                  <el-form-item label="绑定状态">
                    <el-radio-group v-model="addForm.status">
                      <el-radio :label="1">绑定</el-radio>
                      <el-radio :label="2">解绑</el-radio>
                    </el-radio-group>
                  </el-form-item>
                  <el-form-item label="管理员密码">
                    <el-input v-model="addForm.password" autocomplete="off" show-password />
                  </el-form-item>
                </el-col>
              </el-row>

            </el-form>
            <div>
              <el-button @click="dialogAddVisible = false">取 消</el-button>
              <el-button type="primary" @click="doSaveStatus()">确 定</el-button>
            </div>

          </el-tab-pane>
          <el-tab-pane label="商户费率" name="second">
            <el-form ref="form" :model="addForm" label-width="120px">
              <el-row :gutter="20">
                <el-col :span="24">
                  <el-form-item label-width="120px" label="操作通道">
                    <el-select v-model="addForm.passageway_id" placeholder="请选择操作通道" @change="passagewayChange">
                      <el-option
                        v-for="item in passageway_list"
                        :key="item.id"
                        :label="item.name"
                        :value="item.id"
                      >
                        <span style="float: left">{{ item.name }}</span>
                        <span style="float: right; color: #8492a6; font-size: 13px">{{ item.cost_rate }}</span>
                      </el-option>
                    </el-select>
                  </el-form-item>
                  <el-form-item label-width="120px" label="商户费率">
                    <el-input-number
                      v-model="addForm.mch_rate"
                      :step="0.001"
                      size="mini"
                      :min="0"
                      :max="1"
                      label="商户费率"
                    />
                  </el-form-item>
                  <el-form-item label="管理员密码">
                    <el-input v-model="addForm.password" autocomplete="off" show-password />
                  </el-form-item>
                </el-col>
              </el-row>
            </el-form>
            <div>
              <el-button @click="dialogAddVisible = false">取 消</el-button>
              <el-button type="primary" @click="doSaveCost()">确 定</el-button>
            </div>
          </el-tab-pane>
        </el-tabs>

      </div>

    </el-drawer>

  </div>
</template>
<script>
import { mapGetters } from 'vuex'
import { fetchList as fetchConfig } from '@/api/config'
import { postpassageWayChange } from '@/api/passagewaytype'
import { Message } from 'element-ui'
import Decimal from 'decimal.js'

export default {
  name: 'GetBind',
  data() {
    return {
      activeName: 'first',
      is_admin: false,
      dialogTitle: '代收通道批操作',
      passageway_list: [],
      // dialogAddVisible: false,
      dialogAddVisible: false,
      addForm: {
        'passageway_id': null,
        mch_rate: null,
        status: null,
        password: null
      }

    }
  }, computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
    this.getConfig()
  },
  methods: {
    mathSub(a, b) {
      return Decimal(a).sub(Decimal(b))
    },
    async postpassageWayChange(postData) {
      const res = await postpassageWayChange(postData)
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
    },
    doSaveStatus() {
      const postData = JSON.parse(JSON.stringify(this.addForm))
      postData.mch_rate = null
      this.postpassageWayChange(postData)
    },
    doSaveCost() {
      const postData = JSON.parse(JSON.stringify(this.addForm))
      postData.status = null
      this.postpassageWayChange(postData)
    },
    passagewayChange(e) {
      console.log(e)
      for (let i = 0; i < this.passageway_list.length; i++) {
        if (this.passageway_list[i].id === e) {
          console.log(this.passageway_list[i].cost_rate)

          this.addForm.mch_rate = Decimal(this.passageway_list[i].cost_rate).add(Decimal(0.1)).toString()
        }
      }
    },
    handleClick() {

    },
    async getConfig() {
      const res = await fetchConfig()
      this.passageway_list = res.data.passageway_list
    }
  }
}
</script>

<style scoped lang="scss">

.warp {
  padding: 20px;
  box-sizing: border-box;

  .name-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .table-box {
    height: calc(100vh - 200px);
    overflow: auto;
  }

  .code {
    font-size: 16px;
    font-weight: 600;
    color: red;

  }

  .green-text {
    font-size: 16px;
    font-weight: 600;
    color: green;
  }
}

</style>
