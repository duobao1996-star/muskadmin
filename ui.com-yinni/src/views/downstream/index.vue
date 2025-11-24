<template>
  <div class="app-container">
    <el-row v-if="roles.includes('admin') ||roles.includes('daili') " :gutter="10">
      <el-col :span="3" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.id" filterable placeholder="商户号" class="my_select" clearable>
          <el-option
            v-for="item in mch_list"
            :key="item.id"
            :label="'('+ item.id +')' + item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3" :xs="{span: 12, offset: 0}">
        <el-select v-model="listQuery.fengzu_id" filterable placeholder="分组" class="my_select" clearable>
          <el-option
            v-for="item in fengzu_list"
            :key="item.id"
            :label=" item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3">
        <el-select v-model="listQuery.daili_id" placeholder="代理商">
          <el-option
            v-for="item in dailiList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="3">
        <el-select v-model="listQuery.mch_type" placeholder="商户类型">
          <el-option
            v-for="item in mchTypeList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-col>
      <el-col :span="6">
        <el-button size="mini" type="primary" @click="search()">查询</el-button>
        <el-button size="mini" type="primary" @click="reSetQuery()">重置</el-button>
        <el-button size="mini" type="success" @click="showAdd">添加</el-button>
        <!--        <el-button :loading="listLoading" size="mini" type="" @click="setRefresh()">自刷({{ freshTime }})秒</el-button>-->

      </el-col>

      <el-col v-if="is_admin" :span="5">
        <el-button size="mini" type="primary" @click="showGetBatch">代收批操作</el-button>
        <el-button size="mini" type="primary" @click="showPayBatch">代付批操作</el-button>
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
          {{ lastTime }}
        </div>

      </el-alert>
    </div>
    <!--          height="600"-->
    <template>
      <div style="overflow: auto;">
        <el-table
          :data="tableData"
          :row-class-name="tableRowClassName"
          @sort-change="sortChange"
        >
          <!--          :stripe="true"-->
          <!--        -->
          <el-table-column
            fixed
            label="序号"
            prop="id"
            sortable="custom"
            width="100"
          />

          <el-table-column
            label="名称"
            prop="name"

            width="150"
          >
            <template slot-scope="scope">
              <div>{{ scope.row.name }}</div>
            </template>
          </el-table-column>

          <el-table-column
            v-if="is_admin"
            label="代收成功率"
            prop="daishou_chenglv"
            sortable="custom"
            width="170"
          >
            <!--              v-if="scope.row.showCount"-->
            <template slot-scope="scope">
              <div>
                <div>
                  <!--                  <div>-->
                  <!--                    <span>成功率/时:{{ scope.row.daishoulv.hour_lv }}</span>-->
                  <!--                    <el-tooltip-->
                  <!--                      :content="'成交量'+scope.row.daishoulv.hour_ok_number +'总单量:'+scope.row.daishoulv.hour_sum_number"-->
                  <!--                      class="item"-->
                  <!--                      effect="dark"-->
                  <!--                      placement="top"-->
                  <!--                    >-->
                  <!--                      <i class="el-icon-question" />-->
                  <!--                    </el-tooltip>-->
                  <!--                  </div>-->
                  <div>
                    <span>成功率/天:{{ scope.row.daishou_chenglv }}</span>
                    <el-tooltip
                      :content="'成交量'+scope.row.daishoulv.today_ok_num +'总单量:'+scope.row.daishoulv.today_sum_num"
                      class="item"
                      effect="dark"
                      placement="top"
                    >
                      <i class="el-icon-question"/>
                    </el-tooltip>
                  </div>
                </div>
              </div>
              <!--              <el-button size="mini" type="success" @click="getCountInfo(scope.row)">点击显示</el-button>-->
            </template>
          </el-table-column>
          <el-table-column
            v-if="is_admin"
            label="代付成功率"
            prop="daifu_chenglve"
            sortable="custom"
            width="170"
          >
            <!--              v-if="scope.row.showCount"-->
            <template slot-scope="scope">
              <div>
                <div>
                  <!--                  <div>-->
                  <!--                    <span>成功率/时:{{ scope.row.daifulv.hour_lv }}</span>-->
                  <!--                    <el-tooltip-->
                  <!--                      :content="'成交量'+scope.row.daifulv.hour_ok_number +'总单量:'+scope.row.daifulv.hour_sum_number"-->
                  <!--                      class="item"-->
                  <!--                      effect="dark"-->
                  <!--                      placement="top"-->
                  <!--                    >-->
                  <!--                      <i class="el-icon-question" />-->
                  <!--                    </el-tooltip>-->
                  <!--                  </div>-->
                  <div>
                    <span>成功率/天:{{ scope.row.daifu_chenglve }}</span>
                    <el-tooltip
                      :content="'成交量'+scope.row.daifulv.today_ok_num +'总单量:'+scope.row.daifulv.today_sum_num"
                      class="item"
                      effect="dark"
                      placement="top"
                    >
                      <i class="el-icon-question"/>
                    </el-tooltip>
                  </div>
                </div>
              </div>
              <!--              <el-button size="mini" type="success" @click="getCountInfo(scope.row)">点击显示</el-button>-->
            </template>
          </el-table-column>

          <el-table-column
            label="代理"
            prop="name"
            width="100"
          >
            <template slot-scope="scope">
              <div v-if="scope.row.daili_id >0">【{{ scope.row.daili.name }}】</div>
            </template>
          </el-table-column>
          <el-table-column
            label="本金"
            prop="money"
            sortable="custom"
            width="100"
          />
          <el-table-column
            label="冻结"
            prop="freeze_money"
            sortable="custom"
            width="100"
          />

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
            sortable="custom"
            width="200"
          >
            <template slot-scope="{row}">
              {{ formatTimezoneTime(row.created_at) }}
            </template>
          </el-table-column>
          <!--          fixed="right"-->
          <el-table-column fixed="right" label="管理">
            <template slot-scope="scope">
              <!-- 第一行：编辑、本金调整、内转名单 -->
              <div style="display: flex; margin-bottom: 5px;">
                <el-button
                  v-if="!roles.includes('kefu')"
                  size="mini"
                  type="primary"
                  @click="handleEdit(scope.$index, scope.row)"
                ><span v-if="is_admin">编辑</span><span v-else>查看</span>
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
              
              <!-- 第二行：对接、代收通道、代付通道 -->
              <div style="display: flex;">
                <el-button
                  size="mini"
                  type="primary"
                  @click="handleDoc(scope.$index, scope.row)"
                >对接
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

      <AddForm ref="addForm" @actionSuccess="getList()"/>
      <money ref="money" @actionSuccess="getList()"/>
      <Doc ref="Doc"/>
      <Bind ref="Bind"/>
      <PayBind ref="PayBind"/>
      <getBind ref="getBind"/>
      <payBatch ref="payBatch"/>
      <Neizhuan ref="Neizhuan"/>
    </template>
  </div>
</template>

<script>
import {fetchList, getChenglvCountApi, getCountDataApi, getCountInInfo, getCountOutInfo, mchInfo} from '@/api/shanghu'

import {mapGetters} from 'vuex'
// import { fetchUpstreamList } from '@/api/reqdata'
import Pagination from '@/components/Pagination'
import money from '@/views/downstream/money.vue'
import AddForm from '@/views/downstream/addFrom.vue'
import Doc from '@/views/downstream/doc.vue'
import Bind from '@/views/downstream/bind.vue'
import Neizhuan from '@/views/downstream/neizhuan.vue'
import PayBind from '@/views/downstream/payBind.vue'
import getBind from '@/views/downstream/getBatch.vue'
import payBatch from '@/views/downstream/payBatch.vue'
import {fetchList as fetchConfig} from '@/api/config'
import dayjs from 'dayjs'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Jd',
  components: {Bind, Pagination, money, AddForm, Doc, PayBind, getBind, payBatch, Neizhuan},
  mixins: [timezoneMixin],
  data() {
    return {
      timer: null,
      freshTime: 0,
      is_admin: false,
      countObj: {},
      tableData: [],
      dailiList: [],
      mch_list: [],
      fengzu_list: [],
      mchTypeList: [
        {
          id: 'putong',
          name: '普通商户'
        },
        {
          id: 'daili',
          name: '代理商户'
        }
      ],
      lastTime: '',
      total: 0,
      last_page: 0,
      listLoading: false,
      listQuery: {
        id: null,
        daili_id: null,
        role: 'mch',
        mch_type: '',
        name: '',
        page: 1,
        limit: 10,
        fengzu_id: null
      },
      configCache: null // 配置数据缓存
    }
  },
  created() {
    this.is_admin = this.roles.includes('admin')
    this.initPage()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {

    setRefresh() {
      this.$prompt('请输入刷新间隔(0为关闭)', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消'

      }).then(({value}) => {
        this.freshTime = parseInt(value)
        clearTimeout(this.timer)
        if (this.freshTime > 0) {
          this.timer = setInterval(() => {
            this.getList()
          }, this.freshTime * 1000)
        }
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '取消'
        })
      })
    },
    async getChenglvCount(obj) {
      try {
        const resOut = await getChenglvCountApi({id: obj.id})
        obj.daishoulv = resOut.data.daishoulv
        obj.daifulv = resOut.data.daifulv
      } catch (error) {
        console.error(`获取商户 ${obj.id} 成功率数据失败:`, error)
        // 设置默认值，避免显示异常
        obj.daishoulv = { today_ok_num: 0, today_sum_num: 0 }
        obj.daifulv = { today_ok_num: 0, today_sum_num: 0 }
      }
    },

    async getCountInfo(obj) {
      obj.showCount = !obj.showCount
      const resOut = await getCountOutInfo({id: obj.id})
      obj.countout = resOut.data.count
      console.log(obj.countout)
      const resIn = await getCountInInfo({id: obj.id})
      obj.countin = resIn.data.count
      console.log(obj.countin)
    },
    // 内转人员
    handleNeizhuan(index, row) {
      this.$refs.Neizhuan.mch_id = row.id
      this.$refs.Neizhuan.info = row
      this.$refs.Neizhuan.fetchList()
      this.$refs.Neizhuan.dialogAddVisible = true
    },
    // 调整排序
    sortChange(a) {
      this.listQuery.order = 'id desc'
      if (a.prop && a.order) {
        if (a.order === 'descending') {
          this.listQuery.order = a.prop + ' desc'
        }
        if (a.order === 'ascending') {
          this.listQuery.order = a.prop + ' asc'
        }
      }
      this.getList()
    },
    async getConfig() {
      try {
        const res = await fetchConfig()
        this.dailiList = res.data.daili_list
        this.mch_list = res.data.mch_list
        this.fengzu_list = res.data.fengzu_list
        
        // 缓存配置数据，避免重复请求
        this.configCache = {
          dailiList: res.data.daili_list,
          mch_list: res.data.mch_list,
          fengzu_list: res.data.fengzu_list,
          timestamp: Date.now()
        }
        
        return res
      } catch (error) {
        console.error('获取配置数据失败:', error)
        this.$message.error('获取配置数据失败')
        throw error
      }
    },
    reSetQuery() {
      this.listQuery = {
        id: null,
        daili_id: null,
        role: 'mch',
        mch_type: null,
        fengzu_id: null,
        name: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },
    tableRowClassName({row, rowIndex}) {
      console.log(row.daili_id)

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
      this.$refs.Bind.batchSetFromInit()
      this.$refs.Bind.dialogAddVisible = true
    },
    async handleDoc(index, row) {
      const res = await mchInfo({id: row.id})
      this.$refs.Doc.dialogdocVisible = true
      this.$refs.Doc.form = res.data
      // this.$refs.Doc.form = row
    },

    handleActionMoney(index, row) {
      this.$refs.money.formReSet()
      this.$refs.money.dialogMoneyVisible = true
      this.$refs.money.id = row.id
    },

    search() {
      this.listQuery.page = 1 // 重置到第一页
      this.getList()
    },
    showAdd() {
      this.$refs.addForm.formReSet()
      this.$refs.addForm.addForm.role = 'mch'
      this.$refs.addForm.dialogAddVisible = true
    },
    // 初始化页面 - 并行加载关键数据
    async initPage() {
      try {
        // 并行加载配置数据和商户列表
        const [configRes, listRes] = await Promise.all([
          this.getConfig(),
          this.getList()
        ])
        
        // 延迟加载成功率数据，不阻塞主列表显示
        this.$nextTick(() => {
          this.loadSuccessRateData()
        })
        
        // 延迟加载统计数据
        this.$nextTick(() => {
          this.getCountData()
        })
        
      } catch (error) {
        console.error('页面初始化失败:', error)
        this.$message.error('页面加载失败，请刷新重试')
      }
    },
    
    async getList() {
      this.listLoading = true
      try {
        const res = await fetchList(this.listQuery)
        this.listLoading = false

        this.tableData = res.data.data
        this.total = res.data.total || 0
        this.last_page = res.data.last_page
        this.listQuery.page = res.data.current_page
        this.listQuery.limit = res.data.per_page

        this.lastTime = this.getCurrentTime()
        
        return res
      } catch (error) {
        this.listLoading = false
        console.error('获取商户列表失败:', error)
        this.$message.error('获取商户列表失败')
        throw error
      }
    },
    
    // 延迟加载成功率数据
    async loadSuccessRateData() {
      if (!this.tableData || this.tableData.length === 0) return
      
      try {
        // 批量获取成功率数据，减少请求次数
        const promises = this.tableData.map(item => this.getChenglvCount(item))
        await Promise.all(promises)
        this.$forceUpdate()
      } catch (error) {
        console.error('加载成功率数据失败:', error)
      }
    },
    async getCountData() {
      try {
        const res = await getCountDataApi(this.listQuery)
        this.countObj = res.data
      } catch (error) {
        console.error('获取统计数据失败:', error)
        // 设置默认值
        this.countObj = { sum_money: 0, sum_freeze_money: 0 }
      }
    },

    async handleEdit(index, row) {
      const res = await mchInfo({id: row.id})

      this.$refs.addForm.addForm = res.data
      this.$refs.addForm.dialogTitle = res.data.name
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
