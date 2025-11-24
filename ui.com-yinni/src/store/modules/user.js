import { login, logout, getInfo } from '@/api/user'
import { login as merchantLogin, logout as merchantLogout, getInfo as merchantGetInfo } from '@/api/merchant'
import { getToken, setToken, removeToken, removeAllTokens, onTokenChange, triggerTokenChange } from '@/utils/auth'
import router, { resetRouter } from '@/router'

const state = {
  token: getToken(),
  name: '',
  avatar: '',
  introduction: '',
  roles: [],
  isMultiWindow: false, // 标记是否支持多窗口
  windowCount: 1 // 当前窗口数量
}

// 初始化多窗口同步
let tokenChangeListener = null

// 设置多窗口同步
function setupMultiWindowSync(store) {
  if (tokenChangeListener) return
  
  tokenChangeListener = onTokenChange((newToken, oldToken) => {
    console.log('检测到token变化:', { newToken: !!newToken, oldToken: !!oldToken })
    
    if (newToken && newToken !== store.state.user.token) {
      // 其他窗口登录了，同步token
      store.commit('user/SET_TOKEN', newToken)
      
      // 如果当前窗口没有用户信息，尝试获取
      if (!store.state.user.name) {
        store.dispatch('user/getInfo').catch(error => {
          console.warn('同步用户信息失败:', error)
        })
      }
    } else if (!newToken && oldToken) {
      // 其他窗口登出了，同步登出
      store.dispatch('user/resetToken')
    }
  })
  
  // 标记支持多窗口
  store.commit('user/SET_MULTI_WINDOW', true)
}

const mutations = {
  SET_TOKEN: (state, token) => {
    state.token = token
  },
  SET_INTRODUCTION: (state, introduction) => {
    state.introduction = introduction
  },
  SET_NAME: (state, name) => {
    state.name = name
  },
  SET_AVATAR: (state, avatar) => {
    state.avatar = avatar
  },
  SET_ROLES: (state, roles) => {
    state.roles = roles
  },
  SET_MULTI_WINDOW: (state, isMultiWindow) => {
    state.isMultiWindow = isMultiWindow
  },
  SET_WINDOW_COUNT: (state, count) => {
    state.windowCount = count
  }
}

const actions = {
  // user login
  login({ commit, dispatch }, userInfo) {
    const { username, password, google_code, domain } = userInfo
    
    // 根据域名选择不同的登录API
    const isMerchantDomain = domain.includes('ht.zhrgkj.com')
    const loginApi = isMerchantDomain ? merchantLogin : login
    
    return new Promise((resolve, reject) => {
      loginApi({
        domain: domain.trim(),
        username: username.trim(),
        google_code: google_code.trim(),
        password: password
      }).then(response => {
        const { data } = response
        const oldToken = getToken()
        
        commit('SET_TOKEN', data.token)
        setToken(data.token)
        
        // 触发token变化事件，通知其他窗口
        triggerTokenChange(data.token, oldToken)
        
        // 设置多窗口同步
        setupMultiWindowSync({ commit, dispatch })
        
        resolve()
      }).catch(error => {
        reject(error)
      })
    })
  },

  // get user info
  getInfo({ commit, state }) {
    const currentDomain = window.location.hostname
    const isMerchantDomain = currentDomain.includes('ht.zhrgkj.com')
    const getInfoApi = isMerchantDomain ? merchantGetInfo : getInfo
    
    // 检查是否有缓存的用户信息
    const cachedUserInfo = sessionStorage.getItem('cached_user_info')
    if (cachedUserInfo && state.token) {
      try {
        const userInfo = JSON.parse(cachedUserInfo)
        console.log('使用缓存的用户信息:', userInfo)
        
        const { roles, name, avatar, introduction } = userInfo
        commit('SET_ROLES', roles)
        commit('SET_NAME', name)
        commit('SET_AVATAR', avatar)
        commit('SET_INTRODUCTION', introduction)
        
        // 异步更新用户信息，不阻塞页面跳转
        getInfoApi(state.token).then(response => {
          const { data } = response
          if (data) {
            sessionStorage.setItem('cached_user_info', JSON.stringify(data))
          }
        }).catch(error => {
          console.warn('更新用户信息失败:', error)
        })
        
        return Promise.resolve(userInfo)
      } catch (error) {
        console.warn('解析缓存用户信息失败:', error)
        sessionStorage.removeItem('cached_user_info')
      }
    }
    
    return new Promise((resolve, reject) => {
      getInfoApi(state.token).then(response => {
        const { data } = response

        if (!data) {
          reject('Verification failed, please Login again.')
        }

        const { roles, name, avatar, introduction } = data

        // roles must be a non-empty array
        if (!roles || roles.length <= 0) {
          reject('getInfo: roles must be a non-null array!')
        }

        commit('SET_ROLES', roles)
        commit('SET_NAME', name)
        commit('SET_AVATAR', avatar)
        commit('SET_INTRODUCTION', introduction)
        
        // 缓存用户信息
        sessionStorage.setItem('cached_user_info', JSON.stringify(data))
        
        resolve(data)
      }).catch(error => {
        reject(error)
      })
    })
  },

  // user logout
  logout({ commit, state, dispatch }) {
    const currentDomain = window.location.hostname
    const isMerchantDomain = currentDomain.includes('ht.zhrgkj.com')
    const logoutApi = isMerchantDomain ? merchantLogout : logout
    
    return new Promise((resolve, reject) => {
      logoutApi(state.token).then(() => {
        const oldToken = state.token
        
        commit('SET_TOKEN', '')
        commit('SET_ROLES', [])
        removeToken()
        
        // 清理缓存的用户信息
        sessionStorage.removeItem('cached_user_info')
        
        // 触发token变化事件，通知其他窗口
        triggerTokenChange(null, oldToken)
        
        // 只清理当前标签页的登录状态，不影响其他标签页
        // removeAllTokens() // 注释掉全局清理
        
        resetRouter()

        // reset visited views and cached views
        // to fixed https://github.com/PanJiaChen/vue-element-admin/issues/2485
        dispatch('tagsView/delAllViews', null, { root: true })

        resolve()
      }).catch(error => {
        reject(error)
      })
    })
  },

  // remove token
  resetToken({ commit }) {
    return new Promise(resolve => {
      commit('SET_TOKEN', '')
      commit('SET_ROLES', [])
      commit('SET_NAME', '')
      commit('SET_AVATAR', '')
      commit('SET_INTRODUCTION', '')
      removeToken()
      
      // 清理缓存的用户信息
      sessionStorage.removeItem('cached_user_info')
      
      // 只清理当前标签页的登录状态，不影响其他标签页
      // removeAllTokens() // 注释掉全局清理
      
      resolve()
    })
  },

  // 全局登出 - 清理所有标签页的登录状态
  globalLogout({ commit, dispatch }) {
    return new Promise(resolve => {
      commit('SET_TOKEN', '')
      commit('SET_ROLES', [])
      commit('SET_NAME', '')
      commit('SET_AVATAR', '')
      commit('SET_INTRODUCTION', '')
      removeToken()
      
      // 清理所有标签页的登录状态
      removeAllTokens()
      
      resetRouter()
      dispatch('tagsView/delAllViews', null, { root: true })
      
      resolve()
    })
  },

  // dynamically modify permissions
  async changeRoles({ commit, dispatch }, role) {
    const token = role + '-token'

    commit('SET_TOKEN', token)
    setToken(token)

    const { roles } = await dispatch('getInfo')

    resetRouter()

    // generate accessible routes map based on roles
    const accessRoutes = await dispatch('permission/generateRoutes', roles, { root: true })
    // dynamically add accessible routes
    router.addRoutes(accessRoutes)

    // reset visited views and cached views
    dispatch('tagsView/delAllViews', null, { root: true })
  }
}

export default {
  namespaced: true,
  state,
  mutations,
  actions
}

// 初始化多窗口同步（在store创建后调用）
export function initMultiWindowSync(store) {
  // 如果已经有token，设置多窗口同步
  if (getToken()) {
    setupMultiWindowSync(store)
  }
}
