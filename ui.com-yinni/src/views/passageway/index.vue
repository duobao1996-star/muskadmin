<template>
  <div class="app-container">

    <el-row :gutter="20">
      <el-col :span="4">
        <el-button v-if="is_admin" type="success" @click="showAdd">添加</el-button>
        <el-button 
          v-if="is_admin && selectedChannels.length > 0" 
          type="warning" 
          @click="showBatchConfig"
          style="margin-left: 10px;"
        >
          批量配置 ({{ selectedChannels.length }})
        </el-button>
      </el-col>
      <el-col :span="4">
        <el-input v-model="listQuery.name" clearable placeholder="通道名称" />
      </el-col>
      <el-col :span="3">
        <el-select v-model="listQuery.type_id" clearable placeholder="通道类型">
          <el-option
            v-for="item in typeList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3">
        <el-select v-model="listQuery.status" clearable placeholder="通道状态">
          <el-option
            v-for="item in statusList"
            :key="item.id"
            :label="item.label"
            :value="item.id"
          />
        </el-select>
      </el-col>

      <el-col :span="4">

        <el-button type="primary" size="mini" @click="getList">查询</el-button>
        <el-button type="primary" size="mini" @click="reSetQuery">重置</el-button>
      </el-col>

    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
        @selection-change="handleSelectionChange"
      >
        <!--        height="250"-->
        <el-table-column
          v-if="is_admin"
          type="selection"
          width="55"
          fixed
        />
        <el-table-column
          fixed
          label="序号"
          prop="id"
          width="100"
        />
        <el-table-column
          fixed
          label="名称"
          prop="name"
          width=""
        >
          <template slot-scope="scope">

            <div>{{ scope.row.name }}</div>
          </template>

        </el-table-column>

        <el-table-column
          label="通道费率"
          prop="cost_rate"
        />
        <el-table-column
          label="通道类型"
          prop="type_name"
        />
        <el-table-column label="成功率">
          <template slot-scope="scope">
            <div>
              <span>成功率/时:{{ scope.row.count.hour_lv }}</span>
              <el-tooltip class="item" :content="'成交量'+scope.row.count.hour_ok_number +'总单量:'+scope.row.count.hour_sum_number" effect="dark" placement="top">
                <i class="el-icon-question" />
              </el-tooltip>
            </div>
            <div>
              <span>成功率/天:{{ scope.row.count.day_lv }}</span>
              <el-tooltip class="item" :content="'成交量'+scope.row.count.day_ok_number +'总单量:'+scope.row.count.day_sum_number" effect="dark" placement="top">
                <i class="el-icon-question" />
              </el-tooltip>
            </div>
            <el-button size="mini" type="success" @click="getCountInfo(scope.row)">点击显示</el-button>
          </template>
        </el-table-column>

        <el-table-column label="收款规则">
          <template slot-scope="scope">
            <div style="display: flex; flex-direction: column;">
              <div style="display: flex; margin-bottom: 2px;">
                <div v-if="parseInt(scope.row.income_type) ===1">
                  固定值:
                </div>
                <div v-if="parseInt(scope.row.income_type) ===2">
                  区间:
                </div>
                <div>{{ scope.row.income_value }}</div>
              </div>
              <div v-if="scope.row.income_value" style="color: #FF0000; font-size: 12px;">
                {{ formatIncomeValue(scope.row.income_value, scope.row.income_type) }}
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          label="轮训权重"
          prop="weight"
        />
        <el-table-column label="创建时间">
          <template slot-scope="scope">
            {{ formatTimezoneTime(scope.row.created_at) }}
          </template>
        </el-table-column>

        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button size="mini" type="success">开启</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===2">
              <el-button size="mini" type="danger">关闭</el-button>
            </div>
          </template>
        </el-table-column>

        <el-table-column label="操作" width="300">
          <template slot-scope="scope">

            <div>
              <el-button
                size="mini"
                type="primary"
                @click="handleEdit(scope.$index, scope.row)"
              >编辑
              </el-button>
              <el-button
                size="mini"
                type="primary"
                @click="handleDevEdit(scope.$index, scope.row)"
              >配置
              </el-button>
              <el-button
                v-if="is_admin"
                size="mini"
                type="primary"
                @click="handleMoniOrder(scope.$index, scope.row)"
              >下单
              </el-button>
              <!--              <el-button-->
              <!--                size="mini"-->
              <!--                type="danger"-->
              <!--                @click="handleBindMch(scope.$index, scope.row)"-->
              <!--              >绑定-->
              <!--              </el-button>-->

            </div>
          </template>
        </el-table-column>
      </el-table>
      <pagination
        v-show="last_page>1"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />

      <addFrom ref="addForm" @addSuccess="getList" />
      <bindMch ref="bindMch" @addSuccess="getList" />
      <DevForm ref="DevForm" />
      <moniOrder ref="moniOrder" />
      <BatchConfigForm ref="BatchConfigForm" @batchConfigSuccess="getList" />
    </template>
  </div>
</template>

<script>

import { fetchList, getCountInfo } from '@/api/passageway'
import { indexAll } from '@/api/passagewaytype'
import { mapGetters } from 'vuex'
import Pagination from '@/components/Pagination'
import addFrom from '@/views/passageway/addFrom.vue'
import bindMch from '@/views/passageway/bindmch.vue'
import DevForm from '@/views/passageway/devForm.vue'
import moniOrder from '@/views/passageway/moniorder.vue'
import BatchConfigForm from '@/views/passageway/batchConfigForm.vue'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Product',
  components: { DevForm, Pagination, addFrom, bindMch, moniOrder, BatchConfigForm },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,
      tableData: [],
      total: 0,
      last_page: 0,
      listLoading: true,
      typeList: [],
      selectedChannels: [], // 选中的通道列表
      statusList: [
        {
          label: '通道状态',
          id: null
        },
        {
          label: '关闭',
          id: 2
        },
        {
          label: '开启',
          id: 1
        }
      ],
      listQuery: {
        name: null,
        status: null,
        type_id: null,
        page: 1,
        limit: 10
      }
    }
  },
  created() {
    this.is_admin = this.roles.includes('admin')

    this.getList()
    this.getAllTypeList()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {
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
      
      return incomeValue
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

    reSetQuery() {
      this.listQuery = {
        name: null,
        status: null,
        type_id: null,
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getAllTypeList() {
      const res = await indexAll()
      this.typeList = res.data
    },
    async getCountInfo(obj) {
      const res = await getCountInfo({ id: obj.id })
      obj.count = res.data.count
    },
    handleMoniOrder(index, row) {
      this.$refs.moniOrder.passageway_info = row
      this.$refs.moniOrder.addForm.passageway_id = row.id
      this.$refs.moniOrder.addForm.type_id = row.type_id
      this.$refs.moniOrder.dialogAddVisible = true
      this.$refs.moniOrder.orderRes = null
      this.$refs.moniOrder.isShowErrorRes = false
    },
    handleDevEdit(index, row) {
      this.$refs.DevForm.addForm.passageway_id = row.id
      this.$refs.DevForm.dialogTitle = `开发配置--${row.name}`
      this.$refs.DevForm.getDevInfo()
      this.$refs.DevForm.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total || 0
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleEdit(index, row) {
      this.$refs.addForm.addForm = row
      this.$refs.addForm.addForm.status = parseInt(this.$refs.addForm.addForm.status)
      this.$refs.addForm.addForm.withdraw_cost_type = parseInt(this.$refs.addForm.addForm.withdraw_cost_type)
      this.$refs.addForm.dialogTitle = row.name
      this.$refs.addForm.dialogAddVisible = true
    },
    // 绑定
    handleBindMch(index, row) {
      this.$refs.bindMch.listQuery.passageway_id = row.id
      this.$refs.bindMch.getMacList()
      this.$refs.bindMch.dialogVisible = true
    },

    showAdd() {
      this.$refs.addForm.dialogTitle = '添加产品'
      this.$refs.addForm.dialogAddVisible = true
      this.$refs.addForm.addFormInit()
    },
    
    // 处理表格选择变化
    handleSelectionChange(selection) {
      this.selectedChannels = selection
    },
    
    // 显示批量配置弹窗
    showBatchConfig() {
      if (this.selectedChannels.length === 0) {
        this.$message.warning('请先选择要配置的通道')
        return
      }
      this.$refs.BatchConfigForm.selectedChannels = this.selectedChannels
      this.$refs.BatchConfigForm.dialogTitle = `批量配置通道信息 (已选择${this.selectedChannels.length}个通道)`
      this.$refs.BatchConfigForm.dialogAddVisible = true
    }

  }

}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}

</style>
