import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/PYeji/index',
    method: 'get',
    params: query
  })
}

