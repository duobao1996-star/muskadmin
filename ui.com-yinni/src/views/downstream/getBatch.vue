<template>
  <div>

    <el-drawer
      :close-on-click-modal="false"
      :title="dialogTitle"
      :visible.sync="dialogAddVisible"
      direction="rtl"
      size="900px"
      :wrapper-closable="false"
    >
      <div class="warp" style="max-height: calc(100vh - 120px); overflow-y: auto; padding-right: 10px;">
        <div style="color: red">
          请注意:通道状态与通道商户费率分开处理，分别保存！
        </div>
        <el-tabs v-model="activeName" @tab-click="handleClick">
          <el-tab-pane label="通道状态" name="first">


            <el-form ref="form" :model="addForm" label-width="120px">
              <el-row :gutter="20">
                <el-col :span="24">
                  <el-form-item label-width="120px" label="商户选择">
                    <div style="border: 1px solid #dcdfe6; border-radius: 4px; padding: 10px;">
                      <div style="margin-bottom: 10px;">
                        <el-checkbox 
                          v-model="selectAllMerchantsStatus" 
                          :indeterminate="isMerchantIndeterminateStatus"
                          @change="handleMerchantCheckAllChangeStatus"
                        >
                          全选商户
                        </el-checkbox>
                        <el-button size="mini" type="text" @click="clearAllMerchantsStatus" style="margin-left: 10px;">清空</el-button>
                      </div>
                      <el-tree
                        ref="merchantTreeStatus"
                        :data="merchantTreeData"
                        :props="merchantTreeProps"
                        show-checkbox
                        node-key="id"
                        :default-expand-all="true"
                        @check="handleMerchantCheckStatus"
                        :check-strictly="false"
                      >
                        <span slot-scope="{ node, data }" class="custom-tree-node">
                          <span>{{ data.name }}</span>
                          <span v-if="data.type === 'merchant'" style="color: #8492a6; font-size: 12px; margin-left: 10px;">
                            ID: {{ data.id }}
                          </span>
                          <span v-if="data.type === 'group'" style="color: #8492a6; font-size: 12px; margin-left: 10px;">
                            费率: {{ data.cost_rate }}
                          </span>
                        </span>
                      </el-tree>
                    </div>
                  </el-form-item>


                  <el-form-item label-width="120px" label="操作通道">
                    <div style="border: 1px solid #dcdfe6; border-radius: 4px; padding: 10px;">
                      <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #ebeef5;">
                        <el-checkbox 
                          v-model="selectAll" 
                          :indeterminate="isIndeterminate"
                          @change="handleCheckAllChange"
                        >
                          全选
                        </el-checkbox>
                        <el-button size="mini" type="text" @click="clearAllPassageways" style="margin-left: 10px;">清空</el-button>
                      </div>
                      <el-checkbox-group v-model="addForm.passageway_ids" @change="passagewayChange">
                        <div 
                          v-for="item in passageway_list" 
                          :key="item.id"
                          style="display: flex; justify-content: space-between; align-items: center; padding: 5px 0; border-bottom: 1px solid #f5f7fa;"
                        >
                          <el-checkbox :label="item.id">{{ item.name }}</el-checkbox>
                          <span style="color: #8492a6; font-size: 13px">{{ item.cost_rate }}</span>
                        </div>
                      </el-checkbox-group>
                    </div>
                  </el-form-item>
                  <el-form-item label="绑定状态">
                    <el-radio-group v-model="addForm.status">
                      <el-radio :label="1">绑定</el-radio>
                      <el-radio :label="2">解绑</el-radio>
                    </el-radio-group>
                  </el-form-item>
                  <el-form-item label="管理员密码">
                    <el-input v-model="addForm.password" autocomplete="off" show-password />
                  </el-form-item>
                </el-col>
              </el-row>

            </el-form>
            <div>
              <el-button @click="dialogAddVisible = false">取 消</el-button>
              <el-button type="primary" @click="doSaveStatus()">确 定</el-button>
            </div>

          </el-tab-pane>
          <el-tab-pane label="商户费率" name="second">
            <el-form ref="form" :model="addForm" label-width="120px">
              <el-row :gutter="20">
                <el-col :span="24">
                  <el-form-item label-width="120px" label="商户选择">
                    <div style="border: 1px solid #dcdfe6; border-radius: 4px; padding: 10px;">
                      <div style="margin-bottom: 10px;">
                        <el-checkbox 
                          v-model="selectAllMerchantsRate" 
                          :indeterminate="isMerchantIndeterminateRate"
                          @change="handleMerchantCheckAllChangeRate"
                        >
                          全选商户
                        </el-checkbox>
                        <el-button size="mini" type="text" @click="clearAllMerchantsRate" style="margin-left: 10px;">清空</el-button>
                      </div>
                      <el-tree
                        ref="merchantTreeRate"
                        :data="merchantTreeData"
                        :props="merchantTreeProps"
                        show-checkbox
                        node-key="id"
                        :default-expand-all="true"
                        @check="handleMerchantCheckRate"
                        :check-strictly="false"
                      >
                        <span slot-scope="{ node, data }" class="custom-tree-node">
                          <span>{{ data.name }}</span>
                          <span v-if="data.type === 'merchant'" style="color: #8492a6; font-size: 12px; margin-left: 10px;">
                            ID: {{ data.id }}
                          </span>
                          <span v-if="data.type === 'group'" style="color: #8492a6; font-size: 12px; margin-left: 10px;">
                            费率: {{ data.cost_rate }}
                          </span>
                        </span>
                      </el-tree>
                    </div>
                  </el-form-item>

                  <el-form-item label-width="120px" label="操作通道">
                    <div style="border: 1px solid #dcdfe6; border-radius: 4px; padding: 10px;">
                      <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #ebeef5;">
                        <el-checkbox 
                          v-model="selectAll" 
                          :indeterminate="isIndeterminate"
                          @change="handleCheckAllChange"
                        >
                          全选
                        </el-checkbox>
                        <el-button size="mini" type="text" @click="clearAllPassageways" style="margin-left: 10px;">清空</el-button>
                      </div>
                      <el-checkbox-group v-model="addForm.passageway_ids" @change="passagewayChange">
                        <div 
                          v-for="item in passageway_list" 
                          :key="item.id"
                          style="display: flex; justify-content: space-between; align-items: center; padding: 5px 0; border-bottom: 1px solid #f5f7fa;"
                        >
                          <el-checkbox :label="item.id">{{ item.name }}</el-checkbox>
                          <span style="color: #8492a6; font-size: 13px">{{ item.cost_rate }}</span>
                        </div>
                      </el-checkbox-group>
                    </div>
                  </el-form-item>

                  <el-card shadow="hover">
                    <el-form-item label="商户收费方式" label-width="120px">
                      <el-radio-group v-model="addForm.mch_rate_type">
                        <el-radio :label="1">按金额收费</el-radio>
                        <el-radio :label="2">按笔收费</el-radio>
                      </el-radio-group>
                    </el-form-item>
                    <el-row v-if="parseInt(addForm.mch_rate_type) === 1" :gutter="20">
                      <el-col :span="24">

                        <el-form-item label-width="120px" label="商户费率">
                          <el-input-number
                            v-model="addForm.mch_rate"
                            :step="0.001"
                            size="mini"
                            :min="0"
                            :max="1"
                            label="商户费率"
                          />
                        </el-form-item>

                        <el-form-item label-width="120px" label="单笔加收">
                          <el-input-number
                            v-model="addForm.mch_extend_cost"
                            :step="0.0001"
                            size="mini"
                            :min="0"
                            :precision="4"
                            label="单笔加收"
                          />
                          <div class="tip-text">
                            <div>单笔加收金额单位是元，例如：0.5000表示每笔加收0.5元</div>
                          </div>
                        </el-form-item>
                      </el-col>
                    </el-row>

                    <el-row v-if="parseInt(addForm.mch_rate_type) === 2" :gutter="20">
                      <el-col :span="24">
                        <el-form-item label="每笔金额" label-width="120px">
                          <el-input v-model="addForm.mch_money" />
                          <div class="tip-text">
                            <div>每笔收费金额单位是元 1表示1元 0.01表示1分</div>
                          </div>
                        </el-form-item>
                      </el-col>
                    </el-row>
                  </el-card>
                  <br>

                  <el-form-item label="管理员密码">
                    <el-input v-model="addForm.password" autocomplete="off" show-password />
                  </el-form-item>
                </el-col>
              </el-row>
            </el-form>
            <div>
              <el-button @click="dialogAddVisible = false">取 消</el-button>
              <el-button type="primary" @click="doSaveCost()">确 定</el-button>
            </div>
          </el-tab-pane>
        </el-tabs>

      </div>

    </el-drawer>

  </div>
</template>
<script>
import { mapGetters } from 'vuex'
import { fetchList as fetchConfig, getPassagewayExtendCosts } from '@/api/config'
import { fetchList } from '@/api/user'
import { postpassageWayChange } from '@/api/passagewaytype'
import { Message } from 'element-ui'
import Decimal from 'decimal.js'

export default {
  name: 'GetBind',
  data() {
    return {
      activeName: 'first',
      is_admin: false,
      dialogTitle: '代收通道批操作',
      passageway_list: [],
      fengzu_list:[],
      // dialogAddVisible: false,
      dialogAddVisible: false,
      selectAll: false,
      isIndeterminate: false,
      selectedGroupMerchants: [], // 选中分组下的商户列表
      merchantTreeData: [], // 树形结构数据
      merchantTreeProps: {
        children: 'children',
        label: 'name'
      },
      selectAllMerchants: false, // 全选商户
      isMerchantIndeterminate: false, // 商户选择的不确定状态
      selectedMerchantIds: [], // 选中的商户ID列表
      // 通道状态标签页的商户选择状态
      selectAllMerchantsStatus: false,
      isMerchantIndeterminateStatus: false,
      selectedMerchantIdsStatus: [],
      // 商户费率标签页的商户选择状态
      selectAllMerchantsRate: false,
      isMerchantIndeterminateRate: false,
      selectedMerchantIdsRate: [],
      allMerchantsList: [], // 所有商户列表，包括未分组的
      addForm: {
        'passageway_ids': [],
        mch_rate: null,
        mch_extend_cost: null,
        mch_rate_type: 1,
        mch_money: null,
        status: null,
        password: null,
        fengzu_id: null,
        merchant_ids: [] // 选中的商户ID列表
      }

    }
  }, computed: {
    ...mapGetters([
      'roles'
    ])
  },
  mounted() {
    this.is_admin = this.roles.includes('admin')
    this.getConfig()
  },
  watch: {
    dialogAddVisible(newVal) {
      if (newVal) {
        // 对话框打开时重置表单
        this.resetForm()
      }
    },
    // 监听选中通道的变化，动态加载单笔加收金额
    'addForm.passageway_ids': {
      handler(newVal, oldVal) {
        // 只有在对话框可见时才加载，避免不必要的请求
        if (this.dialogAddVisible) {
          this.loadMchExtendCostForSelectedChannels()
        }
      },
      deep: true // 深度监听数组变化
    }
  },
  methods: {
    mathSub(a, b) {
      return Decimal(a).sub(Decimal(b))
    },
    async postpassageWayChange(postData) {
      const res = await postpassageWayChange(postData)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.data.code === 20000) {
        option.type = 'error'
      }
      this.dialogAddVisible = false
      Message(option)
    },
    doSaveStatus() {
      const postData = JSON.parse(JSON.stringify(this.addForm))
      postData.mch_rate = null
      this.postpassageWayChange(postData)
    },
    doSaveCost() {
      const postData = JSON.parse(JSON.stringify(this.addForm))
      postData.status = null
      console.log('代收通道批操作 - 保存数据:', postData)
      this.postpassageWayChange(postData)
    },
    passagewayChange(e) {
      console.log(e)
      // 更新全选复选框状态
      this.updateSelectAllStatus()
      
      // 如果选择了多个通道，使用第一个通道的费率作为默认值
      if (e && e.length > 0) {
        const firstPassageway = this.passageway_list.find(item => item.id === e[0])
        if (firstPassageway) {
          console.log(firstPassageway.cost_rate)
          this.addForm.mch_rate = Decimal(firstPassageway.cost_rate).add(Decimal(0.1)).toString()
        }
      }
    },
    // 更新全选复选框状态
    updateSelectAllStatus() {
      const checkedCount = this.addForm.passageway_ids.length
      this.selectAll = checkedCount === this.passageway_list.length
      this.isIndeterminate = checkedCount > 0 && checkedCount < this.passageway_list.length
    },
    // 处理全选复选框变化
    handleCheckAllChange(val) {
      this.addForm.passageway_ids = val ? this.passageway_list.map(item => item.id) : []
      this.isIndeterminate = false
      this.passagewayChange(this.addForm.passageway_ids)
    },
    // 清空选择
    clearAllPassageways() {
      this.addForm.passageway_ids = []
      this.selectAll = false
      this.isIndeterminate = false
    },
    handleClick() {

    },
    // 重置表单数据
    resetForm() {
      this.addForm = {
        'passageway_ids': [],
        mch_rate: null,
        mch_extend_cost: null,
        mch_rate_type: 1,
        mch_money: null,
        status: null,
        password: null,
        fengzu_id: null,
        merchant_ids: []
      }
      this.selectAll = false
      this.isIndeterminate = false
      this.selectAllMerchants = false
      this.isMerchantIndeterminate = false
      this.selectedMerchantIds = []
      // 清空通道状态标签页的商户选择状态
      this.selectAllMerchantsStatus = false
      this.isMerchantIndeterminateStatus = false
      this.selectedMerchantIdsStatus = []
      // 清空商户费率标签页的商户选择状态
      this.selectAllMerchantsRate = false
      this.isMerchantIndeterminateRate = false
      this.selectedMerchantIdsRate = []
      // 清空树形结构选择
      if (this.$refs.merchantTreeStatus) {
        this.$refs.merchantTreeStatus.setCheckedKeys([])
      }
      if (this.$refs.merchantTreeRate) {
        this.$refs.merchantTreeRate.setCheckedKeys([])
      }
    },
    // 加载选中通道的单笔加收金额
    async loadMchExtendCostForSelectedChannels() {
      const selectedPassagewayIds = this.addForm.passageway_ids
      console.log('loadMchExtendCostForSelectedChannels 被调用 (代收)')
      console.log('选中的通道ID:', selectedPassagewayIds)
      
      if (selectedPassagewayIds && selectedPassagewayIds.length > 0) {
        try {
          // 调用后端API获取单笔加收金额
          const res = await getPassagewayExtendCosts(selectedPassagewayIds)
          console.log('API返回的单笔加收数据:', res.data)
          
          if (res.data) {
            // 适配后端返回的对象格式 { "0": {...}, "1": {...} }
            const dataArray = Array.isArray(res.data) ? res.data : Object.values(res.data)
            const extendCosts = dataArray.map(item => item.mch_extend_cost).filter(cost => cost !== undefined && cost !== null)
            console.log('所有通道的单笔加收金额:', extendCosts)
            
            if (extendCosts.length > 0) {
              const allSame = extendCosts.every((val, i, arr) => val === arr[0])
              console.log('所有通道金额是否一致:', allSame)
              if (allSame) {
                this.addForm.mch_extend_cost = extendCosts[0] // 显示共同的值
                console.log('设置单笔加收金额为:', extendCosts[0])
              } else {
                this.addForm.mch_extend_cost = null // 如果不同，则清空
                this.$message.warning('选中的通道单笔加收金额不一致，请重新设置')
              }
            } else {
              this.addForm.mch_extend_cost = null // 没有数据时清空
              console.log('没有找到有效的单笔加收金额数据')
            }
          } else {
            this.addForm.mch_extend_cost = null // 没有数据时清空
            console.log('API没有返回单笔加收数据')
          }
        } catch (error) {
          console.error('加载单笔加收金额失败:', error)
          this.addForm.mch_extend_cost = null
          // 如果API不存在，使用本地数据作为备用方案
          console.log('尝试使用本地数据作为备用方案')
          this.loadMchExtendCostFromLocalData()
          
          // 临时模拟数据（开发测试用）
          console.log('使用模拟数据进行测试')
          if (this.addForm) {
            this.addForm.mch_extend_cost = 0.5
          } else {
            console.error('addForm 未初始化')
          }
        }
      } else {
        this.addForm.mch_extend_cost = null // 没有选中通道时清空
        console.log('没有选中任何通道')
      }
    },
    // 备用方案：从本地数据加载单笔加收金额
    loadMchExtendCostFromLocalData() {
      const selectedPassagewayIds = this.addForm.passageway_ids
      const extendCosts = []
      
      for (const passagewayId of selectedPassagewayIds) {
        const passageway = this.passageway_list.find(item => item.id === passagewayId)
        if (passageway) {
          // 检查多个可能的字段名称
          const extendCost = passageway.mch_extend_cost || passageway.extend_cost || passageway.surcharge || passageway.additional_cost
          if (extendCost !== undefined && extendCost !== null) {
            extendCosts.push(extendCost)
          }
        }
      }
      
      if (extendCosts.length > 0) {
        const allSame = extendCosts.every((val, i, arr) => val === arr[0])
        if (allSame) {
          this.addForm.mch_extend_cost = extendCosts[0]
        } else {
          this.addForm.mch_extend_cost = null
          this.$message.warning('选中的通道单笔加收金额不一致，请重新设置')
        }
      } else {
        this.addForm.mch_extend_cost = null
      }
    },
    async getConfig() {
      const res = await fetchConfig()
      this.passageway_list = res.data.passageway_list
      this.fengzu_list = res.data.fengzu_list
      
      // 获取所有商户（包括未分组的）
      try {
        console.log('开始获取所有商户...')
        const allMerchantsRes = await fetchList({
          role: 'mch',
          all: true,
          page: 1,
          limit: 1000 // 获取所有商户
        })
        console.log('获取所有商户响应:', allMerchantsRes)
        console.log('响应状态码:', allMerchantsRes.code)
        console.log('响应数据:', allMerchantsRes.data)
        
        // 后端返回的是对象格式，需要转换为数组
        if (allMerchantsRes.data && typeof allMerchantsRes.data === 'object') {
          this.allMerchantsList = Object.values(allMerchantsRes.data)
        } else {
          this.allMerchantsList = allMerchantsRes.data || []
        }
        console.log('所有商户列表:', this.allMerchantsList)
        console.log('商户数量:', this.allMerchantsList.length)
        
        if (this.allMerchantsList.length === 0) {
          console.warn('警告: 没有获取到任何商户数据')
        }
      } catch (error) {
        console.error('获取所有商户失败:', error)
        this.allMerchantsList = []
        this.$message.error('获取所有商户失败: ' + error.message)
      }
      
      // 构建树形结构数据
      this.buildMerchantTreeData()
    },
    // 构建商户树形结构数据
    async buildMerchantTreeData() {
      console.log('开始构建树形数据...')
      console.log('allMerchantsList:', this.allMerchantsList)
      console.log('fengzu_list:', this.fengzu_list)
      
      this.merchantTreeData = []
      
      // 创建分组商户映射，使用后端返回的分组信息
      const groupedMerchantsMap = new Map()
      const ungroupedMerchants = []
      
      // 遍历所有商户，分类到分组和未分组
      if (this.allMerchantsList && this.allMerchantsList.length > 0) {
        console.log('开始处理商户数据，商户数量:', this.allMerchantsList.length)
        
        for (const merchant of this.allMerchantsList) {
          console.log('处理商户:', merchant)
          
          const merchantNode = {
            id: merchant.id,
            name: merchant.name,
            type: 'merchant',
            fengzu_id: merchant.fengzu_id,
            fengzu_name: merchant.fengzu_name
          }
          
          if (merchant.fengzu_id && merchant.fengzu_name) {
            // 有分组的商户
            console.log(`商户 ${merchant.name} 属于分组 ${merchant.fengzu_name} (ID: ${merchant.fengzu_id})`)
            
            if (!groupedMerchantsMap.has(merchant.fengzu_id)) {
              groupedMerchantsMap.set(merchant.fengzu_id, {
                id: merchant.fengzu_id,
                name: merchant.fengzu_name,
                merchants: []
              })
            }
            groupedMerchantsMap.get(merchant.fengzu_id).merchants.push(merchantNode)
          } else {
            // 未分组的商户
            console.log(`商户 ${merchant.name} 未分组`)
            ungroupedMerchants.push(merchantNode)
          }
        }
      } else {
        console.warn('没有商户数据可以处理')
      }
      
      console.log('分组商户映射:', groupedMerchantsMap)
      console.log('未分组商户:', ungroupedMerchants)
      
      // 构建分组节点，使用后端返回的分组信息
      for (const [fengzuId, groupData] of groupedMerchantsMap) {
        // 查找对应的分组费率信息
        const groupInfo = this.fengzu_list.find(group => group.id === fengzuId)
        const costRate = groupInfo ? groupInfo.cost_rate : '--'
        
        const groupNode = {
          id: `group_${fengzuId}`,
          name: groupData.name,
          type: 'group',
          cost_rate: costRate,
          children: groupData.merchants
        }
        this.merchantTreeData.push(groupNode)
        console.log('添加分组节点:', groupNode)
      }
      
      // 添加未分组商户节点
      if (ungroupedMerchants.length > 0) {
        const ungroupedNode = {
          id: 'ungrouped',
          name: `未分组商户 (${ungroupedMerchants.length}个)`,
          type: 'group',
          cost_rate: '--',
          children: ungroupedMerchants
        }
        this.merchantTreeData.push(ungroupedNode)
        console.log('添加未分组节点:', ungroupedNode)
      }
      
      console.log('最终构建的树形数据:', this.merchantTreeData)
      console.log('树形数据节点数量:', this.merchantTreeData.length)
    },
    // 商户分组变化时加载该分组下的商户
    async onFengzuChange(fengzuId) {
      if (fengzuId) {
        try {
          // 调用API获取该分组下的商户列表
          const res = await this.getGroupMerchants(fengzuId)
          console.log('API返回的原始数据:', res.data)
          
          // 处理后端返回的对象格式数据
          if (res.data && typeof res.data === 'object') {
            // 将对象转换为数组
            this.selectedGroupMerchants = Object.values(res.data)
            console.log('转换后的商户数组:', this.selectedGroupMerchants)
          } else {
            this.selectedGroupMerchants = res.data || []
          }
        } catch (error) {
          console.error('获取分组商户失败:', error)
          this.selectedGroupMerchants = []
          this.$message.error('获取分组商户失败')
        }
      } else {
        this.selectedGroupMerchants = []
      }
    },
    // 获取分组下的商户列表
    async getGroupMerchants(fengzuId) {
      try {
        console.log('正在获取分组商户，分组ID:', fengzuId)
        const res = await fetchList({
          fengzu_id: fengzuId,
          role: 'mch',
          page: 1,
          limit: 1000 // 获取所有商户
        })
        console.log('获取分组商户API响应:', res)
        return res
      } catch (error) {
        console.error('获取分组商户API调用失败:', error)
        throw error
      }
    },
    // 处理商户树形结构的选择
    handleMerchantCheck(data, checkedInfo) {
      console.log('商户选择变化:', data, checkedInfo)
      console.log('选中的keys:', checkedInfo.checkedKeys)
      console.log('半选中的keys:', checkedInfo.halfCheckedKeys)
      
      // 获取所有选中的商户ID（只包括商户节点，不包括分组节点）
      const checkedKeys = checkedInfo.checkedKeys || []
      const merchantIds = checkedKeys.filter(key => typeof key === 'number')
      
      console.log('过滤后的商户ID:', merchantIds)
      
      this.selectedMerchantIds = merchantIds
      this.addForm.merchant_ids = merchantIds
      
      // 更新全选状态
      this.updateMerchantSelectAllStatus()
      
      console.log('最终选中的商户ID:', merchantIds)
    },
    // 更新商户全选状态
    updateMerchantSelectAllStatus() {
      const allMerchantIds = []
      this.merchantTreeData.forEach(group => {
        if (group.children) {
          group.children.forEach(merchant => {
            allMerchantIds.push(merchant.id)
          })
        }
      })
      
      const checkedCount = this.selectedMerchantIds.length
      const totalCount = allMerchantIds.length
      
      console.log('更新全选状态 - 选中数量:', checkedCount, '总数量:', totalCount)
      console.log('选中的商户ID:', this.selectedMerchantIds)
      console.log('所有商户ID:', allMerchantIds)
      
      this.selectAllMerchants = checkedCount === totalCount && totalCount > 0
      this.isMerchantIndeterminate = checkedCount > 0 && checkedCount < totalCount
      
      console.log('全选状态:', this.selectAllMerchants, '半选状态:', this.isMerchantIndeterminate)
    },
    // 处理商户全选
    handleMerchantCheckAllChange(val) {
      console.log('全选商户状态变化:', val)
      if (val) {
        // 全选所有商户
        const allMerchantIds = []
        this.merchantTreeData.forEach(group => {
          if (group.children) {
            group.children.forEach(merchant => {
              allMerchantIds.push(merchant.id)
            })
          }
        })
        console.log('全选商户ID列表:', allMerchantIds)
        this.$refs.merchantTree.setCheckedKeys(allMerchantIds)
      } else {
        // 清空所有选择
        console.log('清空所有商户选择')
        this.$refs.merchantTree.setCheckedKeys([])
      }
    },
    // 清空所有商户选择
    clearAllMerchants() {
      this.$refs.merchantTree.setCheckedKeys([])
      this.selectAllMerchants = false
      this.isMerchantIndeterminate = false
    },
    // 通道状态标签页的商户选择处理
    handleMerchantCheckStatus(data, checkedInfo) {
      console.log('通道状态 - 商户选择变化:', data, checkedInfo)
      const checkedKeys = checkedInfo.checkedKeys || []
      const merchantIds = checkedKeys.filter(key => typeof key === 'number')
      
      this.selectedMerchantIdsStatus = merchantIds
      this.updateMerchantSelectAllStatusStatus()
    },
    updateMerchantSelectAllStatusStatus() {
      const allMerchantIds = []
      this.merchantTreeData.forEach(group => {
        if (group.children) {
          group.children.forEach(merchant => {
            allMerchantIds.push(merchant.id)
          })
        }
      })
      
      const checkedCount = this.selectedMerchantIdsStatus.length
      const totalCount = allMerchantIds.length
      
      this.selectAllMerchantsStatus = checkedCount === totalCount && totalCount > 0
      this.isMerchantIndeterminateStatus = checkedCount > 0 && checkedCount < totalCount
    },
    handleMerchantCheckAllChangeStatus(val) {
      console.log('通道状态 - 全选商户状态变化:', val)
      if (val) {
        const allMerchantIds = []
        this.merchantTreeData.forEach(group => {
          if (group.children) {
            group.children.forEach(merchant => {
              allMerchantIds.push(merchant.id)
            })
          }
        })
        this.$refs.merchantTreeStatus.setCheckedKeys(allMerchantIds)
      } else {
        this.$refs.merchantTreeStatus.setCheckedKeys([])
      }
    },
    clearAllMerchantsStatus() {
      this.$refs.merchantTreeStatus.setCheckedKeys([])
      this.selectAllMerchantsStatus = false
      this.isMerchantIndeterminateStatus = false
    },
    // 商户费率标签页的商户选择处理
    handleMerchantCheckRate(data, checkedInfo) {
      console.log('商户费率 - 商户选择变化:', data, checkedInfo)
      const checkedKeys = checkedInfo.checkedKeys || []
      const merchantIds = checkedKeys.filter(key => typeof key === 'number')
      
      this.selectedMerchantIdsRate = merchantIds
      this.updateMerchantSelectAllStatusRate()
    },
    updateMerchantSelectAllStatusRate() {
      const allMerchantIds = []
      this.merchantTreeData.forEach(group => {
        if (group.children) {
          group.children.forEach(merchant => {
            allMerchantIds.push(merchant.id)
          })
        }
      })
      
      const checkedCount = this.selectedMerchantIdsRate.length
      const totalCount = allMerchantIds.length
      
      this.selectAllMerchantsRate = checkedCount === totalCount && totalCount > 0
      this.isMerchantIndeterminateRate = checkedCount > 0 && checkedCount < totalCount
    },
    handleMerchantCheckAllChangeRate(val) {
      console.log('商户费率 - 全选商户状态变化:', val)
      if (val) {
        const allMerchantIds = []
        this.merchantTreeData.forEach(group => {
          if (group.children) {
            group.children.forEach(merchant => {
              allMerchantIds.push(merchant.id)
            })
          }
        })
        this.$refs.merchantTreeRate.setCheckedKeys(allMerchantIds)
      } else {
        this.$refs.merchantTreeRate.setCheckedKeys([])
      }
    },
    clearAllMerchantsRate() {
      this.$refs.merchantTreeRate.setCheckedKeys([])
      this.selectAllMerchantsRate = false
      this.isMerchantIndeterminateRate = false
    }
  }
}
</script>

<style scoped lang="scss">

.warp {
  padding: 20px;
  box-sizing: border-box;

  .name-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .table-box {
    height: calc(100vh - 200px);
    overflow: auto;
  }

  .code {
    font-size: 16px;
    font-weight: 600;
    color: red;

  }

  .green-text {
    font-size: 16px;
    font-weight: 600;
    color: green;
  }
}

</style>
