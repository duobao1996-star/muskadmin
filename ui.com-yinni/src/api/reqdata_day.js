import request from '@/utils/request'
export function fetchStatistics(query) {
  return request({
    url: '/admin/reqdata/statistics_day',
    method: 'get',
    params: query
  })
}
