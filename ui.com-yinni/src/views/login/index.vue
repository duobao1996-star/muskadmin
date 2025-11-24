<template>

  <div class="login-container">
    <vue-particles
      color="#409EFF"
      :particle-opacity="0.7"
      :particles-number="60"
      shape-type="circle"
      :particle-size="6"
      lines-color="#409EFF"
      :lines-width="1"
      :line-linked="true"
      :line-opacity="0.4"
      :lines-distance="150"
      :move-speed="3"
      :hover-effect="true"
      hover-mode="grab"
      :click-effect="true"
      click-mode="push"
    />
    <el-form
      ref="loginForm"
      :model="loginForm"
      :rules="loginRules"
      class="login-form"
      autocomplete="on"
      label-position="left"
    >

      <div class="title-container">
        <h3 class="title">Musk</h3>
      </div>

      <el-form-item prop="username">
        <span class="svg-container">
          <svg-icon icon-class="user" />
        </span>
        <el-input
          ref="username"
          v-model="loginForm.username"
          placeholder="Username"
          name="username"
          type="text"
          tabindex="1"
          autocomplete="on"
        />
      </el-form-item>

      <el-tooltip v-model="capsTooltip" content="Caps lock is On" placement="right" manual>
        <el-form-item prop="password">
          <span class="svg-container">
            <svg-icon icon-class="password" />
          </span>
          <el-input
            :key="passwordType"
            ref="password"
            v-model="loginForm.password"
            :type="passwordType"
            placeholder="Password"
            name="password"
            tabindex="2"
            autocomplete="on"
            @keyup.native="checkCapslock"
            @blur="capsTooltip = false"
            @keyup.enter.native="handleLogin"
          />
          <span class="show-pwd" @click="showPwd">
            <svg-icon :icon-class="passwordType === 'password' ? 'eye' : 'eye-open'" />
          </span>
        </el-form-item>
      </el-tooltip>
      <el-form-item prop="google_code">
        <span class="svg-container">
          <svg-icon icon-class="password" />
        </span>
        <el-input
          ref="google_code"
          v-model="loginForm.google_code"
          placeholder="谷歌验证码（如已绑定则必填）"
          name="google_code"
          type="text"
          tabindex="3"
          autocomplete="on"
        />
      </el-form-item>

      <el-button
        :loading="loading"
        type="primary"
        style="width:100%;margin-bottom:30px;"
        @click.native.prevent="handleLogin"
      >登录
      </el-button>
    </el-form>
  </div>
</template>

<script>
import SocialSign from './components/SocialSignin'
import { validUsername } from '@/utils/validate'

export default {
  name: 'Login',
  // eslint-disable-next-line vue/no-unused-components
  components: { SocialSign },
  data() {
    const validateUsername = (rule, value, callback) => {
      if (!validUsername(value)) {
        callback(new Error('请输入账号'))
      } else {
        callback()
      }
    }
    const validatePassword = (rule, value, callback) => {
      if (value.length < 6) {
        callback(new Error('请输入正确的密码'))
      } else {
        callback()
      }
    }
    return {
      loginForm: {
        domain: '',
        username: '',
        password: '',
        google_code: ''
      },
      loginRules: {
        username: [{ required: true, trigger: 'blur', validator: validateUsername }],
        password: [{ required: true, trigger: 'blur', validator: validatePassword }]
      },
      passwordType: 'password',
      capsTooltip: false,
      loading: false,
      showDialog: false,
      redirect: undefined,
      otherQuery: {}
    }
  },
  watch: {
    $route: {
      handler: function(route) {
        const query = route.query
        if (query) {
          this.redirect = query.redirect
          this.otherQuery = this.getOtherQuery(query)
        }
      },
      immediate: true
    }
  },
  created() {
    // 页面创建时强制清除所有用户状态
    console.log('登录页面创建，清除用户状态')
    this.clearUserState()
    // window.addEventListener('storage', this.afterQRScan)
  },
  mounted() {
    if (this.loginForm.username === '') {
      this.$refs.username.focus()
    } else if (this.loginForm.password === '') {
      this.$refs.password.focus()
    }
    this.loginForm.domain = window.location.hostname

  },
  destroyed() {
    // window.removeEventListener('storage', this.afterQRScan)
  },
  methods: {
    checkCapslock(e) {
      const { key } = e
      this.capsTooltip = key && key.length === 1 && (key >= 'A' && key <= 'Z')
    },
    showPwd() {
      if (this.passwordType === 'password') {
        this.passwordType = ''
      } else {
        this.passwordType = 'password'
      }
      this.$nextTick(() => {
        this.$refs.password.focus()
      })
    },
    handleLogin() {
      this.$refs.loginForm.validate(valid => {
        if (valid) {
          this.loading = true
          
          // 开始性能监控
          const loginMonitor = this.$options.performanceMonitor?.monitorLoginPerformance()
          
          this.$store.dispatch('user/login', this.loginForm)
            .then(() => {
              // 预加载用户信息和路由
              this.preloadUserData()
                .then(() => {
                  // this.$router.push({ path: this.redirect || '/', query: this.otherQuery })
                  this.$router.push({ path: '/', query: this.otherQuery })
                  this.loading = false
                  
                  // 结束性能监控
                  if (loginMonitor) {
                    loginMonitor.end()
                  }
                })
                .catch(() => {
                  // 即使预加载失败也继续跳转
                  this.$router.push({ path: '/', query: this.otherQuery })
                  this.loading = false
                  
                  // 结束性能监控
                  if (loginMonitor) {
                    loginMonitor.end()
                  }
                })
            })
            .catch(() => {
              this.loading = false
            })
        } else {
          console.log('error submit!!')
          return false
        }
      })
    },
    
    // 预加载用户数据和路由
    async preloadUserData() {
      try {
        console.log('开始预加载用户数据...')
        
        // 并行预加载用户信息和路由
        const [userInfo] = await Promise.all([
          this.$store.dispatch('user/getInfo'),
          // 预加载关键路由组件
          this.preloadCriticalComponents(),
        ])
        
        console.log('用户数据预加载完成:', userInfo)
        
        // 预生成路由（如果需要的话）
        if (userInfo.roles && userInfo.roles.length > 0) {
          const accessRoutes = await this.$store.dispatch('permission/generateRoutes', userInfo.roles)
          // 立即添加路由到 Vue Router，避免首次点击菜单时白屏
          this.$router.addRoutes(accessRoutes)
          console.log('路由预生成并添加完成')
        }
        
        return userInfo
      } catch (error) {
        console.warn('预加载用户数据失败:', error)
        throw error
      }
    },
    
    // 预加载关键组件
    async preloadCriticalComponents() {
      try {
        // 预加载首页组件
        await import('@/views/dashboard/index')
        console.log('首页组件预加载完成')
        
        // 预加载布局组件
        await import('@/layout')
        console.log('布局组件预加载完成')
        
        return true
      } catch (error) {
        console.warn('预加载组件失败:', error)
        return false
      }
    },
    getOtherQuery(query) {
      return Object.keys(query).reduce((acc, cur) => {
        if (cur !== 'redirect') {
          acc[cur] = query[cur]
        }
        return acc
      }, {})
    },
    // 清除用户状态
    clearUserState() {
      try {
        console.log('清除Vuex用户状态')
        this.$store.dispatch('user/resetToken')
        this.$store.commit('user/SET_NAME', '')
        this.$store.commit('user/SET_AVATAR', '')
        this.$store.commit('user/SET_INTRODUCTION', '')
        this.$store.commit('user/SET_ROLES', [])
        console.log('Vuex状态清除完成')
      } catch (error) {
        console.error('清除Vuex状态失败:', error)
      }
    }
    // afterQRScan() {
    //   if (e.key === 'x-admin-oauth-code') {
    //     const code = getQueryObject(e.newValue)
    //     const codeMap = {
    //       wechat: 'code',
    //       tencent: 'code'
    //     }
    //     const type = codeMap[this.auth_type]
    //     const codeName = code[type]
    //     if (codeName) {
    //       this.$store.dispatch('LoginByThirdparty', codeName).then(() => {
    //         this.$router.push({ path: this.redirect || '/' })
    //       })
    //     } else {
    //       alert('第三方登录失败')
    //     }
    //   }
    // }
  }
}
</script>

<style lang="scss">
/* 修复input 背景不协调 和光标变色 */
/* Detail see https://github.com/PanJiaChen/vue-element-admin/pull/927 */

$bg: #283443;
$light_gray: #fff;
$cursor: #fff;

@supports (-webkit-mask: none) and (not (cater-color: $cursor)) {
  .login-container .el-input input {
    color: $cursor;
  }
}

/* reset element-ui css */
.login-container {
  .el-input {
    display: inline-block;
    height: 47px;
    width: 85%;

    input {
      background: transparent;
      border: 0;
      -webkit-appearance: none;
      border-radius: 0;
      padding: 12px 5px 12px 15px;
      color: $light_gray;
      height: 47px;
      caret-color: $cursor;

      &:-webkit-autofill {
        box-shadow: 0 0 0 1000px $bg inset !important;
        -webkit-text-fill-color: $cursor !important;
      }
    }
  }

  .el-form-item {
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(0, 0, 0, 0.1);
    border-radius: 5px;
    color: #454545;
  }
}
</style>

<style lang="scss" scoped>
$bg: #2d3a4b;
$dark_gray: #889aa4;
$light_gray: #eee;

#particles-js {
  width: 100%;
  height: calc(100% - 100px);
  position: absolute;
}

.login-container {
  min-height: 100%;
  width: 100%;
  background-color: $bg;
  overflow: hidden;

  .login-form {
    position: relative;
    width: 520px;
    max-width: 100%;
    padding: 160px 35px 0;
    margin: 0 auto;
    overflow: hidden;
  }

  .tips {
    font-size: 14px;
    color: #fff;
    margin-bottom: 10px;

    span {
      &:first-of-type {
        margin-right: 16px;
      }
    }
  }

  .svg-container {
    padding: 6px 5px 6px 15px;
    color: $dark_gray;
    vertical-align: middle;
    width: 30px;
    display: inline-block;
  }

  .title-container {
    position: relative;

    .title {
      font-size: 26px;
      color: $light_gray;
      margin: 0 auto 40px auto;
      text-align: center;
      font-weight: bold;
    }
  }

  .show-pwd {
    position: absolute;
    right: 10px;
    top: 7px;
    font-size: 16px;
    color: $dark_gray;
    cursor: pointer;
    user-select: none;
  }

  .thirdparty-button {
    position: absolute;
    right: 0;
    bottom: 6px;
  }

  @media only screen and (max-width: 470px) {
    .thirdparty-button {
      display: none;
    }
  }
}
</style>
