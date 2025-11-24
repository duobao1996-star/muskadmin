<template>
  <div class="app-container">
    <el-row v-if="is_admin">
      <el-row>
        <el-col :span="3">
          <el-input v-model="param.name" placeholder="名称" />
        </el-col>
        <el-col :span="4">
          <el-select v-model="param.upstream_id" placeholder="请选择上游">
            <el-option
              v-for="item in upstreamList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
        </el-col>
        <el-col :span="4">
          <el-select v-model="param.downstream_id" placeholder="请选择媒体">
            <el-option
              v-for="item in downstreamList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
        </el-col>
        <el-col :span="7">
          <el-button v-if="is_admin" type="primary" @click="getList()">查询</el-button>
          <el-button v-if="is_admin" type="reset" @click="resetParam()">重置</el-button>
          <el-button v-if="is_admin" type="success" @click="showAdd">添加</el-button>
        </el-col>
      </el-row>

    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          label="序号"
          prop="id"
          width="60"
        />
        <el-table-column
          label="名称"
          prop="name"
          width="150"
        />
        <!--        <el-table-column label="账号" width="150">-->
        <!--          <template slot-scope="scope">-->

        <!--            <div>账号：{{ userAccountName(scope.row) }}</div>-->
        <!--          </template>-->
        <!--        </el-table-column>-->
        <el-table-column label="链路" width="150">
          <template slot-scope="scope">
            <div>上游：{{ scope.row.upstream.name }}</div>
            <div>媒体：{{ scope.row.downstream.name }}</div>
          </template>
        </el-table-column>

        <el-table-column
          label="广告位"
          prop="ad_type_obj.name"
          width="200"
        />
        <!--        <el-table-column label="参数" width="320">-->
        <!--          <template slot-scope="scope">-->
        <!--            <div v-if="is_admin">-->
        <!--              <div>posId:{{ scope.row.posId }}</div>-->
        <!--              <div>platformId:{{ scope.row.platformId }}</div>-->
        <!--              <div>token:{{ scope.row.token }}</div>-->
        <!--            </div>-->
        <!--            <div>mark:{{ scope.row.mark }}</div>-->
        <!--          </template>-->
        <!--        </el-table-column>-->
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===0">
              <el-button size="mini" type="primary">未审核</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button size="mini" type="success">已审核</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===2">
              <el-button size="mini" type="danger">禁用</el-button>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="消耗方式">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.post_price_type) ===1">
              <el-button size="mini" type="primary">固价</el-button>
            </div>
            <div v-if="parseInt(scope.row.post_price_type) ===2">
              <el-button size="mini" type="success">竞价</el-button>
            </div>
            <div v-if="parseInt(scope.row.post_price_type) ===3">
              <el-button size="mini" type="warning">分成</el-button>
            </div>
          </template>
        </el-table-column>

        <el-table-column label="下游填充最低价">
          <template slot-scope="scope">
            <span v-if="scope.row.post_price_type == 2">{{ scope.row.bidfloor }}</span>
            <span v-if="scope.row.post_price_type == 1"> {{ scope.row.cpm == 0 ? scope.row.cpc :scope.row.cpm }} </span>
          </template>
        </el-table-column>
        <el-table-column label="系数">
          <template slot-scope="scope">
            <span v-if="scope.row.post_price_type == 2">{{ scope.row.post_price_ratio }}</span>
            <span v-if="scope.row.post_price_type == 1"> 0 </span>
          </template>
        </el-table-column>
        <!--        <el-table-column label="代理">-->
        <!--          <template slot-scope="scope">-->
        <!--            <div v-if="parseInt(scope.row.daili_id) >0">-->
        <!--              <el-button size="mini" type="primary">启用代理</el-button>-->
        <!--            </div>-->
        <!--          </template>-->
        <!--        </el-table-column>-->
        <el-table-column
          label="备注"
          prop="remark"
        />
        <el-table-column label="操作" width="350">
          <template slot-scope="scope">
            <el-button
              v-if="is_admin"
              size="mini"
              type="success"
              @click="handleIncome(scope.$index, scope.row)"
            >消耗
            </el-button>
            <!--            <el-button-->
            <!--              v-if="is_admin"-->
            <!--              size="mini"-->
            <!--              type="primary"-->
            <!--              @click="handlePrice(scope.$index, scope.row)"-->
            <!--            >调价-->
            <!--            </el-button>-->
            <el-button
              v-if="is_admin"
              size="mini"
              type="primary"
              @click="handleEdit(scope.$index, scope.row)"
            >编辑
            </el-button>
            <!--            <el-button-->
            <!--              size="mini"-->
            <!--              @click="handleShowCount(scope.$index, scope.row)"-->
            <!--            >统计-->
            <!--            </el-button>-->
            <!--            <el-button-->
            <!--              size="mini"-->
            <!--              type="success"-->
            <!--              @click="handleAdH(scope.$index, scope.row)"-->
            <!--            >投放-->
            <!--            </el-button>-->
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
      <el-dialog
        :visible.sync="dialogAddVisible"
        width="50%"
      >
        <EditBase
          :ad-type-list="adTypeList"
          :downstream-list="downstreamList"
          :daili-id-list="dailiIdList"
          :upstream-list="upstreamList"
          :add-form="addForm"
          :user-list="userList"
        />
        <span slot="footer" class="dialog-footer">
          <el-button @click="dialogAddVisible = false">取 消</el-button>
          <el-button type="primary" @click="onSubmitAdd">确 定</el-button>
        </span>
      </el-dialog>
      <el-dialog
        :before-close="handleClose"
        :visible.sync="dialogVisible"
        title="统计数据"
        width="70%"
      >
        <div>
          <count ref="count" />
        </div>
        <el-button @click="dialogVisible = false">取 消</el-button>
      </el-dialog>
      <el-dialog
        :before-close="handleClose"
        :visible.sync="dialogADHVisible"
        title="投放时间控制"
        width="60%"
      >
        <ts ref="ts" />
        <span slot="footer" class="dialog-footer">
          <el-button @click="dialogADHVisible = false">取 消</el-button>
        </span>
      </el-dialog>

      <el-dialog
        :visible.sync="dialogPriceVisible"
        title="调价"
        width="70%"
      >
        <Editprice
          :add-form="addForm"
        />
        <span slot="footer" class="dialog-footer">
          <el-button @click="dialogPriceVisible = false">取 消</el-button>
          <el-button type="primary" @click="onSubmitAdd">确 定</el-button>
        </span>
      </el-dialog>

      <el-dialog
        :visible.sync="dialogIncomeVisible"
        title="消耗"
        width="70%"
      >
        <EditIncome
          :add-form="addForm"
        />
        <span slot="footer" class="dialog-footer">
          <el-button @click="dialogIncomeVisible = false">取 消</el-button>
          <el-button type="primary" @click="onSubmitAdd">确 定</el-button>
        </span>
      </el-dialog>
    </template>
  </div>
</template>

<script>
import { add, adTypeList, fetchList, getDownstreamList, getUpstreamList, doGetdailiIdList } from '@/api/ad_position'

import { fetchList as fetchUserList } from '../../api/shanghu'

import Pagination from '@/components/Pagination' // Secondary package based on el-pagination
import count from './count'
import ts from './ts'
import Editprice from './editprice'
import EditBase from './editBase'
import { mapGetters } from 'vuex' // Secondary package based on el-pagination
import { Message } from 'element-ui'
import EditIncome from './editIncome'

export default {
  name: 'AdPosition',
  components: { EditIncome, Pagination, count, ts, Editprice, EditBase },
  data() {
    return {
      dialogIncomeVisible: false,
      dialogPriceVisible: false,
      adTypeList: [],
      dialogADHVisible: false,
      upstreamList: [],
      downstreamList: [],
      dailiIdList: [],
      userList: [],
      addForm: {
        downstream_id: 1,
        upstream_id: [],
        name: '',
        remark: '',
        platformId: '',
        status: 1,
        token: '',
        posId: '',
        pingtai_ratio: 100,
        downstream_ratio: 80,
        ad_type: 1,
        bidfloor: 1,
        post_price: 500,
        daili_id: 0,
        post_price_type: 1,
        post_price_ratio: 1.3,
        cpm: 0,
        cpc: 0,
        income_time: 0,
        income_scale: 0,
        mode_id: 0
      },
      form: {
        name: ''
      },
      dialogTitle: '添加',
      param: {},
      dialogVisible: false,
      dialogAddVisible: false,
      tableData: [],
      total: 0,
      listLoading: true,
      listQuery: {
        page: 1,
        limit: 20
      },
      is_admin: false
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  created() {
    this.getAdTypeList()
    this.is_admin = this.roles.includes('admin')
    this.getList()
    this.getDownstreamList()
    this.getUpstreamList()
    this.getDailiIdList()
    this.getUserList()
  },
  methods: {
    userAccountName(row) {
      if (row.user) {
        return row.user.name
      } else {
        return '未定义'
      }
    },
    // 收益编辑
    handleIncome(index, row) {
      this.addForm = row
      this.dialogTitle = row.name
      this.dialogIncomeVisible = true
    },
    // 添加
    handlePrice(index, row) {
      this.addForm = row
      this.dialogTitle = row.name
      this.dialogPriceVisible = true
    },
    resetParam() {
      this.param = {}
      this.getList()
    },
    async getUserList() {
      const res = await fetchUserList({ 'type': 'downstream' })
      this.userList = res.data.item
    },
    async getDailiIdList() {
      const res = await doGetdailiIdList()
      this.dailiIdList = res.data.items
    },
    async getAdTypeList() {
      const res = await adTypeList(this.param)
      this.adTypeList = res.data.items
    },
    handleAdH(index, row) {
      this.dialogADHVisible = true
      this.$nextTick(() => {
        this.$refs.ts.ad_position_id = row.id
      })
    },
    async getDownstreamList() {
      const res = await getDownstreamList(this.param)
      this.downstreamList = res.data.items
    },
    async getUpstreamList() {
      const res = await getUpstreamList({})
      this.upstreamList = res.data.items
    },
    showAdd() {
      this.resetAddForm()
      this.dialogAddVisible = true
    },
    resetAddForm() {
      this.addForm = {
        downstream_id: 1,
        upstream_id: [],
        name: '',
        remark: '',
        platformId: '',
        status: 1,
        token: '',
        posId: '',
        pingtai_ratio: 100,
        downstream_ratio: 80,
        ad_type: 1,
        bidfloor: 1,
        post_price: 500,
        daili_id: 0,
        post_price_type: 0,
        post_price_ratio: 1.3,
        mode_id: 0
      }
    },
    async getList() {
      // Object.assign(this.param, this.listQuery)
      // this.param.assign(this.listQuery)
      const res = await fetchList(Object.assign(this.param, this.listQuery))
      this.tableData = res.data.data
      this.total = res.data.total
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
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
      Message(option)

      this.getList()
      this.dialogAddVisible = false
      this.dialogIncomeVisible = false
      this.dialogPriceVisible = false
    },
    handleShowCount(index, row) {
      const queryData = {
        ad_position_id: row.id
      }
      this.$router.push({ 'path': '/reqdata/statistics', query: queryData })
      // this.dialogTitle = row.name
      // this.dialogVisible = true
      // this.$nextTick(() => {
      //   this.$refs.count.ad_position_id = row.id
      // })
    },
    handleEdit(index, row) {
      this.addForm = row
      this.dialogTitle = row.name
      this.dialogAddVisible = true
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.my_select {
  width: 500px;
}
</style>
