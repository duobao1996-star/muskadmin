import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/order/index',
    method: 'get',
    params: query
  })
}
export function OrderExport(query) {
  return request({
    url: '/admin/OrderExport/index',
    method: 'get',
    responseType: 'arraybuffer',
    params: query
  })
}
export function fetchInfo(query) {
  return request({
    url: '/admin/order/info',
    method: 'get',
    params: query
  })
}
export function postNotice(query) {
  return request({
    url: '/admin/order/dealNotice',
    method: 'post',
    data: query
  })
}

export function handTopay(query) {
  return request({
    url: '/admin/order/handTopay',
    method: 'post',
    data: query
  })
}

export function handNotice(query) {
  return request({
    url: '/admin/order/handNotice',
    method: 'get',
    params: query
  })
}

export function fetchNotice(query) {
  return request({
    url: '/admin/OrderNotice/indexAll',
    method: 'get',
    params: query
  })
}

export function handToDongjie(query) {
  return request({
    url: '/admin/order/handToDongjie',
    method: 'post',
    data: query
  })
}

export function getCount(query) {
  return request({
    url: '/admin/order/getOrderCount',
    method: 'post',
    data: query
  })
}

export function postSupNoticeApi(query) {
  return request({
    url: '/api/SecondNotice/adminNotice',
    method: 'get',
    params: query
  })
}
