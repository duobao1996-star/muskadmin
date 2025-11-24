<template>
  <div class="app-container">
    <el-form ref="form" :model="addForm" label-width="150px">
      <el-form-item label="价格方式">
        <el-select v-model="addForm.post_price_type" placeholder="请求价格价格方式" class="my_select">
          <el-option
            v-for="item in postPriceTypeList"
            :key="item.id"
            :label="item.name"
            :value="item.id"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="竞价价格系数">
        <el-input v-model="addForm.post_price_ratio" type="number" />
        <span>（下游的价格乘以该值）</span>
      </el-form-item>
      <el-form-item label="固定请求价格">
        <el-input v-model="addForm.post_price" type="number" />
        <span>(单位分 固定价格事生效)</span>
      </el-form-item>
      <el-form-item label="下游填充最低价">
        <el-input v-model="addForm.bidfloor" type="number" />
        <span>（当广告低于这个价格时不填充）</span>
      </el-form-item>
    </el-form>
  </div>

</template>

<script>
export default {
  name: 'Editprice',
  props: {
    addForm: {
      type: Object,
      default: () => {}
    }
  },
  data() {
    return {
      postPriceTypeList: [
        {
          id: 1,
          name: '固定价格'
        },
        {
          id: 2,
          name: '竞价'
        },
        {
          id: 3,
          name: '分成'
        }
      ]
    }
  }
}
</script>

<style scoped>
.my_select {
  width: 500px;
}
</style>
