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

      <!-- Khối Kiểm Tra Tích Hợp RESTful API Backend -->
      <div class="api-debug-box">
        <div class="api-debug-header">
          <div class="endpoint-indicator">
            <span class="method-badge">GET</span>
            <code class="endpoint-url">{{ fullApiUrl }}</code>
          </div>
          <span class="status-chip" :class="apiLoaded ? 'status-ok' : 'status-waiting'">
            {{ loading ? t('common.loading') : apiLoaded ? t('common.api_response_ok') : t('common.api_connecting') }}
          </span>
        </div>

        <div v-if="loading" class="loading-state">
          <div class="spinner"></div>
          <span>{{ t('common.loading') }}</span>
        </div>

        <div v-else class="api-response-view">
          <div v-if="items && items.length > 0" class="data-preview-grid">
            <div v-for="(item, idx) in items.slice(0, 4)" :key="item.id || idx" class="data-preview-card">
              <div class="item-title">{{ item.name || item.title || `Bản ghi #${item.id || idx + 1}` }}</div>
              <p v-if="item.description" class="item-desc">{{ item.description }}</p>
              <span v-if="item.slug" class="item-slug">slug: {{ item.slug }}</span>
            </div>
          </div>
          <div v-else class="empty-state">
            <p>{{ t('common.no_data') }} <code>{{ JSON.stringify(apiData || {}) }}</code></p>
          </div>
        </div>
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

.api-debug-box {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 24px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
  margin-bottom: 32px;
}

.api-debug-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding-bottom: 16px;
  border-bottom: 1px solid #f1f5f9;
  margin-bottom: 20px;
}

.endpoint-indicator {
  display: flex;
  align-items: center;
  gap: 10px;
}

.method-badge {
  background: #0284c7;
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 6px;
}

.endpoint-url {
  color: #0f172a;
  font-size: 14px;
  font-weight: 500;
}

.status-chip {
  font-size: 13px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 999px;
}

.status-ok {
  background: #dcfce7;
  color: #166534;
}

.status-waiting {
  background: #f1f5f9;
  color: #64748b;
}

.loading-state {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 24px 0;
  color: #64748b;
  justify-content: center;
}

.spinner {
  width: 20px;
  height: 20px;
  border: 3px solid #e2e8f0;
  border-top-color: #d97706;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.data-preview-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 16px;
}

.data-preview-card {
  padding: 16px;
  background: #f8fafc;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
}

.item-title {
  font-weight: 600;
  color: #0f172a;
  margin-bottom: 6px;
}

.item-desc {
  font-size: 13px;
  color: #64748b;
  margin-bottom: 8px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.item-slug {
  font-size: 12px;
  color: #d97706;
  font-family: monospace;
}

.empty-state {
  padding: 24px;
  background: #f8fafc;
  border-radius: 8px;
  color: #64748b;
  font-size: 13px;
  word-break: break-all;
}

.action-bar {
  display: flex;
  justify-content: center;
  gap: 16px;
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
