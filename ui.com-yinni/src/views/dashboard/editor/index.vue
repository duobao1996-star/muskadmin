<template>
  <div class="app-container">
    <h1>文档：</h1>
    <a href="https://api.maomob.com/fujian/index.html" target="_blank">https://api.maomob.com/fujian/index.html</a>
    <hr>

    <!--    <div class="clearfix">-->
    <!--      <pan-thumb :image="avatar" style="float: left">-->
    <!--        当前余额：￥1000-->
    <!--      </pan-thumb>-->
    <!--      <div class="info-container">-->
    <!--        <h3 class="display_name">{{ name }}</h3>-->
    <!--        <div>熊猫移动，合作共赢</div>-->
    <!--      </div>-->
    <!--    </div>-->
    <!--    <el-row class="card_section">-->
    <!--      <el-col :span="5" class="el-col">-->
    <!--        <el-card class="box-card">-->
    <!--          <div slot="header" class="clearfix">-->
    <!--            <span>每日数据</span>-->
    <!--          </div>-->
    <!--        </el-card>-->
    <!--      </el-col>-->
    <!--      <el-col :span="5" class="el-col">-->
    <!--        <el-card class="box-card">-->
    <!--          <div slot="header" class="clearfix">-->
    <!--            <span>专属客服</span>-->
    <!--          </div>-->
    <!--        </el-card>-->
    <!--      </el-col>-->
    <!--      <el-col :span="5" class="el-col">-->
    <!--        <el-card class="box-card">-->
    <!--          <div slot="header" class="clearfix">-->
    <!--            <span>技术专区</span>-->
    <!--          </div>-->
    <!--        </el-card>-->
    <!--      </el-col>-->
    <!--      <el-col :span="5" class="el-col">-->
    <!--        <el-card class="box-card">-->
    <!--          <div slot="header" class="clearfix">-->
    <!--            <span>常见问题</span>-->
    <!--          </div>-->
    <!--        </el-card>-->
    <!--      </el-col>-->
    <!--    </el-row>-->
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import PanThumb from '@/components/PanThumb'
import GithubCorner from '@/components/GithubCorner'

export default {
  name: 'DashboardEditor',
  // eslint-disable-next-line vue/no-unused-components
  components: { PanThumb, GithubCorner },
  data() {
    return {
      emptyGif: 'https://wpimg.wallstcn.com/0e03b7da-db9e-4819-ba10-9016ddfdaed3'
    }
  },
  computed: {
    ...mapGetters([
      'name',
      'avatar',
      'roles'
    ])
  }
}
</script>

<style lang="scss" scoped>
.card_section {
  margin-top: 10px;
}

.el-col {
  margin-left: 20px;
}

.emptyGif {
  display: block;
  width: 45%;
  margin: 0 auto;
}

.dashboard-editor-container {
  background-color: #e3e3e3;
  min-height: 100vh;
  padding: 50px 60px 0;

  .pan-info-roles {
    font-size: 12px;
    font-weight: 700;
    color: #333;
    display: block;
  }

  .info-container {
    position: relative;
    margin-left: 190px;
    height: 150px;
    line-height: 200px;

    .display_name {
      font-size: 48px;
      line-height: 48px;
      color: #212121;
      position: absolute;
      top: 25px;
    }
  }
}
</style>
