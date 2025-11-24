import request from '@/utils/request'

export function getdownstreamReqCountByHour(data) {
  return request({
    // url: '/vue-element-admin/user/login',
    url: '/admin/req_count/downstreamReqCountByHour',
    method: 'post',
    data
  })
}

export function getdownstreamReqCountByHourV2(data) {
  return request({
    // url: '/vue-element-admin/user/login',
    url: '/admin/req_count/downstreamReqCountByHourV2',
    method: 'post',
    data
  })
}
export function downstreamReqCountByDayV2(data) {
  return request({
    // url: '/vue-element-admin/user/login',
    // url: '/admin/req_count/downstreamReqCountByDayV2',
    url: '/admin/req_count/countDayMediaDataReport',
    method: 'post',
    data
  })
}

