import request from '@/utils/request'

export function getAdTime(query) {
  return request({
    url: '/admin/ad_position_time/getAdTime',
    method: 'get',
    params: query
  })
}

export function subAdTime(data) {
  return request({
    url: '/admin/ad_position_time/add',
    method: 'post',
    data
  })
}
