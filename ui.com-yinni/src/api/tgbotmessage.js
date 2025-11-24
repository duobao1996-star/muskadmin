import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/TgBotMessage/index',
    method: 'get',
    params: query
  })
}

