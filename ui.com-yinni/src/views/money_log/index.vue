<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col v-if="roles.includes('admin') ||roles.includes('daili')" :span="2">
        <el-input v-model="listQuery.mch_id" placeholder="商户号" clearable />
      </el-col>
      <el-col :span="3">
        <el-input v-model="listQuery.out_trade_no" placeholder="平台订单号" clearable />
      </el-col>
      <el-col :span="3">
        <el-input v-model="listQuery.order_num" placeholder="商户订单号" clearable />
      </el-col>

      <el-col :span="6">
        <el-date-picker

          v-model="listQuery.created_at"
          value-format="yyyy-MM-dd HH:mm:ss"
          format="yyyy-MM-dd HH:mm:ss"
          type="datetimerange"
          range-separator="至"
          start-placeholder="发生开始日期"
          end-placeholder="发生结束日期"
        />
      </el-col>
    </el-row>
    <br>
    <el-row :gutter="20">
      <el-col :span="4">
        <el-select v-model="listQuery.type" clearable placeholder="类型" class="my_select">
          <el-option
            v-for="item in money_type_list"
            :key="item.type"
            :label="item.name"
            :value="item.type"
          />
        </el-select>
      </el-col>
      <el-col :span="4">
        <el-select v-model="listQuery.direction" clearable placeholder="方向" class="my_select">
          <el-option
            v-for="item in direction_list"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="getList">查询</el-button>
        <el-button type="primary" @click="reSet">重置</el-button>
        <el-button type="success" @click="dealEexport">导出</el-button>
      </el-col>

    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="created_at"
          label="时间"
          width=""
        >
          <template slot-scope="{row}">
            {{ formatTimezoneTime(row.created_at) }}
          </template>
        </el-table-column>

        <el-table-column
          label="商户"
          prop="out_trade_no"
          width="200"
        >
          <template slot-scope="scope">
            <div>
              <span>{{ scope.row.mch_id }}</span>
            </div>
            <div>
              <span>{{ scope.row.mch.name }}</span>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          prop="type_name"
          label="类型"
        >
          <template slot-scope="scope">
            <div v-if="scope.row.action_money>0">
              <span class="red-number">{{ scope.row.type_name }}</span>
            </div>
            <div v-else>
              <span class="green-number">{{ scope.row.type_name }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="before_money"
          label="发生前"
          width="120"
        >
          <template slot-scope="scope">
            <div class="amount-display">
              <div class="numeric-amount">{{ scope.row.before_money }}</div>
              <div v-if="scope.row.before_money" class="chinese-amount">
                {{ formatAmountToChinese(scope.row.before_money) }}
              </div>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          prop="action_money"
          label="发生金额"
          width="120"
        >

          <template slot-scope="scope">
            <div class="amount-display">
              <div v-if="scope.row.action_money>0" class="numeric-amount red-number">
                {{ scope.row.action_money }}
              </div>
              <div v-else class="numeric-amount green-number">
                {{ scope.row.action_money }}
              </div>
              <div v-if="scope.row.action_money" class="chinese-amount">
                {{ formatAmountToChinese(scope.row.action_money) }}
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="after_money"
          label="发生后"
          width="120"
        >
          <template slot-scope="scope">
            <div class="amount-display">
              <div class="numeric-amount">{{ scope.row.after_money }}</div>
              <div v-if="scope.row.after_money" class="chinese-amount">
                {{ formatAmountToChinese(scope.row.after_money) }}
              </div>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          prop="action_money"
          label="单号"
          width="300"
        >
          <template slot-scope="scope">
            <div>
              <span>平台：{{ scope.row.out_trade_no }}</span>
            </div>
            <div>
              <span>商户：{{ scope.row.order_num }}</span>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          prop="remark"
          label="备注"
        />
      </el-table>

      <pagination
        v-show="total>0"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />
    </template>

  </div>
</template>

<script>
import { MoneyLog, MoneyLogExport } from '@/api/money'
import Pagination from '@/components/Pagination'
import { fetchList as fetchConfig } from '@/api/config'
import { mapGetters } from 'vuex'
import { formatAmountToChinese } from '@/utils/amount'
import dayjs from 'dayjs'
import timezoneMixin from '@/mixins/timezone'

export default {
  components: { Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,
      tableData: [],
      direction_list: [],
      money_type_list: [],
      total: 0,
      listLoading: true,
      listQuery: {
        mch_id: null,
        order_num: null,
        out_trade_no: null,
        created_at: null,
        type: null,
        direction: null,
        page: 1,
        password: '',
        limit: 10
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  async created() {
    this.is_admin = this.roles.includes('admin')
    // const today = dayjs().startOf('day')
    // const tomorrow = dayjs().add(1, 'day')
    // const dayjs = require('dayjs');
    // this.initCreateAt = [
    //   today.format('YYYY-MM-DD HH:mm:ss'),
    //   tomorrow.format('YYYY-MM-DD 00:00:00')
    // ]
    // this.listQuery.created_at = this.initCreateAt
    await this.getConfig()
    this.getList()
  },
  methods: {
    // 使用全局工具函数
    formatAmountToChinese,
    // 导出数据
    async  dealEexport() {
      this.$prompt('你确定要执行导出操作?\n请输入管理密码', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(async(value) => {
        this.listQuery.password = value.value
        const res = await MoneyLogExport(this.listQuery)
      }).catch((val) => {
        this.$message({
          type: 'info',
          message: val.message
        })
      })
    },

    reSet() {
      this.listQuery = {
        mch_id: null,
        order_num: null,
        out_trade_no: null,
        type: null,
        direction: null,
        created_at: null,
        page: 1,
        password: '',
        limit: 10
      }
      this.listQuery.created_at = this.initCreateAt
      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.money_type_list = res.data.money_type_list
      this.direction_list = res.data.direction_list
      this.listQuery.created_at = res.data.initCreateAt
    },
    async getList() {
      const res = await MoneyLog(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total || 0
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.amount-display {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.numeric-amount {
  font-weight: bold;
  margin-bottom: 2px;
}

.chinese-amount {
  font-size: 11px;
  color: #67C23A;
  font-weight: bold;
  white-space: nowrap;
}

.red-number{
  font-weight: 600;
  color: red;
}
.green-number{
  font-weight: 600;
  color: green;
}
</style>
