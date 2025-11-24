import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/PayOrderHistory/index',
    method: 'get',
    params: query
  })
}
export function fetchInfo(query) {
  return request({
    url: '/admin/PayOrderHistory/info',
    method: 'get',
    params: query
  })
}

export function postNotice(query) {
  return request({
    url: '/admin/PayOrderHistory/postNotice',
    method: 'get',
    params: query
  })
}

export function dealNotice(query) {
  return request({
    url: '/admin/PayOrderHistory/dealNotice',
    method: 'get',
    params: query
  })
}

export function handTopay(query) {
  return request({
    url: '/admin/PayOrderHistory/handTopay',
    method: 'post',
    data: query
  })
}

export function handNotice(query) {
  return request({
    url: '/admin/PayOrderHistory/handNotice',
    method: 'post',
    data: query
  })
}

export function fetchNotice(query) {
  return request({
    url: '/admin/PayOrderHistory/indexAll',
    method: 'get',
    params: query
  })
}

export function fetchSuppNotice(query) {
  return request({
    url: '/admin/SuppNotice/indexAll',
    method: 'get',
    params: query
  })
}

export function postToFail(query) {
  return request({
    url: '/admin/PayOrderHistory/postToFail',
    method: 'post',
    data: query
  })
}

export function OrderExport(query) {
  return request({
    url: '/admin/PayOrderExport/index',
    method: 'get',
    responseType: 'arraybuffer',
    params: query
  })
}

export function queryEvidence(query) {
  return request({
    url: '/admin/Noauth/query',
    method: 'post',
    data: query
  })
}

export function getCount(query) {
  return request({
    url: '/admin/PayOrderHistory/getCountInfo',
    method: 'post',
    data: query
  })
}

export function sendInterceptApi(query) {
  return request({
    url: '/admin/PayOrderIntercept/sendIntercept',
    method: 'get',
    params: query
  })
}

