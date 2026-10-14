<template>
  <div class="we-app">
    <AppHeader />
    <main class="main-content">
      <NuxtPage />
    </main>
    <AppFooter />
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useI18n } from '~/composables/useI18n'
import AppHeader from './components/AppHeader.vue'
import AppFooter from './components/AppFooter.vue'

const { initLocale } = useI18n()

onMounted(() => {
  initLocale()
})
</script>

<style>
/* Global Resets & Theme Tokens */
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
</style>
