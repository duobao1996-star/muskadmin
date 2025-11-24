import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/Passageway/index',
    method: 'get',
    params: query
  })
}

export function getCountInfo(query) {
  return request({
    url: '/admin/Passageway/countInfo',
    method: 'get',
    params: query
  })
}

export function add(query) {
  return request({
    url: '/admin/Passageway/add',
    method: 'post',
    data: query
  })
}

export function devInfo(query) {
  return request({
    url: '/admin/PassagewayDev/info',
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

// 批量配置通道开发信息
export function batchDevEdit(query) {
  return request({
    url: '/admin/PassagewayDev/batchEdit',
    method: 'post',
    data: query
  })
}

// 批量配置通道基本信息
export function batchPassagewayEdit(query) {
  return request({
    url: '/admin/Passageway/batchEdit',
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

// VND代收下单
export function submitVndOrder(query) {
  return request({
    url: '/orderin/submit',
    method: 'post',
    data: query
  })
}

// VND代收查询
export function queryVndOrder(query) {
  return request({
    url: '/orderin/query',
    method: 'post',
    data: query
  })
}

