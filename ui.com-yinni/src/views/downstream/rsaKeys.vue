<template>
  <div>
    <el-dialog
      title="RSA密钥管理"
      :visible.sync="dialogVisible"
      width="900px"
      top="8vh"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      custom-class="rsa-dialog"
    >
      <!-- 谷歌验证码验证步骤 -->
      <div v-if="!isVerified" class="verification-step">
        <div class="step-title">
          <i class="el-icon-lock"></i>
          安全验证
        </div>
        <div class="step-desc">请输入谷歌验证码以查看RSA密钥信息</div>
        
        <el-form ref="verifyForm" :model="verifyForm" label-width="120px">
          <el-form-item label="谷歌验证码" required>
            <el-input
              v-model="verifyForm.google_code"
              placeholder="请输入6位验证码"
              maxlength="6"
              @keyup.enter.native="handleVerify"
            />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" @click="handleVerify" :loading="verifyLoading">
              验证
            </el-button>
            <el-button @click="dialogVisible = false">取消</el-button>
          </el-form-item>
        </el-form>
      </div>

      <!-- 密钥展示步骤 -->
      <div v-if="isVerified" class="keys-display">
        <div class="step-title">
          <i class="el-icon-key"></i>
          RSA密钥信息
          <div class="title-actions">
            <span class="merchant-name">商户：{{ mchInfo.name }}</span>
            <el-button 
              v-if="!hasRsaKey" 
              type="primary" 
              size="mini" 
              @click="generateNewKeys"
              :loading="keysLoading"
            >
              生成密钥
            </el-button>
            <el-button 
              v-if="hasRsaKey" 
              type="success" 
              size="mini" 
              @click="showResetKeyDialog"
            >
              重置RSA密钥对
            </el-button>
            <el-button 
              v-if="hasRsaKey" 
              type="warning" 
              size="mini" 
              @click="showTestDialog"
            >
              签名测试
            </el-button>
          </div>
        </div>

        <el-row :gutter="20">
          <el-col :span="12">
            <div class="key-section">
              <div class="key-title">平台公钥</div>
              <el-input
                v-model="keysData.platform_public_key"
                type="textarea"
                :rows="8"
                readonly
                class="key-input"
                :placeholder="hasRsaKey ? '' : '暂无密钥信息'"
              />
              <el-button size="mini" @click="copyToClipboard(keysData.platform_public_key)">
                复制
              </el-button>
            </div>
          </el-col>
          
          <el-col :span="12">
            <div class="key-section">
              <div class="key-title">商户私钥</div>
              
              <!-- 显示私钥内容 -->
              <div v-if="showPrivateKey" class="private-key-display">
                <el-input
                  v-model="keysData.merchant_private_key"
                  type="textarea"
                  :rows="8"
                  readonly
                  class="key-input"
                  placeholder="私钥内容"
                />
                <div class="key-actions">
                  <el-button size="mini" @click="copyToClipboard(keysData.merchant_private_key)">
                    复制
                  </el-button>
                </div>
                <div class="private-key-warning">
                  <el-alert
                    title="重要提醒"
                    type="warning"
                    :closable="false"
                    show-icon
                  >
                    <div>
                      <p><strong>私钥仅显示一次，请立即复制保存！</strong></p>
                      <p>平台不保存商户私钥，关闭对话框后将无法再次查看。</p>
                    </div>
                  </el-alert>
                </div>
              </div>
              
              <!-- 显示私钥管理说明 -->
              <div v-else class="private-key-notice">
                <el-alert
                  title="私钥管理说明"
                  type="info"
                  :closable="false"
                  show-icon
                >
                  <div>
                    <p class="red-text">RSA密钥对已生成。私钥由用户自行保管，平台不保存商户私钥。</p>
                    <p class="blue-text">如私钥丢失，请重新生成密钥对。</p>
                    <p class="red-text"><strong>重要提醒：</strong>请妥善保存您的私钥，平台无法恢复丢失的私钥。</p>
                  </div>
                </el-alert>
              </div>
            </div>
          </el-col>
        </el-row>

        <el-row :gutter="20" style="margin-top: 20px;">
          <el-col :span="12">
            <div class="key-section">
              <div class="key-title">商户公钥</div>
              <el-input
                v-model="keysData.merchant_public_key"
                type="textarea"
                :rows="8"
                readonly
                class="key-input"
                :placeholder="hasRsaKey ? '' : '暂无密钥信息'"
              />
              <el-button size="mini" @click="copyToClipboard(keysData.merchant_public_key)">
                复制
              </el-button>
            </div>
          </el-col>
          
          <el-col :span="12">
            <div class="key-section">
              <div class="key-title">接口数据</div>
              <el-input
                v-model="keysData.api_data"
                type="textarea"
                :rows="8"
                readonly
                class="key-input"
                :placeholder="hasRsaKey ? '' : '暂无接口数据'"
              />
              <el-button size="mini" @click="copyToClipboard(keysData.api_data)">
                复制
              </el-button>
            </div>
          </el-col>
        </el-row>

        <div class="dialog-footer">
          <el-button @click="resetDialog">重新验证</el-button>
          <el-button type="primary" @click="dialogVisible = false">关闭</el-button>
        </div>
      </div>
    </el-dialog>

    <!-- 重置RSA密钥对对话框 -->
    <el-dialog
      title="重置RSA密钥对"
      :visible.sync="resetKeyDialogVisible"
      width="500px"
      :close-on-click-modal="false"
    >
      <div class="reset-key-warning">
        <el-alert
          title="重要提醒"
          type="warning"
          :closable="false"
          show-icon
        >
          <div slot="description">
            <p>重置操作将生成新的RSA密钥对，原有的密钥对将被替换。</p>
            <p>请确保已备份现有密钥，重置后无法恢复。</p>
            <p>私钥仅显示一次，请妥善保存。</p>
          </div>
        </el-alert>
      </div>
      
      <el-form ref="resetKeyForm" :model="resetKeyForm" label-width="120px" style="margin-top: 20px;">
        <el-form-item label="谷歌验证码" required>
          <el-input
            v-model="resetKeyForm.google_code"
            placeholder="请输入6位验证码"
            maxlength="6"
            @keyup.enter.native="resetRsaKeys"
          />
        </el-form-item>
      </el-form>
      
      <div slot="footer" class="dialog-footer">
        <el-button @click="resetKeyDialogVisible = false">取消</el-button>
        <el-button type="danger" @click="resetRsaKeys" :loading="resetKeyLoading">
          确认重置
        </el-button>
      </div>
    </el-dialog>

    <!-- 签名测试对话框 -->
    <el-dialog
      title="RSA签名测试"
      :visible.sync="testDialogVisible"
      width="800px"
      :close-on-click-modal="false"
    >
      <el-form ref="testForm" :model="testForm" label-width="120px">
        <el-form-item label="谷歌验证码" required>
          <el-input
            v-model="testForm.google_code"
            placeholder="请输入6位验证码"
            maxlength="6"
          />
        </el-form-item>
        <el-form-item label="测试数据">
          <el-input
            v-model="testForm.test_data"
            type="textarea"
            :rows="4"
            placeholder="请输入要签名的测试数据（JSON格式）"
          />
        </el-form-item>
        <el-form-item label="私钥" required>
          <el-input
            v-model="testForm.private_key"
            type="textarea"
            :rows="6"
            placeholder="请输入您保存的私钥（平台不保存私钥，请使用您生成时保存的私钥）"
          />
        </el-form-item>
      </el-form>
      <div slot="footer" class="dialog-footer">
        <el-button @click="testDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="testSignature" :loading="testLoading">
          测试签名
        </el-button>
      </div>
    </el-dialog>

  </div>
</template>

<script>
import { getRsaInterfaceData, getRsaPublicKey, rsaVerifyGoogle, generateRsaKeys, updateRsaPublicKey, testRsaSignature, getRsaPrivateKey } from '@/api/rsa'
import { Message } from 'element-ui'

export default {
  name: 'RsaKeys',
  data() {
    return {
      dialogVisible: false,
      mch_id: null,
      mchInfo: {},
      isVerified: false,
      verifyLoading: false,
      keysLoading: false,
      verifyForm: {
        google_code: ''
      },
      keysData: {
        platform_public_key: '',
        merchant_private_key: '',
        merchant_public_key: '',
        api_data: ''
      },
      hasRsaKey: false, // 是否已有RSA密钥
      showPrivateKey: false, // 是否显示私钥（仅在重置/生成后显示）
      // 重置RSA密钥对对话框
      resetKeyDialogVisible: false,
      resetKeyLoading: false,
      resetKeyForm: {
        google_code: ''
      },
      // 签名测试对话框
      testDialogVisible: false,
      testLoading: false,
      testForm: {
        google_code: '',
        test_data: JSON.stringify({
          mch_id: '20000',
          order_num: 'TEST123456',
          total_fee: '10000',
          timestamp: Date.now().toString()
        }, null, 2),
        private_key: ''
      }
    }
  },
  watch: {
    // 监听对话框显示状态，每次打开时重置验证状态
    dialogVisible(newVal) {
      if (newVal) {
        // 对话框打开时，重置所有状态
        this.resetDialog()
      }
    }
  },
  methods: {
    // 打开对话框
    openDialog(mchId, mchInfo) {
      this.mch_id = mchId
      this.mchInfo = mchInfo || {}
      this.dialogVisible = true
    },

    // 谷歌验证码验证
    async handleVerify() {
      if (!this.verifyForm.google_code || this.verifyForm.google_code.length !== 6) {
        this.$message.error('请输入6位谷歌验证码')
        return
      }

      this.verifyLoading = true
      try {
        // 调用新的统一验证接口
        await rsaVerifyGoogle({
          code: this.verifyForm.google_code,
          action: 'view'
        })
        
        this.isVerified = true
        this.loadKeysData()
        this.$message.success('验证成功')
      } catch (error) {
        console.error('Google验证失败:', error)
        this.$message.error(error.response?.data?.msg || '验证失败，请重试')
      } finally {
        this.verifyLoading = false
      }
    },

    // 加载密钥数据
    async loadKeysData() {
      this.keysLoading = true
      try {
        // 调用后端获取接口数据
        const res = await getRsaInterfaceData()
        
        if (res.code === 200) {
          const data = res.data
          this.keysData = {
            platform_public_key: this.formatKeyForDisplay(data.platform_public_key || ''),
            merchant_private_key: this.formatKeyForDisplay(data.merchant_private_key || ''),
            merchant_public_key: this.formatKeyForDisplay(data.merchant_public_key || ''),
            api_data: JSON.stringify(data, null, 2)
          }
          this.hasRsaKey = data.merchant_public_key ? true : false
        } else {
          throw new Error(res.msg || '获取密钥数据失败')
        }
      } catch (error) {
        console.error('获取密钥数据失败:', error)
        this.$message.error(error.response?.data?.msg || '获取密钥数据失败')
      } finally {
        this.keysLoading = false
      }
    },

    // 生成新的RSA密钥对
    async generateNewKeys() {
      if (!this.verifyForm.google_code || this.verifyForm.google_code.length !== 6) {
        this.$message.error('请先输入谷歌验证码')
        return
      }

      this.keysLoading = true
      try {
        const res = await generateRsaKeys(this.verifyForm.google_code)
        
        if (res.code === 200) {
          const data = res.data
          this.keysData = {
            platform_public_key: this.formatKeyForDisplay(data.rsa_public_key_pem || ''),
            merchant_private_key: this.formatKeyForDisplay(data.rsa_private_key_pem || ''),
            merchant_public_key: this.formatKeyForDisplay(data.rsa_public_key_pem || ''),
            api_data: JSON.stringify({
              platform_public_key: data.rsa_public_key_pem,
              merchant_private_key: data.rsa_private_key_pem,
              merchant_public_key: data.rsa_public_key_pem,
              timestamp: Date.now()
            }, null, 2)
          }
          this.hasRsaKey = true
          this.showPrivateKey = true // 生成后显示私钥
          this.$message.success('密钥生成成功')
          if (data.warning) {
            this.$message.warning(data.warning)
          }
        } else {
          throw new Error(res.msg || '生成密钥失败')
        }
      } catch (error) {
        console.error('生成密钥失败:', error)
        this.$message.error(error.response?.data?.msg || '生成密钥失败')
      } finally {
        this.keysLoading = false
      }
    },

    // 格式化密钥用于显示（移除换行符）
    formatKeyForDisplay(key) {
      if (!key) return ''
      // 移除所有换行符，让密钥在一行内显示
      return key.replace(/\n/g, '')
    },

    // 格式化密钥用于复制（保持PEM格式）
    formatKeyForCopy(key) {
      if (!key) return ''
      // 如果是没有换行符的密钥，尝试重新格式化
      if (!key.includes('\n') && key.includes('BEGIN')) {
        // 这是一个PEM格式的密钥，需要重新添加换行符
        // 匹配 BEGIN 和 END 之间的内容，并在适当位置添加换行符
        return key.replace(/(-----BEGIN [^-]+-----)([^-]+)(-----END [^-]+-----)/, (match, begin, content, end) => {
          // 在内容中每64个字符添加一个换行符
          const formattedContent = content.replace(/(.{64})/g, '$1\n').trim()
          return `${begin}\n${formattedContent}\n${end}`
        })
      }
      return key
    },

    // 复制到剪贴板
    copyToClipboard(text) {
      if (!text) {
        this.$message.warning('没有可复制的内容')
        return
      }

      // 复制时使用格式化后的密钥（保持PEM格式）
      const formattedText = this.formatKeyForCopy(text)
      
      navigator.clipboard.writeText(formattedText).then(() => {
        this.$message.success('复制成功')
      }).catch(() => {
        // 降级方案
        const textArea = document.createElement('textarea')
        textArea.value = formattedText
        document.body.appendChild(textArea)
        textArea.select()
        document.execCommand('copy')
        document.body.removeChild(textArea)
        this.$message.success('复制成功')
      })
    },

    // 重置弹窗状态
    resetDialog() {
      this.isVerified = false
      this.verifyLoading = false
      this.keysLoading = false
      this.verifyForm.google_code = ''
      this.keysData = {
        platform_public_key: '',
        merchant_private_key: '',
        merchant_public_key: '',
        api_data: ''
      }
      this.hasRsaKey = false
      this.showPrivateKey = false // 重置私钥显示状态
      
      // 重置其他对话框状态
      
      this.resetKeyDialogVisible = false
      this.resetKeyLoading = false
      this.resetKeyForm = {
        google_code: ''
      }
      
      this.testDialogVisible = false
      this.testLoading = false
      this.testForm = {
        google_code: '',
        test_data: JSON.stringify({
          mch_id: '20000',
          order_num: 'TEST123456',
          total_fee: '10000',
          timestamp: Date.now().toString()
        }, null, 2),
        private_key: ''
      }
    },

    // 显示重置RSA密钥对对话框
    showResetKeyDialog() {
      this.resetKeyForm.google_code = '' // 清空谷歌验证码
      this.resetKeyDialogVisible = true
    },

    // 重置RSA密钥对
    async resetRsaKeys() {
      if (!this.resetKeyForm.google_code || this.resetKeyForm.google_code.length !== 6) {
        this.$message.error('请输入6位谷歌验证码')
        return
      }

      this.resetKeyLoading = true
      try {
        const res = await generateRsaKeys(this.resetKeyForm.google_code)
        
        if (res.code === 200) {
          const data = res.data
          this.keysData = {
            platform_public_key: this.formatKeyForDisplay(data.rsa_public_key_pem || ''),
            merchant_private_key: this.formatKeyForDisplay(data.rsa_private_key_pem || ''),
            merchant_public_key: this.formatKeyForDisplay(data.rsa_public_key_pem || ''),
            api_data: JSON.stringify({
              platform_public_key: data.rsa_public_key_pem,
              merchant_private_key: data.rsa_private_key_pem,
              merchant_public_key: data.rsa_public_key_pem,
              timestamp: Date.now()
            }, null, 2)
          }
          this.hasRsaKey = true
          this.showPrivateKey = true // 重置后显示私钥
          this.resetKeyDialogVisible = false
          this.$message.success('RSA密钥对重置成功')
          
          if (data.warning) {
            this.$message.warning(data.warning)
          }
        } else {
          throw new Error(res.msg || '重置RSA密钥对失败')
        }
      } catch (error) {
        console.error('重置RSA密钥对失败:', error)
        this.$message.error(error.response?.data?.msg || '重置RSA密钥对失败')
      } finally {
        this.resetKeyLoading = false
      }
    },

    // 显示签名测试对话框
    showTestDialog() {
      this.testForm.google_code = this.verifyForm.google_code
      this.testForm.private_key = '' // 清空私钥，因为平台不保存
      this.testDialogVisible = true
    },


    // 测试签名
    async testSignature() {
      if (!this.testForm.google_code || this.testForm.google_code.length !== 6) {
        this.$message.error('请输入6位谷歌验证码')
        return
      }
      if (!this.testForm.private_key) {
        this.$message.error('请输入私钥')
        return
      }

      this.testLoading = true
      try {
        let testData
        try {
          testData = JSON.parse(this.testForm.test_data)
        } catch (e) {
          this.$message.error('测试数据格式错误，请输入有效的JSON格式')
          return
        }

        const res = await testRsaSignature(this.testForm.google_code, testData, this.testForm.private_key)
        
        if (res.code === 200) {
          this.$message.success('签名测试成功')
          this.showSignatureResult(res.data)
          this.testDialogVisible = false
        } else {
          throw new Error(res.msg || '签名测试失败')
        }
      } catch (error) {
        console.error('签名测试失败:', error)
        this.$message.error(error.response?.data?.msg || '签名测试失败')
      } finally {
        this.testLoading = false
      }
    },

    // 显示签名测试结果
    showSignatureResult(data) {
      this.$msgbox({
        title: 'RSA签名测试结果',
        message: `
          <div class="signature-result">
            <div class="result-header">
              <i class="el-icon-success" style="color: #67C23A; font-size: 24px; margin-right: 8px;"></i>
              <span style="font-size: 16px; font-weight: bold; color: #67C23A;">签名测试成功</span>
            </div>
            
            <div class="result-section">
              <div class="section-title">
                <i class="el-icon-key"></i>
                生成的签名
              </div>
              <div class="signature-box">
                <div class="signature-content">${data.signature}</div>
                <el-button 
                  size="mini" 
                  type="text" 
                  icon="el-icon-copy-document"
                  @click="copySignature('${data.signature}')"
                  class="copy-btn"
                >
                  复制
                </el-button>
              </div>
            </div>
            
            <div class="result-section">
              <div class="section-title">
                <i class="el-icon-document"></i>
                完整测试参数
              </div>
              <div class="params-box">
                <pre class="params-content">${JSON.stringify(data.test_params, null, 2)}</pre>
                <el-button 
                  size="mini" 
                  type="text" 
                  icon="el-icon-copy-document"
                  @click="copyParams('${JSON.stringify(data.test_params, null, 2).replace(/'/g, "\\'")}')"
                  class="copy-btn"
                >
                  复制
                </el-button>
              </div>
            </div>
            
            <div class="result-note">
              <i class="el-icon-info"></i>
              ${data.note || '请使用这些参数测试RSA签名验证'}
            </div>
          </div>
        `,
        dangerouslyUseHTMLString: true,
        showCancelButton: false,
        confirmButtonText: '确定',
        customClass: 'signature-result-dialog',
        beforeClose: (action, instance, done) => {
          done()
        }
      })
    },

    // 复制签名
    copySignature(signature) {
      navigator.clipboard.writeText(signature).then(() => {
        this.$message.success('签名复制成功')
      }).catch(() => {
        const textArea = document.createElement('textarea')
        textArea.value = signature
        document.body.appendChild(textArea)
        textArea.select()
        document.execCommand('copy')
        document.body.removeChild(textArea)
        this.$message.success('签名复制成功')
      })
    },

    // 复制参数
    copyParams(params) {
      navigator.clipboard.writeText(params).then(() => {
        this.$message.success('参数复制成功')
      }).catch(() => {
        const textArea = document.createElement('textarea')
        textArea.value = params
        document.body.appendChild(textArea)
        textArea.select()
        document.execCommand('copy')
        document.body.removeChild(textArea)
        this.$message.success('参数复制成功')
      })
    }
  }
}
</script>

<style scoped lang="scss">
::v-deep .rsa-dialog {
  max-height: 85vh;
  overflow-y: auto;
  
  .el-dialog__body {
    max-height: calc(85vh - 120px);
    overflow-y: auto;
    padding: 15px 20px;
  }
}
.verification-step {
  text-align: center;
  padding: 20px;

  .step-title {
    font-size: 18px;
    font-weight: bold;
    color: #409EFF;
    margin-bottom: 10px;

    i {
      margin-right: 8px;
    }
  }

  .step-desc {
    color: #666;
    margin-bottom: 30px;
    font-size: 14px;
  }
}

.keys-display {
  .step-title {
    font-size: 16px;
    font-weight: bold;
    color: #409EFF;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;

    i {
      margin-right: 6px;
    }

    .title-actions {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .merchant-name {
      font-size: 13px;
      font-weight: normal;
      color: #666;
    }
  }

  .key-section {
    .key-title {
      font-weight: bold;
      margin-bottom: 8px;
      color: #333;
      font-size: 13px;
    }

    .key-input {
      margin-bottom: 6px;
    }

    .key-actions {
      display: flex;
      gap: 6px;
    }
  }

  .dialog-footer {
    text-align: center;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #ebeef5;
  }
}

.private-key-warning,
.reset-key-warning {
  margin-bottom: 20px;
  
  .el-alert {
    .el-alert__description {
      p {
        margin: 5px 0;
        line-height: 1.5;
      }
    }
  }
}

.private-key-notice {
  .el-alert {
    div {
      p {
        margin: 5px 0;
        line-height: 1.6;
        font-size: 14px; // 增大字体
        
        &.red-text {
          color: #ff0000; // 使用最亮的红色
          font-weight: 500; // 稍微加粗
        }
        
        &.blue-text {
          color: #0066ff; // 使用更亮的蓝色
          font-weight: 500; // 稍微加粗
        }
        
        strong {
          color: #ff0000; // 重要提醒的strong标签也用最亮的红色
          font-weight: bold;
        }
      }
    }
  }
}

.private-key-display {
  .key-input {
    margin-bottom: 8px;
  }
  
  .key-actions {
    margin-bottom: 15px;
  }
  
  .private-key-warning {
    .el-alert {
      div {
        p {
          margin: 5px 0;
          line-height: 1.6;
          color: #e6a23c;
          
          strong {
            color: #f56c6c;
            font-weight: bold;
          }
        }
      }
    }
  }
}

// 签名测试结果对话框样式
::v-deep .signature-result-dialog {
  .el-message-box {
    width: 600px;
    max-width: 90vw;
  }
  
  .el-message-box__content {
    padding: 20px 20px 10px;
  }
  
  .signature-result {
    .result-header {
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 20px;
      padding: 15px;
      background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
      border-radius: 8px;
      border: 1px solid #bae6fd;
    }
    
    .result-section {
      margin-bottom: 20px;
      
      .section-title {
        display: flex;
        align-items: center;
        font-weight: bold;
        color: #374151;
        margin-bottom: 10px;
        font-size: 14px;
        
        i {
          margin-right: 6px;
          color: #6b7280;
        }
      }
      
      .signature-box {
        position: relative;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 12px;
        
        .signature-content {
          font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
          font-size: 12px;
          line-height: 1.4;
          word-break: break-all;
          color: #1e293b;
          background: #ffffff;
          padding: 8px;
          border-radius: 4px;
          border: 1px solid #e2e8f0;
          max-height: 80px;
          overflow-y: auto;
        }
        
        .copy-btn {
          position: absolute;
          top: 8px;
          right: 8px;
          opacity: 0.7;
          transition: opacity 0.2s;
          
          &:hover {
            opacity: 1;
          }
        }
      }
      
      .params-box {
        position: relative;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 12px;
        
        .params-content {
          font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
          font-size: 12px;
          line-height: 1.4;
          color: #1e293b;
          background: #ffffff;
          padding: 12px;
          border-radius: 4px;
          border: 1px solid #e2e8f0;
          margin: 0;
          max-height: 200px;
          overflow-y: auto;
          white-space: pre-wrap;
          word-break: break-word;
        }
        
        .copy-btn {
          position: absolute;
          top: 8px;
          right: 8px;
          opacity: 0.7;
          transition: opacity 0.2s;
          
          &:hover {
            opacity: 1;
          }
        }
      }
    }
    
    .result-note {
      display: flex;
      align-items: flex-start;
      padding: 12px;
      background: #fef3c7;
      border: 1px solid #fbbf24;
      border-radius: 6px;
      color: #92400e;
      font-size: 13px;
      line-height: 1.5;
      
      i {
        margin-right: 6px;
        margin-top: 2px;
        color: #f59e0b;
        flex-shrink: 0;
      }
    }
  }
}
</style>
