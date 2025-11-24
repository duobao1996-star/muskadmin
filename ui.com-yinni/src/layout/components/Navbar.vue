<template>
  <div class="navbar">
    <hamburger id="hamburger-container" :is-active="sidebar.opened" class="hamburger-container" @toggleClick="toggleSideBar" />

    <breadcrumb id="breadcrumb-container" class="breadcrumb-container" />

    <div class="right-menu">
      <template v-if="device!=='mobile'">
        <el-tooltip content="时区设置" effect="dark" placement="bottom">
          <timezone-selector class="right-menu-item hover-effect" />
        </el-tooltip>

        <search id="header-search" class="right-menu-item" />

        <error-log class="errLog-container right-menu-item hover-effect" />

        <screenfull id="screenfull" class="right-menu-item hover-effect" />

        <el-tooltip content="Global Size" effect="dark" placement="bottom">
          <size-select id="size-select" class="right-menu-item hover-effect" />
        </el-tooltip>

      </template>

      <!-- 用户信息显示 -->
      <el-dropdown class="user-info-container right-menu-item hover-effect" trigger="click">
        <div class="user-info-wrapper">
          <div class="user-avatar">
            <img v-if="avatar" :src="avatar+'?imageView2/1/w/80/h/80'" class="avatar-img">
            <div v-else class="default-avatar">用户</div>
          </div>
          <div class="user-info">
            <div class="user-name">{{ name || '未知用户' }}</div>
            <div class="user-roles" v-if="roles.length > 0">
              <el-tag size="mini" type="info">{{ rolesText }}</el-tag>
              <span v-if="windowCount > 1" class="window-count">{{ windowCount }}窗口</span>
              <i class="el-icon-caret-bottom" />
            </div>
          </div>
        </div>
        <el-dropdown-menu slot="dropdown">
<!--          <router-link to="/profile/index">-->
<!--            <el-dropdown-item>Profile</el-dropdown-item>-->
<!--          </router-link>-->
<!--          <router-link to="/">-->
<!--            <el-dropdown-item>Dashboard</el-dropdown-item>-->
<!--          </router-link>-->
<!--          <a target="_blank" href="https://github.com/PanJiaChen/vue-element-admin/">-->
<!--            <el-dropdown-item>Github</el-dropdown-item>-->
<!--          </a>-->
<!--          <a target="_blank" href="https://panjiachen.github.io/vue-element-admin-site/#/">-->
<!--            <el-dropdown-item>Docs</el-dropdown-item>-->
<!--          </a>-->
          <el-dropdown-item divided @click.native="logout">
            <span style="display:block;">退出</span>
          </el-dropdown-item>
        </el-dropdown-menu>
      </el-dropdown>
    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import Breadcrumb from '@/components/Breadcrumb'
import Hamburger from '@/components/Hamburger'
import ErrorLog from '@/components/ErrorLog'
import Screenfull from '@/components/Screenfull'
import SizeSelect from '@/components/SizeSelect'
import Search from '@/components/HeaderSearch'
import TimezoneSelector from '@/components/TimezoneSelector'

export default {
  components: {
    Breadcrumb,
    Hamburger,
    ErrorLog,
    Screenfull,
    SizeSelect,
    Search,
    TimezoneSelector
  },
  computed: {
    ...mapGetters([
      'sidebar',
      'avatar',
      'device',
      'name',
      'roles'
    ]),
    // 格式化角色显示
    rolesText() {
      if (!this.roles || this.roles.length === 0) {
        return '无角色'
      }
      return this.roles.join(', ')
    },
    // 窗口数量
    windowCount() {
      return this.$store.state.user.windowCount || 1
    }
  },
  mounted() {
    // 调试信息
    console.log('Navbar组件挂载时的Vuex数据:', {
      name: this.name,
      avatar: this.avatar,
      roles: this.roles,
      token: this.$store.getters.token
    })
  },
  watch: {
    // 监听Vuex store变化
    '$store.state.user': {
      handler(newVal) {
        console.log('Vuex user state变化:', newVal)
      },
      deep: true
    }
  },
  methods: {
    toggleSideBar() {
      this.$store.dispatch('app/toggleSideBar')
    },
    async logout() {
      await this.$store.dispatch('user/logout')
      this.$router.push(`/login?redirect=${this.$route.fullPath}`)
    }
  }
}
</script>

<style lang="scss" scoped>
.navbar {
  height: 50px;
  overflow: hidden;
  position: relative;
  background: #fff;
  box-shadow: 0 1px 4px rgba(0,21,41,.08);

  .hamburger-container {
    line-height: 46px;
    height: 100%;
    float: left;
    cursor: pointer;
    transition: background .3s;
    -webkit-tap-highlight-color:transparent;

    &:hover {
      background: rgba(0, 0, 0, .025)
    }
  }

  .breadcrumb-container {
    float: left;
  }

  .errLog-container {
    display: inline-block;
    vertical-align: top;
  }

  .right-menu {
    float: right;
    height: 100%;
    line-height: 50px;

    &:focus {
      outline: none;
    }

    .right-menu-item {
      display: inline-block;
      padding: 0 8px;
      height: 100%;
      font-size: 18px;
      color: #5a5e66;
      vertical-align: text-bottom;

      &.hover-effect {
        cursor: pointer;
        transition: background .3s;

        &:hover {
          background: rgba(0, 0, 0, .025)
        }
      }
    }

    .user-info-container {
      margin-right: 0;
      padding: 0 20px 0 12px;
      height: 100%;
      display: inline-block;
      vertical-align: top;
      line-height: 50px;
      background: rgba(0, 0, 0, 0.02);
      border-radius: 6px 0 0 6px;
      transition: all 0.3s ease;
      
      &:hover {
        background: rgba(0, 0, 0, 0.05);
      }
      
      .user-info-wrapper {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        height: 100%;
        padding: 8px 0;
      }
      
      .user-avatar {
        flex-shrink: 0;
        margin-top: 2px;
        
        .avatar-img {
          width: 36px;
          height: 36px;
          border-radius: 50%;
          object-fit: cover;
          border: 2px solid #e4e7ed;
          transition: all 0.3s ease;
        }
        
        .default-avatar {
          width: 36px;
          height: 36px;
          border-radius: 50%;
          background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          color: white;
          display: flex;
          align-items: center;
          justify-content: center;
          font-size: 14px;
          font-weight: 600;
          border: 2px solid #e4e7ed;
        }
      }
      
      .user-info {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
        line-height: 1.2;
        
        .user-name {
          font-size: 14px;
          font-weight: 600;
          color: #2c3e50;
          white-space: nowrap;
          max-width: 120px;
          overflow: hidden;
          text-overflow: ellipsis;
          margin-bottom: 4px;
          line-height: 1.2;
        }
        
        .user-roles {
          display: flex;
          align-items: center;
          gap: 4px;
          line-height: 1.2;
          
          .el-tag {
            font-size: 10px;
            height: 18px;
            line-height: 16px;
            padding: 0 6px;
            border-radius: 9px;
          }
          
          .el-icon-caret-bottom {
            font-size: 12px;
            color: #909399;
            transition: all 0.3s ease;
          }
          
          .window-count {
            font-size: 10px;
            color: #67c23a;
            background: #f0f9ff;
            padding: 1px 4px;
            border-radius: 2px;
            margin-left: 4px;
            border: 1px solid #b3d8ff;
          }
        }
      }
      
      &:hover .el-icon-caret-bottom {
        color: #409eff;
      }
    }
    
    .debug-info {
      margin-right: 20px;
      padding: 0 8px;
      height: 100%;
      display: flex;
      align-items: center;
      
      .debug-text {
        font-size: 12px;
        color: #f56c6c;
        background: #fef0f0;
        padding: 2px 6px;
        border-radius: 3px;
        border: 1px solid #fbc4c4;
      }
    }

  }
}
</style>
