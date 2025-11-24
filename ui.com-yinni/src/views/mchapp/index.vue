<template>
  <div class="app-container">
    <el-row>
      <el-col :span="4">
        <el-input v-model="listQuery.name" placeholder="名称" />
      </el-col>
      <el-col :span="8">
        <el-button v-if="is_admin" type="primary" @click="search()">查询</el-button>
        <el-button v-if="is_admin" type="success" @click="showAdd">添加</el-button>
      </el-col>
    </el-row>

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
          prop="name"
          label="应用名称"
          width=""
        />
        <el-table-column
          prop="created_at"
          label="添加时间"
          width="200"
        />
        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              ype="primary"
              @click="handleEdit(scope.$index, scope.row)"
            >查看编辑
            </el-button>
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

      <!--      添加商户-->
      <el-dialog
        :title="dialogTitle"
        :visible.sync="dialogAddVisible"
        width="60%"
      >
        <el-form ref="form" :model="addForm" label-width="80px">


          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="名称">
              <el-input v-model="addForm.name" />
            </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="上级id">
              <el-input v-model="addForm.refereeid" />
            </el-form-item></el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="Email">
                <el-input v-model="addForm.email" />
              </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="电话">
                <el-input v-model="addForm.phone" />
              </el-form-item></el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="qq">
                <el-input v-model="addForm.qq" />
              </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="weixin">
                <el-input v-model="addForm.weixin" />
              </el-form-item></el-col>
          </el-row>

          <el-form-item label="备注">
            <el-input v-model="addForm.remark" />
          </el-form-item>
          <el-form-item label="初始密码" v-if="!addForm.id">
            <el-input v-model="addForm.password" readonly />
          </el-form-item>
        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button type="primary" @click="onSubmitAdd">确 定</el-button>
      </el-dialog>
      <!--      编辑商户数据-->
      <el-dialog
        :title="dialogTitle"
        :visible.sync="dialogVisible"
        width="30%"
        :before-close="handleClose"
      >
        <el-form ref="form" :model="form" label-width="80px">
          <el-form-item label="从属账号">
            <el-select v-model="form.user_id" placeholder="请选择账号" class="my_select">
              <el-option
                v-for="item in userList"
                :key="item.id"
                :label="item.name"
                :value="item.id"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="名称">
            <el-input v-model="form.name" />
          </el-form-item>
          <el-form-item label="key">
            <el-input v-model="form.key" disabled />
          </el-form-item>
          <el-form-item label="秘钥">
            <el-input v-model="form.secret" disabled />
          </el-form-item>
        </el-form>
        <hr>
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button @click="handleCopy">复制对接数据</el-button>
        <el-button type="primary" @click="onSubmitEdit">修改</el-button>
      </el-dialog>
      <el-dialog
        title="统计数据"
        :visible.sync="dialogCountVisible"
        width="60%"
        :before-close="handleClose"
      >
        <div>
          <count ref="count" />
        </div>
        <el-button @click="dialogCountVisible = false">取 消</el-button>
      </el-dialog>

      <el-dialog
        title="财务信息"
        :visible.sync="dialogFinanceVisible"
        width="60%"
        :before-close="handleFinanceClose"
      >
        <div>
          <finance_detail ref="count" />
        </div>
        <el-button @click="dialogCountVisible = false">取 消</el-button>
      </el-dialog>

    </template>
  </div>
</template>

<script>
// import { fetchList, addDownstream, editDownstream, delDownstream } from '@/api/downstream'
import { fetchList,add } from '@/api/mchapp'
import { Message } from 'element-ui'
import count from '../ad_position/count'
import finance_detail from '../finance/detail.vue'
import { mapGetters } from 'vuex'
// import { fetchUpstreamList } from '@/api/reqdata'
import clip from '@/utils/clipboard'
import Pagination from '@/components/Pagination' // Secondary package based on el-pagination
export default {
  name: 'Jd',
  components: { count, finance_detail, Pagination },
  data() {
    return {
      is_admin: false,
      addForm: {
        name: '',
        refereeid: '',
        email: '',
        phone: '',
        qq: '',
        weixin: '',
        password: 'qwer1234',
        remark: ''
      },
      form: {
        name: ''
      },
      userList: [],
      shangwuList: [],
      typeList: [
        '游戏',
        '资讯',
        '视频',
        '小说'
      ],
      dialogTitle: '添加商户',

      dialogVisible: false,
      dialogAddVisible: false,
      dialogCountVisible: false,
      dialogFinanceVisible: false,
      tableData: [],
      total: 0,
      listLoading: true,
      listQuery: {
        name:'',
        page: 1,
        limit: 20
      },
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
    async getUserList() {
      const res = await fetchUserList({ 'type': 'downstream' })
      this.userList = res.data.item
    },
    handleCopy(event) {
      // 正式的
      // 请求域名：https://api.maomob.com
      //   mark：6b6e928e6d7ef427ebdd7a4c6a3d60fb
      // secret: bd7e4342973e36eff6d139948ac8e6db
      // 接口文档
      // https://api.maomob.com/fujian/xiongmao_ad_v2.pdf
      let string = ''
      string += '正式的对接参数说明' + '\r\n'
      string += '请求域名：https://api.maomob.com' + '\r\n'
      string += 'name:' + this.form.name + '\r\n'
      string += 'mark:' + this.form.key + '\r\n'
      string += 'secret:' + this.form.secret + '\r\n'
      string += '接口文档:' + 'https://api.maomob.com/fujian/' + '\r\n'
      string += '注意Imp对象中adType 1.原生图文广告2.banner 广告 3.开屏广告 4.插屏广告 5.原生视频广告 6. 激励视频广告 7.html 广告 9. 其他广告' + '请使用正确的位置获取广告\r\n'
      clip(string, event)
    },
    search() {
      this.getList()
    },
    handleFinance() {
      this.dialogFinanceVisible = true
    },
    handleFinanceClose() {
      this.dialogFinanceVisible = false
    },
    async getShangwuList() {
      const res = await ShangwuList({ 'type': 'shangwu' })
      this.shangwuList = res.data.item
    },
    handleShowCount(index, row) {
      const queryData = {
        downstream_id: row.id
      }
      this.$router.push({ 'path': '/reqdata/statistics', query: queryData })
      // this.dialogCountVisible = true
      // this.$nextTick(() => {
      //   this.$refs.count.downstream_id = row.id
      // })
    },
    showAdd() {
      this.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    async onSubmitEdit() {
      const res = await editDownstream(this.form)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.getList()
      this.dialogAddVisible = false
      Message(option)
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
      this.getList()
      this.dialogAddVisible = false
      Message(option)
    },
    handleEdit(index, row) {
      this.addForm = row
      this.dialogTitle = row.name
      this.dialogAddVisible = true
    },
    async handleDelete(index, row) {
      const res = await delDownstream({ id: row.id })
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.getList()
      Message(option)
    },
    handleClose(done) {
      done()
    }
  }
}
</script>

<style scoped>
.del-btn {
  margin-left: 5px;
}
</style>
