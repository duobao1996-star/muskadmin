<template>
  <div style="padding: 10px">
    <el-row>
      <el-button type="success" @click="dialogVisible = true">添加</el-button>
    </el-row>
    <template>
      <el-table
        :data="tableData"
        style="width: 100%"
      >
        <el-table-column
          prop="name"
          label="广告名称"
          width="180"
        />
        <el-table-column
          prop="typeName"
          label="广告类型"
        />
        <el-table-column
          label="上游"
          width="180"
        >
          <template slot-scope="scope">
            <el-tag size="medium">{{ scope.row.up }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column
          prop="ios_link"
          label="ios"
        />
        <el-table-column
          prop="az_link"
          label="安卓"
        />
        <el-table-column
          prop="price"
          label="出价"
        />

        <el-table-column label="操作">
          <template slot-scope="scope">
            <el-button
              size="mini"
              @click="handleEdit(scope.$index, scope.row)"
            >编辑</el-button>
            <el-button
              size="mini"
              type="danger"
              @click="handleDelete(scope.$index, scope.row)"
            >删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-dialog
        title="添加广告"
        :visible.sync="dialogVisible"
        width="30%"
        :before-close="handleClose"
      >
        <el-form ref="form" :model="form" label-width="80px">
          <el-form-item label="名称">
            <el-input v-model="form.name" />
          </el-form-item>
          <el-form-item label="上游">
            <el-input v-model="form.name" />
          </el-form-item>
          <el-form-item label="广告类型">
            <el-select v-model="form.region" placeholder="广告类型">
              <el-option label="信息流" value="shanghai" />
              <el-option label="贴片" value="beijing" />
            </el-select>
          </el-form-item>
          <el-form-item label="出价">
            <el-input v-model="form.name" />
          </el-form-item>
          <el-form-item label="时间">
            <el-col :span="11">
              <el-date-picker v-model="form.date1" type="date" placeholder="选择日期" style="width: 100%;" />
            </el-col>
            <el-col class="line" :span="2">-</el-col>
            <el-col :span="11">
              <el-time-picker v-model="form.date2" placeholder="选择时间" style="width: 100%;" />
            </el-col>
          </el-form-item>

          <el-form-item>
            <el-button type="primary" @click="onSubmit">立即创建</el-button>
            <el-button>取消</el-button>
          </el-form-item>
        </el-form>
        <el-button @click="dialogVisible = false">取 消</el-button>
        <el-button type="primary" @click="dialogVisible = false">确 定</el-button>
      </el-dialog>
    </template>
  </div>
</template>

<script>
export default {
  name: 'Jd',
  data() {
    return {
      form: {
        name: '',
        region: '',
        date1: '',
        date2: '',
        delivery: false,
        type: [],
        resource: '',
        desc: ''
      },
      dialogVisible: false,
      tableData: [
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        },
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        },
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        },
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        },
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        },
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        },
        {
          name: '地瓜计划1',
          typeName: '贴片',
          up: '百度',
          ios_link: 'https://nodejs.org/',
          az_link: 'https://nodejs.org/',
          price: '3.5'
        }
      ]
    }
  },
  methods: {
    handleEdit(index, row) {
      console.log(index, row)
    },
    handleDelete(index, row) {
      console.log(index, row)
    },
    handleClose(done) {
      this.$confirm('确认关闭？')
        .then(_ => {
          done()
        })
        .catch(_ => {})
    }
  }
}
</script>

<style scoped>

</style>
