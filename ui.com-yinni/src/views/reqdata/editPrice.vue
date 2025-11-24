<template>
  <div class="app-container">
    <el-row>
      <el-col :span="6"><div>请求:{{ addForm.req_count }}</div></el-col>
      <el-col :span="6"><div>填充:{{ addForm.tianchong }}</div></el-col>
      <el-col :span="6"><div>曝光:{{ addForm.view_count }}</div></el-col>
      <el-col :span="6"><div>点击:{{ addForm.click_count }}</div></el-col>
    </el-row>
    <br>
    <el-form ref="form" :model="addForm" label-width="50px">
      <el-form-item label="收益">
        <el-input v-model="addForm.amount" type="text" />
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
    }
  }
}
</script>

<style scoped>

</style>
