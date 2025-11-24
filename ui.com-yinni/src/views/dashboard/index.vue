<template>
  <div class="dashboard-container">

    <el-card shadow="always">
      {{ name }}
      {{ roles }}
      <el-button type="primary" :loading="loading" @click="getHomeData(true)">刷新</el-button>
      <span class="lasttime">最后刷新时间:{{ lastTime }}</span>
    </el-card>

    <el-divider content-position="left">代收</el-divider>
    <el-row :gutter="12">
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">订单总数</div>
            <div class="value">{{ countData.get && countData.get.today_sum_num || 0 }}</div>
          </div>
          <el-divider />
          <div class="card">
            <div class="key">订单金额</div>
            <div class="value money">
              {{ countData.get && countData.get.today_sum_money || 0 }}
              <div v-if="countData.get && countData.get.today_sum_money" class="chinese-amount">
                {{ formatAmountToChinese(countData.get.today_sum_money) }}
              </div>
            </div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">待支付总数</div>
            <div class="value">{{ countData.get && countData.get.today_pending_num || 0 }}</div>
          </div>
          <el-divider />
          <div class="card">
            <div class="key">待支付金额</div>
            <div class="value money">
              {{ countData.get && countData.get.today_pending_money || 0 }}
              <div v-if="countData.get && countData.get.today_pending_money" class="chinese-amount">
                {{ formatAmountToChinese(countData.get.today_pending_money) }}
              </div>
            </div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">成功总数</div>
            <div class="value">{{ countData.get && countData.get.today_ok_num || 0 }}</div>
          </div>
          <el-divider />
          <div class="card">
            <div class="key">成功金额</div>
            <div class="value money">
              {{ countData.get && countData.get.today_ok_money || 0 }}
              <div v-if="countData.get && countData.get.today_ok_money" class="chinese-amount">
                {{ formatAmountToChinese(countData.get.today_ok_money) }}
              </div>
            </div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">成功率</div>
            <div class="value">{{ countData.get && countData.get.day_lv || 0 }}</div>
          </div>

        </el-card>
      </el-col>
    </el-row>
    <el-divider content-position="left">代付</el-divider>
    <el-row :gutter="12">
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">订单总数</div>
            <div class="value">{{ countData.out && countData.out.today_sum_num || 0 }}</div>
          </div>
          <el-divider />
          <div class="card">
            <div class="key">订单金额</div>
            <div class="value money">
              {{ countData.out && countData.out.today_sum_money || 0 }}
              <div v-if="countData.out && countData.out.today_sum_money" class="chinese-amount">
                {{ formatAmountToChinese(countData.out.today_sum_money) }}
              </div>
            </div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">待支付总数</div>
            <div class="value">{{ countData.out && countData.out.today_pending_num || 0 }}</div>
          </div>
          <el-divider />
          <div class="card">
            <div class="key">待支付金额</div>
            <div class="value money">
              {{ countData.out && countData.out.today_pending_money || 0 }}
              <div v-if="countData.out && countData.out.today_pending_money" class="chinese-amount">
                {{ formatAmountToChinese(countData.out.today_pending_money) }}
              </div>
            </div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">成功总数</div>
            <div class="value">{{ countData.out && countData.out.today_ok_num || 0 }}</div>
          </div>
          <el-divider />
          <div class="card">
            <div class="key">成功金额</div>
            <div class="value money">
              {{ countData.out && countData.out.today_ok_money || 0 }}
              <div v-if="countData.out && countData.out.today_ok_money" class="chinese-amount">
                {{ formatAmountToChinese(countData.out.today_ok_money) }}
              </div>
            </div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="5" :xs="{span: 12, offset: 0}">
        <el-card shadow="always">
          <div class="card">
            <div class="key">成功率</div>
            <div class="value">{{ countData.out && countData.out.day_lv || 0 }}</div>
          </div>

        </el-card>
      </el-col>
    </el-row>
    <el-divider content-position="left">操作</el-divider>
    <el-row :gutter="12">
      <el-col :span="8" :xs="{span: 24, offset: 0}">
        <el-card shadow="always">
          <div class="login-card">
            <div>上次登录ip:{{ homeData.last_login_info.ip }}</div>
            <div>地址：{{ homeData.last_login_info.address }}</div>
            <div>登录时间:{{ formatTimezoneTime(homeData.last_login_info.created_at) }}</div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <el-dialog
      title="提示"
      :visible.sync="dialogGoogleVisible"
      width="50%"
      :close-on-press-escape="false"
      :close-on-click-modal="false"
    >
      <h1 style="color: red;">为了您的资金安全，请绑定谷歌验证码</h1>
      <!--    <el-button @click="dialogVisible = false">取 消</el-button>-->
      <el-button type="primary" @click="toBindGoogle()">确 定</el-button>
    </el-dialog>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import { index } from '@/api/dashboard'
import dayjs from 'dayjs'
import { formatAmountToChinese } from '@/utils/amount'
import timezoneMixin from '@/mixins/timezone'

export default {
  name: 'Dashboard',
  components: {},
  mixins: [timezoneMixin],
  data() {
    return {
      loading: false,
      lastTime: '',
      dialogGoogleVisible: false,
      homeData: {
        last_login_info: {}
      },
      countData: {},
      currentRole: 'adminDashboard'
    }
  },
  computed: {
    ...mapGetters([
      'name',
      'avatar',
      'roles'
    ])
  },
  beforeDestroy() {
    clearTimeout(this.timer)
    console.log('beforeDestroy')
  },
  beforeRouteLeave(to, from, next) {
    console.log('beforeRouteLeave')
    clearTimeout(this.timer)
    next()
  },
  destroyed() {
    clearTimeout(this.timer)
  },
  created() {
    if (!this.roles.includes('admin')) {
      this.currentRole = 'editorDashboard'
    }
    this.getHomeData(false)
    clearTimeout(this.timer)
    // this.timer = setInterval(() => {
    //   this.getHomeData(true)
    // }, 5000)
    
  },
  methods: {
    // 使用全局工具函数
    formatAmountToChinese,

    async getHomeData(refresh) {
      const param = {}
      if (refresh) {
        param.refresh = 1
      }
      this.loading = true
      const res = await index(param)
      this.loading = false
      this.homeData = res.data
      this.countData = res.data.count
      if (!this.homeData.google_bind_at) {
        this.dialogGoogleVisible = true
      }

      this.lastTime = this.getCurrentTime()
    },
    // 去绑定谷歌验证码
    toBindGoogle() {
      this.dialogGoogleVisible = false
      this.$router.push({ 'path': '/google_code/index' })
    },
  }
}
</script>

<style lang="scss" scoped>
.dashboard-container {
  padding: 20px;
  box-sizing: border-box;
  .money{
    color: red;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    
    .chinese-amount {
      color: #409EFF;
      font-size: 12px;
      font-weight: normal;
      margin-top: 2px;
    }
  }

  .card {
    display: flex;
    justify-content: space-between;

    .key {
      font-weight: 700;
    }

    .value {
      font-weight: 600;
    }

  }

  .login-card {
    line-height: 36px;
  }
}
</style>
