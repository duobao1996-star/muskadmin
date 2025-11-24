import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/Product/index',
    method: 'get',
    params: query
  })
}
export function add(query) {
  return request({
    url: '/admin/Product/add',
    method: 'post',
    data: query
  })
}
