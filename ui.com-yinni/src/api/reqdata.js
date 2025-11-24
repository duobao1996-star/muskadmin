import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/reqdata/index',
    method: 'get',
    params: query
  })
}

export function callbackList(query) {
  return request({
    url: '/admin/reqdata/callback',
    method: 'get',
    params: query
  })
}

export function fetchStatistics(query) {
  return request({
    url: '/admin/reqdata/statistics',
    method: 'get',
    params: query
  })
}

export function fetchDownstreamList(query) {
  return request({
    url: '/admin/reqdata/downstreamList',
    method: 'get',
    params: query
  })
}

export function fetchUpstreamList(query) {
  return request({
    url: '/admin/reqdata/upstreamList',
    method: 'get',
    params: query
  })
}
export function fetchAdPositionList(data) {
  return request({
    url: '/admin/reqdata/adPositionList',
    method: 'post',
    data
  })
}

export function savePrice(data) {
  return request({
    url: '/admin/statistics_day/savePrice',
    method: 'post',
    data
  })
}

