<template>
  <header class="site-header" :class="{ 'site-header-home': isHome }">
    <div class="nav-container">
      <NuxtLink to="/" class="brand-link" aria-label="WE Construction - Trang chủ" @click="closeMobileMenu">
        <div class="brand">
          <span class="brand-monogram">WE</span>
          <span class="brand-text">
            <span class="title">WE CONSTRUCTION</span>
            <span class="subtitle">ARCHITECTURE · BUILD · LIVING</span>
          </span>
        </div>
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

      <nav id="primary-navigation" class="nav-links" :class="{ 'nav-open': isMobileMenuOpen }" aria-label="Điều hướng chính">
        <a
          v-for="item in navItems"
          :key="item.href"
          :href="item.href"
          class="nav-item"
          :class="{ 'is-active': isActivePage(item.href) }"
          :aria-current="isActivePage(item.href) ? 'page' : undefined"
          @click="closeMobileMenu"
        >
          {{ item.label }}
        </a>
        <a href="/#consultation" class="nav-quote" @click="closeMobileMenu">
          NHẬN BÁO GIÁ
          <span class="nav-arrow" aria-hidden="true"><img src="/images/right-arrow.gif" alt=""></span>
        </a>
      </nav>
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
  { label: 'TRANG CHỦ', href: '/' },
  { label: 'GIỚI THIỆU', href: '/#about' },
  { label: 'DỊCH VỤ', href: '/#services' },
  { label: 'DỰ ÁN', href: '/#projects' },
  { label: 'MẪU NHÀ', href: '/#collections' },
  { label: 'QUY TRÌNH', href: '/#process' },
  { label: 'TIN TỨC', href: '/#journal' },
  { label: 'LIÊN HỆ', href: '/#consultation' },
]

const isActivePage = (href: string) => href === '/' && route.path === '/'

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

.nav-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  min-height: 88px;
  max-width: 1440px;
  margin: 0 auto;
  padding: 0 clamp(20px, 5vw, 76px);
  position: relative;
  border-bottom: 1px solid rgba(245, 242, 235, 0.16);
}

.brand-link {
  color: #f5f2eb;
  text-decoration: none;
  flex-shrink: 0;
}

.brand {
  display: flex;
  align-items: center;
  gap: 11px;
}

.brand-monogram {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  border: 1px solid rgba(214, 179, 106, 0.76);
  color: #e8d6ae;
  font-family: Georgia, serif;
  font-size: 19px;
  letter-spacing: -2px;
}

.brand-text, .brand-text span { display: block; }
.brand-text .title { font-size: 12px; font-weight: 600; letter-spacing: 1.8px; white-space: nowrap; }
.brand-text .subtitle { margin-top: 3px; color: rgba(245, 242, 235, 0.62); font-size: 9px; letter-spacing: 1.15px; white-space: nowrap; }

.nav-links { display: flex; align-items: center; gap: clamp(10px, 1.45vw, 22px); }
.nav-item { position: relative; padding: 12px 0; color: rgba(245, 242, 235, 0.76); font-size: 9px; font-weight: 500; letter-spacing: 1.1px; text-decoration: none; white-space: nowrap; transition: color 0.2s; }
.nav-item::after { content: ""; position: absolute; right: 100%; bottom: 5px; left: 0; height: 1px; background: #d6b36a; transition: right 0.2s ease; }
.nav-item:hover, .nav-item:focus-visible, .nav-item.is-active { color: #e8d6ae; }
.nav-item:hover::after, .nav-item:focus-visible::after, .nav-item.is-active::after { right: 0; }
.nav-quote { display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0; padding: 13px 17px; background: #d6b36a; color: #090909; font-size: 9px; font-weight: 600; letter-spacing: 1px; text-decoration: none; white-space: nowrap; transition: background 0.2s; }
.nav-quote:hover { background: #e7c986; }
.nav-arrow { position: relative; display: inline-block; width: 24px; height: 16px; overflow: hidden; flex: 0 0 24px; }
.nav-arrow img { position: absolute; top: 1px; left: 0; width: 24px; max-width: none; height: 13.5px; }

.mobile-toggle { display: none; }

@media (max-width: 1180px) and (min-width: 993px) {
  .nav-links { gap: 9px; }
  .nav-item { font-size: 8px; letter-spacing: 0.7px; }
  .nav-quote { padding: 12px; font-size: 8px; }
}

@media (max-width: 992px) {
  .nav-container { min-height: 74px; }
  .mobile-toggle { z-index: 32; display: flex; width: 38px; height: 38px; flex-direction: column; justify-content: space-between; padding: 11px 9px; border: 1px solid rgba(245, 242, 235, 0.35); background: transparent; color: #f5f2eb; cursor: pointer; }
  .mobile-toggle .bar { width: 100%; height: 1px; background: currentColor; transition: transform 0.2s, opacity 0.2s; }
  .mobile-toggle.is-active .bar:nth-child(1) { transform: translateY(7px) rotate(45deg); }
  .mobile-toggle.is-active .bar:nth-child(2) { opacity: 0; }
  .mobile-toggle.is-active .bar:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
  .nav-links { position: absolute; top: calc(100% + 1px); right: 20px; left: 20px; display: flex; flex-direction: column; align-items: stretch; gap: 0; padding: 12px 20px 20px; border: 1px solid rgba(214, 179, 106, 0.2); background: rgba(20, 20, 20, 0.98); opacity: 0; visibility: hidden; transform: translateY(-8px); transition: opacity 0.2s, transform 0.2s, visibility 0.2s; }
  .nav-links.nav-open { opacity: 1; visibility: visible; transform: translateY(0); }
  .nav-item { padding: 13px 4px; border-bottom: 1px solid rgba(245, 242, 235, 0.08); font-size: 10px; }
  .nav-item::after { display: none; }
  .nav-quote { margin-top: 16px; text-align: center; font-size: 10px; }
}

@media (max-width: 380px) {
  .brand { gap: 8px; }
  .brand-monogram { width: 34px; height: 34px; font-size: 16px; }
  .brand-text .title { font-size: 10px; letter-spacing: 1.25px; }
  .brand-text .subtitle { font-size: 8px; }
  .nav-links { right: 12px; left: 12px; }
}

@media (prefers-reduced-motion: reduce) {
  .nav-links, .mobile-toggle .bar { transition: none; }
}
</style>
