<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col v-if="(roles.includes('mch') ||roles.includes('daili'))" :span="2">
        <el-button type="success" @click="showAdd">结算申请</el-button>
      </el-col>
      <el-col v-if="(roles.includes('mch') ||roles.includes('daili')) && !wallet_address" :span="3">
        <el-button type="warning" @click="showAddressAdd">地址绑定</el-button>
      </el-col>
      <el-col v-if="is_admin" :span="3">
        <el-input v-model="listQuery.mch_id" placeholder="商户号" clearable />
      </el-col>
      <el-col :span="4">
        <el-select v-model="listQuery.status" placeholder="订单状态" class="my_select">
          <el-option
            v-for="item in jiesuan_status_list"
            :key="item.value"
            :label="item.name"
            :value="item.value"
          />
        </el-select>
      </el-col>

      <el-col :span="9">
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

      <el-col :span="5">
        <el-button type="primary" @click="getList">查询</el-button>
        <el-button type="primary" @click="reSet">重置</el-button>
      </el-col>

    </el-row>

    <div v-if="is_admin" style="margin: 5px 0;">
      <el-alert
        type="success"
        effect="dark"
      >
        <div>审核笔数：
          <el-tag
            effect="dark"
            type="danger"
          >
            {{ countObj.verify_total }}
          </el-tag>
          打款笔数：
          <el-tag
            effect="dark"
          >
            {{ countObj.pay_total }}
          </el-tag>
          审核金额：
          <el-tag
            type="danger"
            effect="dark"
          >
            {{ countObj.verify_money }}
          </el-tag>
          打款金额：
          <el-tag
            effect="dark"
          >
            {{ countObj.pay_money }}
          </el-tag>
        </div>

      </el-alert>
    </div>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="id"
          label="序号"
          width="100"
        />
        <el-table-column
          prop="mch_id"
          label="商户id"
          width="100"
        />
        <el-table-column
          prop="money"
          label="申请金额"
        />
        <!--        <el-table-column-->
        <!--          prop="exchange_rate"-->
        <!--          label="汇率"-->
        <!--        />-->
        <!--        <el-table-column-->
        <!--          prop="usdt"-->
        <!--          label="usdt"-->
        <!--        />-->
        <el-table-column
          prop="address"
          label="地址"
          width="400"
        >
          <template slot-scope="scope">
            <div style="display: flex">
              <div>{{ scope.row.address }}</div>
              <el-button type="primary" :data-key="scope.row.address" size="mini" @click="handleCopy(scope.row.address,$event)">复制</el-button>
            </div>

          </template>
        </el-table-column>

        <el-table-column
          prop="created_at"
          label="时间"
          width="250"
        >

          <template slot-scope="scope">
            <div>创建：{{ formatTimezoneTime(scope.row.created_at) }}</div>
            <div>审核：{{ formatTimezoneTime(scope.row.verify_at) }}</div>
            <div>打款：{{ formatTimezoneTime(scope.row.pay_at) }}</div>
          </template>

        </el-table-column>

        <!--        1待审核  2审核通过  -1 驳回  3打款成功-->
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button size="mini" type="">待审核</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===-1 ">

              <el-button size="mini" type="danger">驳回</el-button>

            </div>
            <div v-if="parseInt(scope.row.status) ===2">
              <el-button size="mini" type="primary">审核通过</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===3">
              <el-button size="mini" type="success">打款成功</el-button>

            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="remark"
          label="备注"
          width="400"
        >
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) == -1">
              {{ scope.row.verify_text }}
            </div>
            <div v-if="scope.row.pay_img" class="demo-image__preview">
              <el-image
                style="width: 80px; height: 80px"
                :src="scope.row.pay_img"
                :preview-src-list="[scope.row.pay_img]"
              />
            </div>
            <div v-if="scope.row.remark">
              {{ scope.row.remark }}
            </div>

            <div v-if="scope.row.pay_remark">
              {{ scope.row.pay_remark }}
            </div>
          </template>
        </el-table-column>

        <el-table-column v-if="is_admin" label="操作">
          <template slot-scope="scope">
            <el-button
              v-if="is_admin && scope.row.status === 1"
              size="mini"
              ype="primary"
              @click="showVerifyBox(scope.row)"
            >审核
            </el-button>

            <el-button
              v-if="is_admin && scope.row.status === 2"
              size="mini"
              ype="primary"
              @click="showPayBox(scope.row)"
            >打款
            </el-button>
            <el-button v-if="is_admin && scope.row.status === 3" size="mini" type="success" @click="showPayBoxEdit(scope.row)">修改</el-button>
          </template>
        </el-table-column>
      </el-table>

      <pagination
        v-show="total>0"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />
    </template>

    <Verify ref="Verify" @refreshList="getList" />
    <AddJiesuan ref="AddJiesuan" @refreshList="getList" />
    <AddAddress ref="AddAddress" @refreshList="getList" />
    <PayVerify ref="PayVerify" @refreshList="getList" />
    <!--    打款审核-->

  </div>
</template>

<script>
import { withdrawIndex } from '@/api/money'

import Pagination from '@/components/Pagination'

import { mapGetters } from 'vuex'
import AddJiesuan from '@/views/jiesuan/addJiesuan.vue'
import AddAddress from '@/views/jiesuan/addAddress.vue'
import PayVerify from '@/views/jiesuan/pay_verify.vue'
import Verify from '@/views/jiesuan/verify.vue'
import { fetchList as fetchConfig } from '@/api/config'
import clip from '@/utils/clipboard'
import timezoneMixin from '@/mixins/timezone'

export default {
  components: { Verify, PayVerify, AddJiesuan, AddAddress, Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      // 打款窗口
      is_admin: false,
      tableData: [],
      jiesuan_status_list: [],
      countObj: {},
      total: 0,
      wallet_address: '',
      listLoading: true,
      listQuery: {
        mch_id: null,
        status: null,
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
    this.getConfig()
  },
  methods: {
    // handleCopy(event) {
    //   console.log(event)
    //   console.log(event.target.dataset)
    //   clip(event.target.dataset.key, event)
    // },
    handleCopy(text, event) {
      clip(text, event)
    },
    reSet() {
      this.listQuery = {
        mch_id: null,
        status: null,
        created_at: null,
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.jiesuan_status_list = res.data.jiesuan_status_list
    },
    // 打款窗口
    showPayBox(info) {
      this.$refs.PayVerify.reSetForm()
      this.$refs.PayVerify.addPayForm.id = info.id
      this.$refs.PayVerify.address = info.address
      this.$refs.PayVerify.imageUrl = ''
      this.$refs.PayVerify.dialogPayVisible = true
    },

    showPayBoxEdit(info) {
      this.$refs.PayVerify.reSetForm()
      this.$refs.PayVerify.address = info.address
      this.$refs.PayVerify.imageUrl = info.pay_img

      this.$refs.PayVerify.addPayForm.id = info.id
      this.$refs.PayVerify.addPayForm.pay_remark = info.pay_remark
      this.$refs.PayVerify.addPayForm.pay_img = info.pay_img
      this.$refs.PayVerify.addPayForm.edit = 1

      console.log(this.$refs.PayVerify.addPayForm)
      this.$refs.PayVerify.dialogPayVisible = true
    },
    // 展示审核盒子
    showVerifyBox(info) {
      this.$refs.Verify.verifyForm.id = info.id
      this.$refs.Verify.address = info.address
      this.$refs.Verify.dialogVerifyVisible = true
    },
    async showAdd() {
      this.$refs.AddJiesuan.dialogAddVisible = true
      await this.$refs.AddJiesuan.reSetForm(this.wallet_address)
      await this.$refs.AddJiesuan.refresh()
    },
    async showAddressAdd() {
      this.$refs.AddAddress.dialogAddVisible = true
      await this.$refs.AddAddress.reSetForm(this.wallet_address)
      await this.$refs.AddAddress.refresh()
    },

    async getList() {
      const res = await withdrawIndex(this.listQuery)
      this.countObj = res.data.count
      this.tableData = res.data.data
      this.total = res.data.total
      this.wallet_address = res.data.wallet_address
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },

    // 审核提交

    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped lang="scss">

</style>
