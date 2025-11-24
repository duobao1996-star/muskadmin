import request from '@/utils/request'

export function login(data) {
  return request({
    // url: '/vue-element-admin/user/login',
    url: '/admin/auth/login',
    method: 'post',
    data
  })
}

export function getInfo(token) {
  return request({
    // url: '/vue-element-admin/user/info',
    url: '/admin/auth/info',
    method: 'get'
    // params: { token }
  })
}

export function logout() {
  return request({
    url: '/admin/auth/logout',
    method: 'post'
  })
}

export function fetchList(query) {
  return request({
    url: '/admin/user/list',
    method: 'post',
    data: query
  })
}
export function createUser(data) {
  return request({
    url: '/admin/addUser',
    method: 'post',
    data
  })
}
export function updateUser(data) {
  return request({
    url: '/admin/editUser',
    method: 'post',
    data
  })
}
export function reSetPassWord(data) {
  return request({
    url: '/admin/reSetPassWord',
    method: 'post',
    data
  })
}
export function userOptions(query) {
  return request({
    url: '/admin/userOptions',
    method: 'get',
    params: query
  })
}
