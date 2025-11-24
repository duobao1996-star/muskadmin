/**
 * 金额相关工具函数
 */

/**
 * 将金额转换为中文显示
 * @param {number|string} amount - 金额
 * @returns {string} 中文金额显示
 */
export function formatAmountToChinese(amount) {
  if (!amount || amount === 0) return ''
  
  const num = Math.abs(parseInt(amount))
  const isNegative = amount < 0
  const chineseNum = toChineseNumber(num)
  const result = isNegative ? `负${chineseNum}人民币` : `${chineseNum}人民币`
  
  return result
}

/**
 * 将数字转换为中文
 * @param {number} num - 数字
 * @returns {string} 中文数字
 */
function toChineseNumber(num) {
  if (num === 0) return '零'
  if (num < 10) return ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九'][num]
  if (num < 100) {
    const tens = Math.floor(num / 10)
    const ones = num % 10
    if (tens === 1) {
      return ones === 0 ? '十' : `十${toChineseNumber(ones)}`
    }
    return `${toChineseNumber(tens)}十${ones === 0 ? '' : toChineseNumber(ones)}`
  }
  if (num < 1000) {
    const hundreds = Math.floor(num / 100)
    const remainder = num % 100
    if (remainder === 0) {
      return `${toChineseNumber(hundreds)}百`
    } else if (remainder < 10) {
      return `${toChineseNumber(hundreds)}百零${toChineseNumber(remainder)}`
    } else {
      return `${toChineseNumber(hundreds)}百${toChineseNumber(remainder)}`
    }
  }
  if (num < 10000) {
    const thousands = Math.floor(num / 1000)
    const remainder = num % 1000
    if (remainder === 0) {
      return `${toChineseNumber(thousands)}千`
    } else if (remainder < 100) {
      return `${toChineseNumber(thousands)}千零${toChineseNumber(remainder)}`
    } else {
      return `${toChineseNumber(thousands)}千${toChineseNumber(remainder)}`
    }
  }
  if (num < 100000000) {
    // 万级别
    const wan = Math.floor(num / 10000)
    const remainder = num % 10000
    if (remainder === 0) {
      return `${toChineseNumber(wan)}万`
    } else if (remainder < 1000) {
      return `${toChineseNumber(wan)}万零${toChineseNumber(remainder)}`
    } else {
      return `${toChineseNumber(wan)}万${toChineseNumber(remainder)}`
    }
  }
  // 亿级别
  const yi = Math.floor(num / 100000000)
  const remainder = num % 100000000
  if (remainder === 0) {
    return `${toChineseNumber(yi)}亿`
  } else {
    return `${toChineseNumber(yi)}亿${toChineseNumber(remainder)}`
  }
}

/**
 * 格式化金额显示（带中文）
 * @param {number|string} amount - 金额
 * @param {string} className - CSS类名
 * @returns {Object} 包含数字和中文金额的对象
 */
export function formatAmountDisplay(amount, className = '') {
  return {
    numeric: amount || 0,
    chinese: formatAmountToChinese(amount),
    className: className
  }
}
