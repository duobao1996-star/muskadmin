<template>
  <div>
    <el-drawer
      :before-close="handleClose"
      :close-on-press-escape="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      :with-header="false"
      :wrapper-closable="false"
      direction="rtl"
      size="700px"
    >
      <div class="form-warp">
        <el-form ref="form" :model="addForm" label-width="100px">
          <el-row :gutter="10">
            <el-col :span="24">
              <el-form-item label="供应商" label-width="100px">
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
          <el-row :gutter="10">
            <el-col :span="24">
              <el-form-item label="通道类型" label-width="100px">
                <el-select v-model="addForm.type_id" placeholder="请选择">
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
          <el-row :gutter="10">
            <el-col :span="24">
              <el-form-item label="通道名称" label-width="100px">
                <el-input v-model="addForm.name" />
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="10">
            <el-col :span="24">
              <el-form-item label="轮训权重" label-width="100px">
                <el-input v-model="addForm.weight" />
              </el-form-item>
            </el-col>
          </el-row>
          <el-form-item label="通道状态" label-width="100px">
            <el-radio-group v-model="addForm.status">
              <el-radio :label="1">开启</el-radio>
              <el-radio :label="2">关闭</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-card shadow="hover">
            <el-row :gutter="10">
              <el-col :span="24">
                <el-form-item label="收款方式" label-width="100px">
                  <el-radio-group v-model="addForm.income_type">
                    <el-radio :label="1">固定金额</el-radio>
                    <el-radio :label="2">区间范围</el-radio>
                  </el-radio-group>
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="10">
              <el-col :span="24">
                <el-form-item label="收款规则" label-width="100px">
                  <el-input v-model="addForm.income_value" @input="handleIncomeValueInput" />
                  <div v-if="addForm.income_value && chineseIncomeValue" class="chinese-hint">
                    {{ chineseIncomeValue }}
                  </div>
                  <div class="tip-text">
                    <div>区间范围，例如：100-5000</div>
                    <div>固定金额，例如：499|599|699|799</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>
          </el-card>

          <el-card shadow="hover">
            <el-form-item label="通道收费方式" label-width="100px">
              <el-radio-group v-model="addForm.cost_type">
                <el-radio :label="1">按金额收费</el-radio>
                <el-radio :label="2">按笔收费</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-row v-if="parseInt(addForm.cost_type) === 1" :gutter="10">
              <el-col :span="24">
                <el-form-item label="通道费率" label-width="100px">
                  <el-input v-model="addForm.cost_rate" />
                  <div class="tip-text">
                    <div>使用小数表示，例如：0.003表示千3，0.035表示百3.5</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>

            <el-row v-if="parseInt(addForm.cost_type) === 2" :gutter="10">
              <el-col :span="24">
                <el-form-item label="每笔金额" label-width="100px">
                  <el-input v-model="addForm.cost_money" />
                  <div class="tip-text">
                    <div>每笔收费金额单位是元 1表示1元0.01表示1分</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>

          </el-card>
          <el-card shadow="hover">
            <el-row :gutter="10">
              <el-col :span="24">
                <el-form-item label="提现收费方式" label-width="100px">
                  <el-radio-group v-model="addForm.withdraw_cost_type">
                    <el-radio :label="1">按笔</el-radio>
                    <el-radio :label="2">按率</el-radio>
                  </el-radio-group>
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="10">
              <el-col :span="24">
                <el-form-item label="收费值" label-width="100px">
                  <el-input v-model="addForm.withdraw_cost_value" />
                  <div class="tip-text">
                    <div>填写每笔手续费金额或手续费比率</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>
          </el-card>
          <el-form-item label="备注" label-width="100px">
            <el-input v-model="addForm.remark" />
          </el-form-item>
          <el-form-item label="管理员密码" label-width="100px">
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
import { add } from '@/api/passageway'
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
      chineseIncomeValue: '',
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
        'cost_type': 1,
        'cost_money': null,
        'password': ''
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  watch: {
    // 监听表单数据变化，确保编辑时也能显示中文提示
    'addForm.income_value': {
      handler(newVal) {
        if (newVal) {
          this.chineseIncomeValue = this.formatIncomeValue(newVal, this.addForm.income_type)
        } else {
          this.chineseIncomeValue = ''
        }
      },
      immediate: true
    },
    'addForm.income_type': {
      handler(newVal) {
        if (this.addForm.income_value) {
          this.chineseIncomeValue = this.formatIncomeValue(this.addForm.income_value, newVal)
        }
      }
    }
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
    this.getAllTypeList()
    this.getConfig()
  },
  methods: {
    // 处理收款规则输入
    handleIncomeValueInput() {
      this.chineseIncomeValue = this.formatIncomeValue(this.addForm.income_value, this.addForm.income_type)
    },

    // 将收款规则转换为中文显示
    formatIncomeValue(incomeValue, incomeType) {
      if (!incomeValue) return ''
      
      try {
        if (parseInt(incomeType) === 1) {
          // 固定金额格式：499|599|699|799
          const amounts = incomeValue.split('|').map(amount => {
            const num = parseInt(amount.trim())
            return !isNaN(num) ? this.toChineseNumber(num) + '元' : amount
          }).join('|')
          return amounts
        } else if (parseInt(incomeType) === 2) {
          // 区间范围格式：100-5000
          const parts = incomeValue.split('-')
          if (parts.length === 2) {
            const minAmount = parseInt(parts[0].trim())
            const maxAmount = parseInt(parts[1].trim())
            if (!isNaN(minAmount) && !isNaN(maxAmount)) {
              return `${this.toChineseNumber(minAmount)}元 - ${this.toChineseNumber(maxAmount)}元`
            }
          }
        }
      } catch (error) {
        console.error('解析收款规则失败:', error)
      }
      
      return ''
    },

    // 将数字转换为中文
    toChineseNumber(num) {
      if (num === 0) return '零'
      if (num < 10) return ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九'][num]
      if (num < 100) {
        const tens = Math.floor(num / 10)
        const ones = num % 10
        if (tens === 1) {
          return ones === 0 ? '十' : `十${this.toChineseNumber(ones)}`
        }
        return ones === 0 ? `${this.toChineseNumber(tens)}十` : `${this.toChineseNumber(tens)}十${this.toChineseNumber(ones)}`
      }
      if (num < 1000) {
        const hundreds = Math.floor(num / 100)
        const remainder = num % 100
        if (remainder === 0) {
          return `${this.toChineseNumber(hundreds)}百`
        } else if (remainder < 10) {
          return `${this.toChineseNumber(hundreds)}百零${this.toChineseNumber(remainder)}`
        } else {
          return `${this.toChineseNumber(hundreds)}百${this.toChineseNumber(remainder)}`
        }
      }
      if (num < 10000) {
        const thousands = Math.floor(num / 1000)
        const remainder = num % 1000
        if (remainder === 0) {
          return `${this.toChineseNumber(thousands)}千`
        } else if (remainder < 100) {
          return `${this.toChineseNumber(thousands)}千零${this.toChineseNumber(remainder)}`
        } else {
          return `${this.toChineseNumber(thousands)}千${this.toChineseNumber(remainder)}`
        }
      }
      if (num < 100000000) {
        // 万级别
        const wan = Math.floor(num / 10000)
        const remainder = num % 10000
        if (remainder === 0) {
          return `${this.toChineseNumber(wan)}万`
        } else if (remainder < 1000) {
          return `${this.toChineseNumber(wan)}万零${this.toChineseNumber(remainder)}`
        } else {
          return `${this.toChineseNumber(wan)}万${this.toChineseNumber(remainder)}`
        }
      }
      // 亿级别
      const yi = Math.floor(num / 100000000)
      const remainder = num % 100000000
      if (remainder === 0) {
        return `${this.toChineseNumber(yi)}亿`
      } else if (remainder < 10000) {
        return `${this.toChineseNumber(yi)}亿零${this.toChineseNumber(remainder)}`
      } else {
        return `${this.toChineseNumber(yi)}亿${this.toChineseNumber(remainder)}`
      }
    },

    async getConfig() {
      const res = await fetchConfig()
      this.supplerList = res.data.suppler_list
    },
    // supplerList

    async getAllTypeList() {
      const res = await indexAll(this.listQuery)
      this.typeList = res.data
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
        'cost_type': 1,
        'cost_money': null,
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
  padding: 10px;
  box-sizing: border-box;
}

/* 减少表单项间距 */
.form-warp .el-form-item {
  margin-bottom: 15px;
}

/* 减少卡片间距 */
.form-warp .el-card {
  margin-bottom: 10px;
}

/* 减少行间距 */
.form-warp .el-row {
  margin-bottom: 5px;
}

.tip-text {
  color: red;
  line-height: 20px;
  font-size: 12px;
}

.chinese-hint {
  color: #409EFF;
  font-weight: bold;
  margin-top: 2px;
  padding: 2px 6px;
  background-color: #f0f9ff;
  border-radius: 4px;
  border-left: 3px solid #409EFF;
  font-size: 11px;
}
</style>
