<template>
  <header class="site-header" :class="{ 'site-header-home': isHome }">
    <div class="nav-container">
      <NuxtLink to="/" class="brand-link" aria-label="WE Construction - Trang chủ" @click="closeMobileMenu">
        <img class="brand-logo" src="/images/logo.png" alt="">
      </NuxtLink>

      <nav id="primary-navigation" class="nav-links" :class="{ 'nav-open': isMobileMenuOpen }" aria-label="Điều hướng chính">
        <NuxtLink
          v-for="item in navItems"
          :key="item.href"
          :to="isHome ? item.homeHref : item.pageHref"
          class="nav-item"
          :class="{ 'is-active': isActivePage(item.pageHref) }"
          :aria-current="isActivePage(item.pageHref) ? 'page' : undefined"
          @click="closeMobileMenu"
        >
          {{ item.label }}
        </NuxtLink>
        <NuxtLink to="/consultation#consultation-form" class="nav-quote nav-quote-mobile" @click="closeMobileMenu">
          LIÊN HỆ TƯ VẤN
          <span class="nav-arrow" aria-hidden="true"><img src="/images/right-arrow.gif" alt=""></span>
        </NuxtLink>
      </nav>

      <NuxtLink to="/consultation#consultation-form" class="nav-quote" @click="closeMobileMenu">
        LIÊN HỆ TƯ VẤN
        <span class="nav-arrow" aria-hidden="true"><img src="/images/right-arrow.gif" alt=""></span>
      </NuxtLink>

      <button
        class="mobile-toggle"
        :class="{ 'is-active': isMobileMenuOpen }"
        :aria-expanded="isMobileMenuOpen"
        aria-controls="primary-navigation"
        :aria-label="isMobileMenuOpen ? 'Đóng điều hướng' : 'Mở điều hướng'"
        @click="toggleMobileMenu"
      >
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
      </button>
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'

const isMobileMenuOpen = ref(false)
const route = useRoute()
const isHome = computed(() => route.path === '/')
const navItems = [
  { label: 'Giới thiệu', pageHref: '/about', homeHref: '/gioi-thieu' },
  { label: 'Dịch vụ', pageHref: '/services', homeHref: '#services' },
  { label: 'Mẫu nhà đẹp', pageHref: '/house-models', homeHref: '/house-models' },
  { label: 'Báo giá', pageHref: '/pricing', homeHref: '#pricing' },
  { label: 'Tin tức', pageHref: '/blog', homeHref: '#journal' },
  { label: 'Liên hệ', pageHref: '/consultation', homeHref: '/consultation' },
]

const isActivePage = (href: string) => route.path === href

const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value
}

const closeMobileMenu = () => {
  isMobileMenuOpen.value = false
}

const onKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape') closeMobileMenu()
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onUnmounted(() => window.removeEventListener('keydown', onKeydown))
</script>

<style scoped>
.site-header {
  position: sticky;
  top: 0;
  z-index: 30;
  background: #090909;
}

.site-header-home {
  position: absolute;
  inset: 0 0 auto;
  background: linear-gradient(180deg, rgba(9, 9, 9, 0.88), rgba(9, 9, 9, 0));
}

.site-header-home .nav-container { max-width: 1440px; min-height: 76px; border-bottom: 0; }
.site-header-home .nav-links { gap: 0; }
.site-header-home .nav-item { color: rgba(255, 255, 255, 0.94); font-size: 10px; letter-spacing: 0.15px; }
.site-header-home .nav-quote { padding: 12px 16px; font-size: 9px; letter-spacing: 0.15px; }

.nav-container {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  align-items: center;
  min-height: 88px;
  max-width: 1440px;
  margin: 0 auto;
  padding: 0 clamp(20px, 5vw, 76px);
  position: relative;
  border-bottom: 1px solid rgba(245, 242, 235, 0.16);
}

.brand-link {
  justify-self: start;
  color: #f5f2eb;
  text-decoration: none;
  flex-shrink: 0;
}

.brand-logo { display: block; width: 148px; height: auto; }

.nav-links { display: flex; align-items: center; justify-self: center; }
.nav-item { position: relative; padding: 12px clamp(8px, 1vw, 14px); color: rgba(245, 242, 235, 0.76); font-size: 9px; font-weight: 500; letter-spacing: 1.1px; text-decoration: none; white-space: nowrap; transition: color 0.2s; }
.nav-item + .nav-item::before { position: absolute; top: 50%; left: 0; color: rgba(245, 242, 235, 0.45); content: "|"; font-weight: 400; transform: translateY(-50%); }
.nav-item::after { content: ""; position: absolute; right: 100%; bottom: 5px; left: 0; height: 1px; background: #d6b36a; transition: right 0.2s ease; }
.nav-item:hover, .nav-item:focus-visible, .nav-item.is-active { color: #e8d6ae; }
.nav-item:hover::after, .nav-item:focus-visible::after, .nav-item.is-active::after { right: 0; }
.nav-quote { display: inline-flex; align-items: center; justify-self: end; gap: 8px; flex-shrink: 0; padding: 13px 17px; background: #d6b36a; color: #090909; font-size: 9px; font-weight: 600; letter-spacing: 1px; text-decoration: none; white-space: nowrap; transition: background 0.2s; }
.nav-quote-mobile { display: none; }
.nav-quote:hover { background: #e7c986; }
.nav-arrow { position: relative; display: inline-block; width: 24px; height: 16px; overflow: hidden; flex: 0 0 24px; }
.nav-arrow img { position: absolute; top: 1px; left: 0; width: 24px; max-width: none; height: 13.5px; }

.mobile-toggle { display: none; }

@media (max-width: 1180px) and (min-width: 993px) {
  .nav-item { padding-right: 7px; padding-left: 7px; font-size: 8px; letter-spacing: 0.4px; }
  .nav-quote { padding: 12px 10px; font-size: 8px; }
}

@media (max-width: 992px) {
  .site-header-home .nav-container { min-height: 74px; }
  .brand-logo { width: 138px; }
  .nav-container { grid-template-columns: minmax(0, 1fr) auto; min-height: 74px; }
  .mobile-toggle { z-index: 32; display: flex; width: 38px; height: 38px; flex-direction: column; justify-content: space-between; padding: 11px 9px; border: 1px solid rgba(245, 242, 235, 0.35); background: transparent; color: #f5f2eb; cursor: pointer; }
  .mobile-toggle .bar { width: 100%; height: 1px; background: currentColor; transition: transform 0.2s, opacity 0.2s; }
  .mobile-toggle.is-active .bar:nth-child(1) { transform: translateY(7px) rotate(45deg); }
  .mobile-toggle.is-active .bar:nth-child(2) { opacity: 0; }
  .mobile-toggle.is-active .bar:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
  .nav-links { position: absolute; top: calc(100% + 1px); right: 20px; left: 20px; display: flex; flex-direction: column; align-items: stretch; padding: 12px 20px 20px; border: 1px solid rgba(214, 179, 106, 0.2); background: rgba(20, 20, 20, 0.98); opacity: 0; visibility: hidden; transform: translateY(-8px); transition: opacity 0.2s, transform 0.2s, visibility 0.2s; }
  .nav-links.nav-open { opacity: 1; visibility: visible; transform: translateY(0); }
  .nav-item { padding: 13px 4px; border-bottom: 1px solid rgba(245, 242, 235, 0.08); font-size: 10px; }
  .nav-item::after, .nav-item + .nav-item::before { display: none; }
  .nav-quote { display: none; }
  .nav-quote-mobile { display: inline-flex; justify-content: center; margin-top: 16px; text-align: center; font-size: 10px; }
}

@media (max-width: 380px) {
  .brand-logo { width: 122px; }
  .nav-links { right: 12px; left: 12px; }
}

@media (prefers-reduced-motion: reduce) {
  .nav-links, .mobile-toggle .bar { transition: none; }
}
</style>
