import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/MchYeji/index',
    method: 'get',
    params: query
  })
}

