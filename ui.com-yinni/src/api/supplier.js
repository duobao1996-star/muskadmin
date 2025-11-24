import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/Supplier/index',
    method: 'get',
    params: query
  })
}
export function add(data) {
  return request({
    url: '/admin/Supplier/add',
    method: 'post',
    data
  })
}
