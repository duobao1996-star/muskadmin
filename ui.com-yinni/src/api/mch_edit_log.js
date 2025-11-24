import request from '@/utils/request'

export function fetchMchList(query) {
  return request({
    url: '/admin/MchEditLog/index',
    method: 'get',
    params: query
  })
}

export function passEditLog(query) {
  return request({
    url: '/admin/MchEditLog/pass',
    method: 'post',
    data: query
  })
}

export function rejectEditLog(query) {
  return request({
    url: '/admin/MchEditLog/reject',
    method: 'post',
    data: query
  })
}
