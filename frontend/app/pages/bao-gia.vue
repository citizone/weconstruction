<template>
  <div class="quote-page">
    <div class="container">
      <!-- Banner Trang Đang Xây Dựng & Hướng Dẫn Báo Giá -->
      <div class="status-banner">
        <div class="badge-pill">
          <span class="pulse-dot"></span>
          <span>{{ t('quote.badge') }}</span>
        </div>
        <h1 class="page-title">{{ t('quote.title') }}</h1>
        <p class="construction-notice">
          🚧 <strong>{{ t('common.under_construction') }}</strong>. 
          {{ t('quote.desc') }}
        </p>
      </div>

      <div class="quote-grid">
        <!-- Form Gửi Yêu Cầu Báo Giá Đến Quản Lý (Dùng ConsultForm Tái Sử Dụng) -->
        <div class="quote-form-card">
          <div class="card-header">
            <h2>{{ t('quote.form_title') }}</h2>
            <p>{{ t('quote.form_subtitle') }}</p>
          </div>
          <ConsultForm :show-detailed-fields="true" :submit-btn-text="t('quote.submit_btn')" />
        </div>

        <!-- Thông Tin Liên Hệ Khẩn & Quy Trình Lập Giá -->
        <div class="quote-info-card">
          <div class="info-box">
            <h3>{{ t('quote.steps_title') }}</h3>
            <ol class="step-list">
              <li>
                <strong>{{ t('quote.step_1_title') }}</strong>
                <p>{{ t('quote.step_1_desc') }}</p>
              </li>
              <li>
                <strong>{{ t('quote.step_2_title') }}</strong>
                <p>{{ t('quote.step_2_desc') }}</p>
              </li>
              <li>
                <strong>{{ t('quote.step_3_title') }}</strong>
                <p>{{ t('quote.step_3_desc') }}</p>
              </li>
            </ol>
          </div>

          <div class="contact-direct">
            <h4>{{ t('quote.urgent_title') }}</h4>
            <p>{{ t('quote.urgent_desc') }}</p>
            <a href="tel:0901234567" class="hotline-btn">📞 0901 234 567</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import ConsultForm from '~/components/ConsultForm.vue'

const { t } = useI18n()

useHead({
  title: 'Báo Giá & Dự Toán Chi Phí - WE Construction',
})

await useCmsPageMeta('quote')
</script>

<style scoped>
.quote-page {
  padding: 48px 0 80px;
  background: #f8fafc;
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
  font-size: 15px;
  color: #64748b;
  max-width: 720px;
  margin: 0 auto;
  line-height: 1.6;
}

.quote-grid {
  display: grid;
  grid-template-columns: 3fr 2fr;
  gap: 32px;
}

@media (max-width: 860px) {
  .quote-grid {
    grid-template-columns: 1fr;
  }
}

.quote-form-card {
  background: #ffffff;
  padding: 32px;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.card-header {
  margin-bottom: 24px;
}

.card-header h2 {
  font-size: 22px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 6px;
}

.card-header p {
  font-size: 13px;
  color: #64748b;
}

.quote-info-card {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.info-box {
  background: #ffffff;
  padding: 28px;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
}

.info-box h3 {
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 16px;
}

.step-list {
  padding-left: 0;
  list-style: none;
}

.step-list li {
  margin-bottom: 16px;
}

.step-list strong {
  color: #0f172a;
  display: block;
  font-size: 14px;
  margin-bottom: 4px;
}

.step-list p {
  color: #64748b;
  font-size: 13px;
  line-height: 1.5;
  margin: 0;
}

.contact-direct {
  background: #0f172a;
  color: #ffffff;
  padding: 28px;
  border-radius: 16px;
  text-align: center;
}

.contact-direct h4 {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 6px;
}

.contact-direct p {
  color: #94a3b8;
  font-size: 13px;
  margin-bottom: 14px;
}

.hotline-btn {
  display: inline-block;
  padding: 10px 24px;
  background: #d97706;
  color: #ffffff;
  text-decoration: none;
  font-weight: 700;
  border-radius: 8px;
  font-size: 16px;
}
</style>
