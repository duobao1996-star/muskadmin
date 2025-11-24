<template>
  <div class="app-container">
    <template>
      <el-row :gutter="10">

        <el-col :span="4" :xs="{span: 12, offset: 0}" v-if="is_admin">
          <el-select v-model="listQuery.mch_id" filterable placeholder="商户号" class="my_select" clearable>
            <el-option
              v-for="item in mch_list"
              :key="item.id"
              :label="'('+ item.id +')' + item.name"
              :value="item.id"
            />
          </el-select>
        </el-col>
        <el-col :span="8" :xs="{span: 24, offset: 0}">
          <el-button size="mini" type="primary" @click="getList">查询</el-button>
          <el-button size="mini" type="primary" @click="reSet">重置</el-button>
        </el-col>
      </el-row>

      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="mch_id"
          label="账号"
          width=""
        />
        <el-table-column
          prop="created_at"
          label="登录时间"
          width=""
        >
          <template slot-scope="{row}">
            {{ formatTimezoneTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column
          prop="address"
          label="登录地点"
        />
        <el-table-column
          prop="ip"
          label="ip"
        />
        <el-table-column
          prop="res"
          label="res"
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
import { fetchMchList } from '@/api/login_log'
import Pagination from '@/components/Pagination'
import { fetchList as fetchConfig } from '@/api/config'
import {mapGetters} from "vuex";
import timezoneMixin from '@/mixins/timezone'
export default {
  components: { Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,
      tableData: [],
      mch_list: [],
      total: 0,
      listLoading: true,
      listQuery: {
        mch_id: null,
        page: 1,
        limit: 10
      }
    }
  },

  created() {
    this.getConfig()
    this.is_admin = this.roles.includes('admin')
    this.getList()
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {

    reSet() {
      this.listQuery = {
        mch_id: null,
        page: 1,
        limit: 10
      }

      this.getList()
    },
    async getConfig() {
      const res = await fetchConfig(this.listQuery)
      this.mch_list = res.data.mch_list
    },

    handleEdit(obj) {
      this.dialogVisible = true
      this.$nextTick(() => {
        this.$refs.orderInfo.orderInfo = obj
      })
    },
    async getList() {
      const res = await fetchMchList(this.listQuery)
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
