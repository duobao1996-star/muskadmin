<template>
  <el-dialog
    top="5vh"
    title="群发消息"
    :append-to-body="true"
    :close-on-press-escape="false"
    :close-on-click-modal="false"
    :visible.sync="dialogMoneyVisible"
    width="80%"
  >

    <div>
      <el-radio v-model="form.imgUrl" label="">
        仅文字
      </el-radio>
      <el-radio v-for="(item, index) in tg_img_list" :key="index" v-model="form.imgUrl" :label="item">
        <el-image
          style="height: 100px"
          :src="item"
          :preview-src-list="tg_img_list"
        />
      </el-radio>
    </div>
    <el-form :model="form">
      <el-form-item label="内容">
        <el-input v-model="form.content" type="textarea" :rows="5" />
      </el-form-item>

      <el-form-item label="群选择">
        <template>
          <el-checkbox v-model="checkAll" :indeterminate="isIndeterminate" @change="handleCheckAllChange">全选
          </el-checkbox>
          <div style="margin: 10px 0;" />
          <el-checkbox-group v-model="form.id" @change="handleCheckedCitiesChange">
            <el-checkbox v-for="mch in tg_chat" :key="mch.id" :label="mch.id" border size="medium">
              <span class="mch_name">{{ mch.chat_title }}[{{ mch.mch_id }}]</span></el-checkbox>
          </el-checkbox-group>
        </template>
      </el-form-item>
      <el-form-item label="管理员密码">
        <el-input v-model="form.password" autocomplete="off" show-password />
      </el-form-item>
    </el-form>

    <div slot="footer" class="dialog-footer">
      <el-button @click="dialogMoneyVisible = false">取 消</el-button>
      <el-button type="primary" @click="doMessageSend()">确 定</el-button>
    </div>
  </el-dialog>

</template>

<script>

import { Message } from 'element-ui'
import { MessageSend } from '@/api/tgbot'
import { fetchList as fetchConfig } from '@/api/config'

export default {
  name: 'Money',
  data() {
    return {
      activeName: 'first',
      checkAll: false,
      checkedCities: [],
      tg_img_list: [],
      mch_list: [],
      tg_chat: [],
      isIndeterminate: true,
      checkedCount: 0,

      id: 0,
      dialogMoneyVisible: false,
      form: {
        'imgUrl': '',
        'content': '',
        'password': '',
        'id': []
      }
    }
  },
  mounted() {
    this.getConfig()
  },
  methods: {
    handleClick(tab, event) {
      console.log(tab, event)
    },
    async getConfig() {
      const res = await fetchConfig()
      this.mch_list = res.data.mch_list
      this.tg_chat = res.data.tg_chat
      this.tg_img_list = res.data.tg_img_list
      console.log(this.mch_list)
    },

    handleCheckAllChange(val) {
      console.log(this.form.id)
      if (val) {
        this.form.id = []
        for (let i = 0; i < this.tg_chat.length; i++) {
          this.form.id.push(this.tg_chat[i].id)
        }
      } else {
        this.form.id = []
      }

      this.isIndeterminate = false
    },
    handleCheckedCitiesChange(value) {
      const checkedCount = value.length
      this.checkAll = checkedCount === this.tg_chat.length
      this.isIndeterminate = checkedCount > 0 && checkedCount < this.tg_chat.length
    },
    async doMessageSend() {
      if (this.form.id.length <= 0) {
        this.$message('请选择要发送消息的群组')
        return false
      }

      const res = await MessageSend(this.form)
      console.log(res)
      const option = {
        message: res.msg,
        type: 'success',
        duration: 5 * 1000
      }
      if (res.code !== 200) {
        option.type = 'error'
      } else {
        this.dialogMoneyVisible = false
      }
      Message(option)
      this.$emit('actionSuccess', 1)
    }
  }
}
</script>
<style scoped>

.mch_name {
  display: inline-block;
  max-width: 180px;
  min-width: 180px;

  white-space: nowrap; /* 禁止换行 */
  overflow: hidden; /* 隐藏超出的部分 */
  text-overflow: ellipsis;

}

::v-deep .el-checkbox {
  margin-left: 10px;
  margin-bottom: 5px;
  //background: red;
}

</style>
