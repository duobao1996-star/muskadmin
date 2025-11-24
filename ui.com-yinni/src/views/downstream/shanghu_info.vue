<template>
  <div class="app-container">
    <el-row v-if="roles.includes('admin') ||roles.includes('daili') " :gutter="10">
      <el-col :span="3">
        <el-input v-model="listQuery.id" placeholder="Id" />
      </el-col>
      <el-col :span="4">
        <el-input v-model="listQuery.name" placeholder="名称" />
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="search()">查询</el-button>
        <el-button type="primary" @click="reSetQuery()">重置</el-button>
        <el-button type="success" @click="showAdd">添加</el-button>
      </el-col>

      <el-col v-if="is_admin" :span="8">
        <el-button type="primary" @click="showGetBatch">代收批操作</el-button>
        <el-button type="primary" @click="showPayBatch">代付批操作</el-button>
      </el-col>
    </el-row>
    <div v-if="is_admin" style="margin: 5px 0;">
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
          <!--          :stripe="true"-->
          <!--        -->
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

              <div v-if="scope.row.daili_id >0 " style="color: red">【{{ scope.row.daili.id }}】【{{
                scope.row.daili.name
              }}】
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
            label="商户费率"
            prop=""
            width="150"
          >
            <template slot-scope="scope">
              <div v-if="scope.row.daili_id > 0">
                <div><span>代收:{{ scope.row.daili_mch_daishou_rate }}</span></div>
                <div><span>代付:{{ scope.row.daili_mch_daifu_rate }}</span></div>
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
            width="250"
          />
          <el-table-column fixed="right" label="管理">
            <template slot-scope="scope">
              <div style="display: flex">
                <el-button
                  size="mini"
                  type="primary"
                  @click="handleEdit(scope.$index, scope.row)"
                ><span v-if="is_admin">编辑</span><span v-else>查看</span>
                </el-button>
                <el-button
                  v-if="roles.includes('admin')||roles.includes('daili')"
                  size="mini"
                  type="success"
                  @click="handleBind(scope.$index, scope.row)"
                >
                  代收通道
                </el-button>

                <el-button
                  v-if="roles.includes('admin')||roles.includes('daili')"
                  size="mini"
                  type="primary"
                  @click="handlePayBind(scope.$index, scope.row)"
                >
                  代付通道
                </el-button>

                <!--    不允许提现-->
                <el-button
                  size="mini"
                  type="primary"
                  @click="handleDoc(scope.$index, scope.row)"
                >MD5密钥
                </el-button>
                <el-button
                  size="mini"
                  type="warning"
                  @click="handleRsaKeys(scope.$index, scope.row)"
                >RSA签名
                </el-button>
                <el-button
                  v-if="is_admin"
                  size="mini"
                  type="danger"
                  @click="handleActionMoney(scope.$index, scope.row)"
                >本金调整
                </el-button>
                <el-button size="mini" type="success" @click="handleNeizhuan(scope.$index, scope.row)">
                  内转名单
                </el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <pagination
        v-show="last_page>1"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />

      <AddForm ref="addForm" @actionSuccess="getList()" />
      <money ref="money" @actionSuccess="getList()" />
      <Doc ref="Doc" />
      <Bind ref="Bind" />
      <PayBind ref="PayBind" />
      <getBind ref="getBind" />
      <payBatch ref="payBatch" />
      <Neizhuan ref="Neizhuan" />
      <RsaKeys ref="RsaKeys" />

    </template>
  </div>
</template>

<script>
import { fetchList, mchInfo } from '@/api/shanghu'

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
import Neizhuan from '@/views/downstream/neizhuan.vue'
import RsaKeys from '@/views/downstream/rsaKeys.vue'

export default {
  name: 'Jd',
  components: { Neizhuan, Bind, Pagination, money, AddForm, Doc, PayBind, getBind, payBatch, RsaKeys },
  data() {
    return {
      is_admin: false,
      countObj: {},
      tableData: [],
      total: 0,
      last_page: 0,
      listLoading: true,
      listQuery: {
        id: null,
        role: 'mch',
        mch_type: 'info',
        name: '',
        page: 1,
        limit: 10
      }
    }
  },
  created() {
    this.is_admin = this.roles.includes('admin')
    this.getList()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {
    // 内转人员
    handleNeizhuan(index, row) {
      this.$refs.Neizhuan.mch_id = row.id
      this.$refs.Neizhuan.info = row
      this.$refs.Neizhuan.fetchList()
      this.$refs.Neizhuan.dialogAddVisible = true
    },
    // RSA密钥管理
    handleRsaKeys(index, row) {
      this.$refs.RsaKeys.openDialog(row.id, row)
    },
    reSetQuery() {
      this.listQuery = {
        id: null,
        role: 'mch',
        mch_type: 'info',
        name: '',
        page: 1,
        limit: 10
      }
      this.getList()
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
    async handleDoc(index, row) {
      const message = '请输入谷歌验证码'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(async(value) => {
        const param = {
          id: row.id,
          google_code: value.value
        }
        console.log(param)
        console.log(param)
        const res = await mchInfo(param)
        console.log(res)
        console.log(res)
        if (res.code == 200) {
          this.$refs.Doc.dialogdocVisible = true
          this.$refs.Doc.form = res.data
        }
      }).catch(() => {

      })
    },

    handleActionMoney(index, row) {
      this.$refs.money.formReSet()
      this.$refs.money.dialogMoneyVisible = true
      this.$refs.money.id = row.id
    },

    search() {
      this.getList()
    },
    showAdd() {
      this.$refs.addForm.formReSet()
      this.$refs.addForm.addForm.role = 'mch'
      this.$refs.addForm.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.countObj = res.data.count
      this.tableData = res.data.data
      this.total = res.data.total || 0
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    async handleEdit(index, row) {
      const res = await mchInfo({ id: row.id })

      this.$refs.addForm.addForm = res.data
      this.$refs.addForm.dialogTitle = res.data.name
      this.$refs.addForm.dialogAddVisible = true
      //
      // this.$refs.addForm.addForm = row
      // this.$refs.addForm.dialogTitle = row.name
      // this.$refs.addForm.dialogAddVisible = true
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
