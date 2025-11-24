import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/config/index',
    method: 'get',
    params: query
  })
}
export function editConfig(data) {
  return request({
    url: '/admin/config/edit',
    method: 'post',
    data
  })
}


export function appConfig(data) {
  return request({
    url: '/admin/RunConfig/index',
    method: 'post',
    data
  })
}
export function appConfigEdit(data) {
  return request({
    url: '/admin/RunConfig/add',
    method: 'post',
    data
  })
}

// 获取通道的单笔加收金额
export function getChannelExtendCosts(channelIds) {
  return request({
    url: '/admin/MchPayway/getExtendCosts',
    method: 'post',
    data: { channel_ids: channelIds }
  })
}

// 获取代收通道的单笔加收金额
export function getPassagewayExtendCosts(channelIds) {
  return request({
    url: '/admin/MchPassageway/getExtendCosts',
    method: 'post',
    data: { channel_ids: channelIds }
  })
}

