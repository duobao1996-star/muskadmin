<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="3">
        <el-select v-model="listQuery.type" placeholder="类型">
          <el-option
            v-for="item in typeList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="6">
        <el-date-picker
          v-model="listQuery.day"
          value-format="yyyy-MM-dd"
          format="yyyy-MM-dd"
          type="datetimerange"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
        />
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="getList()">查询</el-button>
        <el-button type="primary" @click="reSetQuery()">重置</el-button>
        <!--        <el-button type="success" @click="showAdd">添加</el-button>-->
      </el-col>
    </el-row>
    <!--    统计区域-->
    <div style="margin: 5px 0;">
      <el-alert
        effect="dark"
        type="success"
      >
        <div>订单交易总金额：
          <el-tag
            effect="dark"
            type="danger"
          >
            {{ countObj.sum_ok_money }}
          </el-tag>
          手续费总额：
          <el-tag
            effect="dark"
          >
            {{ countObj.sum_mch_cost }}
          </el-tag>
          总订单数：
          <el-tag
            effect="dark"
          >
            {{ countObj.sum_ok_number }}
          </el-tag>
        </div>

      </el-alert>
    </div>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
        @sort-change="handleSortChange"
      >
        <el-table-column
          label="ID"
          prop="id"
          sortable="custom"
        />

        <el-table-column
          label="日期"
          prop="day"
          sortable="custom"
        />
        <el-table-column
          prop="type"
          label="类型"
        >
          <template slot-scope="{row}">
            <span v-if="row.type === 'daishou'">代收</span>
            <span v-if="row.type === 'daifu'">代付</span>
          </template>

        </el-table-column>
        <el-table-column
          label="成功笔数"
          prop="order_ok_number"
          sortable="custom"
        />
        <el-table-column
          label="金额"
          prop="money"
          sortable="custom"
        />        <el-table-column
          label="商家费用"
          prop="mch_cost"
          sortable="custom"
        />
        <el-table-column
          prop="avg_price"
          label="均价"
          sortable="custom"
        />
        <el-table-column
          label="更新时间"
          prop="updated_at"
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

import { fetchList } from '@/api/pyeji'
import Pagination from '@/components/Pagination'
import { fetchList as fetchConfig } from '@/api/config'
import { mapGetters } from 'vuex'
export default {
  components: { Pagination },
  data() {
    return {
      is_admin: false,
      tableData: [],
      mch_list: [],
      dailiList: [],
      countObj: {},
      typeList: [
        {
          id: 'daishou',
          name: '代收'
        },
        {
          id: 'daifu',
          name: '代付'
        }
      ],
      total: 0,
      listLoading: true,
      listQuery: {
        day: '',
        name: '',
        daili_name: '',
        daili_id: '',
        mch_id: '',
        type: 'daishou',
        page: 1,
        limit: 10,
        orderKey: null,
        orderDirection: null
      },
      sortState: { prop: null, order: null } // 记录当前排序状态
    }
  },

  created() {
    this.is_admin = this.roles.includes('admin')
    this.getList()
    this.getConfig()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {
    handleSortChange({ column, prop, order }) {
      console.log(column)
      console.log(prop)
      console.log(order)
      // order: 'ascending' | 'descending' | null
      this.sortState = { prop, order }
      // 远程排序
      this.listQuery.orderKey = prop
      this.listQuery.orderDirection = order
      this.getList()
      // 本地排序
      // if (!order) {
      //   // 还原为原始顺序（这里简单起见，刷新/重拉即可；实际可保留一份原数据副本）
      //   this.tableData = [...this.tableData].sort((a, b) => 0)
      //   return
      // }
      //
      // const isAsc = order === 'ascending'
      // this.tableData = [...this.tableData].sort((a, b) => {
      //   const va = a[prop]
      //   const vb = b[prop]
      //   if (va == null && vb == null) return 0
      //   if (va == null) return 1
      //   if (vb == null) return -1
      //   if (typeof va === 'number' && typeof vb === 'number') {
      //     return isAsc ? va - vb : vb - va
      //   }
      //   // 其他类型按字符串比较
      //   const sa = String(va)
      //   const sb = String(vb)
      //   return isAsc ? sa.localeCompare(sb) : sb.localeCompare(sa)
      // })
    },
    reSetQuery() {
      this.listQuery = {
        name: '',
        daili_name: '',
        daili_id: '',
        type: 'daishou',
        page: 1,
        limit: 10,
        orderKey: null,
        orderDirection: null
      }
      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.dailiList = res.data.daili_list
      this.mch_list = res.data.mch_list
    },
    handleEdit(obj) {
      this.dialogVisible = true
      this.$nextTick(() => {
        this.$refs.orderInfo.orderInfo = obj
      })
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.countObj = res.data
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

</style>
