<template>
  <div class="app-container">
    <el-row v-if="roles.includes('admin') ||roles.includes('daili') " :gutter="10">
      <el-col :span="3">
        <el-input v-model="listQuery.id" placeholder="Id" />
      </el-col>
      <el-col :span="3">
        <el-input v-model="listQuery.name" placeholder="名称" />
      </el-col>

      <el-col v-if="is_admin" :span="4">
        <el-select v-model="listQuery.daili_id" placeholder="代理商">
          <el-option
            v-for="item in dailiList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="search()">查询</el-button>
        <el-button type="primary" @click="reSetQuery()">重置</el-button>
        <!--        <el-button type="success" @click="showAdd">添加</el-button>-->
      </el-col>

      <el-col v-if="false && is_admin" :span="8">
        <el-button type="primary" @click="showGetBatch">代收批操作</el-button>
        <el-button type="primary" @click="showPayBatch">代付批操作</el-button>
      </el-col>
    </el-row>
    <div v-if="roles.includes('admin') ||roles.includes('daili') " style="margin: 5px 0;">
      <el-alert
        effect="dark"
        type="success"
      >
        <div>商户总数：
          <el-tag
            effect="dark"
          >
            {{ total }}
          </el-tag>
          本金总额：
          <el-tag
            effect="dark"
            type="danger"
          >
            {{ countObj.sum_money }}
          </el-tag>
          冻结总额：
          <el-tag
            effect="dark"
          >
            {{ countObj.sum_freeze_money }}
          </el-tag>
        </div>

      </el-alert>
    </div>
    <template>
      <div style="overflow-x: auto;">
        <el-table
          :data="tableData"
          :row-class-name="tableRowClassName"

          height="600"
        >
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
            width="200"
          >
            <template slot-scope="scope">
              <div v-if="scope.row.daili_id >0 " style="color: red">
                【{{ scope.row.daili.id }}】【{{ scope.row.daili.name }}】
              </div>
              <div>{{ scope.row.name }}</div>
            </template>
          </el-table-column>
          <el-table-column
            label="本金"
            prop="money"
            width="100"
          />
          <el-table-column
            label="冻结"
            prop="freeze_money"
            width="100"
          />
          <el-table-column
            v-if="roles.includes('admin')||roles.includes('daili')"
            label="代理费率"
            prop=""
            width="150"
          >
            <template slot-scope="scope">
              <div><span>代收:{{ scope.row.daili.daili_daishou_rate }}</span></div>
              <div><span>代付:{{ scope.row.daili.daili_daifu_rate }}</span></div>
            </template>
          </el-table-column>

          <el-table-column
            label="商户费率"
            prop=""
            width="150"
          >
            <template slot-scope="scope">
              <div><span>代收:{{ scope.row.daili_mch_daishou_rate }}</span></div>
              <div><span>代付:{{ scope.row.daili_mch_daifu_rate }}</span></div>
              <div v-if="roles.includes('admin') || roles.includes('daili')">
                <el-button
                  size="mini"
                  type="primary"
                  @click="handleDailiMchRate( scope.row)"
                ><span>调整商户费率</span>
                </el-button>

              </div>
            </template>
          </el-table-column>

          <el-table-column label="状态" width="100">
            <template slot-scope="scope">
              <div v-if="parseInt(scope.row.status) ===1">
                <el-button size="mini" type="success">正常</el-button>
              </div>
              <div v-if="parseInt(scope.row.status) ===0">
                <el-button size="mini" type="primary">未审核</el-button>
              </div>
              <div v-if="parseInt(scope.row.status) ===2">
                <el-button size="mini" type="danger">禁用</el-button>
              </div>
            </template>
          </el-table-column>
          <el-table-column
            label="添加时间"
            prop="created_at"
          />
          <el-table-column label="今日代收笔数">
            <template slot-scope="scope">
              <div>总：{{ scope.row.countInfo.daishou_num }}笔</div>
              <div>成功：{{ scope.row.countInfo.daishou_ok_num }}笔</div>
              <!--              <div>成功率：{{ scope.row.countInfo.daishou_lv }}%</div>-->
            </template>
          </el-table-column>
          <el-table-column label="今日代付笔数">
            <template slot-scope="scope">
              <div>总：{{ scope.row.countInfo.daifu_num }}笔</div>
              <div>成功：{{ scope.row.countInfo.daifu_ok_num }}笔</div>
              <!--              <div>成功率：{{ scope.row.countInfo.daifu_lv }}%</div>-->
            </template>
          </el-table-column>
          <el-table-column label="今日代收金额">
            <template slot-scope="scope">
              <div>总：{{ scope.row.countInfo.daishou_money }}</div>
              <div>成功：{{ scope.row.countInfo.daishou_ok_money }}</div>
            </template>
          </el-table-column>
          <el-table-column label="今日代付金额">
            <template slot-scope="scope">
              <div>总：{{ scope.row.countInfo.daifu_money }}</div>
              <div>成功：{{ scope.row.countInfo.daifu_ok_money }}</div>
            </template>
          </el-table-column>
          <!--            width="250"-->
          <!--          <el-table-column fixed="right" label="管理" width="400">-->
          <!--            <template slot-scope="scope">-->
          <!--              <div style="display: flex">-->
          <!--                <el-button-->
          <!--                  size="mini"-->
          <!--                  type="primary"-->
          <!--                  @click="handleEdit(scope.$index, scope.row)"-->
          <!--                ><span v-if="is_admin">编辑</span><span v-else>查看</span>-->
          <!--                </el-button>-->
          <!--                <el-button-->
          <!--                  v-if="roles.includes('admin')"-->
          <!--                  size="mini"-->
          <!--                  type="success"-->
          <!--                  @click="handleBind(scope.$index, scope.row)"-->
          <!--                >-->
          <!--                  代收通道-->
          <!--                </el-button>-->

          <!--                <el-button-->
          <!--                  v-if="roles.includes('admin')"-->
          <!--                  size="mini"-->
          <!--                  type="primary"-->
          <!--                  @click="handlePayBind(scope.$index, scope.row)"-->
          <!--                >-->
          <!--                  代付通道-->
          <!--                </el-button>-->

          <!--                &lt;!&ndash;    不允许提现&ndash;&gt;-->
          <!--                <el-button-->
          <!--                  size="mini"-->
          <!--                  type="primary"-->
          <!--                  @click="handleDoc(scope.$index, scope.row)"-->
          <!--                >对接-->
          <!--                </el-button>-->
          <!--                <el-button-->
          <!--                  v-if="is_admin"-->
          <!--                  size="mini"-->
          <!--                  type="danger"-->
          <!--                  @click="handleActionMoney(scope.$index, scope.row)"-->
          <!--                >本金调整-->
          <!--                </el-button>-->

          <!--              </div>-->

          <!--            </template>-->
          <!--          </el-table-column>-->

        </el-table>
      </div>

      <pagination
        v-show="last_page>1"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />

      <!--      <AddForm ref="addForm" @actionSuccess="getList()" />-->
      <DailiMacRate ref="DailiMacRate" @actionSuccess="getList()" />
      <!--      <money ref="money" @actionSuccess="getList()" />-->
      <!--      <Doc ref="Doc" />-->
      <!--      <Bind ref="Bind" />-->
      <!--      <PayBind ref="PayBind" />-->
      <!--      <getBind ref="getBind" />-->
      <!--      <payBatch ref="payBatch" />-->

    </template>
  </div>
</template>

<script>
import { fetchList, MchTodayCountApi } from '@/api/shanghu'

import { mapGetters } from 'vuex'
// import { fetchUpstreamList } from '@/api/reqdata'
import Pagination from '@/components/Pagination'
import money from '@/views/downstream/money.vue'
import AddForm from '@/views/downstream/addFrom.vue'
import Doc from '@/views/downstream/doc.vue'
import Bind from '@/views/downstream/bind.vue'
import PayBind from '@/views/downstream/payBind.vue'
import getBind from '@/views/downstream/getBatch.vue'
import payBatch from '@/views/downstream/payBatch.vue'
import DailiMacRate from '@/views/downstream/daili_mch_rate.vue'
import { fetchList as fetchConfig } from '@/api/config'

export default {
  name: 'Jd',
  components: { Bind, Pagination, money, AddForm, Doc, PayBind, getBind, payBatch, DailiMacRate },
  data() {
    return {
      is_admin: false,
      countObj: {},
      tableData: [],
      dailiList: [],
      total: 0,
      last_page: 0,
      listLoading: true,
      listQuery: {
        id: null,
        daili_id: null,
        role: 'mch',
        mch_type: 'daili',
        name: '',
        page: 1,
        limit: 10
      }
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
    // 调整代理商户费率
    handleDailiMchRate(row) {
      this.$refs.DailiMacRate.addForm = row
      this.$refs.DailiMacRate.dialogTitle = '调整代理商户费率'
      this.$refs.DailiMacRate.dialogAddVisible = true
    },
    reSetQuery() {
      this.listQuery = {
        id: null,
        daili_id: null,
        role: 'mch',
        mch_type: 'daili',
        name: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.dailiList = res.data.daili_list
    },
    tableRowClassName({ row, rowIndex }) {
      console.log(row.daili_id)
      // console.log(row)
      if (row.daili_id > 0
      ) {
        return 'success-row'
      } else {
        return 'warning-row'
      }
    },
    showPayBatch() {
      this.$refs.payBatch.dialogAddVisible = true
    },
    showGetBatch() {
      this.$refs.getBind.dialogAddVisible = true
    },

    handlePayBind(index, row) {
      this.$refs.PayBind.mch_id = row.id
      this.$refs.PayBind.fetchInfo()
      this.$refs.PayBind.dialogAddVisible = true
    },

    handleBind(index, row) {
      this.$refs.Bind.mch_id = row.id
      this.$refs.Bind.fetchInfo()
      this.$refs.Bind.dialogAddVisible = true
    },
    handleDoc(index, row) {
      this.$refs.Doc.dialogdocVisible = true
      this.$refs.Doc.form = row
    },

    handleActionMoney(index, row) {
      this.$refs.money.formReSet()
      this.$refs.money.dialogMoneyVisible = true
      this.$refs.money.id = row.id
    },

    search() {
      this.getList()
    },
    // 商户每日业绩查询

    async getMchTodayCount(id) {
      const param = {
        id: id
      }
      const res = await MchTodayCountApi(param)
      return res.data
    },
    showAdd() {
      this.$refs.addForm.formReSet()
      this.$refs.addForm.addForm.role = 'mch'
      this.$refs.addForm.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.countObj = res.data.count
      const tempTableData = res.data.data

      this.total = res.data.total || 0
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page

      for (let i = 0; i < tempTableData.length; i++) {
        tempTableData[i].countInfo = {
          'daishou_num': 0,
          'daifu_num': 0,
          'daishou_ok_num': 0,
          'daifu_ok_num': 0,
          'daishou_money': 0,
          'daifu_money': 0,
          'daishou_ok_money': 0,
          'daifu_ok_money': 0,
          'daishou_lv': 0,
          'daifu_lv': 0
        }
      }
      this.tableData = tempTableData
      this.$forceUpdate()
      for (let i = 0; i < tempTableData.length; i++) {
        tempTableData[i].countInfo = await this.getMchTodayCount(tempTableData[i].id)
      }
      this.$forceUpdate()
    },
    handleEdit(index, row) {
      this.$refs.addForm.addForm = row
      this.$refs.addForm.dialogTitle = row.name
      this.$refs.addForm.dialogAddVisible = true
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style lang="scss" scoped>
::v-deep .daili-line {
  margin-top: 10px;
}

.red-number {
  font-weight: 600;
  color: red;
}

.green-number {
  font-weight: 600;
  color: green;
}

::v-deep .success-row td {
  background: #f1f0f0;
  font-weight: 600;
}

//::v-deep .warning-row td{
//  background: #f1f0f0;
//  opacity: 0.5;
//}
</style>
