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
              商户编号: <span class="code">{{ info.info && info.info.id || '' }}</span>
            </div>
            <div>
              商户名称: <span>{{ info.info && info.info.name || '' }}</span>
            </div>
          </div>
          <div class="btns">
            <div>
              <div>
                <el-button size="mini" type="primary" @click="handleBindAll(1)">全部绑定</el-button>
                <el-button size="mini" type="danger" @click="handleBindAll(2)">全部解绑</el-button>
                <el-button v-if="info.info && info.info.daili_id <=0" size="mini" type="danger" @click="editLock = !editLock">
                  <span v-if="editLock ">编辑费率</span>
                  <span v-else>完成</span>
                </el-button>
              </div>
            </div>
            <div>
              <el-button size="mini" type="danger" @click="dialogVisible = true">费率批调整
              </el-button>

              <el-button size="mini" type="primary" @click="showAll = !showAll">{{
                showAll ? '隐藏' : "展开"
              }}
              </el-button>
            </div>

          </div>
        </div>
        <div v-if="showBindList.length > 0" class="table-box">
          <!--          :data="info.bind_list"-->
          <el-table

            :data="showBindList"
            :row-class-name="tableRowClassName"
            height="calc(100vh  - 200px)"
            style="width: 100%"
          >
            <el-table-column
              label="通道名称"
              prop="date"
            >
              <template slot-scope="scope">

                <div v-if="is_admin">
                  <div class="code">
                    {{ scope.row.id }}
                  </div>
                  <div>
                    {{ scope.row.name }}
                  </div>
                </div>
                <div v-else>代收通道_{{ scope.row.id }}</div>
                <div v-if="is_admin">
                  <el-tag
                    v-if="parseInt(scope.row.status) ===1"
                    type="primary"
                  >开启
                  </el-tag>

                  <el-tag
                    v-else
                    type="danger"
                  >关闭
                  </el-tag>
                </div>
              </template>
            </el-table-column>
            <el-table-column
              label="通道类型"
              prop="name"
            >
              <template slot-scope="scope">
                <div class="code">
                  {{ scope.row.waytype.id }}
                </div>
                <div>{{ scope.row.waytype.name }}</div>
                <div v-if="is_admin">
                  <el-tag
                    v-if="parseInt(scope.row.waytype.status) ===1"
                    type="primary"
                  >开启
                  </el-tag>

                  <el-tag
                    v-else
                    type="danger"
                  >关闭
                  </el-tag>
                </div>
              </template>

            </el-table-column>
            <el-table-column
              v-if="is_admin"
              label="上游"
              prop="name"
            >
              <template slot-scope="scope">
                <div class="code">
                  {{ scope.row.supplier.id }}
                </div>
                <div>{{ scope.row.supplier.name }}</div>
                <el-tag
                  v-if="parseInt(scope.row.supplier.status) ===1"
                  type="primary"
                >开启
                </el-tag>

                <el-tag
                  v-else
                  type="danger"
                >关闭
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column
              v-if="is_admin"
              label="通道费率"
              prop="cost_rate"
            >
              <template slot-scope="scope">
                <div v-if="parseInt(scope.row.cost_type) === 1 ">
                  <div> 按金额收费</div>
                  <div>{{ scope.row.cost_rate }}</div>
                </div>

                <div v-if="parseInt(scope.row.cost_type) === 2 ">
                  <div> 按笔收费</div>
                  <div> {{ scope.row.cost_money }}/笔</div>
                </div>

              </template>
            </el-table-column>

            <!--            cost_type-->

            <el-table-column
              v-if="info.info && info.info.daili_id >0"
              label="代理费率"
              prop="daili_rate"
              width="140"
            >
              <template slot-scope="scope">
                <div class="green-text">

                  {{ info.info && info.info.daili && info.info.daili.daili_daishou_rate || '' }}
                </div>
              </template>
            </el-table-column>
            <!--            代理商户直接取值-->
            <el-table-column
              v-if="info.info && info.info.daili_id >0"
              label="商户费率"
              prop="daili_rate"
              width="140"
            >
              <template slot-scope="scope">
                <div class="green-text">

                  {{ info.info && info.info.daili_mch_daishou_rate || '' }}
                </div>
              </template>
            </el-table-column>

            <!--            普通商户原来的-->
            <el-table-column
              v-if="info.info && info.info.daili_id <=0"
              label="商户费率"
              prop="address"
              width="160"
            >
              <template slot-scope="scope">
                <div v-if="!editLock">
                  <el-radio-group v-model="scope.row.bind.mch_rate_type">
                    <div style="display: flex;justify-content: space-between">
                      <el-radio :label="1">按金额</el-radio>
                      <el-radio :label="2">按笔</el-radio>
                    </div>
                  </el-radio-group>

                  <div v-if="parseInt(scope.row.bind.mch_rate_type) === 1">
                    <el-input-number
                      v-model="scope.row.bind.mch_rate"
                      :max="1"
                      :min="0"
                      :step="0.001"
                      label="商户费率"
                      size="mini"
                    />
                  </div>
                  <div v-if="parseInt(scope.row.bind.mch_rate_type) === 2">
                    <el-input-number
                      v-model="scope.row.bind.mch_money"
                      :min="0"
                      :step="0.001"
                      label="每笔金额"
                      size="mini"
                    />
                  </div>
                </div>
                <div v-else>
                  <div class="green-text">

                    <div v-if="parseInt(scope.row.bind.mch_rate_type) === 1">
                      <div>按金额</div>
                      <div> {{ scope.row.bind.mch_rate }}</div>
                    </div>

                    <div v-if="parseInt(scope.row.bind.mch_rate_type) === 2">
                      <div>按笔</div>
                      <div> {{ scope.row.bind.mch_money }}</div>
                    </div>

                  </div>
                </div>

              </template>
            </el-table-column>
            <el-table-column
              v-if="info.info && info.info.daili_id >0"
              label="代理利差率"
              prop="cost_rate"
            >
              <template slot-scope="scope">
                <div>{{ mathSub(info.info && info.info.daili_mch_daishou_rate || 0, info.info && info.info.daili && info.info.daili.daili_daishou_rate || 0) }}</div>
              </template>
            </el-table-column>

            <!--            <el-table-column-->
            <!--              v-if="is_admin"-->
            <!--              prop="cost_rate"-->
            <!--              label="利差率"-->
            <!--            >-->
            <!--              <template slot-scope="scope">-->
            <!--                <div v-if="info.info && info.info.daili_id >0">{{ mathSub(info.info && info.info.daili && info.info.daili.daili_daishou_rate || 0, scope.row.cost_rate) }}-->
            <!--                </div>-->
            <!--                <div v-else>-->
            <!--                  {{ mathSub(scope.row.bind.mch_rate, scope.row.cost_rate) }}-->
            <!--                </div>-->
            <!--              </template>-->
            <!--            </el-table-column>-->
            <el-table-column label="操作">
              <template slot-scope="scope">
                <div v-if="editLock">
                  <div v-if="is_admin">
                    <el-button
                      v-if="scope.row.bind.id>0 && parseInt(scope.row.bind.status) ===1"
                      size="mini"
                      type="primary"
                      @click="handleBind(scope.$index, scope.row,2)"
                    >已绑定
                    </el-button>

                    <el-button
                      v-if="scope.row.bind.id>0 && parseInt(scope.row.bind.status) ===2"
                      size="mini"
                      type="danger"
                      @click="handleBind(scope.$index, scope.row,1)"
                    >未绑定
                    </el-button>
                  </div>
                </div>

                <div v-else>
                  <el-button
                    size="mini"
                    type="danger"
                    @click="handleSave(scope.$index, scope.row)"
                  >保存
                  </el-button>
                </div>

              </template>
            </el-table-column>
          </el-table>
        </div>
      </div>

    </el-drawer>

    <el-dialog
      title="费率批量调整"
      :visible.sync="dialogVisible"
      width="60%"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
    >
      <el-tabs v-model="activeName" @tab-click="handleClick">
        <el-tab-pane label="按金额" name="first">

          <el-row :gutter="20">
            <el-col :span="4"><div class="grid-content bg-purple">费率:</div></el-col>
            <el-col :span="12"><div class="grid-content bg-purple">      <el-input-number
              v-model="batchSetFrom.mch_rate"
              :max="1"
              :min="0"
              :step="0.001"
              label="商户费率"
              size="mini"
            /></div></el-col>
          </el-row>
        </el-tab-pane>
        <el-tab-pane label="按笔" name="second">
          <el-row :gutter="20">
            <el-col :span="4"><div class="grid-content bg-purple">单笔手续费:</div></el-col>
            <el-col :span="12"><div class="grid-content bg-purple">      <el-input-number
              v-model="batchSetFrom.mch_money"
              label="单笔手续费"
              size="mini"
            /></div></el-col>
          </el-row>
        </el-tab-pane>
      </el-tabs>
      <br>
      <br>
      <el-row :gutter="20">
        <el-col :span="4"><div class="grid-content bg-purple">密码:</div></el-col>
        <el-col :span="12"><div class="grid-content bg-purple">      <el-input
          v-model="batchSetFrom.password"
          label="请输入管理员密码"
          type="password"
          show-password
        /></div></el-col>
      </el-row>
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="actionBindForMch()">确 定</el-button>
      </span>
    </el-dialog>
  </div>
</template>
<script>
import { mapGetters } from 'vuex'
import { actionBind, actionBindAll, getBindInfo, actionBindForMchApi } from '@/api/shanghu'
import { Message } from 'element-ui'
import Decimal from 'decimal.js'

export default {
  name: 'Bind',
  data() {
    return {
      // 费率批量调整窗口
      dialogVisible: false,
      activeName: 'first',
      batchSetFrom: {
        mch_id: 0,
        mch_rate: 0.005,
        mch_money: 1,
        mch_rate_type: 1
      },
      showAll: false,
      is_admin: false,
      dialogTitle: '代收通道绑定',
      // dialogAddVisible: false,
      dialogAddVisible: false,
      editLock: true,
      addForm: {},
      mch_id: 0,
      actionStatus: 1,
      info: {},
      tableData: []
    }
  }, computed: {
    ...mapGetters([
      'roles'
    ]),
    showBindList() {
      const newArray = []
      if (!this.info || !this.info.bind_list) {
        return newArray
      }
      if (this.showAll) {
        newArray.push(...this.info.bind_list)
        // return this.info.bind_list
      } else {
        for (let i = 0; i < this.info.bind_list.length; i++) {
          if (this.info.bind_list[i].bind.id > 0 && parseInt(this.info.bind_list[i].bind.status) === 1) {
            newArray.push(this.info.bind_list[i])
          }
        }
      }
      return newArray
    }
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {

    batchSetFromInit() {
      this.batchSetFrom = {
        mch_id: 0,
        mch_rate: 0.005,
        mch_money: 1,
        mch_rate_type: 1
      }
    },
    handleClick(tab, event) {
      if (tab.name === 'first') {
        this.batchSetFrom.mch_rate_type = 1
      }
      if (tab.name === 'second') {
        this.batchSetFrom.mch_rate_type = 2
      }

      // batchSetFrom:{
      //   mch_rate:0.005,
      //     mch_money:1,
      //     mch_rate_type: 2
      // },
    },
    async actionBindForMch() {
      this.batchSetFrom.mch_id = this.mch_id
      const res = await actionBindForMchApi(this.batchSetFrom)

      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }

      if (parseInt(res.code) !== 200) {
        option.type = 'error'
      } else {
        this.fetchInfo()
        this.dialogVisible = false
      }

      Message(option)
    },

    handleClose(done) {
      this.$confirm('确认关闭？')
        .then(_ => {
          done()
        })
        .catch(_ => {})
    },
    tableRowClassName({ row, rowIndex }) {
      console.log(row.supplier.status)
      // console.log(row)
      if (
        parseInt(row.supplier.status) === 1 &&
        parseInt(row.waytype.status) === 1 &&
        parseInt(row.status) === 1
      ) {
        return 'success-row'
      } else {
        return 'warning-row'
      }
    },

    mathSub(a, b) {
      return Decimal(a).sub(Decimal(b))
    },

    handleBindAll(status) {
      this.actionStatus = status
      this.$confirm('你确定要执行批量操作吗?', '警告', {
        confirmButtonText: '确定',
        type: 'warning'
      }).then(() => {
        this.doHandleBindAll()
      }).catch(() => {
        this.$message({
          type: 'info',
          message: '已取消删除'
        })
      })
    },

    async doHandleBindAll() {
      const param = {
        mch_id: this.mch_id,
        status: this.actionStatus
      }
      const res = await actionBindAll(param)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }

      Message(option)
      this.fetchInfo()
    },

    async handleSave(index, obj) {
      let res = null
      const param = {
        id: obj.bind.id,
        mch_rate: obj.bind.mch_rate,
        mch_rate_type: obj.bind.mch_rate_type,
        mch_money: obj.bind.mch_money,
        status: obj.bind.status
      }

      const resNumber = this.mathSub(obj.bind.mch_rate, obj.cost_rate)

      if (resNumber <= 0) {
        this.$confirm('当前利率差为负数或者为0,确认要调整吗?', '提示', {
          confirmButtonText: '确定',
          cancelButtonText: '取消',
          type: 'warning'
        }).then(async() => {
          res = await actionBind(param)
          const option = {
            message: res.msg,
            type: 'success',
            duration: 5 * 1000
          }
          if (res.data.code === 20000) {
            option.type = 'error'
          }
          Message(option)
        }).catch(() => {
          this.$message({
            type: 'info',
            message: '已取消'
          })
        })
      } else {
        res = await actionBind(param)
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.data.code === 20000) {
          option.type = 'error'
        }
        Message(option)
      }
    },

    async handleBind(index, obj, status) {
      const param = {
        id: obj.bind.id,
        mch_rate: obj.bind.mch_rate,
        status: status
      }
      const res = await actionBind(param)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      obj.bind.status = status
      // this.dialogAddVisible = false
      Message(option)
      // this.$emit('actionSuccess', 1)
    },
    async fetchInfo() {
      const res = await getBindInfo({ id: this.mch_id })
      this.info = res.data
      console.log(this.info)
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
