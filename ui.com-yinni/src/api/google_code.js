import request from '@/utils/request'

export function bindInfo(query) {
  return request({
    url: '/admin/GoogleAuth/bindInfo',
    method: 'get',
    params: query
  })
}

export function bind(query) {
  return request({
    url: '/admin/GoogleAuth/bind',
    method: 'post',
    data: query
  })
}

