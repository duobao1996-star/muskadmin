<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="4">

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
        <el-input v-model="listQuery.admin_id" clearable placeholder="管理id" />
      </el-col>
      <el-col :span="4">
        <el-input v-model="listQuery.name" clearable placeholder="操作名称" />
      </el-col>
      <el-col :span="4">
        <el-input v-model="listQuery.data" clearable placeholder="内容" />
      </el-col>
      <el-col :span="6">
        <el-button type="primary" @click="getList">查询</el-button>
        <el-button type="primary" @click="reSet">重置</el-button>
      </el-col>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          label="序号"
          prop="id"
          width="100"
        />
        <el-table-column
          label="群名称"
          prop="name"
        />
        <el-table-column
          label="商户号"
          prop=""
        >
          <template slot-scope="scope">
            <div>{{ scope.row.mch_id }}</div>
          </template>
        </el-table-column>

        <el-table-column
          label="管理ID"
          prop=""
        >
          <template slot-scope="scope">
            <div>{{ scope.row.admin_id }}</div>
          </template>
        </el-table-column>

        <el-table-column label="内容" width="350">
          <template slot-scope="scope">
            <div class="content-box">
              <div class="content-box-text">
                {{ scope.row.data }}
              </div>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          label="时间"
          prop="created_at"
        >
          <template slot-scope="{row}">
            {{ formatTimezoneTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              @click="handleEdit(scope.$index, scope.row)"
            >查看</el-button>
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
        width="60%"
      >
        <div class="detail-box">
          <div> {{ addForm.name }}</div>
          <br>
          <div> {{ addForm.data }}</div>
        </div>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>

import { fetchList } from '@/api/adminaction'
import { mapGetters } from 'vuex'
import Pagination from '@/components/Pagination'

import { Message } from 'element-ui'
import { fetchList as fetchConfig } from '@/api/config'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Product',
  components: { Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,
      tableData: [],
      mch_list: [],
      total: 0,
      last_page: 0,
      dialogTitle: '',
      dialogAddVisible: false,
      statusList: [
        {
          value: 1,
          label: '发送中'
        },
        {
          value: 2,
          label: '成功'
        },
        {
          value: 3,
          label: '失败'
        }
      ],
      addForm: {
        'id': 0,
        'name': '',
        'code': '',
        'status': 1,
        'channel_rate': '',
        'remark': '',
        'admin_password': ''
      },
      listLoading: true,
      listQuery: {
        admin_id: '',
        mch_id: '',
        name: null,
        data: null,
        page: 1,
        limit: 10
      }
    }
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
      const res = await fetchConfig()
      this.mch_list = res.data.mch_list
    },
    reSet() {
      this.listQuery = {
        admin_id: null,
        mch_id: null,
        stauts: null,
        name: '',
        data: '',
        page: 1,
        limit: 10
      }
      this.getList()
    },

    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleEdit(index, row) {
      this.addForm = row
      this.addForm.status = parseInt(this.addForm.status)
      this.dialogTitle = row.name
      this.dialogAddVisible = true
    }
  }

}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}

.content-box{
  display: flex;
  align-items: center;
  .content-box-text{
    max-height: 80px;
    max-width: 300px;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;       /* 显示的行数 */
    overflow: hidden;
    text-overflow: ellipsis;
  }
}
.detail-box{
  line-height: 30px;
}
</style>
