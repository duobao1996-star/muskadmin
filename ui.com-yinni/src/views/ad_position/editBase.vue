<template>
  <div>
    <el-form ref="form" :model="addForm" label-width="150px">
      <el-form-item label="上游">
        <!-- <el-select v-model="addForm.upstream_id" placeholder="请选择上游" class="my_select">
          <el-option
            v-for="item in upstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select> -->

        <el-checkbox-group v-model="addForm.upstream_id">
          <el-checkbox v-for="item in upstreamList" :key="item.id" :label="item.id">{{ item.name }}</el-checkbox>
        </el-checkbox-group>

      </el-form-item>
      <el-form-item label="媒体">
        <el-select v-model="addForm.downstream_id" placeholder="请选择媒体" class="my_select">
          <el-option
            v-for="item in downstreamList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="媒体广告位置">
        <el-select v-model="addForm.ad_type" placeholder="请选择广告位置" class="my_select">
          <el-option
            v-for="item in adTypeList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-form-item>
      <!--      <el-form-item label="代理广告位">-->
      <!--        <el-select v-model="addForm.daili_id" placeholder="代理广告位" class="my_select">-->
      <!--          <el-option-->
      <!--            v-for="item in dailiIdList"-->
      <!--            :key="item.id"-->
      <!--            :label="getDailiLabel(item)"-->

      <!--            :value="item.id"-->
      <!--          />-->
      <!--        </el-select>-->
      <!--      </el-form-item>-->
      <el-form-item label="消耗方式">
        <!--        请求价格方式1固定价格2竞价3分成-->
        <el-radio-group v-model="addForm.post_price_type" @change="clearModeId">
          <el-radio :label="1">固价</el-radio>
          <el-radio :label="2">竞价</el-radio>
          <el-radio :label="3">分成</el-radio>
        </el-radio-group>
      </el-form-item>
      <div v-if="addForm.post_price_type ==1">
        <!-- <el-form-item label="计费方式">
          <el-radio-group v-model="addForm.income_time">
            <el-radio :label="'cpm'">cpm</el-radio>
            <el-radio :label="'cpc'">cpc</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="addForm.income_time =='cpm'" label="cpm">
          <el-input v-model="addForm.cpm" />(单位分)
        </el-form-item>

        <el-form-item v-if="addForm.income_time =='cpc'" label="cpc">
          <el-input v-model="addForm.cpc" />(单位分)
        </el-form-item> -->
        <el-form-item label="计费方式">
          <el-radio-group v-model="addForm.mode_id" @change="clearPrice">
            <el-radio :label="1">cpm</el-radio>
            <el-radio :label="2">cpc</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="addForm.mode_id == 1" label="cpm">
          <el-input
            v-model="addForm.cpm"
            type="number"
            :pattern="[0-9]"
          />(单位分)
        </el-form-item>

        <el-form-item v-if="addForm.mode_id == 2" label="cpc">
          <el-input
            v-model="addForm.cpc"
            type="number"
            :pattern="[0-9]"
          />(单位分)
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
      <el-form-item label="名称">
        <el-input v-model="addForm.name" />
      </el-form-item>
      <el-form-item label="posId">
        <el-input v-model="addForm.posId" />
      </el-form-item>
      <el-form-item label="platformId">
        <el-input v-model="addForm.platformId" />
      </el-form-item>
      <el-form-item label="token">
        <el-input v-model="addForm.token" />
      </el-form-item>
      <el-form-item label="状态">
        <el-radio-group v-model="addForm.status">
          <el-radio :label="0">未审核</el-radio>
          <el-radio :label="1">已审核</el-radio>
          <el-radio :label="2">禁用</el-radio>
        </el-radio-group>
      </el-form-item>
      <el-form-item label="备注">
        <el-input v-model="addForm.remark" />
      </el-form-item>
    </el-form>
  </div>
</template>

<script>
export default {
  name: 'EditBase',
  props: {
    upstreamList: {
      type: Array,
      default: () => []
    }, downstreamList: {
      type: Array,
      default: () => []
    }, dailiIdList: {
      type: Array,
      default: () => []
    },
    adTypeList: {
      type: Array,
      default: () => []
    },
    userList: {
      type: Array,
      default: () => []
    },
    addForm: {
      type: Object,
      default: () => {}
    }
  },
  data() {
    return {

    }
  },
  methods: {

    getDailiLabel(item) {
      if (item.id > 0) {
        return item.upstream.name + '__' + item.downstream.name + '__' + item.name
      } else {
        return item.name
      }
    },
    clearModeId() {
      this.addForm.mode_id = 0
    },
    clearPrice() {
      this.addForm.bidfloor = 0
      this.addForm.post_price_ratio = 0
      if (this.addForm.mode_id === 1 && this.addForm.cpm > 0) {
        this.addForm.cpm = 0
      }
      if (this.addForm.mode_id === 2 && this.addForm.cpc > 0) {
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
