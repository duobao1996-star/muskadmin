import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/PassagewayType/index',
    method: 'get',
    params: query
  })
}
export function add(query) {
  return request({
    url: '/admin/PassagewayType/add',
    method: 'post',
    data: query
  })
}
export function indexAll(query) {
  return request({
    url: '/admin/PassagewayType/indexAll',
    method: 'post',
    data: query
  })
}

export function macList(query) {
  return request({
    url: '/admin/MchPassageway/macList',
    method: 'post',
    data: query
  })
}
export function actionBind(query) {
  return request({
    url: '/admin/MchPassageway/actionBind',
    method: 'post',
    data: query
  })
}

export function postpassageWayChange(query) {
  return request({
    url: '/admin/MchPassageway/passageWayChange',
    method: 'post',
    data: query
  })
}

export function postPaywayChange(query) {
  return request({
    url: '/admin/MchPayway/PaywayChange',
    method: 'post',
    data: query
  })
}

