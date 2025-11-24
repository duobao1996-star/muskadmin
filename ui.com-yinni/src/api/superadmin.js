import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/AdminUser/index',
    method: 'get',
    params: query
  })
}

export function initPass(data) {
  return request({
    url: '/admin/AdminUser/initPass',
    method: 'post',
    data
  })
}

export function InitGoogle(data) {
  return request({
    url: '/admin/AdminUser/resGoogle',
    method: 'post',
    data
  })
}

export function add(data) {
  return request({
    url: '/admin/AdminUser/add',
    method: 'post',
    data
  })
}
export function delUserApi(data) {
  return request({
    url: '/admin/AdminUser/delUser',
    method: 'post',
    data
  })
}
export function delUserOutApi(data) {
  return request({
    url: '/admin/AdminUser/delUserOut',
    method: 'post',
    data
  })
}

