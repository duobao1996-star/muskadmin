import request from '@/utils/request'
export function fetchStatistics(query) {
  return request({
    url: '/admin/reqdata/statistics_day_down',
    method: 'get',
    params: query
  })
}

export function savePrice(data) {
  return request({
    url: '/admin/statistics_day/savePriceDown',
    method: 'post',
    data
  })
}
