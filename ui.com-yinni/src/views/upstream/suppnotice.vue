<template>
  <div>
    <el-drawer
      :append-to-body="true"
      :before-close="handleClose"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :direction="direction"
      :visible.sync="drawer"
      title="通知记录"
      :size="drawerSize"
    >
      <div style="padding: 20px;max-height:90vh;overflow: auto">
        <el-collapse v-model="activeNames" @change="handleChange">
          <el-collapse-item v-for="item in noticeList" :key="item.id" :name="item.id">
            <template slot="title">
              <el-button v-if="item.notice_res === 'success' " type="success" size="mini">{{ item.notice_res }}</el-button>
              <el-button v-else type="danger" size="mini">{{ item.notice_res }}</el-button>
              <span>
                {{ item.created_at }}
              </span>
            </template>
            <div class="res-box">
              <div> {{ item.ip }}</div>
              <hr>
              <div> {{ item.url }}</div>
              <hr>
              <div>
                {{ item.res_header }}
              </div>
              <hr>
              <div>
                {{ item.resp }}
              </div>
              <hr>
              <div>
                {{ item.resq }}
              </div>
            </div>

          </el-collapse-item>
        </el-collapse>
      </div>
    </el-drawer>
  </div>
</template>

<style scoped>
.res-box {
  word-wrap: break-word;
}

</style>

<script>
import { fetchSuppNotice } from '@/api/payorder'

export default {
  name: 'Notice',
  data() {
    return {
      drawerSize:'700px',
      activeNames: 0,
      drawer: false,
      direction: 'rtl',
      orderInfo: {},
      noticeList: []
    }
  },
  created() {
    // 获取屏幕宽度
    const screenWidth = screen.width;

    if (screenWidth > 768){
      this.drawerSize ='700px'
    }  else {
      this.drawerSize = '90%'
    }


// 获取屏幕高度
    const screenHeight = screen.height;

    console.log(`屏幕宽度: ${screenWidth}, 屏幕高度: ${screenHeight}`);
  },
  methods: {
    handleChange(val) {
      console.log(val)
    },
    async getNotice() {
      const res = await fetchSuppNotice({ out_trade_no: this.orderInfo.out_trade_no })
      this.noticeList = res.data
    },
    handleClose(done) {
      done()
    }
  }
}
</script>
