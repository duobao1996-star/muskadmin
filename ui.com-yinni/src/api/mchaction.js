import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/MchActionLog/index',
    method: 'get',
    params: query
  })
}

