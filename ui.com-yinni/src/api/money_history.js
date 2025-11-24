import request from '@/utils/request'

export function MoneyAction(query) {
  return request({
    url: '/admin/MoneyAction/action',
    method: 'post',
    data: query
  })
}
export function MoneyLog(query) {
  return request({
    url: '/admin/MoneyLogHistory/index',
    method: 'get',
    params: query
  })
}

export function FreezeMoneyLog(query) {
  return request({
    url: '/admin/FreezeMoneyLog/index',
    method: 'get',
    params: query
  })
}

export function withdrawAdd(query) {
  return request({
    url: '/admin/Withdraw/add',
    method: 'post',
    data: query
  })
}
export function withdrawIndex(query) {
  return request({
    url: '/admin/Withdraw/index',
    method: 'post',
    data: query
  })
}

// 提现审核
export function withdrawVerify(query) {
  return request({
    url: '/admin/Withdraw/withdrawVerify',
    method: 'post',
    data: query
  })
}
export function withdrawPay(query) {
  return request({
    url: '/admin/Withdraw/withdrawPay',
    method: 'post',
    data: query
  })
}

export function MoneyLogExport(query) {
  return request({
    url: '/admin/MoneyLog/logExport',
    method: 'post',
    responseType: 'arraybuffer',
    data: query
  })
}
export function MoneyLogHistoryExport(query) {
  return request({
    url: '/admin/MoneyLogHistory/logExport',
    method: 'post',
    responseType: 'arraybuffer',
    data: query
  })
}
