<template>
  <div class="we-app">
    <AppHeader />
    <main class="main-content">
      <NuxtPage />
    </main>
    <AppFooter />
    <AppFloatingContacts />
    <AppScrollToTop />
    <CustomCursor />
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import AppHeader from './components/AppHeader.vue'
import AppFooter from './components/AppFooter.vue'
import AppFloatingContacts from './components/AppFloatingContacts.vue'
import AppScrollToTop from './components/AppScrollToTop.vue'
import CustomCursor from './components/CustomCursor.vue'

const { initLocale } = useI18n()
const { siteTitle, siteDescription, settings } = useSiteSettings()

useHead(() => ({
  titleTemplate: (titleChunk) => {
    return titleChunk ? `${titleChunk} | WECONS` : siteTitle.value
  },
  meta: [
    { name: 'description', content: siteDescription.value },
    { name: 'keywords', content: (settings.value as any)?.seo_keywords || 'thiết kế nội thất, thi công xây dựng, kiến trúc, wecons' },
    { property: 'og:title', content: siteTitle.value },
    { property: 'og:description', content: siteDescription.value },
    { property: 'og:image', content: (settings.value as any)?.seo_og_image || settings.value.logo || '/images/logo.png' },
  ],
  link: [
    { rel: 'icon', type: 'image/x-icon', href: settings.value.favicon || '/favicon.ico' },
  ],
}))

onMounted(() => {
  initLocale()
})
</script>

<style>
:root {
  --color-bg: #090909;
  --color-bg-soft: #141414;
  --color-surface: #1b1b1b;
  --color-gold: #d6b36a;
  --color-gold-hover: #e7c986;
  --color-champagne: #e8d6ae;
  --color-text: #f5f2eb;
  --color-muted: #aaa7a0;
  --color-subtle: #77746f;
  --color-border: rgba(214, 179, 106, 0.2);
  --font-sans: Inter, "Segoe UI", Arial, sans-serif;
  --font-serif: "Iowan Old Style", "Palatino Linotype", "Book Antiqua", Georgia, serif;
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

html {
  scroll-behavior: smooth;
  scroll-padding-top: 92px;
}

body {
  font-family: var(--font-sans);
  color: #1e293b;
  background-color: #ffffff;
  line-height: 1.5;
}

button,
input,
select,
textarea {
  font: inherit;
}

button,
a {
  -webkit-tap-highlight-color: transparent;
}

.we-app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.main-content {
  flex: 1;
}
</style>
