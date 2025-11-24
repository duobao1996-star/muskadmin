import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/Loginlog/index',
    method: 'get',
    params: query
  })
}
export function fetchMchList(query) {
  return request({
    url: '/admin/Loginlog/mchLoginLog',
    method: 'get',
    params: query
  })
}
