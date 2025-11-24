import router from './router'
import store from './store'
import { Message } from 'element-ui'
import NProgress from 'nprogress' // progress bar
import 'nprogress/nprogress.css' // progress bar style
import { getToken } from '@/utils/auth' // get token from cookie
import getPageTitle from '@/utils/get-page-title'
import { fetchList as fetchConfig } from '@/api/config'

NProgress.configure({ showSpinner: false }) // NProgress Configuration

const whiteList = ['/login', '/evidence', '/auth-redirect'] // no redirect whitelist

router.beforeEach(async(to, from, next) => {
  // start progress bar
  NProgress.start()

  // set page title
  document.title = getPageTitle(to.meta.title)

  // 添加详细的调试信息
  console.log('路由守卫触发:', {
    to: to.path,
    from: from.path,
    fullPath: to.fullPath,
    hash: to.hash,
    query: to.query
  })

  // 如果访问登录页，完全清除状态并显示登录页面
  // 支持 hash 模式和 history 模式
  if (to.path === '/login' || to.path === '/#/login' || to.hash === '#/login') {
    console.log('访问登录页，清除所有状态', { path: to.path, hash: to.hash })
    
    // 强制清除所有状态
    try {
      await store.dispatch('user/resetToken')
      store.commit('user/SET_NAME', '')
      store.commit('user/SET_AVATAR', '')
      store.commit('user/SET_INTRODUCTION', '')
      store.commit('user/SET_ROLES', [])
      console.log('状态清除完成')
    } catch (error) {
      console.error('清除状态失败:', error)
    }
    
    next()
    NProgress.done()
    return
  }

  // determine whether the user has logged in
  const hasToken = getToken()

  if (hasToken) {
      // determine whether the user has obtained his permission roles through getInfo
      const hasRoles = store.getters.roles && store.getters.roles.length > 0
      if (hasRoles) {
        // 检查路由是否已添加，如果未添加则先添加路由
        const hasRoutes = store.getters.addRoutes && store.getters.addRoutes.length > 0
        if (!hasRoutes) {
          try {
            // 如果路由未添加，先获取系统配置
            try {
              const configRes = await fetchConfig()
              if (configRes && configRes.data && configRes.data.system_mode !== undefined) {
                const systemMode = parseInt(configRes.data.system_mode) || 3
                store.dispatch('app/setSystemMode', systemMode)
                console.log('系统模式已设置:', systemMode)
              }
            } catch (configError) {
              console.warn('获取系统配置失败，使用默认值:', configError)
              store.dispatch('app/setSystemMode', 3)
            }
            
            // 重新生成并添加路由
            const roles = store.getters.roles
            const accessRoutes = await store.dispatch('permission/generateRoutes', roles)
            router.addRoutes(accessRoutes)
            // 路由添加后，使用 replace: true 重新匹配当前路由
            next({ ...to, replace: true })
          } catch (error) {
            console.error('路由生成失败:', error)
            next({ ...to, replace: true })
          }
        } else {
          // 路由已存在，直接跳转
          // Vue Router 会自动处理懒加载组件的加载
          // 如果组件加载失败，router.onError 会捕获并处理
        next()
        }
      } else {
        try {
          // get user info
          // note: roles must be a object array! such as: ['admin'] or ,['developer','editor']
          console.log('开始获取用户信息...')
          const userInfo = await store.dispatch('user/getInfo')
          console.log('获取到的用户信息:', userInfo)
          
          const { roles } = userInfo
          console.log('用户角色:', roles)

          // 获取系统配置（包括system_mode）
          try {
            const configRes = await fetchConfig()
            if (configRes && configRes.data && configRes.data.system_mode !== undefined) {
              const systemMode = parseInt(configRes.data.system_mode) || 3
              store.dispatch('app/setSystemMode', systemMode)
              console.log('系统模式已设置:', systemMode)
            }
          } catch (configError) {
            console.warn('获取系统配置失败，使用默认值:', configError)
            // 使用默认值3
            store.dispatch('app/setSystemMode', 3)
          }

          // 并行处理路由生成和页面跳转
          const [accessRoutes] = await Promise.all([
            store.dispatch('permission/generateRoutes', roles),
            // 可以在这里添加其他并行任务
          ])
          console.log('生成的路由:', accessRoutes)

          // dynamically add accessible routes
          router.addRoutes(accessRoutes)

          // 等待路由添加完成后再跳转
          next({ ...to, replace: true })
        } catch (error) {
          console.error('获取用户信息失败:', error)
          // remove token and go to login page to re-login
          await store.dispatch('user/resetToken')
          Message.error(error || 'Has Error')
          next(`/login?redirect=${to.path}`)
          NProgress.done()
        }
      }
  } else {
    /* has no token*/

    if (whiteList.indexOf(to.path) !== -1) {
      // in the free login whitelist, go directly
      next()
    } else {
      // other pages that do not have permission to access are redirected to the login page.
      next(`/login?redirect=${to.path}`)
      NProgress.done()
    }
  }
})

router.afterEach(() => {
  // finish progress bar
  NProgress.done()
})
