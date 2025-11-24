import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/downstream/list',
    method: 'get',
    params: query
  })
}
export function addDownstream(data) {
  return request({
    url: '/admin/downstream/addDownstream',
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
export function editDownstream(data) {
  return request({
    url: '/admin/downstream/edit',
    method: 'post',
    data
  })
}

export function fetchMeitiBaoBiaoList(query) {
  return request({
    // url: '/admin/reqdata/meitibaobiao_day',
    url: '/admin/reqdata/dayMediaDataReport',
    method: 'get',
    params: query
  })
}

export function mediaDataReport(query) {
  return request({
    // url: '/admin/reqdata/meitibaobiao_day',
    url: '/admin/reqdata/mediaDataReport',
    method: 'get',
    params: query
  })
}

export function mediaAdPosition(query) {
  return request({
    // url: '/admin/reqdata/meitibaobiao_day',
    url: '/admin/reqdata/mediaAdPosition',
    method: 'get',
    params: query
  })
}

