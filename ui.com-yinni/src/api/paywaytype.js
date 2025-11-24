import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/PaywayType/index',
    method: 'get',
    params: query
  })
}

export function add(query) {
  return request({
    url: '/admin/PaywayType/add',
    method: 'post',
    data: query
  })
}
