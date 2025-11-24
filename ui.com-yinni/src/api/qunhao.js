import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/qunhao/index',
    method: 'get',
    params: query
  })
}

export function edit(data) {
  return request({
    url: '/admin/qunhao/edit',
    method: 'post',
    data
  })
}
