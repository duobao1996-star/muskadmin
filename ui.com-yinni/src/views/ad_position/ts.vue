<template>
  <div class="app-container">
    <el-row>
      <el-col :span="6">      <div class="block">
        <span class="demonstration" />
        <el-date-picker
          v-model="query.month"
          type="date"
          value-format="yyyy-MM-dd"
          placeholder="选择排期时间"
        />
      </div></el-col>
      <el-col :span="4"><el-button type="primary" @click="doSearch">查询</el-button></el-col>
    </el-row>

    <el-table
      :data="adTimeList"
      stripe
      style="width: 100%"
      @selection-change="handleSelectionChange($event)"
    >
      <el-table-column type="selection" width="60" />
      <el-table-column label="日期" width="120">
        <template slot-scope="scope">
          <div>
            {{ scope.row.date }}
          </div>
        </template>
      </el-table-column>
      <el-table-column label="时间选项">
        <template slot-scope="scope">
          <div class="t_h">
            <div v-for="item in hours" :key="item" :class="getBgColor(item,scope)" @click="actionTime(item,scope)">
              {{ item }}
            </div>
          </div>
        </template>
      </el-table-column>
    </el-table>
    <div>
      <el-button type="primary" @click="doSubAdTime">提交</el-button>
    </div>
  </div>

</template>

<script>
import { getAdTime, subAdTime } from '@/api/ad_position_time'
import _ from 'lodash'
import { Message } from 'element-ui'
export default {
  name: 'Ts',
  data() {
    return {
      ad_position_id: 0,
      hours: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23],
      adTimeList: [],
      query: {
        'ad_position_id': 0,
        'month': ''
      }
    }
  },
  created() {
    this.ad_position_id = 1
    this.query.ad_position_id = this.ad_position_id
    this.query.month = new Date()
    this.getShowAdTime()
  },
  methods: {
    doSearch() {
      this.getShowAdTime()
    },
    async  doSubAdTime() {
      const postData = {
        'ad_position_id': this.ad_position_id,
        'dates': this.adTimeList
      }
      const res = await subAdTime(postData)
      Message({
        // message: res.message || 'Error',
        message: res.msg || 'Error',
        type: 'info',
        duration: 5 * 1000
      })
      this.getShowAdTime()
    },
    actionTime(hour, obj) {
      // 存在
      if (this.adTimeList[obj.$index].hours.indexOf(hour) > -1) {
        this.adTimeList[obj.$index].hours = _.remove(this.adTimeList[obj.$index].hours, function(n) {
          return hour !== n
        })
      } else {
        // 不存在
        this.adTimeList[obj.$index].hours.push(hour)
      }
    },
    getBgColor(index, obj) {
      const divClass = {
        'bg_blue': false
      }
      if (obj.row.hours.indexOf(index) > -1) {
        divClass.bg_blue = true
      }
      return divClass
    },
    handleSelectionChange(val) {
      for (var i = 0; i < val.length; i++) {
        val[i].hours = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23]
      }
    },
    async getShowAdTime() {
      const res = await getAdTime(this.query)
      this.adTimeList = res.data.items
    }
  }
}
</script>

<style scoped>
.t_h {
  display: flex;

}

.t_h div {
  color: #000000;
  width: 50px;
  height: 30px;
  line-height: 30px;
  text-align: center;
  border: 1px solid #dfe1e2;
  margin: 2px;
}

.bg_blue {
  background-color: #1163fe;
}
</style>
