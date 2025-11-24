import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/upstream/getAll',
    method: 'get',
    params: query
  })
}
export function edit(data) {
  return request({
    url: '/admin/upstream/edit',
    method: 'post',
    data
  })
}

export function add(data) {
  return request({
    url: '/admin/upstream/add',
    method: 'post',
    data
  })
}
