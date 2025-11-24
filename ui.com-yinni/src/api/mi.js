import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/callback/mi',
    method: 'get',
    params: query
  })
}
