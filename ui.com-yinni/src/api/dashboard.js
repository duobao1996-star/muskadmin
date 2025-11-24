import request from '@/utils/request'

export function index(query) {
  return request({
    url: '/admin/Dashboard/index',
    method: 'get',
    params: query
  })
}
