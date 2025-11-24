<template>
  <div>
    <el-drawer
      :before-close="handleClose"
      :close-on-press-escape="false"
      :visible.sync="dialogVisible"
      :wrapper-closable="false"
      direction="rtl"
      size="750px"
      title="绑定商户"
    >
      <div class="form-warp">
        <div class="way-box">
          <div>
            <span>通道名称:</span> <span>{{ passageway_info.name }}</span>
          </div>
          <div>
            <span>通道类型:</span> <span>{{ passageway_info.name }}</span>
          </div>
          <div>
            <span>通道费率:</span> <span>{{ passageway_info.cost_rate }}</span>
          </div>
        </div>
        <hr>
        <div class="table">

          <el-table
            :data="tableData"
            style="width: 100%"
          >
            <!--        height="250"-->
            <el-table-column
              fixed
              label="商户编码"
              prop="name"
              width=""
            >
              <template slot-scope="scope">
                <div>
                  <span>{{ scope.row.id }}</span>
                </div>
              </template>

            </el-table-column>
            <el-table-column
              fixed
              label="名称"
              prop="name"
              width=""
            >
              <template slot-scope="scope">
                <div>
                  <span>{{ scope.row.name }}</span>
                </div>
              </template>

            </el-table-column>

            <el-table-column
              label="通道费率"
              prop="channel_rate"
            />

            <el-table-column
              label="利润"
              prop=""
            >
              <template slot-scope="scope">
                <div>
                  <span>{{ scope.row.channel_rate - passageway_info.cost_rate }}</span>
                </div>
              </template>
            </el-table-column>

            <el-table-column label="状态">
              <template slot-scope="scope">
                <div v-if="parseInt(scope.row.bind) > 0">
                  <el-button size="mini" type="success" @click="postActionBind(scope.row.id)">解绑</el-button>
                </div>
                <div v-else>
                  <el-button size="mini" type="info" @click="postActionBind(scope.row.id)">未绑定</el-button>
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

import { indexAll, macList, actionBind } from '@/api/passagewaytype'
import { mapGetters } from 'vuex'
import { add } from '@/api/passageway'
import { Message } from 'element-ui'
import Pagination from '@/components/Pagination/index.vue'

export default {
  name: 'BindMch',
  components: { Pagination },

  data() {
    return {
      is_admin: false,
      tableData: [],
      passageway_info: {},
      total: 0,
      last_page: 0,
      listLoading: true,
      listQuery: {
        passageway_id: ''
      },
      typeList: [],
      dialogVisible: false
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
    this.getAllTypeList()
    // this.getMacList()
  },
  methods: {
    async getAllTypeList() {
      const res = await indexAll(this.listQuery)
      this.typeList = res.data
    },
    async getMacList() {
      const res = await macList(this.listQuery)
      this.tableData = res.data.list
      this.passageway_info = res.data.passageway_info
    },

    async postActionBind(mch_id) {
      const param = {
        mch_id: mch_id,
        passageway_id: this.passageway_info.id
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
      this.dialogAddVisible = false
      Message(option)
      this.getMacList()
    },

    handleClose() {
      this.dialogVisible = false
    }
  }
}
</script>
<style scoped>
.form-warp {
  padding: 20px;
  box-sizing: border-box;
}

.way-box {
  display: flex;
  justify-content: space-between;
}

.table {
  max-height: calc(100vh - 200px);
  overflow: auto;

}
</style>
