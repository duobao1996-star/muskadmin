import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/MchTransferMember/index',
    method: 'get',
    params: query
  })
}
export function add(data) {
  return request({
    url: '/admin/MchTransferMember/addMember',
    method: 'post',
    data
  })
}
export function delApi(data) {
  return request({
    url: '/admin/MchTransferMember/delMember',
    method: 'post',
    data
  })
}
export function confirmApi(data) {
  return request({
    url: '/admin/MchTransferMember/confirm',
    method: 'post',
    data
  })
}
export function cancelApi(data) {
  return request({
    url: '/admin/MchTransferMember/cancel',
    method: 'post',
    data
  })
}

export function postToTransferApi(data) {
  return request({
    url: '/admin/Transfer/add',
    method: 'post',
    data
  })
}

export function editUser(data) {
  return request({
    url: '/admin/mch/edit',
    method: 'post',
    data
  })
}

export function PassInit(data) {
  return request({
    url: '/admin/passInit',
    method: 'post',
    data
  })
}

export function getBindInfo(data) {
  return request({
    url: '/admin/mch/bindInfo',
    method: 'post',
    data
  })
}

export function getDailiBindInfo(data) {
  return request({
    url: '/admin/DailiMch/dailiBindInfo',
    method: 'post',
    data
  })
}

export function getPayBindInfo(data) {
  return request({
    url: '/admin/mch/PaybindInfo',
    method: 'post',
    data
  })
}
export function getDailiPayBindInfo(data) {
  return request({
    url: '/admin/DailiMch/dailiPaybindInfo',
    method: 'post',
    data
  })
}

export function actionBind(data) {
  return request({
    url: '/admin/MchPassageway/actionBind',
    method: 'post',
    data
  })
}
export function actionDailiBind(data) {
  return request({
    url: '/admin/DailiMch/actionDailiBind',
    method: 'post',
    data
  })
}
export function actionDailiPayBind(data) {
  return request({
    url: '/admin/DailiMch/actionDailiPayBind',
    method: 'post',
    data
  })
}

export function actionPayBind(data) {
  return request({
    url: '/admin/MchPayway/actionPayBind',
    method: 'post',
    data
  })
}

// 全部绑定  全部解绑
export function actionBindAll(data) {
  return request({
    url: '/admin/MchPassageway/actionBindAll',
    method: 'post',
    data
  })
}
export function initPass(data) {
  return request({
    url: '/admin/mch/initPass',
    method: 'post',
    data
  })
}

export function InitGoogle(data) {
  return request({
    url: '/admin/mch/resGoogle',
    method: 'post',
    data
  })
}

export function MchTodayCountApi(data) {
  return request({
    url: '/admin/mch/mchTodayCountApi',
    method: 'post',
    data
  })
}

