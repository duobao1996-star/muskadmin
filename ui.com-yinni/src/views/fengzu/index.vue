<template>
  <div class="app-container">
    <el-row v-if="is_admin">
      <el-col :span="2">
        <el-button type="success" size="mini" @click="showAdd">添加</el-button>
      </el-col>
      <el-col :span="3">
        <el-button type="success" size="mini" @click="getList">刷新</el-button>
      </el-col>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
        @sort-change="sortChange"
      >
        <el-table-column
          label="序号"
          prop="id"
          width="100"
          sortable="custom"
        />
        <el-table-column
          label="名称"
          prop="name"
          width="200"
          sortable="custom"
        />
        <el-table-column
          label="创建时间"
          prop="created_at"
        >
          <template slot-scope="{row}">
            {{ formatTimezoneTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column v-if="is_admin" label="操作">
          <template slot-scope="scope">
            <div style="display: flex">
              <el-button
                size="mini"
                type="primary"
                @click="handleEdit(scope.$index, scope.row)"
              >编辑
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

      <el-dialog
        :title="dialogTitle"
        :visible.sync="dialogAddVisible"

        :close-on-click-modal="false"
        :close-on-press-escape="false"
        width="80%"
      >
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-row v-if="addForm.id > 0" :gutter="20">
            <el-col :span="12">
              <el-form-item label="Id">
                <el-input v-model="addForm.id" disabled/>
              </el-form-item>
            </el-col>
          </el-row>
          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="名称">
                <el-input v-model="addForm.name"/>
              </el-form-item>
            </el-col>
          </el-row>

          <el-form-item label="备注">
            <el-input v-model="addForm.remark"/>
          </el-form-item>
          <el-form-item label="管理密码">
            <el-input v-model="addForm.admin_password"/>
          </el-form-item>

          <el-form-item label="商户">
            <el-select v-model="addForm.mch_ids" multiple filterable placeholder="商户号"  style="width: 600px;" >
              <el-option
                v-for="item in mch_list"
                :key="item.id"
                :label="'('+ item.id +')' + item.name"
                :value="item.id"
              />
            </el-select>
          </el-form-item>

        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>

import {add, fetchList} from '@/api/fengzu'
import {mapGetters} from 'vuex'
import Pagination from '@/components/Pagination'

import {Message} from 'element-ui'
import dayjs from 'dayjs'
import {fetchList as fetchConfig} from "@/api/config";
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Product',
  components: {Pagination},
  mixins: [timezoneMixin],

  data() {
    return {
      is_admin: false,
      tableData: [],
      mch_list: [],
      total: 0,
      last_page: 0,
      dialogTitle: '',
      lastTime: '',
      dialogAddVisible: false,
      addForm: {
        'id': 0,
        'name': '',
        'code': '',
        'status': 1,
        'channel_rate': '',
        'remark': '',
        'admin_password': '',
        'mch_ids': null
      },
      listLoading: false,
      listQuery: {
        name: '',
        page: 1,
        limit: 100
      },
      timer: null,
      freshTime: 0
    }
  },
  beforeDestroy() {
    clearTimeout(this.timer)
    console.log('beforeDestroy')
  },
  beforeRouteLeave(to, from, next) {
    console.log('beforeRouteLeave')
    clearTimeout(this.timer)
    next()
  },
  destroyed() {
    clearTimeout(this.timer)
  },
  created() {
    this.is_admin = this.roles.includes('admin')
    this.getConfig()
    this.getList()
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
    async getList() {
      this.listLoading = true

      const res = await fetchList(this.listQuery)
      this.listLoading = false

      this.tableData = res.data.data
      this.total = res.data.total
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.lastTime = this.getCurrentTime()
    },
    handleEdit(index, row) {
      this.addForm = row
      this.addForm.status = parseInt(this.addForm.status)
      this.dialogTitle = row.name
      this.dialogAddVisible = true
    },
    async onSubmitAdd() {
      if (Array.isArray(this.addForm.mch_ids)) {
        this.addForm.mch_id_string = this.addForm.mch_ids.join(',')
      }
      const res = await add(this.addForm)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.dialogAddVisible = false
      this.getList()
      Message(option)
    },
    showAdd() {
      this.initData()
      this.dialogTitle = '添加分组'
      this.dialogAddVisible = true
    },
    initData() {
      this.addForm = {
        'id': 0,
        'name': '',
        'code': '',
        'status': 1,
        'channel_rate': '',
        'remark': '',
        'admin_password': '',
        'mch_ids': null
      }
    }
  }

}
</script>

<style scoped>

</style>
