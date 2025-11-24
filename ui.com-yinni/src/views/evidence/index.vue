<template>

  <div class="login-container">
    <div
      id="completeDiv"
      v-loading="loading"
      element-loading-text="拼命加载中"
    >
      <iframe
        v-if="evidenceUrl"
        ref="Iframe"
        :src="evidenceUrl"
        height="800px"
        width="100%"
      />
      <h2 v-else> {{ out_trade_no }}:{{ tipMessage }}</h2>
    </div>
  </div>
</template>

<script>

import { queryEvidence } from '@/api/payorder'

export default {
  name: 'Evidence',
  // eslint-disable-next-line vue/no-unused-components
  data() {
    return {
      loading: false,
      out_trade_no: '',
      tipMessage: '正在查询',
      dialogshowEvidence: false,
      // evidenceUrl: 'https://api.winpay.site/payment/br/voucher.webapp?casOrdNo=A20241109232610006258zLiHcmYxk',
      evidenceUrl: ''
    }
  },
  created() {

    // window.addEventListener('storage', this.afterQRScan)
  },
  mounted() {
    const out_trade_no = this.$route.query.out_trade_no
    if (out_trade_no) {
      this.out_trade_no = out_trade_no
      this.queryEvidence()
    } else {
      this.tipMessage = '参数错误,请使用正确的凭证链接'
    }// this.iframeLoad()
  },
  destroyed() {
    // window.removeEventListener('storage', this.afterQRScan)
  },
  methods: {
    async  queryEvidence(obj) {
      const res = await queryEvidence({ out_trade_no: this.out_trade_no })
      this.evidenceUrl = res.data.evidence
      if (this.evidenceUrl) {
        this.iframeLoad()
      } else {
        this.tipMessage = '未找到凭证'
      }
    },
    iframeLoad() {
      this.$nextTick(() => {
        this.loading = true
        const iframe = this.$refs.Iframe
        if (iframe.attachEvent) { // IE
          iframe.attachEvent('onload', () => { this.loading = false })
        } else { // 非IE
          iframe.onload = () => { this.loading = false }
        }
      })
    }
  }
}
</script>

<style lang="scss" scoped>
.login-container{
  width: 100vw;
  height: 100vh;
}
</style>
