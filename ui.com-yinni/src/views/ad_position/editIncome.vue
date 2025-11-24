<template>
  <div class="app-container">
    <el-form ref="form" :model="addForm" label-width="150px">
      <el-form-item label="消耗方式">
        <!--        请求价格方式1固定价格2竞价3分成-->
        <el-radio-group v-model="addForm.post_price_type" @change="clearModeId">
          <el-radio :label="1">固价</el-radio>
          <el-radio :label="2">竞价</el-radio>
          <el-radio :label="3">分成</el-radio>
        </el-radio-group>
      </el-form-item>
      <div v-if="addForm.post_price_type ==1">
        <el-form-item label="计费方式">
          <el-radio-group v-model="addForm.mode_id" @change="clearPrice">
            <el-radio :label="1">cpm</el-radio>
            <el-radio :label="2">cpc</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="addForm.mode_id == 1" label="cpm">
          <el-input v-model="addForm.cpm" />(单位分)
        </el-form-item>

        <el-form-item v-if="addForm.mode_id == 2" label="cpc">
          <el-input v-model="addForm.cpc" />(单位分)
        </el-form-item>
      </div>
      <div v-if="addForm.post_price_type ==2">
        <el-form-item label="计费方式">
          <el-radio-group v-model="addForm.mode_id" @change="clearPrice">
            <el-radio :label="1">cpm</el-radio>
            <el-radio :label="2">cpc</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="最低价格">
          <el-input v-model="addForm.bidfloor" />(单位分)
        </el-form-item>
        <el-form-item label="价格系数">
          <el-input v-model="addForm.post_price_ratio" />(如80% 填写80)
        </el-form-item>
      </div>
      <div v-if="addForm.post_price_type ==3">
        <el-form-item label="分成数">
          <el-input v-model="addForm.income_scale" />(如80% 填写80)
        </el-form-item>
      </div>
    </el-form></div>

</template>

<script>
export default {
  name: 'EditIncome',
  props: {
    addForm: {
      type: Object,
      default: () => {}
    }
  },
  data() {
    return {
      incomeTimeList: [
        {
          id: 'cpm',
          name: '曝光计费'
        },
        {
          id: 'cpc',
          name: '点击计费'
        }
      ]
    }
  },
  methods: {
    clearModeId() {
      this.addForm.mode_id = 0
    },
    clearPrice() {
      this.addForm.bidfloor = 0
      this.addForm.post_price_ratio = 0
      if (this.addForm.mode_id === 1) {
        this.addForm.cpm = 0
      }
      if (this.addForm.mode_id === 2) {
        this.addForm.cpc = 0
      }
    }
  }
}
</script>

<style scoped>
.my_select {
  width: 500px;
}
</style>
