<template>
  <div>
    <el-drawer
      :before-close="handleClose"
      :close-on-press-escape="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      :wrapper-closable="false"
      direction="rtl"
      size="800px"
    >
      <div class="form-warp">
        <!-- 选中通道预览 -->
        <el-card shadow="hover" style="margin-bottom: 20px;">
          <div slot="header">
            <span>选中的通道 ({{ selectedChannels.length }}个)</span>
          </div>
          <div class="selected-channels">
            <el-tag 
              v-for="channel in selectedChannels" 
              :key="channel.id"
              style="margin: 2px;"
              type="info"
            >
              {{ channel.name }}
            </el-tag>
          </div>
        </el-card>


        <!-- 批量配置表单 -->
        <el-form ref="form" :model="addForm" label-width="120px">
          <!-- 基本信息配置 -->
          <el-card shadow="hover" style="margin-bottom: 20px;">
            <div slot="header">
              <span>基本信息配置</span>
              <el-tooltip content="配置通道的基本信息" placement="top">
                <i class="el-icon-question" style="margin-left: 5px; color: #409EFF;"></i>
              </el-tooltip>
            </div>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="轮训权重">
                  <el-input v-model="addForm.weight" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-form-item label="通道状态">
              <el-radio-group v-model="addForm.status">
                <el-radio :label="null">不更新</el-radio>
                <el-radio :label="1">开启</el-radio>
                <el-radio :label="2">关闭</el-radio>
              </el-radio-group>
            </el-form-item>

            <el-form-item label="备注">
              <el-input v-model="addForm.remark" placeholder="留空则不更新此字段" />
            </el-form-item>
          </el-card>

          <!-- 收款规则配置 -->
          <el-card shadow="hover" style="margin-bottom: 20px;">
            <div slot="header">
              <span>收款规则配置</span>
            </div>

            <el-form-item label="收款方式">
              <el-radio-group v-model="addForm.income_type">
                <el-radio :label="null">不更新</el-radio>
                <el-radio :label="1">固定金额</el-radio>
                <el-radio :label="2">区间范围</el-radio>
              </el-radio-group>
            </el-form-item>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="收款规则">
                  <el-input v-model="addForm.income_value" placeholder="留空则不更新此字段" />
                  <div class="tip-text">
                    <div>区间范围，例如：100-5000</div>
                    <div>固定金额，例如：499|599|699|799</div>
                    <div>支持通配符，如：{name}-5000</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>
          </el-card>

          <!-- 收费配置 -->
          <el-card shadow="hover" style="margin-bottom: 20px;">
            <div slot="header">
              <span>收费配置</span>
            </div>

            <el-form-item label="通道收费方式">
              <el-radio-group v-model="addForm.cost_type">
                <el-radio :label="null">不更新</el-radio>
                <el-radio :label="1">按金额收费</el-radio>
                <el-radio :label="2">按笔收费</el-radio>
              </el-radio-group>
            </el-form-item>

            <el-row v-if="addForm.cost_type === 1" :gutter="20">
              <el-col :span="24">
                <el-form-item label="通道费率">
                  <el-input v-model="addForm.cost_rate" placeholder="留空则不更新此字段" />
                  <div class="tip-text">
                    <div>使用小数表示，例如：0.003表示千3，0.035表示百3.5</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>

            <el-row v-if="addForm.cost_type === 2" :gutter="20">
              <el-col :span="24">
                <el-form-item label="每笔金额">
                  <el-input v-model="addForm.cost_money" placeholder="留空则不更新此字段" />
                  <div class="tip-text">
                    <div>每笔收费金额单位是元 1表示1元0.01表示1分</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>

            <el-form-item label="提现收费方式">
              <el-radio-group v-model="addForm.withdraw_cost_type">
                <el-radio :label="null">不更新</el-radio>
                <el-radio :label="1">按笔</el-radio>
                <el-radio :label="2">按率</el-radio>
              </el-radio-group>
            </el-form-item>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="收费值">
                  <el-input v-model="addForm.withdraw_cost_value" placeholder="留空则不更新此字段" />
                  <div class="tip-text">
                    <div>填写每笔手续费金额或手续费比率</div>
                  </div>
                </el-form-item>
              </el-col>
            </el-row>
          </el-card>

          <!-- 开发配置 -->
          <el-card shadow="hover">
            <div slot="header">
              <span>开发配置</span>
              <el-tooltip content="只填写需要批量更新的字段，空字段不会覆盖现有配置" placement="top">
                <i class="el-icon-question" style="margin-left: 5px; color: #409EFF;"></i>
              </el-tooltip>
            </div>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="控制器名称">
                  <el-input v-model="addForm.controller" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="上游商户id">
                  <el-input v-model="addForm.memberid" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="上游通道编码">
                  <el-input v-model="addForm.way_code" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="API_KEY">
                  <el-input v-model="addForm.api_key" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="下单网关">
                  <el-input v-model="addForm.add_url" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="查询网关">
                  <el-input v-model="addForm.query_url" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="支付回调地址">
                  <el-input v-model="addForm.notify_url" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="支付跳转地址">
                  <el-input v-model="addForm.callback_url" placeholder="留空则不更新此字段" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="回调ip">
                  <el-input 
                    v-model="addForm.backip" 
                    type="textarea" 
                    placeholder="留空则不更新此字段"
                    :rows="3"
                  />
                  <div class="tip-text">多个请使用"|"分割</div>
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="应用公钥">
                  <el-input v-model="addForm.pub_key" type="textarea" placeholder="留空则不更新此字段" :rows="3" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="24">
                <el-form-item label="应用私钥">
                  <el-input v-model="addForm.private_key" type="textarea" placeholder="留空则不更新此字段" :rows="3" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-form-item label="备注">
              <el-input v-model="addForm.remark" placeholder="留空则不更新此字段" />
            </el-form-item>

          </el-card>
        </el-form>

        <!-- 操作按钮 -->
        <div class="button-group">
          <el-button @click="dialogAddVisible = false">取 消</el-button>
          <el-button 
            v-if="is_admin" 
            type="primary" 
            @click="showGoogleVerify"
            :loading="batchConfigLoading"
          >
            批量配置
          </el-button>
        </div>
      </div>
    </el-drawer>

    <!-- 谷歌验证码弹窗 -->
    <el-dialog
      title="身份验证"
      :visible.sync="googleVerifyVisible"
      width="420px"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      custom-class="google-verify-dialog"
    >
      <div class="google-verify-content">
        <div class="verify-icon">
          <i class="el-icon-lock"></i>
        </div>
        <p class="verify-tip">为了安全起见，批量配置通道需要验证您的身份</p>
        <el-form>
          <el-form-item label="谷歌验证码">
            <el-input
              v-model="googleCode"
              placeholder="请输入6位验证码"
              type="text"
              maxlength="6"
              class="verify-input"
              @keyup.enter.native="verifyGoogleCode"
              @input="handleCodeInput"
            />
            <div class="input-hint">{{ googleCode.length }}/6</div>
          </el-form-item>
        </el-form>
      </div>
      <div slot="footer" class="dialog-footer">
        <el-button @click="googleVerifyVisible = false">取 消</el-button>
        <el-button 
          type="primary" 
          @click="verifyGoogleCode"
          :loading="verifyLoading"
          :disabled="googleCode.length !== 6"
        >
          {{ verifyLoading ? '验证中...' : '验证' }}
        </el-button>
      </div>
    </el-dialog>
  </div>
</template>

<script>
import { batchDevEdit, batchPassagewayEdit } from '@/api/passageway'
import { mapGetters } from 'vuex'
import { Message } from 'element-ui'

export default {
  name: 'BatchConfigForm',
  data() {
    return {
      is_admin: false,
      dialogTitle: '批量配置通道信息',
      dialogAddVisible: false,
      batchConfigLoading: false,
      selectedChannels: [],
      googleVerifyVisible: false,
      googleCode: '',
      verifyLoading: false,
      addForm: {
        // 基本信息
        'weight': '',
        'status': null,
        'remark': '',
        
        // 收款规则
        'income_type': null,
        'income_value': '',
        
        // 收费配置
        'cost_type': null,
        'cost_rate': '',
        'cost_money': '',
        'withdraw_cost_type': null,
        'withdraw_cost_value': '',
        
        // 开发配置
        'controller': '',
        'memberid': '',
        'way_code': '',
        'api_key': '',
        'add_url': '',
        'query_url': '',
        'notify_url': '',
        'callback_url': '',
        'backip': '',
        'pub_key': '',
        'private_key': '',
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
  },
  methods: {
    handleClose(done) {
      if (done) {
        done()
      } else {
        this.dialogAddVisible = false
      }
    },

    // 显示谷歌验证码弹窗
    showGoogleVerify() {
      this.googleCode = ''
      this.googleVerifyVisible = true
    },

    // 处理验证码输入
    handleCodeInput(value) {
      // 只允许输入数字
      this.googleCode = value.replace(/\D/g, '')
    },

    // 验证谷歌验证码
    async verifyGoogleCode() {
      if (!this.googleCode || this.googleCode.length !== 6) {
        this.$message.warning('请输入6位数字验证码')
        return
      }

      this.verifyLoading = true
      
      try {
        // 这里调用验证谷歌验证码的API
        // 暂时模拟验证成功
        await new Promise(resolve => setTimeout(resolve, 1000))
        
        // 验证成功后关闭弹窗并执行批量配置
        this.googleVerifyVisible = false
        this.onSubmitBatchConfig()
        
      } catch (error) {
        this.$message.error('谷歌验证码验证失败')
        console.error('谷歌验证码验证错误:', error)
      } finally {
        this.verifyLoading = false
      }
    },

    // 批量配置提交
    async onSubmitBatchConfig() {
      if (this.selectedChannels.length === 0) {
        this.$message.warning('没有选中的通道')
        return
      }

      // 检查是否有配置内容
      const hasConfig = Object.values(this.addForm).some(value => {
        if (value === null || value === undefined) return false
        if (typeof value === 'string') return value.trim() !== ''
        return value !== ''
      })
      if (!hasConfig) {
        this.$message.warning('请至少填写一个配置项')
        return
      }

      this.batchConfigLoading = true
      
      try {
        // 准备批量配置数据
        const passagewayIds = this.selectedChannels.map(channel => channel.id)
        const configData = {
          passageway_ids: passagewayIds,
          config: {}
        }
        
        // 过滤空值，只发送有值的字段
        Object.keys(this.addForm).forEach(key => {
          const value = this.addForm[key]
          if (value !== null && value !== undefined && value !== '' && value.toString().trim() !== '') {
            configData.config[key] = value
          }
        })

        // 分离基本信息和开发配置
        const basicConfig = {}
        const devConfig = {}
        
        const basicFields = ['weight', 'status', 'remark', 'income_type', 'income_value', 'cost_type', 'cost_rate', 'cost_money', 'withdraw_cost_type', 'withdraw_cost_value']
        const devFields = ['controller', 'memberid', 'way_code', 'api_key', 'add_url', 'query_url', 'notify_url', 'callback_url', 'backip', 'pub_key', 'private_key']
        
        Object.keys(configData.config).forEach(key => {
          if (basicFields.includes(key)) {
            basicConfig[key] = configData.config[key]
          } else if (devFields.includes(key)) {
            devConfig[key] = configData.config[key]
          }
        })

        let successCount = 0
        let failCount = 0

                // 调用批量API
                try {
                  // 如果有基本信息配置，调用基本信息批量API
                  if (Object.keys(basicConfig).length > 0) {
                    const basicData = {
                      passageway_ids: passagewayIds,
                      config: basicConfig,
                      google_code: this.googleCode
                    }
                    const basicRes = await batchPassagewayEdit(basicData)
                    if (basicRes.data && basicRes.data.code === 20000) {
                      failCount += passagewayIds.length
                    } else {
                      successCount += passagewayIds.length
                    }
                  }

                  // 如果有开发配置，调用开发配置批量API
                  if (Object.keys(devConfig).length > 0) {
                    const devData = {
                      passageway_ids: passagewayIds,
                      config: devConfig,
                      google_code: this.googleCode
                    }
                    const devRes = await batchDevEdit(devData)
                    if (devRes.data && devRes.data.code === 20000) {
                      failCount += passagewayIds.length
                    } else {
                      successCount += passagewayIds.length
                    }
                  }

          if (successCount > 0 && failCount === 0) {
            this.$message.success(`批量配置成功！共配置 ${passagewayIds.length} 个通道`)
          } else if (successCount > 0 && failCount > 0) {
            this.$message.warning(`部分配置成功！成功 ${successCount} 个，失败 ${failCount} 个`)
          } else {
            this.$message.error(`批量配置失败！共失败 ${failCount} 个通道`)
          }

                  this.dialogAddVisible = false
                  this.googleCode = '' // 清空验证码
                  this.resetForm() // 重置表单
                  this.$emit('batchConfigSuccess')
          
        } catch (batchError) {
          // 批量API调用失败，直接显示错误
          this.$message.error(`批量配置失败: ${batchError.message || '请检查后端接口是否已实现'}`)
          console.error('批量API调用失败:', batchError)
        }
        
      } catch (error) {
        this.$message.error('批量配置过程中发生错误')
        console.error('批量配置错误:', error)
      } finally {
        this.batchConfigLoading = false
      }
    },



    // 重置表单
    resetForm() {
      this.addForm = {
        // 基本信息
        'weight': '',
        'status': null,
        'remark': '',
        
        // 收款规则
        'income_type': null,
        'income_value': '',
        
        // 收费配置
        'cost_type': null,
        'cost_rate': '',
        'cost_money': '',
        'withdraw_cost_type': null,
        'withdraw_cost_value': '',
        
        // 开发配置
        'controller': '',
        'memberid': '',
        'way_code': '',
        'api_key': '',
        'add_url': '',
        'query_url': '',
        'notify_url': '',
        'callback_url': '',
        'backip': '',
        'pub_key': '',
        'private_key': '',
      }
    }
  }
}
</script>

<style scoped>
.form-warp {
  padding: 20px;
  box-sizing: border-box;
  height: 90vh;
  overflow: auto;
}

.selected-channels {
  max-height: 120px;
  overflow-y: auto;
  padding: 10px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.button-group {
  margin-top: 20px;
  text-align: center;
  padding-top: 20px;
  border-top: 1px solid #ebeef5;
}

.tip-text {
  color: #909399;
  font-size: 12px;
  margin-top: 5px;
}

.el-card {
  margin-bottom: 20px;
}

.el-form-item {
  margin-bottom: 15px;
}

/* 谷歌验证码弹窗样式 */
.google-verify-dialog {
  border-radius: 8px;
}

.google-verify-dialog .el-dialog__header {
  background: #f8f9fa;
  border-bottom: 1px solid #e9ecef;
  border-radius: 8px 8px 0 0;
  padding: 16px 20px;
}

.google-verify-dialog .el-dialog__title {
  font-weight: 600;
  color: #2c3e50;
}

.google-verify-content {
  padding: 30px 20px 20px;
  text-align: center;
}

.verify-icon {
  width: 48px;
  height: 48px;
  background: #e3f2fd;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 16px;
  color: #1976d2;
}

.verify-icon i {
  font-size: 20px;
}

.verify-tip {
  margin-bottom: 24px;
  color: #606266;
  font-size: 14px;
  line-height: 1.6;
}

.verify-input {
  text-align: center;
  font-size: 16px;
  font-weight: 500;
  letter-spacing: 2px;
}

.verify-input .el-input__inner {
  height: 44px;
  border-radius: 6px;
  border: 2px solid #e1e5e9;
  transition: all 0.3s ease;
}

.verify-input .el-input__inner:focus {
  border-color: #409eff;
  box-shadow: 0 0 0 2px rgba(64, 158, 255, 0.1);
}

.input-hint {
  margin-top: 8px;
  font-size: 12px;
  color: #909399;
  text-align: center;
}

.dialog-footer {
  text-align: center;
  padding: 16px 20px;
  background: #f8f9fa;
  border-top: 1px solid #e9ecef;
  border-radius: 0 0 8px 8px;
}

.dialog-footer .el-button {
  min-width: 80px;
  margin: 0 8px;
}

</style>
