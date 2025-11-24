<template>
  <div>

    <el-drawer
      :close-on-click-modal="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      direction="rtl"
      size="1000px"
    >
      <div class="warp">

        <div>
          <div class="name-line">
            <div>
              商户编号: <span class="code">{{ info.id }}</span>
            </div>
            <div>
              商户名称: <span>{{ info.name }}</span>
            </div>
          </div>
          <div v-if="is_admin" class="btns">
            <div>
              <el-button size="mini" type="primary" @click="showAddFrom = !showAddFrom">添加内转商户</el-button>
            </div>

          </div>
        </div>
        <div v-if="showAddFrom && is_admin">
          <el-form ref="form" :model="addForm" label-width="80px">
            <el-form-item label-width="120px" label="商户Id">
              <el-input v-model="addForm.to_ids" type="textarea" />
              <div style="color: red">添加多个时，请使用,把每个商户Id隔开</div>
            </el-form-item>
            <el-form-item label-width="120px" label="谷歌验证码">
              <el-input v-model="addForm.google_code" />
            </el-form-item>
          </el-form>
          <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">新增</el-button>
        </div>

        <div v-if="tableData.length > 0" class="table-box">
          <el-table

            :data="tableData"
            height="calc(100vh  - 200px)"
            style="width: 100%"
          >
            <el-table-column
              label="id"
              prop="date"
            >
              <template slot-scope="scope">
                <div>
                  {{ scope.row.to_id }}
                </div>
              </template>
            </el-table-column>
            <el-table-column
              label="名称"
            >
              <template slot-scope="scope">
                <div>
                  {{ scope.row.to_mch.name }}
                </div>
              </template>
            </el-table-column>
            <el-table-column
              prop="created_at"
              label="时间"
              width="250"
            >
              <template slot-scope="scope">
                <div>创建：{{ formatTimezoneTime(scope.row.created_at) }}</div>
                <div>确认：{{ formatTimezoneTime(scope.row.confirm_at) }}</div>
              </template>

            </el-table-column>

            <el-table-column
              label="状态"
              prop="name"
            >
              <template slot-scope="scope">
                <div>
                  <el-button v-if=" scope.row.status ==='default'" type="info" size="mini">待确认</el-button>
                  <el-button v-if=" scope.row.status ==='confirmed'" type="success" size="mini">已确认</el-button>
                  <el-button v-if=" scope.row.status ==='cancel'" type="danger" size="mini">已取消</el-button>
                </div>
              </template>
            </el-table-column>
            <el-table-column label="操作">
              <template slot-scope="scope">
                <!--                没有确认的可以删除-->
                <div v-if="is_admin && (scope.row.status ==='default')">
                  <el-button
                    size="mini"
                    type="primary"
                    @click="handleDel(scope.$index, scope.row)"
                  >删除
                  </el-button>

                </div>

                <div v-else>
                  <el-button

                    v-if="roles.includes('mch') && (scope.row.status ==='confirmed')"
                    size="mini"
                    type="primary"
                    @click="addTransfer(scope.$index, scope.row)"
                  >发起转账
                  </el-button>

                  <el-button

                    v-if="roles.includes('mch') && (scope.row.status !=='confirmed')"
                    size="mini"
                    type="success"
                    @click="handleConfirmed(scope.$index, scope.row)"
                  >确认
                  </el-button>
                  <el-button
                    v-if="roles.includes('mch') && (scope.row.status !=='cancel')"
                    size="mini"
                    type="danger"
                    @click="handleCancel(scope.$index, scope.row)"
                  >取消
                  </el-button>
                </div>

              </template>
            </el-table-column>
          </el-table>
        </div>
      </div>
    </el-drawer>
    <el-dialog title="发起转账" :visible.sync="dialogFormVisible">
      <el-form :model="transferForm">
        <el-form-item label="收款人Id" label-width="120px">
          <el-input v-model="transferForm.to_id" autocomplete="off" disabled />
        </el-form-item>
        <el-form-item label="转账金额" label-width="120px">
          <el-input v-model="transferForm.money" autocomplete="off" min="1" type="number" />
        </el-form-item>
        <el-form-item label="转账备注" label-width="120px">
          <el-input v-model="transferForm.remark" autocomplete="off" />
        </el-form-item>
        <el-form-item label="谷歌验证码" label-width="120px">
          <el-input v-model="transferForm.google_code" autocomplete="off" />
        </el-form-item>
      </el-form>
      <div slot="footer" class="dialog-footer">
        <el-button @click="dialogFormVisible = false">取 消</el-button>
        <el-button type="primary" :disabled="postToDisabled" :loading="postToDisabled" @click="postToTransfer">确 定</el-button>
      </div>
    </el-dialog>

  </div>
</template>
<script>
import { mapGetters } from 'vuex'
import { cancelApi, fetchList, delApi, confirmApi, add, postToTransferApi } from '@/api/neizhuan'
import { Message } from 'element-ui'
import Decimal from 'decimal.js'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Neizhuan',
  mixins: [timezoneMixin],
  data() {
    return {
      dialogFormVisible: false,
      transferForm: {},
      postToDisabled: false,

      showAddFrom: false,
      addForm: {

      },
      mchActionData: {},

      is_admin: false,
      dialogTitle: '内转名单',
      // dialogAddVisible: false,
      dialogAddVisible: false,
      editLock: true,
      mch_id: 0,
      actionStatus: 1,
      info: {},
      tableData: []
    }
  }, computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {
    // 发起转账
    async postToTransfer() {
      this.postToDisabled = true
      setTimeout(() => {
        this.postToDisabled = false
      }, 5000)
      const res = await postToTransferApi(this.transferForm)
      this.postToDisabled = false
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      } else {
        this.dialogFormVisible = false
      }
      Message(option)
    },
    addTransfer(index, raw) {
      this.transferForm.to_id = raw.to_id
      this.dialogFormVisible = true
    },

    async handleCancel(index, raw) {
      this.mchActionData.ids = raw.id
      const message = '此操作将移除被转账人的转账资格，您确定要执行吗?请输入商户谷歌验证'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(async(value) => {
        this.mchActionData.google_code = value.value
        const res = await cancelApi(
          this.mchActionData
        )
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }
        Message(option)
        this.fetchList()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },

    async handleConfirmed(index, raw) {
      this.mchActionData.ids = raw.id
      const message = '此操作将确认被转账人，您确定要执行吗?请输入商户谷歌验证'
      this.$prompt(message, '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(async(value) => {
        this.mchActionData.google_code = value.value
        const res = await confirmApi(
          this.mchActionData
        )
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }
        Message(option)
        this.fetchList()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },
    // 添加内转用户
    async onSubmitAdd() {
      this.addForm.from_id = this.mch_id
      const res = await add(
        this.addForm
      )
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      } else {
        this.reSetAddForm()
      }
      Message(option)
      this.fetchList()
    },
    reSetAddForm() {
      this.addForm.to_ids = ''
      this.addForm.google_code = ''
    },
    async handleDel(index, obj) {
      const res = await delApi(
        {
          from_id: this.mch_id,
          id: obj.id
        }
      )
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
      this.fetchList()
    },

    mathSub(a, b) {
      return Decimal(a).sub(Decimal(b))
    },

    async fetchList() {
      const res = await fetchList({ from_id: this.mch_id })
      this.tableData = res.data.data
    }

  }
}
</script>

<style lang="scss" scoped>

::v-deep .success-row td {
  background: #cff6df;
  font-weight: 600;
}

::v-deep .warning-row td {
  background: #f1f0f0;
  opacity: 0.5;
}

.warp {
  padding: 20px;
  box-sizing: border-box;
  max-height: 90vh;
  overflow: auto;

  .name-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .table-box {
    height: calc(100vh - 200px);
    overflow: auto;
  }

  .code {
    font-size: 16px;
    font-weight: 600;
    color: red;

  }

  .green-text {
    font-size: 16px;
    font-weight: 600;
    color: green;
  }
}

.btns {
  display: flex;
  justify-content: space-between;
}

</style>
