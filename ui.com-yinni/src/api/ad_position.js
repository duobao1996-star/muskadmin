import request from '@/utils/request'

export function count(query) {
  return request({
    url: '/admin/ad_position/count',
    method: 'get',
    params: query
  })
}

export function getDownstreamList(query) {
  return request({
    url: '/admin/downstream/getAll',
    method: 'get',
    params: query
  })
}
export function getUpstreamList(query) {
  return request({
    url: 'admin/upstream/getAll',
    method: 'get',
    params: query
  })
}

export function fetchList(query) {
  return request({
    url: '/admin/ad_position/index',
    method: 'get',
    params: query
  })
}

export function adTypeList(query) {
  return request({
    url: '/admin/ad_position/AdType',
    method: 'get',
    params: query
  })
}
export function add(data) {
  return request({
    url: '/admin/ad_position/add',
    method: 'post',
    data
  })
}

export function edit(data) {
  return request({
    url: '/admin/ad_position/edit',
    method: 'post',
    data
  })
}
export function delDownstream(data) {
  return request({
    url: '/admin/downstream/delDownstream',
    method: 'post',
    data
  })
}

export function doGetdailiIdList(query) {
  return request({
    url: '/admin/ad_position/dailiIdList',
    method: 'get',
    params: query
  })
}

