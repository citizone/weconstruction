<template>
  <header class="header">
    <div class="container nav-container">
      <NuxtLink to="/" class="brand-link" @click="closeMobileMenu">
        <div class="brand">
          <div class="logo-mark">WE</div>
          <div class="brand-text">
            <span class="title">WE CONSTRUCTION</span>
            <span class="subtitle">Architecture & Building</span>
          </div>
        </div>
      </NuxtLink>

      <!-- Nút Hamburger Menu cho Mobile / Tablet -->
      <button
        class="mobile-toggle"
        :class="{ 'is-active': isMobileMenuOpen }"
        aria-label="Toggle navigation"
        @click="toggleMobileMenu"
      >
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
      </button>

      <nav class="nav-links" :class="{ 'nav-open': isMobileMenuOpen }">
        <template v-for="item in localizedNavItems" :key="item.url">
          <NuxtLink
            v-if="item.url && !item.url.startsWith('http') && !item.url.startsWith('#')"
            :to="item.url"
            class="nav-item"
            active-class="nav-active"
            @click="closeMobileMenu"
          >
            {{ item.title }}
          </NuxtLink>
          <a
            v-else
            :href="item.url"
            class="nav-item"
            :target="item.target || (item.url.startsWith('http') ? '_blank' : '_self')"
            @click="closeMobileMenu"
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
          @click="closeMobileMenu"
        >
          ⚙️ {{ t('nav.admin') }}
        </a>

        <NuxtLink to="/bao-gia" class="btn-primary" @click="closeMobileMenu">{{ t('common.get_quote') }}</NuxtLink>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

const route = useRoute()
const { adminUrl } = useNavigation()
const { t } = useI18n()

const isMobileMenuOpen = ref(false)
const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value
}
const closeMobileMenu = () => {
  isMobileMenuOpen.value = false
}

watch(() => route.path, () => {
  closeMobileMenu()
})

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
  background: rgba(255, 255, 255, 0.98);
  backdrop-filter: blur(10px);
  z-index: 100;
}

.nav-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  height: 76px;
  max-width: 1240px;
  margin: 0 auto;
  padding: 0 20px;
  position: relative;
}

.brand-link {
  text-decoration: none;
  color: inherit;
  flex-shrink: 0;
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
  font-size: 15px;
  letter-spacing: 0.5px;
  color: #0f172a;
  white-space: nowrap;
}

.brand-text .subtitle {
  display: block;
  font-size: 11px;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 1px;
  white-space: nowrap;
}

.mobile-toggle {
  display: none;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: nowrap;
}

.nav-item {
  text-decoration: none;
  color: #475569;
  font-weight: 500;
  font-size: 14px;
  transition: all 0.2s;
  padding: 6px 8px;
  white-space: nowrap;
  border-radius: 6px;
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
  flex-shrink: 0;
}

.btn-primary:hover {
  background: #b45309;
}

@media (max-width: 1160px) and (min-width: 993px) {
  .nav-links {
    gap: 8px;
  }
  .nav-item {
    font-size: 13px;
    padding: 4px 6px;
  }
  .btn-primary {
    padding: 7px 14px;
    font-size: 13px;
  }
}

@media (max-width: 992px) {
  .mobile-toggle {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 28px;
    height: 20px;
    background: transparent;
    border: none;
    cursor: pointer;
    padding: 0;
    z-index: 101;
  }

  .mobile-toggle .bar {
    width: 100%;
    height: 2.5px;
    background-color: #0f172a;
    border-radius: 3px;
    transition: all 0.3s ease-in-out;
  }

  .mobile-toggle.is-active .bar:nth-child(1) {
    transform: translateY(8.5px) rotate(45deg);
  }

  .mobile-toggle.is-active .bar:nth-child(2) {
    opacity: 0;
  }

  .mobile-toggle.is-active .bar:nth-child(3) {
    transform: translateY(-8.5px) rotate(-45deg);
  }

  .nav-links {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: #ffffff;
    border-top: 1px solid #f1f5f9;
    border-bottom: 2px solid #e2e8f0;
    box-shadow: 0 16px 32px rgba(0, 0, 0, 0.08);
    padding: 16px 20px 24px;
    flex-direction: column;
    align-items: stretch;
    gap: 6px;
  }

  .nav-links.nav-open {
    display: flex;
  }

  .nav-item {
    padding: 10px 14px;
    font-size: 15px;
    border-radius: 8px;
    width: 100%;
  }

  .nav-item:hover {
    background: #f8fafc;
  }

  .btn-primary {
    text-align: center;
    margin-top: 8px;
    padding: 12px;
    font-size: 15px;
  }
}
</style>
