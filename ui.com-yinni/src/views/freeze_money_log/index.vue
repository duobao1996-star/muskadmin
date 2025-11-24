<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col v-if="is_admin" :span="3">
        <el-input v-model="listQuery.mch_id" placeholder="商户号" clearable />
      </el-col>

      <el-col :span="8">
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
      <el-col :span="3">
        <el-button type="primary" @click="getList">查询</el-button>
        <el-button type="primary" @click="reSet">重置</el-button>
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
          prop="mch_id"
          label="商户号"
          width="120"
        />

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
        />

        <el-table-column
          prop="action_money"
          label="发生金额"
          width="120"
        >

          <template slot-scope="scope">
            <div v-if="scope.row.action_money>0">
              <span class="red-number">{{ scope.row.action_money }}</span>
            </div>
            <div v-else>
              <span class="green-number">{{ scope.row.action_money }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="after_money"
          label="发生后"
          width="120"
        />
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
import { FreezeMoneyLog, MoneyLog } from '@/api/money'
import Pagination from '@/components/Pagination'
import { mapGetters } from 'vuex'
import timezoneMixin from '@/mixins/timezone'

export default {
  components: { Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,
      tableData: [],
      total: 0,
      listLoading: true,
      listQuery: {
        mch_id: null,
        created_at: null,
        page: 1,
        limit: 10
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  created() {
    this.is_admin = this.roles.includes('admin')
    this.getList()
  },
  methods: {
    reSet() {
      this.listQuery = {
        mch_id: null,
        created_at: null,
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getList() {
      const res = await FreezeMoneyLog(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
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
.red-number{
  font-weight: 600;
  color: red;
}
.green-number{
  font-weight: 600;
  color: green;
}
</style>
