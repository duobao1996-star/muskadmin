<template>
  <div>

    <el-drawer
      :close-on-click-modal="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      direction="rtl"
      size="900px"
    >
      <div class="warp">

        <div>
          <div class="name-line">
            <div>
              商户编号: <span class="code">{{ info.info.id }}</span>
            </div>
            <div>
              商户名称: <span>{{ info.info.name }}</span>
            </div>
          </div>
          <div>
            <el-button type="primary" size="mini" @click="handleBindAll(1)">全部绑定</el-button>
            <el-button type="danger" size="mini" @click="handleBindAll(2)">全部解绑</el-button>
            <el-button type="danger" size="mini" @click="editLock =!editLock">
              <span v-if="editLock">编辑费率</span>
              <span v-else>完成</span>

            </el-button>
          </div>
        </div>
        <div class="table-box">
          <el-table
            :data="info.bind_list"
            style="width: 100%"
            height="calc(100vh  - 200px)"
          >
            <el-table-column
              prop="date"
              label="通道名称"
            >
              <template slot-scope="scope">
                <div class="code">
                  {{ scope.row.id }}
                </div>
                <div>{{ scope.row.name }}</div>
                <div>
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
              prop="name"
              label="通道类型"
            >
              <template slot-scope="scope">
                <div class="code">
                  {{ scope.row.waytype.id }}
                </div>
                <div>{{ scope.row.waytype.name }}</div>
                <div>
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
              prop="name"
              label="上游"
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
              prop="cost_rate"
              label="通道费率"
            />

            <el-table-column
              prop="address"
              label="商户费率"
              width="170"
            >
              <template slot-scope="scope">
                <div v-if="!editLock">

                  <el-input-number
                    v-model="scope.row.bind.mch_rate"
                    :step="0.001"
                    size="mini"
                    :min="0"
                    :max="1"
                    label="商户费率"
                  />

                </div>
                <div v-else>
                  <div class="green-text">
                    {{ scope.row.bind.mch_rate }}
                  </div>
                </div>

              </template>
            </el-table-column>

            <el-table-column
              prop="cost_rate"
              label="利差率"
            >
              <template slot-scope="scope">
                {{ mathSub(scope.row.bind.mch_rate,scope.row.cost_rate) }}
              </template>
            </el-table-column>
            <el-table-column label="操作">
              <template slot-scope="scope">
                <div v-if="editLock">
                  <el-button
                    v-if="scope.row.bind.id>0 && parseInt(scope.row.bind.status) ===1"
                    type="primary"
                    size="mini"
                    @click="handleBind(scope.$index, scope.row,2)"
                  >已绑定
                  </el-button>

                  <el-button
                    v-if="scope.row.bind.id>0 && parseInt(scope.row.bind.status) ===2"
                    type="danger"
                    size="mini"
                    @click="handleBind(scope.$index, scope.row,1)"
                  >未绑定
                  </el-button>
                </div>

                <div v-else>
                  <el-button
                    type="danger"
                    size="mini"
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

  </div>
</template>
<script>
import { mapGetters } from 'vuex'
import { getBindInfo, actionBind, actionBindAll } from '@/api/shanghu'
import { Message } from 'element-ui'
import Decimal from 'decimal.js'

export default {
  name: 'Bind',
  data() {
    return {
      is_admin: false,
      dialogTitle: '通道绑定',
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
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
  },
  methods: {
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
      const param = {
        id: obj.bind.id,
        mch_rate: obj.bind.mch_rate,
        status: obj.bind.status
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
      Message(option)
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

<style scoped lang="scss">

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

</style>
