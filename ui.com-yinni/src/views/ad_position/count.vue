<template>
  <div class="app-container">
    <el-date-picker
      v-model="search_month"
      value-format="yyyy-MM-dd"
      type="month"
      placeholder="选择月"
      @change="searchMonthChange"
    />
    <el-table
      :data="tableData"
      style="width: 100%"
    >
      <el-table-column
        prop="date"
        label="日期"
      />
      <el-table-column
        prop="req_count"
        label="请求量"
      />
      <el-table-column
        prop="view_count"
        label="曝光量"
      />
      <el-table-column
        prop="click_count"
        label="点击量"
      />
      <el-table-column
        prop="click_ratio"
        label="点击率"
      />
    </el-table>

  </div>
</template>

<script>
import { count } from '@/api/ad_position'

export default {
  name: 'AdPosition',
  data() {
    return {
      ad_position_id: '',
      downstream_id: '',
      param: {},
      search_month: '',
      tableData: []
    }
  },
  created() {
    this.getList()
  },
  methods: {
    searchMonthChange() {
      this.getList()
    },
    async getList() {
      this.param.search_month = this.search_month
      const res = await count(this.param)
      this.tableData = res.data
    }
  }
}
</script>

<style scoped>

</style>
