<template>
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
        <template v-for="item in localizedNavItems" :key="item.url">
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
          ⚙️ {{ t('nav.admin') }}
        </a>

        <LangSwitcher />

        <NuxtLink to="/bao-gia" class="btn-primary">{{ t('common.get_quote') }}</NuxtLink>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import LangSwitcher from './LangSwitcher.vue'

const { adminUrl } = useNavigation()
const { t } = useI18n()

const localizedNavItems = computed(() => [
  { title: t('nav.home'), url: '/' },
  { title: t('nav.about'), url: '/gioi-thieu' },
  { title: t('nav.services'), url: '/danh-muc-dich-vu' },
  { title: t('nav.products'), url: '/danh-muc-san-pham' },
  { title: t('nav.projects'), url: '/du-an' },
  { title: t('nav.news'), url: '/bai-viet' },
  { title: t('nav.contact'), url: '/lien-he' },
])
</script>

<style scoped>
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
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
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
  gap: 18px;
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
  white-space: nowrap;
}

.btn-primary:hover {
  background: #b45309;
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
}
</style>
