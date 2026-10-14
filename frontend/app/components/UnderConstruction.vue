<template>
  <div class="under-construction-page">
    <div class="container">
      <div class="status-banner">
        <div class="badge-pill">
          <span class="pulse-dot"></span>
          <span>{{ t('common.system_developing') }}</span>
        </div>
        <h1 class="page-title">{{ title }}</h1>
        <p class="construction-notice">
          🚧 <strong>{{ t('common.under_construction') }}</strong>. 
          {{ t('common.construction_notice', { endpoint }) }}
        </p>
      </div>

      <div class="action-bar">
        <NuxtLink to="/" class="btn-back">{{ t('common.back_home') }}</NuxtLink>
        <NuxtLink to="/bao-gia" class="btn-quote">{{ t('common.get_quote') }}</NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '~/composables/useI18n'

const props = defineProps<{
  title: string
  endpoint: string
  loading?: boolean
  apiLoaded?: boolean
  apiData?: any
  items?: any[]
}>()

const { t } = useI18n()
const config = useRuntimeConfig()
const apiBase = config.public.apiBase || 'https://api.xaydungwecons.com/api/v1'

const fullApiUrl = computed(() => {
  return `${apiBase.replace(/\/$/, '')}/${props.endpoint.replace(/^\//, '')}`
})
</script>

<style scoped>
.under-construction-page {
  padding: 48px 0 80px;
  min-height: calc(100vh - 300px);
}

.container {
  max-width: 1100px;
  margin: 0 auto;
  padding: 0 24px;
}

.status-banner {
  text-align: center;
  margin-bottom: 40px;
}

.badge-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #fef3c7;
  color: #92400e;
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 16px;
}

.pulse-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #f59e0b;
  box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.25);
}

.page-title {
  font-size: 32px;
  font-weight: 800;
  color: #0f172a;
  margin-bottom: 12px;
}

.construction-notice {
  font-size: 16px;
  color: #64748b;
  max-width: 680px;
  margin: 0 auto;
  line-height: 1.6;
}

.construction-notice code {
  background: #f1f5f9;
  padding: 2px 8px;
  border-radius: 4px;
  color: #d97706;
  font-weight: 600;
}

.action-bar {
  display: flex;
  justify-content: center;
  gap: 16px;
  margin-top: 32px;
}

.btn-back {
  padding: 10px 20px;
  background: #f1f5f9;
  color: #0f172a;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.2s;
}

.btn-back:hover {
  background: #e2e8f0;
}

.btn-quote {
  padding: 10px 20px;
  background: #d97706;
  color: #ffffff;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.2s;
}

.btn-quote:hover {
  background: #b45309;
}
</style>
