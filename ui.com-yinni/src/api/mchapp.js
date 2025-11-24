import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/mch/index',
    method: 'get',
    params: query
  })
}
export function add(data) {
  return request({
    url: '/admin/mch/add',
    method: 'post',
    data
  })
}

export function editUser(data) {
  return request({
    url: '/admin/mch/edit',
    method: 'post',
    data
  })
}
PassInit
export function PassInit(data) {
  return request({
    url: '/admin/passInit',
    method: 'post',
    data
  })
}
