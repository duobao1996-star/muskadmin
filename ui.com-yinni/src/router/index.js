import Vue from 'vue'
import Router from 'vue-router'
/* Layout */
import Layout from '@/layout'

Vue.use(Router)

/* Router Modules */
// import componentsRouter from './modules/components'
// import chartsRouter from './modules/charts'
// import tableRouter from './modules/table'
// import nestedRouter from './modules/nested'

/**
 * Note: sub-menu only appear when route children.length >= 1
 * Detail see: https://panjiachen.github.io/vue-element-admin-site/guide/essentials/router-and-nav.html
 *
 * hidden: true                   if set true, item will not show in the sidebar(default is false)
 * alwaysShow: true               if set true, will always show the root menu
 *                                if not set alwaysShow, when item has more than one children route,
 *                                it will becomes nested mode, otherwise not show the root menu
 * redirect: noRedirect           if set noRedirect will no redirect in the breadcrumb
 * name:'router-name'             the name is used by <keep-alive> (must set!!!)
 * meta : {
 roles: ['admin','kefu','editor']    control the page roles (you can set multiple roles)
 title: 'title'               the name show in sidebar and breadcrumb (recommend set)
 icon: 'svg-name'/'el-icon-x' the icon show in the sidebar
 noCache: true                if set true, the page will no be cached(default is false)
 affix: true                  if set true, the tag will affix in the tags-view
 breadcrumb: false            if set false, the item will hidden in breadcrumb(default is true)
 activeMenu: '/example/list'  if set path, the sidebar will highlight the path you set
 }
 */

/**
 * constantRoutes
 * a base page that does not have permission requirements
 * all roles can be accessed
 */
export const constantRoutes = [
  {
    path: '/redirect',
    component: Layout,
    hidden: true,
    children: [
      {
        path: '/redirect/:path(.*)',
        component: () => import('@/views/redirect/index')
      }
    ]
  },
  {
    path: '/login',
    component: () => import('@/views/login/index'),
    hidden: true
  },
  {
    path: '/evidence',
    component: () => import('@/views/evidence/index'),
    hidden: true
  },
  {
    path: '/auth-redirect',
    component: () => import('@/views/login/auth-redirect'),
    hidden: true
  },
  {
    path: '/404',
    component: () => import('@/views/error-page/404'),
    hidden: true
  },
  {
    path: '/401',
    component: () => import('@/views/error-page/401'),
    hidden: true
  },
  {
    path: '/',
    component: Layout,
    redirect: '/dashboard',
    children: [
      {
        path: 'dashboard',
        component: () => import('@/views/dashboard/index'),
        name: 'Dashboard',
        meta: { title: 'Dashboard', icon: 'dashboard', affix: true }
      }
    ]
  }
]

/**
 * asyncRoutes
 * the routes that need to be dynamically loaded based on user roles
 */
// export const asyncRoutes = [
//   {
//     path: '/permission',
//     component: Layout,
//     redirect: '/permission/page',
//     alwaysShow: true, // will always show the root menu
//     name: 'Permission',
//     meta: {
//       title: 'Permission',
//       icon: 'lock',
//       roles: ['admin','kefu', 'editor'] // you can set roles in root nav
//     },
//     children: [
//       {
//         path: 'page',
//         component: () => import('@/views/permission/page'),
//         name: 'PagePermission',
//         meta: {
//           title: 'Page Permission',
//           roles: ['admin'] // or you can only set roles in sub nav
//         }
//       },
//       {
//         path: 'directive',
//         component: () => import('@/views/permission/directive'),
//         name: 'DirectivePermission',
//         meta: {
//           title: 'Directive Permission'
//           // if do not set roles, means: this page does not require permission
//         }
//       },
//       {
//         path: 'role',
//         component: () => import('@/views/permission/role'),
//         name: 'RolePermission',
//         meta: {
//           title: 'Role Permission',
//           roles: ['admin']
//         }
//       }
//     ]
//   },
//
//   {
//     path: '/icon',
//     component: Layout,
//     children: [
//       {
//         path: 'index',
//         component: () => import('@/views/icons/index'),
//         name: 'Icons',
//         meta: { title: 'Icons', icon: 'icon', noCache: true }
//       }
//     ]
//   },
//
//   /** when your routing map is too long, you can split it into small modules **/
//   componentsRouter,
//   chartsRouter,
//   nestedRouter,
//   tableRouter,
//
//   {
//     path: '/example',
//     component: Layout,
//     redirect: '/example/list',
//     name: 'Example',
//     meta: {
//       title: 'Example',
//       icon: 'el-icon-s-help'
//     },
//     children: [
//       {
//         path: 'create',
//         component: () => import('@/views/example/create'),
//         name: 'CreateArticle',
//         meta: { title: 'Create Article', icon: 'edit' }
//       },
//       {
//         path: 'edit/:id(\\d+)',
//         component: () => import('@/views/example/edit'),
//         name: 'EditArticle',
//         meta: { title: 'Edit Article', noCache: true, activeMenu: '/example/list' },
//         hidden: true
//       },
//       {
//         path: 'list',
//         component: () => import('@/views/example/list'),
//         name: 'ArticleList',
//         meta: { title: 'Article List', icon: 'list' }
//       }
//     ]
//   },
//
//   {
//     path: '/tab',
//     component: Layout,
//     children: [
//       {
//         path: 'index',
//         component: () => import('@/views/tab/index'),
//         name: 'Tab',
//         meta: { title: 'Tab', icon: 'tab' }
//       }
//     ]
//   },
//
//   {
//     path: '/error',
//     component: Layout,
//     redirect: 'noRedirect',
//     name: 'ErrorPages',
//     meta: {
//       title: 'Error Pages',
//       icon: '404'
//     },
//     children: [
//       {
//         path: '401',
//         component: () => import('@/views/error-page/401'),
//         name: 'Page401',
//         meta: { title: '401', noCache: true }
//       },
//       {
//         path: '404',
//         component: () => import('@/views/error-page/404'),
//         name: 'Page404',
//         meta: { title: '404', noCache: true }
//       }
//     ]
//   },
//
//   {
//     path: '/error-log',
//     component: Layout,
//     children: [
//       {
//         path: 'log',
//         component: () => import('@/views/error-log/index'),
//         name: 'ErrorLog',
//         meta: { title: 'Error Log', icon: 'bug' }
//       }
//     ]
//   },
//
//   {
//     path: '/excel',
//     component: Layout,
//     redirect: '/excel/export-excel',
//     name: 'Excel',
//     meta: {
//       title: 'Excel',
//       icon: 'excel'
//     },
//     children: [
//       {
//         path: 'export-excel',
//         component: () => import('@/views/excel/export-excel'),
//         name: 'ExportExcel',
//         meta: { title: 'Export Excel' }
//       },
//       {
//         path: 'export-selected-excel',
//         component: () => import('@/views/excel/select-excel'),
//         name: 'SelectExcel',
//         meta: { title: 'Export Selected' }
//       },
//       {
//         path: 'export-merge-header',
//         component: () => import('@/views/excel/merge-header'),
//         name: 'MergeHeader',
//         meta: { title: 'Merge Header' }
//       },
//       {
//         path: 'upload-excel',
//         component: () => import('@/views/excel/upload-excel'),
//         name: 'UploadExcel',
//         meta: { title: 'Upload Excel' }
//       }
//     ]
//   },
//
//   {
//     path: '/zip',
//     component: Layout,
//     redirect: '/zip/download',
//     alwaysShow: true,
//     name: 'Zip',
//     meta: { title: 'Zip', icon: 'zip' },
//     children: [
//       {
//         path: 'download',
//         component: () => import('@/views/zip/index'),
//         name: 'ExportZip',
//         meta: { title: 'Export Zip' }
//       }
//     ]
//   },
//
//   {
//     path: '/pdf',
//     component: Layout,
//     redirect: '/pdf/index',
//     children: [
//       {
//         path: 'index',
//         component: () => import('@/views/pdf/index'),
//         name: 'PDF',
//         meta: { title: 'PDF', icon: 'pdf' }
//       }
//     ]
//   },
//   {
//     path: '/pdf/download',
//     component: () => import('@/views/pdf/download'),
//     hidden: true
//   },
//
//   {
//     path: '/theme',
//     component: Layout,
//     children: [
//       {
//         path: 'index',
//         component: () => import('@/views/theme/index'),
//         name: 'Theme',
//         meta: { title: 'Theme', icon: 'theme' }
//       }
//     ]
//   },
//
//   {
//     path: '/clipboard',
//     component: Layout,
//     children: [
//       {
//         path: 'index',
//         component: () => import('@/views/clipboard/index'),
//         name: 'ClipboardDemo',
//         meta: { title: 'Clipboard', icon: 'clipboard' }
//       }
//     ]
//   },
//
//   {
//     path: 'external-link',
//     component: Layout,
//     children: [
//       {
//         path: 'https://github.com/PanJiaChen/vue-element-admin',
//         meta: { title: 'External Link', icon: 'link' }
//       }
//     ]
//   },
//
//   // 404 page must be placed at the end !!!
//   { path: '*', redirect: '/404', hidden: true }
// ]
export const asyncRoutes = [

  {
    path: '/downstream',
    component: Layout,
    alwaysShow: true,
    redirect: '/downstream/index',
    meta: { title: '用戶管理', icon: 'el-icon-user', roles: ['admin', 'kefu', 'mch', 'daili'] },
    children: [
      {
        path: '/downstream/shanghu_info',
        component: () => import('@/views/downstream/shanghu_info'),
        name: '商户信息',
        meta: { title: '商户信息', icon: 'el-icon-user', roles: ['mch'] }
      },
      {
        path: '/downstream/transfer',
        component: () => import('@/views/transfer/index'),
        name: '转账',
        meta: { title: '转账列表', icon: 'el-icon-user' }
      },
      {
        path: '/downstream/index',
        component: () => import('@/views/downstream/index'),
        name: '商户',
        meta: { title: '商户', icon: 'el-icon-goods', roles: ['admin', 'kefu'] }
      },
      {
        path: '/fengzu/index',
        component: () => import('@/views/fengzu/index'),
        name: '分组管理',
        meta: { title: '分组管理', icon: 'el-icon-goods', roles: ['admin'] }
      },
      {
        path: '/qunhao/index',
        component: () => import('@/views/qunhao/index'),
        name: '出款账号',
        meta: { title: '出款账号', icon: 'el-icon-goods', roles: ['admin'] }
      },
      {
        path: '/zijintiaozheng/index',
        component: () => import('@/views/fund_adjustment/index'),
        name: '资金调整',
        meta: { title: '资金调整', icon: 'el-icon-bank-card', roles: ['admin'] }
      },
      // {
      //   path: '/bank_card/index',
      //   component: () => import('@/views/bank_card/index'),
      //   name: '银行卡',
      //   meta: { title: '银行卡', icon: 'el-icon-bank-card', roles: ['admin', 'mch'] }
      // },
      // {
      //   path: '/bank_card/index',
      //   component: () => import('@/views/bank_card/index'),
      //   name: '银行卡',
      //   meta: { title: '银行卡', icon: 'el-icon-bank-card', roles: ['admin', 'mch'] }
      // },

      {
        path: '/mch_login_log/index',
        component: () => import('@/views/mch_login_log/index'),
        name: '商户登录记录',
        meta: { title: '商户登录记录', icon: 'el-icon-reading', roles: ['admin', 'kefu'] }
      },
      {
        path: '/mch_edit_log/index',
        component: () => import('@/views/mch_edit_log/index'),
        name: '商户修改记录',
        meta: { title: '商户修改记录', icon: 'el-icon-reading', roles: ['admin'] }
      }

      // {
      //   path: '/mchapp/index',
      //   component: () => import('@/views/mchapp/index'),
      //   name: '应用',
      //   meta: { title: '应用', icon: 'el-icon-thumb', roles: ['admin','kefu', 'operator'] }
      // }
    ]
  },
  {
    path: '/baobiao',
    component: Layout,
    alwaysShow: true,
    redirect: '/mch/yeji',
    meta: { title: '报表', icon: 'el-icon-s-data' },
    children: [
      {
        path: '/daili/yeji',
        component: () => import('@/views/daili_yeji/index.vue'),
        name: '代理每日业绩',
        meta: { title: '代理每日业绩', icon: 'el-icon-s-data', roles: ['admin', 'kefu', 'daili'] }
      },
      {
        path: '/mch/yeji',
        component: () => import('@/views/mch_yeji/index.vue'),
        name: '商户每日业绩',
        meta: { title: '商户每日业绩', icon: 'el-icon-s-data', roles: ['admin', 'kefu', 'daili', 'mch'] }
      },

      {
        path: '/supper/yeji',
        component: () => import('@/views/supper/index.vue'),
        name: '上游每日业绩',
        meta: { title: '上游每日业绩', icon: 'el-icon-s-data', roles: ['admin', 'kefu'] }
      },
      {
        path: '/pingtai/yeji',
        component: () => import('@/views/pingtai/index.vue'),
        name: '平台每日业绩',
        meta: { title: '平台每日业绩', icon: 'el-icon-s-data', roles: ['admin', 'kefu', 'daili'] }
      }
    ]
  },
  {
    path: '/daili',
    component: Layout,
    alwaysShow: true,
    redirect: '/downstream/daili_shanghu',
    meta: { title: '代理管理', icon: 'el-icon-coordinate', roles: ['admin', 'daili'] },
    children: [
      {
        path: '/downstream/daili_shanghu',
        component: () => import('@/views/downstream/daili_shanghu'),
        name: '代理商户',
        meta: { title: '代理商户', icon: 'el-icon-coordinate', roles: ['admin', 'kefu', 'daili'] }
      },

      {
        path: '/daili/index',
        component: () => import('@/views/downstream/index_daili.vue'),
        name: '代理',
        meta: { title: '代理', icon: 'el-icon-mobile', roles: ['admin', 'kefu', 'daili'] }
      }
    ]
  },

  {
    path: '/upstream',
    component: Layout,
    redirect: '/upstream/index',
    alwaysShow: true,
    meta: { title: '订单管理', icon: 'el-icon-s-operation', roles: ['admin', 'kefu', 'mch', 'daili'] },
    children: [
      {
        path: '/upstream/index',
        component: () => import('@/views/upstream/index'),
        name: '代收订单',
        meta: { title: '代收订单', icon: 'el-icon-s-fold', roles: ['admin', 'kefu', 'mch', 'daili'] }
      },
      {
        path: '/payupstream/index',
        component: () => import('@/views/payupstream/index'),
        name: '代付订单',
        meta: { title: '代付订单', icon: 'el-icon-s-unfold', roles: ['admin', 'kefu', 'mch', 'daili'] }
      },
      {
        path: '/upstream_dongjie/index',
        component: () => import('@/views/upstream_dongjie/index'),
        name: '代收冻结',
        meta: { title: '代收冻结', icon: 'el-icon-s-fold', roles: ['admin', 'kefu'] }
      }
    ]
  },
  {
    path: '/upstreamhistory',
    component: Layout,
    redirect: '/upstreamhistory/index',
    alwaysShow: true,
    meta: { title: '历史订单', icon: 'el-icon-s-operation', roles: ['admin', 'mch', 'kefu'] },
    children: [
      {
        path: '/upstreamhistory/index',
        component: () => import('@/views/upstreamhistory/index'),
        name: '历史代收订单',
        meta: { title: '代收订单', icon: 'el-icon-s-fold', roles: ['admin', 'mch', 'kefu'] }
      },
      {
        path: '/upstreamhistoryguidang/index',
        component: () => import('@/views/upstreamhistoryguidan/index'),
        name: '代收归档',
        meta: { title: '代收归档', icon: 'el-icon-s-fold', roles: ['admin', 'kefu'] }
      },
      {
        path: '/payupstreamhistory/index',
        component: () => import('@/views/payupstreamhistory/index'),
        name: '历史代付订单',
        meta: { title: '代付订单', icon: 'el-icon-s-unfold', roles: ['admin', 'mch', 'kefu'] }
      }
    ]
  },
  {
    path: '/money',
    component: Layout,
    redirect: '/money/index',
    alwaysShow: true,
    meta: { title: '财务', icon: 'el-icon-help', roles: ['admin', 'mch', 'daili'] },
    children: [
      {
        path: '/money/index',
        component: () => import('@/views/money_log/index'),
        name: '资金明细',
        meta: { title: '资金明细', icon: 'el-icon-tickets', roles: ['admin', 'kefu', 'mch', 'daili'] }
      },
      {
        path: '/money_history/index',
        component: () => import('@/views/money_history_log/index'),
        name: '历史明细',
        meta: { title: '历史明细', icon: 'el-icon-tickets', roles: ['admin', 'kefu', 'mch'] }
      },
      // {
      //   path: '/freeze_money/index',
      //   component: () => import('@/views/freeze_money_log/index'),
      //   name: '冻结明细',
      //   meta: { title: '冻结明细', icon: 'el-icon-tickets', roles: ['admin', 'kefu', 'mch', 'daili'] }
      // },
      {
        path: '/jiesuan/index',
        component: () => import('@/views/jiesuan/index'),
        name: '结算管理',
        meta: { title: '结算', icon: 'el-icon-tickets', roles: ['admin', 'kefu', 'mch', 'daili'] }
      }

    ]
  },
  {
    path: '/duijie',
    component: Layout,
    redirect: '/duijie/index',
    alwaysShow: true,
    name: '对接',
    meta: { title: '对接', icon: 'el-icon-data-line' },
    children: [
      {
        path: '/duijie/index',
        component: () => import('@/views/duijie/index'),
        name: '对接文档',
        meta: { title: '对接文档', icon: 'el-icon-paperclip' }
      },
      {
        path: '/supplier/index',
        component: () => import('@/views/supplier/index'),
        name: '供应商管理',
        meta: { title: '供应商管理', icon: 'el-icon-set-up', roles: ['admin'] }
      },
      // {
      //   path: '/product/index',
      //   component: () => import('@/views/product/index'),
      //   name: '产品列表',
      //   meta: { title: '产品列表', icon: 'el-icon-set-up' }
      // },
      {
        path: '/passagewaytype/index',
        component: () => import('@/views/passagewaytype/index'),
        name: '代收通道类型',
        meta: { title: '代收通道类型', icon: 'el-icon-set-up', roles: ['admin', 'mch', 'daili'] }
      },
      {
        path: '/paywaytype/index',
        component: () => import('@/views/paywaytype/index'),
        name: '代付通道类型',
        meta: { title: '代付通道类型', icon: 'el-icon-set-up', roles: ['admin', 'mch', 'daili'] }
      },

      {
        path: '/passageway/index',
        component: () => import('@/views/passageway/index'),
        name: '代收通道管理',
        meta: { title: '代收通道管理', icon: 'el-icon-set-up', roles: ['admin', 'kefu_zuzhang'] }
      },
      {
        path: '/payway/index',
        component: () => import('@/views/payway/index'),
        name: '代付通道管理',
        meta: { title: '代付通道管理', icon: 'el-icon-set-up', roles: ['admin', 'kefu_zuzhang'] }
      }
    ]
  },
  {
    path: '/app_config',
    component: Layout,
    redirect: '/app_config/index',
    alwaysShow: true,
    name: '应用配置',
    meta: { title: '应用配置', icon: 'el-icon-set-up', roles: ['admin'] },
    children: [
      {
        path: '/app_config/index',
        component: () => import('@/views/app_config/index'),
        name: '应用配置页面',
        meta: { title: '应用配置', icon: 'el-icon-set-up', roles: ['admin'] }
      }
    ]
  },
  {
    path: '/tgbot',
    component: Layout,
    redirect: '/tgbot/index',
    alwaysShow: true,
    name: 'TG群管理',
    meta: { title: 'TG群管理', icon: 'el-icon-chat-line-square', roles: ['admin'] },
    children: [
      {
        path: '/tgbot/index',
        component: () => import('@/views/tgbot/index'),
        name: 'TG群管理页面',
        meta: { title: 'TG群管理', icon: 'el-icon-chat-line-square', roles: ['admin'] }
      },
      {
        path: '/tgbotmessage/index',
        component: () => import('@/views/tgbotmessage/index'),
        name: 'TG消息',
        meta: { title: 'TG消息', icon: 'el-icon-chat-line-square', roles: ['admin'] }
      }

    ]
  },
  {
    path: '/downfile',
    component: Layout,
    redirect: '/downfile/index',
    alwaysShow: true,
    meta: { title: '下载中心', icon: 'el-icon-download', roles: ['admin', 'mch', 'daili'] },
    children: [
      {
        path: '/downfile/index',
        component: () => import('@/views/downfile/index'),
        name: '下载',
        meta: { title: '下载', icon: 'el-icon-download', roles: ['admin', 'mch', 'daili'] }
      }
    ]
  },
  {
    path: '/apprun',
    component: Layout,
    redirect: '/admin_user/index',
    alwaysShow: true,
    meta: { title: '运营管理', icon: 'el-icon-user', roles: ['super_admin'] },
    children: [
      {
        path: '/mch_action_log/index',
        component: () => import('@/views/mch_action_log/index'),
        name: '商户操作日志',
        meta: { title: '商户操作日志', icon: 'el-icon-user', roles: ['super_admin'] }
      },
      {
        path: '/admin_action_log/index',
        component: () => import('@/views/admin_action_log/index'),
        name: '管理操作日志',
        meta: { title: '管理操作日志', icon: 'el-icon-user', roles: ['super_admin'] }
      },
      {
        path: '/admin_user/index',
        component: () => import('@/views/admin_user/index'),
        name: '管理员',
        meta: { title: '管理员', icon: 'el-icon-user', roles: ['super_admin'] }
      },
      {
        path: '/job/index',
        component: () => import('@/views/job/index'),
        name: '异步进程',
        meta: { title: '异步进程', icon: 'el-icon-user', roles: ['super_admin'] }
      }
    ]
  },
  {
    path: '/safe',
    component: Layout,
    redirect: '/password/index',
    alwaysShow: true,
    meta: { title: '安全中心', icon: 'el-icon-warning-outline', roles: ['admin', 'kefu', 'mch', 'daili'] },
    children: [
      {
        path: '/password/index',
        component: () => import('@/views/password/index'),
        name: '登录密码',
        meta: { title: '登录密码', icon: 'el-icon-key', roles: ['admin', 'kefu', 'mch', 'daili'] }
      },
      {
        path: '/paypassword/index',
        component: () => import('@/views/paypassword/index'),
        name: '支付密码',
        meta: { title: '支付密码', icon: 'el-icon-key', roles: ['mch', 'daili'] }
      },
      {
        path: '/google_code/index',
        component: () => import('@/views/google_code/index'),
        name: '谷歌验证码',
        meta: { title: '谷歌验证码', icon: 'el-icon-c-scale-to-original', roles: ['admin', 'kefu', 'mch', 'daili'] }
      },
      {
        path: '/login_log/index',
        component: () => import('@/views/login_log/index'),
        name: '登录记录',
        meta: { title: '登录记录', icon: 'el-icon-reading', roles: ['admin', 'mch', 'daili'] }
      },
      {
        path: '/xiafa/index',
        component: () => import('@/views/xiafa/index'),
        name: '下发专用',
        meta: { title: '下发专用', icon: 'el-icon-c-scale-to-original', roles: ['admin'] }
      }
    ]
  }

]
const createRouter = () => new Router({
  // mode: 'history', // require service support
  scrollBehavior: () => ({ y: 0 }),
  routes: constantRoutes
})

const router = createRouter()

// 添加路由错误处理，防止懒加载组件加载失败时白屏
router.onError((error) => {
  console.error('路由错误:', error)
  const pattern = /Loading chunk (\d)+ failed/g
  const isChunkLoadFailed = error.message && error.message.match(pattern)
  const targetPath = router.history.pending?.fullPath || router.currentRoute?.fullPath
  
  if (isChunkLoadFailed && targetPath) {
    // 如果是 chunk 加载失败，重新加载页面
    console.error('路由组件加载失败，重新加载页面:', targetPath)
    // 清除可能的缓存问题
    if ('caches' in window) {
      caches.keys().then(names => {
        names.forEach(name => caches.delete(name))
      })
    }
    // 延迟一下再重新加载，避免立即重试
    setTimeout(() => {
      window.location.href = targetPath
    }, 100)
  } else if (error.message && error.message.includes('Failed to fetch dynamically imported')) {
    // 处理动态导入失败的情况
    console.error('动态导入失败，重新加载页面:', targetPath)
    setTimeout(() => {
      window.location.reload()
    }, 100)
  }
})

// Detail see: https://github.com/vuejs/vue-router/issues/1234#issuecomment-357941465
export function resetRouter() {
  const newRouter = createRouter()
  router.matcher = newRouter.matcher // reset router
}

export default router
