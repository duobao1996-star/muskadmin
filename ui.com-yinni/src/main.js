import Vue from 'vue'

import Cookies from 'js-cookie'

import 'normalize.css/normalize.css' // a modern alternative to CSS resets

import Element from 'element-ui'
import './styles/element-variables.scss'
// import enLang from 'element-ui/lib/locale/lang/en'// 如果使用中文语言包请默认支持，无需额外引入，请删除该依赖

import '@/styles/index.scss' // global css

import App from './App'
import store from './store'
import router from './router'

import './icons' // icon
import './permission' // permission control
import './utils/error-log' // error log
import './utils/performance' // performance monitoring

import * as filters from './filters' // global filters
import * as timezoneFilters from './filters/timezone' // timezone filters
import timezoneMixin from './mixins/timezone' // timezone mixin
import { timezoneTime, timezoneDate } from './directives/timezone' // timezone directives

/**
 * If you don't want to use mock-server
 * you want to use MockJs for mock api
 * you can execute: mockXHR()
 *
 * Currently MockJs will be used in the production environment,
 * please remove it before going online ! ! !
 */
if (process.env.NODE_ENV === 'production') {
  const { mockXHR } = require('../mock')
  mockXHR()
}

import VueParticles from 'vue-particles'
Vue.use(VueParticles)

Vue.use(Element, {
  size: Cookies.get('size') || 'medium', // set element-ui default size
  // locale: enLang // 如果使用中文，无需设置，请删除
})

// register global utility filters
Object.keys(filters).forEach(key => {
  Vue.filter(key, filters[key])
})

// register timezone filters
Object.keys(timezoneFilters).forEach(key => {
  Vue.filter(key, timezoneFilters[key])
})

// 全局时区变更处理
Vue.prototype.$onTimezoneChanged = function(callback) {
  this.$root.$on('timezone-changed', callback)
}

Vue.prototype.$offTimezoneChanged = function(callback) {
  this.$root.$off('timezone-changed', callback)
}

// 注册全局时区混入
Vue.mixin(timezoneMixin)

// 注册时区指令
Vue.directive('timezone-time', timezoneTime)
Vue.directive('timezone-date', timezoneDate)

Vue.config.productionTip = false

// 初始化多窗口同步
import { initMultiWindowSync } from '@/store/modules/user'
import { multiWindowManager, onUserStateChange } from '@/utils/multiWindow'

initMultiWindowSync(store)

// 监听多窗口状态变化
multiWindowManager.onUserStateChange((userState) => {
  console.log('多窗口用户状态同步:', userState)
})

// 监听窗口列表变化
window.addEventListener('windowListChanged', (e) => {
  const { windowList } = e.detail
  store.commit('user/SET_WINDOW_COUNT', windowList.length)
  console.log('窗口数量更新:', windowList.length)
})

new Vue({
  el: '#app',
  router,
  store,
  render: h => h(App)
})
