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
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="id"
          label="id"
        />

        <el-table-column
          prop="name"
          label="名称"
          width="350"
        />
        <el-table-column
          prop="down_times"
          label="下载次数"
        />
        <el-table-column
          prop="created_at"
          label="日期"
          width=""
        />

        <el-table-column
          prop="type"
          label="状态"
        >
          <template slot-scope="{row}">
            <span v-if="row.status == '1'">正在生成</span>
            <span v-if="row.status == '2'">正在生成</span>
            <span v-if="row.status == '3'">完成</span>
            <span v-if="row.status == '4'">失败</span>

          </template>
        </el-table-column>

        <el-table-column
          prop="type"
          label="类型"
        >
          <template slot-scope="{row}">
            <span v-if="row.type === 'daishou'">代收</span>
            <span v-if="row.type === 'daifu'">代付</span>
            <span v-if="row.type === 'zijin'">资金</span>
          </template>
        </el-table-column>

        <el-table-column label="操作">
          <template slot-scope="{row}">
            <el-link v-if="row.status == '3'" :href="row.downUrl" target="_blank">点击下载</el-link>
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

  </div>
</template>

<script>

import { fetchList } from '@/api/downfile'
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
      typeList: [
        {
          id: 'daishou',
          name: '代收'
        },
        {
          id: 'daifu',
          name: '代付'
        },
        {
          id: 'zijin',
          name: '资金'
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
        type: '',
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
    reSetQuery() {
      this.listQuery = {
        name: '',
        daili_name: '',
        daili_id: '',
        type: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig()
      this.dailiList = res.data.daili_list
      this.mch_list = res.data.mch_list
    },
    handleEdit(obj) {
      console.log(obj)
      console.log(obj)
      console.log(obj)
      console.log(obj)
      this.dialogVisible = true
      this.$nextTick(() => {
        this.$refs.orderInfo.orderInfo = obj
      })
    },
    async getList() {
      const res = await fetchList(this.listQuery)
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
