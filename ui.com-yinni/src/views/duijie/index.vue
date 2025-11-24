<template>
  <div class="app-container">
    <div class="doc-content">
      <div class="iframe-container">
        <iframe
          :src="apiDocUrl"
          frameborder="0"
          width="100%"
          height="100%"
          @load="onIframeLoad"
        ></iframe>
        <div v-if="loading" class="loading-overlay">
          <div class="loading-content">
            <i class="el-icon-loading"></i>
            <p>正在加载文档...</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'DuijieDoc',
  data() {
    return {
      loading: true,
      localUrl: 'http://localhost:9090/api/musk-docs.html',
      onlineUrl: 'https://888.d86ar5k.my/api/musk-docs.html'
    }
  },
  computed: {
    apiDocUrl() {
      const hostname = window.location.hostname
      const isLocal = hostname === 'localhost' ||
        hostname === '127.0.0.1' ||
        hostname.startsWith('192.168.') ||
        hostname.startsWith('10.') ||
        hostname.endsWith('.local')

      return isLocal ? this.localUrl : this.onlineUrl
    }
  },
  methods: {
    onIframeLoad() {
      this.loading = false
    }
  }
}
</script>

<style lang="scss" scoped>
.app-container {
  height: calc(100vh - 84px);
  padding: 0;
}

.doc-content {
  height: 100%;
  position: relative;
  overflow: hidden;
}

.iframe-container {
  width: 100%;
  height: 100%;
  position: relative;

  iframe {
    display: block;
    border: none;
  }

  .loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.9);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;

    .loading-content {
      text-align: center;
      color: #409EFF;

      i {
        font-size: 24px;
        animation: rotating 2s linear infinite;
      }

      p {
        margin-top: 12px;
        font-size: 14px;
      }
    }
  }

  @keyframes rotating {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
}
</style>
