import request from '@/utils/request'

export function fetchList(query) {
  return request({
    url: '/admin/MoneyAction/index',
    method: 'get',
    params: query
  })
}
export function actionDealApi(data) {
  return request({
    url: '/admin/MoneyAction/check',
    method: 'post',
    data: data
  })
}


