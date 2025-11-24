import request from '@/utils/request'

/**
 * RSA密钥管理相关API
 * 根据新的接口文档更新
 */

// 获取RSA公钥信息
export function getRsaPublicKey() {
  return request({
    url: '/admin/mch/rsaGetPublicKey',
    method: 'get'
  })
}

// 获取接口数据（包含所有密钥信息）
export function getRsaInterfaceData() {
  return request({
    url: '/admin/mch/rsaGetInterfaceData',
    method: 'get'
  })
}

// 获取RSA私钥（需要谷歌验证码）
export function getRsaPrivateKey(googleCode) {
  return rsaVerifyGoogle({
    code: googleCode,
    action: 'get_private_key'
  })
}

// 验证谷歌验证码并执行RSA操作（统一接口）
export function rsaVerifyGoogle(data) {
  return request({
    url: '/admin/mch/rsaVerifyGoogle',
    method: 'post',
    data
  })
}

// 生成RSA密钥对
export function generateRsaKeys(googleCode) {
  return rsaVerifyGoogle({
    code: googleCode,
    action: 'generate'
  })
}

// 更新RSA公钥
export function updateRsaPublicKey(googleCode, rsaPublicKey) {
  return rsaVerifyGoogle({
    code: googleCode,
    action: 'update',
    rsa_public_key: rsaPublicKey
  })
}

// RSA签名测试
export function testRsaSignature(googleCode, testData, privateKey) {
  return rsaVerifyGoogle({
    code: googleCode,
    action: 'test',
    test_data: testData,
    private_key: privateKey
  })
}

// 兼容性：保持原有接口名称
export function verifyGoogleCodeForRsa(data) {
  return rsaVerifyGoogle({
    code: data.google_code,
    action: 'view' // 查看密钥信息
  })
}
