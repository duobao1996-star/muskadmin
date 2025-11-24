import { asyncRoutes, constantRoutes } from '@/router'

/**
 * Use meta.role to determine if the current user has permission
 * @param roles
 * @param route
 */
function hasPermission(roles, route) {
  if (route.meta && route.meta.roles) {
    return roles.some(role => route.meta.roles.includes(role))
  } else {
    return true
  }
}

/**
 * 根据系统模式过滤路由
 * @param route 路由对象
 * @param systemMode 系统模式：1-只显示代收，2-只显示代付，3-正常显示所有功能
 */
function shouldShowRouteBySystemMode(route, systemMode) {
  // 如果系统模式为3，显示所有路由
  if (systemMode === 3) {
    return true
  }
  
  // 定义需要隐藏的路由路径（使用路径片段匹配）
  const daifuRoutePatterns = [
    'payupstream',      // 代付订单相关
    'paywaytype',       // 代付通道类型
    'payway'            // 代付通道管理
  ]
  
  const daishouRoutePatterns = [
    'upstream',         // 代收订单相关（但不包括payupstream）
    'passagewaytype',   // 代收通道类型
    'passageway'        // 代收通道管理
  ]
  
  // 检查当前路由路径
  const routePath = route.path || ''
  const routeName = route.name || ''
  
  // 如果系统模式为1（只显示代收），隐藏代付相关路由
  if (systemMode === 1) {
    // 检查路径或名称是否包含代付相关关键词
    const isDaifuRoute = daifuRoutePatterns.some(pattern => 
      routePath.includes(pattern) || routeName.includes(pattern)
    )
    return !isDaifuRoute
  }
  
  // 如果系统模式为2（只显示代付），隐藏代收相关路由
  if (systemMode === 2) {
    // 检查路径或名称是否包含代收相关关键词
    const isDaishouRoute = daishouRoutePatterns.some(pattern => 
      routePath.includes(pattern) || routeName.includes(pattern)
    )
    return !isDaishouRoute
  }
  
  return true
}

/**
 * Filter asynchronous routing tables by recursion
 * @param routes asyncRoutes
 * @param roles
 * @param systemMode 系统模式
 */
export function filterAsyncRoutes(routes, roles, systemMode = 3) {
  const res = []

  routes.forEach(route => {
    const tmp = { ...route }
    if (hasPermission(roles, tmp)) {
      // 根据系统模式过滤路由
      if (shouldShowRouteBySystemMode(tmp, systemMode)) {
      if (tmp.children) {
          tmp.children = filterAsyncRoutes(tmp.children, roles, systemMode)
          // 如果子路由全部被过滤，且父路由没有其他内容，则不显示父路由
          if (tmp.children.length === 0 && !tmp.component) {
            return // 跳过这个路由
          }
      }
      res.push(tmp)
      }
    }
  })

  return res
}

const state = {
  routes: [],
  addRoutes: []
}

const mutations = {
  SET_ROUTES: (state, routes) => {
    state.addRoutes = routes
    state.routes = constantRoutes.concat(routes)
  }
}

const actions = {
  generateRoutes({ commit, rootState }, roles) {
    return new Promise(resolve => {
      let accessedRoutes
      // 获取系统模式，默认为3
      const systemMode = rootState.app.systemMode || 3

      accessedRoutes = filterAsyncRoutes(asyncRoutes, roles, systemMode)
      commit('SET_ROUTES', accessedRoutes)
      resolve(accessedRoutes)
    })
  }
}

export default {
  namespaced: true,
  state,
  mutations,
  actions
}
