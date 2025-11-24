import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/Mchfengzu/index',
    method: 'get',
    params: query
  })
}
export function add(data) {
  return request({
    url: '/admin/Mchfengzu/add',
    method: 'post',
    data
  })
}
