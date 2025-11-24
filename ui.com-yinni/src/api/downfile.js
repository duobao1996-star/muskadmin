import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/FileDown/index',
    method: 'get',
    params: query
  })
}
