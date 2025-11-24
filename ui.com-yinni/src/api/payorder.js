import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/PayOrder/index',
    method: 'get',
    params: query
  })
}
export function fetchInfo(query) {
  return request({
    url: '/admin/PayOrder/info',
    method: 'get',
    params: query
  })
}

export function postNotice(query) {
  return request({
    url: '/admin/PayOrder/postNotice',
    method: 'get',
    params: query
  })
}

export function dealNotice(query) {
  return request({
    url: '/admin/PayOrder/dealNotice',
    method: 'get',
    params: query
  })
}

export function handTopay(query) {
  return request({
    url: '/admin/PayOrder/handTopay',
    method: 'post',
    data: query
  })
}

export function handNotice(query) {
  return request({
    url: '/admin/PayOrder/handNotice',
    method: 'post',
    data: query
  })
}

export function fetchNotice(query) {
  return request({
    url: '/admin/OrderpayNotice/indexAll',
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
    url: '/admin/PayOrder/postToFail',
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
    url: '/admin/PayOrder/getCountInfo',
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

export function handInterceptApi(query) {
  return request({
    url: '/admin/PayOrder/handIntercept',
    method: 'post',
    data: query
  })
}

