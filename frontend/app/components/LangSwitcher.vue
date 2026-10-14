<template>
  <div class="lang-switcher">
    <button
      type="button"
      class="lang-btn"
      :class="{ active: locale === 'vi' }"
      @click="setLocale('vi')"
      title="Tiếng Việt"
    >
      🇻🇳 VI
    </button>
    <span class="divider">/</span>
    <button
      type="button"
      class="lang-btn"
      :class="{ active: locale === 'en' }"
      @click="setLocale('en')"
      title="English"
    >
      🇬🇧 EN
    </button>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'

const { locale, setLocale } = useI18n()
</script>

<style scoped>
.lang-switcher {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: #f1f5f9;
  padding: 4px 8px;
  border-radius: 20px;
  border: 1px solid #e2e8f0;
}

.lang-btn {
  background: none;
  border: none;
  font-size: 12px;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  padding: 2px 6px;
  border-radius: 12px;
  transition: all 0.2s;
}

.lang-btn.active {
  background: #ffffff;
  color: #d97706;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.divider {
  font-size: 12px;
  color: #cbd5e1;
}
</style>
