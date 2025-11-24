import request from '@/utils/request'

export function pwreset(query) {
  return request({
    url: '/admin/Password/pwreset',
    method: 'post',
    data: query
  })
}
