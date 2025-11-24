import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/TgGroup/index',
    method: 'get',
    params: query
  })
}

export function bindMch(data) {
  return request({
    url: '/admin/TgGroup/bindMch',
    method: 'post',
    data
  })
}

export function MessageSend(data) {
  return request({
    url: '/admin/TgGroup/messageSend',
    method: 'post',
    data
  })
}

export function SendGuize(data) {
  return request({
    url: '/admin/TgGroup/SendGuize',
    method: 'post',
    data
  })
}
