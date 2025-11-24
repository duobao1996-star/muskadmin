import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/SupperYeji/index',
    method: 'post',
    data: query
  })
}

