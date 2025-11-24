import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/transfer/index',
    method: 'get',
    params: query
  })
}
export function payApi(data) {
  return request({
    url: '/admin/Transfer/outMoney',
    method: 'post',
    data
  })
}
export function cancelApi(data) {
  return request({
    url: '/admin/Transfer/cancel',
    method: 'post',
    data
  })
}

export function fetchGetMoneyList(data) {
  return request({
    url: '/admin/Transfer/getMoneyIndex',
    method: 'post',
    data
  })
}
export function add(data) {
  return request({
    url: '/admin/transfer/add',
    method: 'post',
    data
  })
}

export function reqList(query) {
  return request({
    url: '/admin/transfer/reqList',
    method: 'get',
    params: query
  })
}
