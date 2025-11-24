<template>
  <el-dialog
    title="本金调整"
    :append-to-body="true"
    :close-on-press-escape="false"
    :close-on-click-modal="false"
    :visible.sync="dialogMoneyVisible"
  >
    <el-form :model="form">
      <el-form-item label="调整金额（正数增加  负数减少）">
        <el-input 
          v-model="form.money" 
          autocomplete="off" 
          @input="handleMoneyInput"
          @keypress="handleKeyPress"
          placeholder="请输入金额"
        />
        <div style="margin-top: 5px;">
          <span v-if="form.money && !isNaN(form.money)" style="color: #409EFF; font-weight: bold;">
            {{ formatAmountToChinese(form.money) }}
          </span>
        </div>
      </el-form-item>

      <el-form-item label="管理员密码">
        <el-input v-model="form.password" autocomplete="off" show-password />
      </el-form-item>
      <el-form-item label="谷歌验证码">
        <el-input v-model="form.google_code" autocomplete="off" show-password />
      </el-form-item>
      <el-form-item label="备注">
        <el-input v-model="form.remark" autocomplete="off" />
      </el-form-item>

    </el-form>
    <div slot="footer" class="dialog-footer">
      <el-button @click="dialogMoneyVisible = false">取 消</el-button>
      <el-button type="primary" :disabled="disabledbtn" @click="doMoneyAction()">确 定</el-button>
    </div>
  </el-dialog>

</template>

<script>

import { Message } from 'element-ui'
import { MoneyAction } from '@/api/money'

export default {
  name: 'Money',
  data() {
    return {
      disabledbtn: false,
      id: 0,
      dialogMoneyVisible: false,
      form: {
        'id': '',
        'google_code': '',
        'password': '',
        'remark': '',
        'money': 0
      }
    }
  },
  methods: {
    // 处理金额输入，只允许数字、正负号和小数点
    handleMoneyInput(value) {
      // 移除非数字、非小数点、非负号的字符
      let cleanValue = value.replace(/[^\d.-]/g, '')
      
      // 只允许一个负号，且必须在开头
      if (cleanValue.includes('-')) {
        const minusCount = (cleanValue.match(/-/g) || []).length
        if (minusCount > 1) {
          cleanValue = cleanValue.replace(/-/g, '')
          cleanValue = '-' + cleanValue
        } else if (!cleanValue.startsWith('-')) {
          cleanValue = cleanValue.replace('-', '')
          cleanValue = '-' + cleanValue
        }
      }
      
      // 只允许一个小数点
      const dotCount = (cleanValue.match(/\./g) || []).length
      if (dotCount > 1) {
        const firstDotIndex = cleanValue.indexOf('.')
        cleanValue = cleanValue.substring(0, firstDotIndex + 1) + cleanValue.substring(firstDotIndex + 1).replace(/\./g, '')
      }
      
      // 限制小数点后最多4位
      if (cleanValue.includes('.')) {
        const parts = cleanValue.split('.')
        if (parts[1] && parts[1].length > 4) {
          cleanValue = parts[0] + '.' + parts[1].substring(0, 4)
        }
      }
      
      this.form.money = cleanValue
    },

    // 处理按键事件，阻止非法字符输入
    handleKeyPress(event) {
      const char = String.fromCharCode(event.which)
      const currentValue = this.form.money || ''
      
      // 允许的字符：数字、小数点、负号、退格、删除等控制键
      if (!/[0-9.-]/.test(char) && event.which !== 8 && event.which !== 46 && event.which !== 37 && event.which !== 39) {
        event.preventDefault()
        return false
      }
      
      // 负号只能在开头
      if (char === '-' && currentValue.length > 0) {
        event.preventDefault()
        return false
      }
      
      // 小数点只能有一个
      if (char === '.' && currentValue.includes('.')) {
        event.preventDefault()
        return false
      }
      
      // 限制小数点后最多4位
      if (currentValue.includes('.')) {
        const parts = currentValue.split('.')
        if (parts[1] && parts[1].length >= 4) {
          event.preventDefault()
          return false
        }
      }
    },

    // 将金额转换为中文显示（人民币）
    formatAmountToChinese(amount) {
      if (!amount || isNaN(amount)) return ''
      
      const absAmount = Math.abs(parseInt(amount))
      const isNegative = parseInt(amount) < 0
      const prefix = isNegative ? '负' : ''
      
      // 中文数字映射
      const chineseNumbers = ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九']
      const chineseUnits = ['', '十', '百', '千', '万', '十万', '百万', '千万', '亿']
      
      // 转换数字为中文
      const toChineseNumber = (num) => {
        if (num === 0) return '零'
        if (num < 10) return chineseNumbers[num]
        if (num < 100) {
          const tens = Math.floor(num / 10)
          const ones = num % 10
          if (tens === 1) {
            return ones === 0 ? '十' : `十${chineseNumbers[ones]}`
          }
          return ones === 0 ? `${chineseNumbers[tens]}十` : `${chineseNumbers[tens]}十${chineseNumbers[ones]}`
        }
        if (num < 1000) {
          const hundreds = Math.floor(num / 100)
          const remainder = num % 100
          if (remainder === 0) {
            return `${chineseNumbers[hundreds]}百`
          } else if (remainder < 10) {
            return `${chineseNumbers[hundreds]}百零${chineseNumbers[remainder]}`
          } else {
            return `${chineseNumbers[hundreds]}百${toChineseNumber(remainder)}`
          }
        }
        if (num < 10000) {
          const thousands = Math.floor(num / 1000)
          const remainder = num % 1000
          if (remainder === 0) {
            return `${chineseNumbers[thousands]}千`
          } else if (remainder < 100) {
            return `${chineseNumbers[thousands]}千零${toChineseNumber(remainder)}`
          } else {
            return `${chineseNumbers[thousands]}千${toChineseNumber(remainder)}`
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
        } else if (remainder < 10000) {
          return `${toChineseNumber(yi)}亿零${toChineseNumber(remainder)}`
        } else {
          return `${toChineseNumber(yi)}亿${toChineseNumber(remainder)}`
        }
      }
      
      if (absAmount >= 100000000) {
        // 亿级别 - 直接使用改进后的函数
        return `${prefix}${toChineseNumber(absAmount)}元`
      } else if (absAmount >= 10000) {
        // 万级别
        const wan = Math.floor(absAmount / 10000)
        const remainder = absAmount % 10000
        if (remainder === 0) {
          return `${prefix}${toChineseNumber(wan)}万元`
        } else if (remainder >= 1000) {
          return `${prefix}${toChineseNumber(wan)}万${toChineseNumber(Math.floor(remainder / 1000))}千元`
        } else if (remainder >= 100) {
          return `${prefix}${toChineseNumber(wan)}万${toChineseNumber(Math.floor(remainder / 100))}百元`
        } else {
          return `${prefix}${toChineseNumber(wan)}万零${toChineseNumber(remainder)}元`
        }
      } else if (absAmount >= 1000) {
        // 千级别
        const qian = Math.floor(absAmount / 1000)
        const remainder = absAmount % 1000
        if (remainder === 0) {
          return `${prefix}${toChineseNumber(qian)}千元`
        } else if (remainder >= 100) {
          return `${prefix}${toChineseNumber(qian)}千${toChineseNumber(Math.floor(remainder / 100))}百元`
        } else {
          return `${prefix}${toChineseNumber(qian)}千零${toChineseNumber(remainder)}元`
        }
      } else if (absAmount >= 100) {
        // 百级别
        const bai = Math.floor(absAmount / 100)
        const remainder = absAmount % 100
        if (remainder === 0) {
          return `${prefix}${toChineseNumber(bai)}百元`
        } else {
          return `${prefix}${toChineseNumber(bai)}百${toChineseNumber(remainder)}元`
        }
      } else {
        return `${prefix}${toChineseNumber(absAmount)}元`
      }
    },

    formReSet() {
      this.form = {
        'id': '1',
        'google_code': '',
        'password': '',
        'remark': '',
        'money': 0
      }
    },
    async doMoneyAction() {
      this.form.id = this.id
      this.disabledbtn = true
      setTimeout(() => {
        this.disabledbtn = false
      }, 2000)
      try {
        const res = await MoneyAction({ ...this.form })
        console.log(res)
        const option = {
          message: res.msg,
          type: 'success',
          duration: 5 * 1000
        }
        if (res.code !== 200) {
          option.type = 'error'
        } else {
          this.dialogMoneyVisible = false
        }
        Message(option)
        this.$emit('actionSuccess', 1)
      } catch (error) {
        // 捕获错误，只显示用户友好的提示，不在控制台报错
        const option = {
          message: error.message || '操作失败，请重试',
          type: 'error',
          duration: 5 * 1000
        }
        Message(option)
        this.$emit('actionSuccess', 1)
      }
    }
  }
}
</script>
<style scoped>

</style>
