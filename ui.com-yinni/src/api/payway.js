import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/Payway/index',
    method: 'get',
    params: query
  })
}

export function getCountInfo(query) {
  return request({
    url: '/admin/Payway/countInfo',
    method: 'get',
    params: query
  })
}
export function add(query) {
  return request({
    url: '/admin/Payway/add',
    method: 'post',
    data: query
  })
}

export function devInfo(query) {
  return request({
    url: '/admin/Payway/info',
    method: 'post',
    data: query
  })
}

export function devEdit(query) {
  return request({
    url: '/admin/PassagewayDev/edit',
    method: 'post',
    data: query
  })
}

export function makeOrder(query) {
  return request({
    url: '/admin/MakeOrder/addOrder',
    method: 'post',
    data: query
  })
}
