import axios from 'axios'
import { MessageBox, Message } from 'element-ui'
import store from '@/store'
import { getToken } from '@/utils/auth'
import saveAs from 'file-saver'
import CryptoJS from 'crypto-js'

// 创建 axios 实例
const service = axios.create({
  baseURL: '', // 统一由拦截器拼接
  timeout: 30000 // 请求超时
})

// 请求拦截器
service.interceptors.request.use(
  config => {
    // 自动识别并添加域名前缀
    const currentDomain = window.location.hostname
    let apiPrefix = ''

    // 根据当前域名自动添加前缀
    if (currentDomain.includes('888.d86ar5k.my')) {
      apiPrefix = '/adminapi'
    } else if (currentDomain.includes('888.d86ar5k.my')) {
      // 需要根据具体需求判断是回调接口还是测试接口
      // 这里先设置为回调接口，如果需要测试接口，可以通过其他方式区分
      apiPrefix = '/callbackapi'
    } else if (currentDomain.includes('888.d86ar5k.my')) {
      apiPrefix = '/payapi'
    } else if (currentDomain.includes('888.d86ar5k.my')) {
      apiPrefix = '/merchantapi'
    } else if (currentDomain === 'localhost' || currentDomain === '127.0.0.1' || currentDomain.includes('localhost:8080') || currentDomain.includes('127.0.0.1:8080')) {
      // 本地开发环境，直接使用后端地址
      apiPrefix = 'http://localhost:9090'
    } else {
      // 其他情况，使用默认配置
      apiPrefix = '/adminapi'
    }


    // 如果URL不是以http开头，则添加前缀
    if (!config.url.startsWith('http')) {
      // 如果前缀是完整URL，直接拼接
      if (apiPrefix.startsWith('http')) {
        config.url = apiPrefix + config.url
      } else {
        // 如果是相对路径，正常拼接
        config.url = apiPrefix + config.url
      }
    }

    // 添加域名信息到请求头
    config.headers['X-Domain'] = currentDomain
    config.headers['X-API-Prefix'] = apiPrefix

    // 添加 token
    if (store.getters.token) {
      config.headers['Authorization'] = 'Bearer ' + getToken()
    }

    // 添加时间戳和签名
    const timestamp = Date.now()
    config.headers['timestamp'] = timestamp.toString()
    config.headers['sign'] = CryptoJS.MD5(timestamp.toString() + 'dalaohu').toString()

    return config
  },
  error => {
    console.log(error)
    return Promise.reject(error)
  }
)

// 响应拦截器
service.interceptors.response.use(
  response => {
    const contentType = response.headers['content-type'] || ''

    // 文件下载处理
    if (contentType.includes('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')) {
      const blob = new Blob([response.data], { type: contentType })
      let filename = 'download.xlsx'
      const contentDisposition = response.headers['content-disposition']
      if (contentDisposition) {
        const matches = /filename="?([^"]+)"?/.exec(contentDisposition)
        if (matches && matches[1]) {
          filename = decodeURIComponent(matches[1])
        }
      }
      saveAs(blob, filename)
      Message({ message: '导出完成', type: 'success', duration: 5000 })
      return response.data
    }

    // 处理 ArrayBuffer
    let res = response.data
    if (res instanceof ArrayBuffer) {
      const decoder = new TextDecoder('utf-8')
      const jsonString = decoder.decode(res)
      res = JSON.parse(jsonString)
    }

    // 错误处理
    if (res.code !== 200) {
      Message({ message: res.msg || 'Error', type: 'error', duration: 5000 })
      if ([50008, 50012, 50014].includes(res.code)) {
        MessageBox.confirm(res.msg, '登录提醒', {
          confirmButtonText: '重新登录',
          cancelButtonText: '取消',
          type: 'warning'
        }).then(() => {
          store.dispatch('user/resetToken').then(() => {
            location.reload()
          })
        })
      }
      return Promise.reject(new Error(res.msg || 'Error'))
    } else {
      return res
    }
  },
  error => {
    console.log('err' + error)
    Message({ message: error.msg || error.message || 'Error', type: 'error', duration: 5000 })
    return Promise.reject(error)
  }
)

export default service