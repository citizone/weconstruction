<template>
  <footer class="footer">
    <div class="container footer-content">
      <div>
        <div class="logo-mark small">WE</div>
        <p class="footer-copy">{{ t('footer.copyright') }}</p>
      </div>
      <div class="footer-links">
        <span>Backend: Laravel Botble RESTful API</span>
        <span>•</span>
        <span>Frontend: Nuxt SSR</span>
        <span>•</span>
        <a v-if="adminUrl" :href="adminUrl" target="_blank" rel="noopener noreferrer" class="admin-footer-link">
          {{ t('footer.admin_link') }}
        </a>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

const { adminUrl } = useNavigation()
const { t } = useI18n()
</script>

<style scoped>
.footer {
  background: #0f172a;
  color: #94a3b8;
  padding: 48px 0 32px;
  border-top: 1px solid #1e293b;
  margin-top: auto;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
}

.footer-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.logo-mark.small {
  width: 32px;
  height: 32px;
  background: #d97706;
  color: #fff;
  font-weight: 800;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  margin-bottom: 8px;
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
</style>
