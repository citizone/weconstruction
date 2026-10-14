<template>
  <div class="we-app">
    <!-- Header Toàn Hệ Thống -->
    <header class="header">
      <div class="container nav-container">
        <NuxtLink to="/" class="brand-link">
          <div class="brand">
            <div class="logo-mark">WE</div>
            <div class="brand-text">
              <span class="title">WE CONSTRUCTION</span>
              <span class="subtitle">Architecture & Building</span>
            </div>
          </div>
        </NuxtLink>

        <nav class="nav-links">
          <template v-for="item in navItems" :key="item.id || item.url">
            <NuxtLink
              v-if="item.url && !item.url.startsWith('http') && !item.url.startsWith('#')"
              :to="item.url"
              class="nav-item"
              active-class="nav-active"
            >
              {{ item.title }}
            </NuxtLink>
            <a
              v-else
              :href="item.url"
              class="nav-item"
              :target="item.target || (item.url.startsWith('http') ? '_blank' : '_self')"
            >
              {{ item.title }}
            </a>
          </template>

          <a
            v-if="adminUrl"
            :href="adminUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="nav-item nav-admin-link"
            title="Đến trang quản trị CMS"
          >
            ⚙️ Quản Trị
          </a>
          <NuxtLink to="/bao-gia" class="btn-primary">Nhận Báo Giá</NuxtLink>
        </nav>
      </div>
    </header>

    <!-- Trang Nội Dung Chính Theo Route -->
    <main class="main-content">
      <NuxtPage />
    </main>

    <!-- Footer Toàn Hệ Thống -->
    <footer class="footer">
      <div class="container footer-content">
        <div>
          <div class="logo-mark small">WE</div>
          <p class="footer-copy">© 2026 WE Construction. Nền tảng xây dựng chuẩn Headless (Nuxt 3/4 + Laravel Botble RESTful API).</p>
        </div>
        <div class="footer-links">
          <span>Backend: Laravel Botble RESTful API</span>
          <span>•</span>
          <span>Frontend: Nuxt SSR</span>
          <span>•</span>
          <a v-if="adminUrl" :href="adminUrl" target="_blank" rel="noopener noreferrer" class="admin-footer-link">
            Truy Cập Quản Trị CMS &rarr;
          </a>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useNavigation } from '~/composables/useNavigation'

const { adminUrl, navItems, fetchNavigation } = useNavigation()

onMounted(() => {
  fetchNavigation()
})
</script>

<style>
/* Global CSS Resets & Design System */
:root {
  --primary: #d97706;
  --primary-hover: #b45309;
  --dark: #0f172a;
  --gray: #64748b;
  --light: #f8fafc;
  --border: #e2e8f0;
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  color: #1e293b;
  background-color: #ffffff;
  line-height: 1.5;
}

.we-app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.main-content {
  flex: 1;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
}

/* Header & Nav */
.header {
  border-bottom: 1px solid #e2e8f0;
  position: sticky;
  top: 0;
  background: rgba(255, 255, 255, 0.96);
  backdrop-filter: blur(10px);
  z-index: 100;
}

.nav-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  height: 76px;
}

.brand-link {
  text-decoration: none;
  color: inherit;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-mark {
  background: #d97706;
  color: #fff;
  font-weight: 800;
  font-size: 20px;
  width: 44px;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  letter-spacing: -1px;
}

.logo-mark.small {
  width: 32px;
  height: 32px;
  font-size: 14px;
  margin-bottom: 8px;
}

.brand-text .title {
  display: block;
  font-weight: 800;
  font-size: 16px;
  letter-spacing: 0.5px;
  color: #0f172a;
}

.brand-text .subtitle {
  display: block;
  font-size: 11px;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.nav-item {
  text-decoration: none;
  color: #475569;
  font-weight: 500;
  font-size: 14px;
  transition: color 0.2s;
  padding: 4px 6px;
}

.nav-item:hover,
.nav-item.nav-active {
  color: #d97706;
  font-weight: 600;
}

.nav-admin-link {
  color: #d97706 !important;
  font-weight: 600;
}

.btn-primary {
  background: #d97706;
  color: #fff;
  padding: 8px 18px;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 600;
  font-size: 14px;
  transition: background 0.2s;
}

.btn-primary:hover {
  background: #b45309;
}

/* Footer */
.footer {
  background: #0f172a;
  color: #94a3b8;
  padding: 48px 0 32px;
  border-top: 1px solid #1e293b;
  margin-top: auto;
}

.footer-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.footer-copy {
  font-size: 13px;
  color: #64748b;
}

.footer-links {
  display: flex;
  gap: 12px;
  font-size: 13px;
  color: #94a3b8;
  flex-wrap: wrap;
}

.admin-footer-link {
  color: #fbbf24;
  text-decoration: none;
  font-weight: 600;
}

.admin-footer-link:hover {
  text-decoration: underline;
}

@media (max-width: 900px) {
  .nav-links {
    gap: 12px;
  }
}

@media (max-width: 768px) {
  .nav-container {
    height: auto;
    padding: 16px 20px;
    flex-direction: column;
    gap: 16px;
  }
  .nav-links {
    justify-content: center;
  }
}
</style>
