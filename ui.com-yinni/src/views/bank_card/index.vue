<template>
  <div class="app-container">
    <el-row>
      <el-button  type="success" @click="showAdd" v-if="tableData.length === 0" >添加</el-button>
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
          prop="bank_name"
          label="银行"
        />
        <el-table-column
          prop="subbranch"
          label="银行支行"
        />
        <el-table-column
          prop="user_name"
          label="账户"
        />
        <el-table-column
          prop="card_number"
          label="卡号"
        />
        <el-table-column
          prop="created_at"
          label="添加时间"
          width="300"
        >
          <template slot-scope="{row}">
            {{ formatTimezoneTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="状态">
          <template slot-scope="scope">
            <div v-if="parseInt(scope.row.status) ===1">
              <el-button type="success" size="mini">正常</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===0">
              <el-button type="primary" size="mini">未审核</el-button>
            </div>
            <div v-if="parseInt(scope.row.status) ===2">
              <el-button type="danger" size="mini">禁用</el-button>
            </div>
          </template>
        </el-table-column>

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
        v-show="last_page>1"
        :limit.sync="listQuery.limit"
        :page.sync="listQuery.page"
        :total="total"
        @pagination="getList"
      />

      <!--      添加商户-->
      <el-dialog
        :title="dialogTitle"
        :visible.sync="dialogAddVisible"
        width="50%"
      >
        <el-form ref="form" :rules="rules" :model="addForm" label-width="80px">

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="银行">
                <el-select v-model="addForm.bank_name" placeholder="请选择">
                  <el-option
                    v-for="item in bank_nameList"
                    :key="item"
                    :label="item"
                    :value="item"
                  />
                </el-select>
            </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="支行">
              <el-input v-model="addForm.subbranch" />
            </el-form-item></el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="账户名">
                <el-input v-model="addForm.user_name" />
              </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="卡号">
                <el-input v-model="addForm.card_number" />
              </el-form-item></el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="省份">
                <el-input v-model="addForm.province" />
              </el-form-item>

            </el-col>
            <el-col :span="12">
              <el-form-item label="城市">
                <el-input v-model="addForm.city" />
              </el-form-item></el-col>
          </el-row>


          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="谷歌码" prop="code">
                <el-input v-model.number="addForm.code"  />
              </el-form-item>

            </el-col>
          </el-row>


        </el-form>

        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button   type="primary" @click="onSubmitAdd" v-if="!addForm.id">确 定</el-button>
        <el-button   type="primary" @click="onSubmitEdit" v-else>修改</el-button>
      </el-dialog>
      <!--      编辑商户数据-->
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

    </template>
  </div>
</template>

<script>
// import { fetchList, addDownstream, editDownstream, delDownstream } from '@/api/downstream'
import { fetchList,add,edit } from '@/api/bankcard'
import { Message } from 'element-ui'
import count from '../ad_position/count'

import { mapGetters } from 'vuex'


import Pagination from '@/components/Pagination' // Secondary package based on el-pagination
import timezoneMixin from '@/mixins/timezone'
export default {
  name: 'Jd',
  components: { count,  Pagination },
  mixins: [timezoneMixin],
  data() {
    return {
      is_admin: false,

      rules: {
        code: [
          { required: true, message: '请输入谷歌验证码', trigger: 'blur'},
          { type: 'number', message: '谷歌验证码必须为数字值'}
        ]
      },
      bank_nameList: [
        '北京银行',
        '东亚银行',
        '中国工商银行',
        '中国光大银行',
        '广发银行',
        '华夏银行',
        '中国建设银行',
        '交通银行',
        '中国民生银行',
        '南京银行',
        '宁波银行',
        '中国农业银行',
        '平安银行',
        '上海银行',
        '上海浦东发展银行',
        '深圳发展银行',
        '兴业银行',
        '中国邮政储蓄银行',
        '招商银行',
        '浙商银行',
        '中国银行',
        '中信银行',
        '支付宝',
        '微信支付',
        '河北省农村信用社',
        '山西省农村信用社',
        '辽宁省农村信用社',
        '吉林省农村信用社',
        '黑龙江省农村信用社',
        '江苏省农村信用社',
        '浙江省农村信用社',
        '安徽省农村信用社',
        '福建省农村信用社',
        '江西省农村信用社',
        '山东省农村信用社',
        '河南省农村信用社',
        '湖北省农村信用社',
        '湖南省农村信用社',
        '广东省农村信用社',
        '海南省农村信用社',
        '四川省农村信用社',
        '贵州省农村信用社',
        '云南省农村信用社',
        '陕西省农村信用社',
        '甘肃省农村信用社',
        '青海省农村信用社',
      ],
      addForm: {
        bank_name: '',
        subbranch: '',
        card_number: '',
        user_name: '',
        province: '',
        city: '',
        remark: ''
      },

      userList: [],
      shangwuList: [],
      dialogTitle: '银行卡',

      dialogVisible: false,
      dialogAddVisible: false,
      dialogCountVisible: false,

      tableData: [],
      total: 0,
      last_page: 0,
      listLoading: true,
      listQuery: {
        name: '',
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


    search() {
      this.getList()
    },

    showAdd() {
      this.dialogAddVisible = true
    },
    async getList() {
      const res = await fetchList(this.listQuery)
      this.tableData = res.data.data
      this.total = res.data.total
      this.last_page = res.data.last_page
      this.listQuery.page = res.data.current_page
      this.listQuery.limit = res.data.per_page
    },
    async onSubmitEdit() {


      this.$refs.form.validate(async valid => {
        console.log(valid)

          if (valid) {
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
          } else {
            console.log('error submit!!')
            return false
          }
      })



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
