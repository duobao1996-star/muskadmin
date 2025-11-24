<template>
  <div class="app-container">
    <el-row :gutter="20">
      <el-col :span="4">
        <el-input v-model="listQuery.batch_number" clearable placeholder="发送批次" />
      </el-col>
      <el-col :span="4">
        <el-input v-model="listQuery.mch_id" clearable placeholder="商户号" />
      </el-col>
      <el-col :span="4">
        <el-select v-model="listQuery.status" placeholder="状态" class="my_select" clearable>
          <el-option
            v-for="item in statusList"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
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
          prop="chat_title"
        />
        <el-table-column
          label="商户号"
          prop=""
        >
          <template slot-scope="scope">
            <div>{{ scope.row.mch_id }}</div>
            <div v-if="scope.row.mch">{{ scope.row.mch.name }}</div>
          </template>

        </el-table-column>

        <el-table-column
          label="发送批次"
          prop="batch_number"
        />

        <el-table-column label="内容" width="350">
          <template slot-scope="scope">

            <div class="content-box">
              <div v-if="scope.row.img">
                <el-image
                  style="width: 100px; height: 100px"
                  :src="scope.row.img"
                  :fit="fit"
                />
              </div>
              <div class="content-box-text">
                {{ scope.row.content }}
              </div>

            </div>
          </template>
        </el-table-column>
        <el-table-column label="tg结果" width="200">
          <template slot-scope="scope">

            <div class="content-box">

              <div class="content-box-text">
                {{ scope.row.res_data }}
              </div>

            </div>
          </template>
        </el-table-column>

        <el-table-column label="状态" width="100">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button size="mini" type="info">发送中</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===2">
              <el-button size="mini" type="success">成功</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===3">
              <el-button size="mini" type="success">失败</el-button>
            </div>
          </template>
        </el-table-column>

        <el-table-column
          label="发送时间"
          prop="created_at"
        />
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
          <div> {{ addForm.content }}</div>
          <br>
          <div> {{ addForm.res_data }}</div>
        </div>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>

import { fetchList } from '@/api/tgbotmessage'
import { mapGetters } from 'vuex'
import Pagination from '@/components/Pagination'

import { Message } from 'element-ui'

export default {
  name: 'Product',
  components: { Pagination },
  data() {
    return {
      is_admin: false,
      tableData: [],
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
        batch_number: '',
        mch_id: '',
        status: null,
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
    reSet() {
      this.listQuery = {
        batch_number: '',
        mch_id: '',
        stauts: null,
        page: 1,
        limit: 10
      }
      this.getList()
    },

    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total || 0
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    handleEdit(index, row) {
      this.addForm = row
      this.addForm.status = parseInt(this.addForm.status)
      this.dialogTitle = row.name
      this.dialogAddVisible = true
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
      this.dialogAddVisible = false
      this.getList()
      Message(option)
    },
    showAdd() {
      this.dialogTitle = '添加供应商'
      this.dialogAddVisible = true
    },
    addFormInit() {
      this.addForm = {
        'id': 0,
        'name': '',
        'code': '',
        'status': 1,
        'channel_rate': '',
        'remark': '',
        'admin_password': ''
      }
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
