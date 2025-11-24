<template>
  <div>
    <el-drawer
      title="通知记录"
      :visible.sync="drawer"
      :direction="direction"
      :before-close="handleClose"
      :append-to-body="true"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
      :size="drawerSize"
    >
      <div style="padding: 20px;max-height:90vh;overflow: auto">
        <el-tabs v-model="activeName" @tab-click="handleClick">
          <el-tab-pane label="下单" name="first">
            <div>
              <div>下单地址:{{ orderInfo.supplier_add_url }}</div>
              <div>下单时间:{{ orderInfo.supplier_resq_at }}</div>
              <div>响应时间:{{ orderInfo.supplier_resp_at }}</div>
            </div>
            <hr>
            <br>
            <div>
              <el-card v-if="orderInfo.supplier_resq" class="box-card">
                {{ JSON.parse(orderInfo.supplier_resq) }}
              </el-card>
            </div>

          </el-tab-pane>
          <el-tab-pane label="返回" name="second">
            <div>
              <br>

              <el-card v-if="orderInfo.supplier_resq" class="box-card">
                {{ orderInfo.supplier_resp }}
              </el-card>
            </div>
          </el-tab-pane>
          <el-tab-pane label="商户下单" name="three">
            <div v-if="orderInfo.mch_resq">
              <!--              <div>-->
              <!--                <div>下单IP:{{ orderInfo.mchReq.ip }}</div>-->
              <!--                <div>下单url:{{ orderInfo.mchReq.url }}</div>-->
              <!--                <div>下单时间:{{ orderInfo.mchReq.created_at }}</div>-->
              <!--                <div>响应时间:{{ orderInfo.mchReq.updated_at }}</div>-->
              <!--              </div>-->
              <!--              <hr>-->
              <!--              <br>-->
              <!--              <h2>请求头</h2>-->
              <!--              <div>-->

              <!--                <el-card v-if="orderInfo.mchReq.mch_resq_header" class="box-card">-->
              <!--                  {{ JSON.parse(orderInfo.mchReq.mch_resq_header) }}-->
              <!--                </el-card>-->
              <!--              </div>-->
              <h2>请求体</h2>
              <div>

                <el-card v-if="orderInfo.mch_resq" class="box-card">
                  {{ JSON.parse(orderInfo.mch_resq) }}
                </el-card>
              </div>
              <h2>返回</h2>
              <div>

                <el-card v-if="orderInfo.pay_params" class="box-card">
                  {{ JSON.parse(orderInfo.pay_params) }}
                </el-card>
              </div>
            </div>

          </el-tab-pane>
        </el-tabs>
      </div>
    </el-drawer>
  </div>
</template>

<style scoped>
.box-card{
  word-wrap: break-word;
}
</style>

<script>

export default {
  name: 'Notice',
  data() {
    return {
      drawerSize:'700px',
      activeName: 'first',
      drawer: false,
      direction: 'rtl',
      orderInfo: {
        mchReq: {}
      },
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
    handleClick(val) {
      console.log(val)
    },
    handleClose(done) {
      done()
    }
  }
}
</script>
