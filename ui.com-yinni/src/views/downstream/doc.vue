<template>
  <el-drawer
    title="对接"
    :visible.sync="dialogdocVisible"
    direction="rtl"
  >
    <div class="warp">
      <el-form :model="form">
        <el-input :value="form.key" style="width: 400px" show-password>
          <template slot="append">
            <div v-if="roles.includes('mch')" :data-key="form.key" @click="handleCopy">复制</div>
          </template>
        </el-input>
      </el-form>
      <br>
      <br>
      <div slot="footer" class="dialog-footer">
        <el-button @click="dialogdocVisible = false">取 消</el-button>
      </div>
    </div>

  </el-drawer>
</template>

<script>

import clip from '@/utils/clipboard'
import { mapGetters } from 'vuex'

export default {
  name: 'Doc',
  data() {
    return {
      id: 0,
      dialogdocVisible: false,
      form: {
        'id': '',
        'password': '',
        'remark': '',
        'money': 0
      }
    }
  },
  computed: {
    ...mapGetters([
      'roles'
    ])
  },
  methods: {
    maskString(str, start, length) {
      return str.slice(0, start) + '*'.repeat(length) + str.slice(start + length)
    },
    handleCopy(event) {
      console.log(event)
      clip(event.target.dataset.key, event)
    }
  }
}
</script>
<style scoped>
.warp{
  padding: 10px;
  box-sizing: border-box;
}

</style>
