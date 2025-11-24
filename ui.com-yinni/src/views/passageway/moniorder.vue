<template>
  <div>
    <el-drawer
      :before-close="handleClose"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      direction="rtl"
      :with-header="true"
      :close-on-press-escape="false"
      :wrapper-closable="false"
      size="700px"
    >
      <div class="form-warp">
        <div>通道名称：<span style="color: red">{{ passageway_info.name }}</span></div>
        <hr>
        <el-form ref="form" :model="addForm" label-width="80px">
          <el-row :gutter="20">
            <el-col :span="24">
              <el-form-item label-width="120px" label="下单金额">
                <el-input 
                  v-model="addForm.total_fee" 
                  @input="handleAmountInput"
                  @keypress="handleKeyPress"
                  placeholder="请输入金额"
                />
                <div style="margin-top: 5px;">
                  <span style="color: #666; font-size: 12px;">单位是分</span>
                  <span v-if="addForm.total_fee && !isNaN(addForm.total_fee)" style="color: #409EFF; font-weight: bold; margin-left: 10px;">
                    {{ formatAmountToChinese(addForm.total_fee) }}
                  </span>
                </div>
              </el-form-item>
            </el-col>
          </el-row>
        </el-form>
        <el-button @click="dialogAddVisible = false">取 消</el-button>
        <el-button v-if="is_admin" type="primary" @click="onSubmitAdd">确 定</el-button>
        <div v-if="!isEmptyPayUrl && orderRes && orderRes.parsed_data && orderRes.parsed_data.data && orderRes.parsed_data.data.pay_params">

          <h3>收银台</h3>
          <el-link type="success" :href="orderRes.parsed_data.data.pay_params.pay_url">收银台地址</el-link>
        </div>
        <div v-if="isShowErrorRes">
          <hr>
          <el-alert
            title="下单错误"
            type="error"
            show-icon
            :closable="false"
          />
        </div>
        <hr>
        <h3>模拟下单结果</h3>
        <div>
          {{ orderRes }}
        </div>
      </div>
    </el-drawer>
  </div>
</template>
<script>

import { mapGetters } from 'vuex'
import { makeOrder } from '@/api/passageway'
import { Message } from 'element-ui'

export default {
  name: 'Product',

  data() {
    return {
      is_admin: false,
      supplerList: [],
      typeList: [],
      dialogTitle: '模拟下单',
      dialogAddVisible: false,
      passageway_info: {},
      // 收银地址为空
      isEmptyPayUrl: true,
      isShowErrorRes: false,
      // 下单结果
      orderRes: {
        'code': 200,
        'msg': 'success',
        'data': {
          'out_trade_no': '685264083435391960',
          'pay_params': {
            'pay_method': 'formJump',
            'qrcode': '00020126850014br.gov.bcb.pix2563pix.voluti.com.br/qr/v3/at/76070f82-d98d-403d-9498-443836b88f265204000053039865802BR5925ORGAN-ON SOFTWARE BRASIL 6007JUNDIAI62070503***63040C39',
            'pay_url': 'https://api.winpay.site/PayPage.html?sid=20241011072258778264ZazXrgTYl&amount=100.00&qrcode=00020126850014br.gov.bcb.pix2563pix.voluti.com.br/qr/v3/at/76070f82-d98d-403d-9498-443836b88f265204000053039865802BR5925ORGAN-ON%20SOFTWARE%20BRASIL%206007JUNDIAI62070503***63040C39'
          }
        }
      },
      addForm: {
        'type_id': 500,
        'passageway_id': 1,
        'total_fee': 100,
        'p_name': '女挎包'
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
    this.orderRes = null
  },
  methods: {
    // 处理金额输入，只允许数字、正负号和小数点
    handleAmountInput(value) {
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
      
      this.addForm.total_fee = cleanValue
    },

    // 处理按键事件，阻止非法字符输入
    handleKeyPress(event) {
      const char = String.fromCharCode(event.which)
      const currentValue = this.addForm.total_fee || ''
      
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

    // 将分转换为中文金额显示（人民币）
    formatAmountToChinese(fen) {
      if (!fen || isNaN(fen)) return ''
      
      const dong = parseInt(fen) / 100
      const absAmount = Math.abs(dong)
      const isNegative = dong < 0
      const prefix = isNegative ? '负' : ''
      
      // 中文数字映射
      const chineseNumbers = ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九']
      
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

    // 解析收款规则，获取最低限额
    parseMinAmount(incomeValue, incomeType) {
      if (!incomeValue) return 100 // 默认值
      
      try {
        if (parseInt(incomeType) === 1) {
          // 固定金额格式：499|599|699|799
          const amounts = incomeValue.split('|').map(amount => parseInt(amount.trim())).filter(amount => !isNaN(amount))
          if (amounts.length > 0) {
            return Math.min(...amounts) * 100 // 转换为分
          }
        } else if (parseInt(incomeType) === 2) {
          // 区间范围格式：100-5000
          const parts = incomeValue.split('-')
          if (parts.length === 2) {
            const minAmount = parseInt(parts[0].trim())
            if (!isNaN(minAmount)) {
              return minAmount * 100 // 转换为分
            }
          }
        }
      } catch (error) {
        console.error('解析收款规则失败:', error)
      }
      
      return 100 // 默认值
    },

    // 当通道信息更新时，自动填充最低限额
    updateMinAmount() {
      if (this.passageway_info && this.passageway_info.income_value) {
        const minAmount = this.parseMinAmount(
          this.passageway_info.income_value, 
          this.passageway_info.income_type
        )
        this.addForm.total_fee = minAmount
      }
    },

    async onSubmitAdd() {
      this.isShowErrorRes = false
      const res = await makeOrder(this.addForm)
      this.orderRes = res.data
      // 修复：应该检查 parsed_data.code 而不是 data.code
      if (!this.orderRes || !this.orderRes.parsed_data || parseInt(this.orderRes.parsed_data.code) !== 200) {
        this.isShowErrorRes = true
      }

      this.isEmptyPayUrl = !this.orderRes || !this.orderRes.parsed_data || !this.orderRes.parsed_data.data || !this.orderRes.parsed_data.data.pay_params || !this.orderRes.parsed_data.data.pay_params.pay_url
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      Message(option)
    },
    handleClose(done) {
      done()
    }
  },
  watch: {
    // 监听通道信息变化，自动更新最低限额
    passageway_info: {
      handler(newVal) {
        if (newVal) {
          this.updateMinAmount()
        }
      },
      deep: true,
      immediate: true
    }
  }
}
</script>
<style scoped>
.form-warp {
  padding: 20px;
  box-sizing: border-box;
}

.tip-text {
  color: red;
  line-height: 20px;
  font-size: 12px;
}
</style>
