import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/mch/index',
    method: 'get',
    params: query
  })
}

export function getCountDataApi(query) {
  return request({
    url: '/admin/mch/getCountInfo',
    method: 'get',
    params: query
  })
}
export function getChenglvCountApi(query) {
  return request({
    url: '/admin/mch/getChenglvCount',
    method: 'get',
    params: query
  })
}

export function add(data) {
  return request({
    url: '/admin/mch/add',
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
export function actionBindAllDaifu(data) {
  return request({
    url: '/admin/MchPayway/actionBindAll',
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
export function postInitKey(data) {
  return request({
    url: '/admin/mch/intkey',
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

// 代付
export function getCountOutInfo(query) {
  return request({
    url: '/admin/Mch/countOutInfo',
    method: 'get',
    params: query
  })
}
// 代收
export function getCountInInfo(query) {
  return request({
    url: '/admin/Mch/countInInfo',
    method: 'get',
    params: query
  })
}

export function mchInfo(query) {
  return request({
    url: '/admin/Mch/mchInfo',
    method: 'get',
    params: query
  })
}
// 代收
export function actionBindForMchApi(data) {
  return request({
    url: '/admin/MchPassageway/actionBindForMch',
    method: 'post',
    data: data
  })
}

// faifu
export function actionBindPayForMchApi(data) {
  return request({
    url: '/admin/MchPayway/actionBindForMch',
    method: 'post',
    data: data
  })
}

