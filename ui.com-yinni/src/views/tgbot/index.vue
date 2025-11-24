<template>
  <div class="app-container">
    <el-row v-if="is_admin">
      <el-col :span="4" :xs="{span: 12, offset: 0}">

        <el-select v-model="listQuery.mch_id" filterable placeholder="商户号" class="my_select" clearable>
          <el-option
            v-for="item in mch_list"
            :key="item.id"
            :label="'('+ item.id +')' + item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="4">
        <el-input v-model="listQuery.chat_title" placeholder="群名称" />
      </el-col>
      <el-col :span="4">
        <el-button type="primary" @click="search()">查询</el-button>
      </el-col>
      <el-col :span="4">
        <el-button type="success" @click="sendMessageGroup()">群发消息</el-button>
      </el-col>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        height="700"
        style="width: 100%"
      >
        <el-table-column
          label="序号"
          prop="id"
          width="100"
        />

        <el-table-column

          label="类型"
          prop="chat_type"
        />
        <el-table-column

          label="CHAT_ID"
          prop="chat_id"
        />
        <el-table-column

          label="名称"
          prop="chat_title"
        >
          <template slot-scope="scope">

            <span>{{ scope.row.chat_title }}</span>
          </template>

        </el-table-column>
        <el-table-column

          label="update_id"
          prop="update_id"
          width="200"
        />
        <el-table-column

          label="商户号"
          prop="chat_title"
        >

          <template slot-scope="scope">

            <div>{{ scope.row.mch_id }}</div>
            <div v-if="scope.row.mch">{{ scope.row.mch.name }}</div>
          </template>

        </el-table-column>
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button size="mini" type="success">启用</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===2 ">
              <el-button size="mini" type="danger">禁用</el-button>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          label="添加时间"
          prop="created_at"
          width="300"
        />
        <el-table-column label="操作">
          <template slot-scope="scope">
            <div style="display: flex">
              <el-button
                size="mini"
                type="primary"
                @click="handleEdit(scope.$index, scope.row)"
              >绑定商户
              </el-button>

              <el-button
                size="mini"
                type="primary"
                @click="handleSendGuize(scope.row)"
              >发送规则
              </el-button>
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

      <AddForm ref="addForm" @actionSuccess="getList()" />
      <money ref="money" @actionSuccess="getList()" />
      <!--      <Doc ref="Doc" />-->
      <!--      <Bind ref="Bind" />-->
      <!--      <Bind ref="Bind" />-->
      <!--      <PayBind ref="PayBind" />-->
      <!--      <getBind ref="getBind" />-->
      <!--      <payBatch ref="payBatch" />-->

    </template>
  </div>
</template>

<script>
import { fetchList, SendGuize } from '@/api/tgbot'

import { mapGetters } from 'vuex'
// import { fetchUpstreamList } from '@/api/reqdata'
import Pagination from '@/components/Pagination'
import money from './money.vue'
import AddForm from './addFrom.vue'
import Doc from '@/views/downstream/doc.vue'
import Bind from '@/views/downstream/bind.vue'
import PayBind from '@/views/downstream/payBind.vue'
import getBind from '@/views/downstream/getBatch.vue'
import payBatch from '@/views/downstream/payBatch.vue'
import {fetchList as fetchConfig} from "@/api/config";

export default {
  name: 'Jd',
  components: { Bind, Pagination, money, AddForm, Doc, PayBind, getBind, payBatch },
  data() {
    return {
      is_admin: false,
      countObj: {},
      tableData: [],
      mch_list: [],
      total: 0,
      last_page: 0,
      listLoading: true,
      listQuery: {
        mch_id: null,
        chat_title: '',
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
    async getConfig() {
      const res = await fetchConfig(this.listQuery)

      this.mch_list = res.data.mch_list
    },
    // 群发消息
    sendMessageGroup() {
      this.$refs.money.dialogMoneyVisible = true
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
    async handleSendGuize(row) {
      await SendGuize(row)
    },
    showAdd() {
      this.$refs.addForm.formReSet()
      this.$refs.addForm.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.countObj = res.data.count
      this.tableData = res.data.data
      console.log(this.tableData)
      this.total = res.data.total || 0
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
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

<style scoped>
.red-number {
  font-weight: 600;
  color: red;
}

.green-number {
  font-weight: 600;
  color: green;
}
</style>
