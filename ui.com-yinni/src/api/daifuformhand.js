import request from '@/utils/request'

export function daifuFormhand(query) {
  return request({
    url: '/admin/DaifuFormhand/index',
    method: 'post',
    data: query
  })
}

