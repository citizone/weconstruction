<template>
  <footer class="site-footer">
    <div class="footer-main">
      <div class="footer-brand">
        <NuxtLink to="/" class="footer-wordmark"><span class="footer-monogram">WE</span><span>WECONS JSC</span></NuxtLink>
        <h3 class="company-legal-name">{{ t('footer.legal_name') }}</h3>
        <p class="company-en-name">{{ t('footer.en_name') }}</p>
        <div class="company-license-info">
          <span><strong>{{ t('footer.mst_label') }}</strong> 0305361561</span>
          <span><strong>{{ t('footer.license_date_label') }}</strong> {{ t('footer.license_date_val') }}</span>
          <span><strong>{{ t('footer.representative_label') }}</strong> {{ t('footer.representative_val') }}</span>
          <span><strong>{{ t('footer.capital_label') }}</strong> {{ t('footer.capital_val') }}</span>
        </div>
      </div>
      <div class="footer-column">
        <h3>{{ t('footer.explore_title') }}</h3>
        <NuxtLink to="/gioi-thieu">{{ t('nav.about') }}</NuxtLink>
        <NuxtLink to="/dich-vu">{{ t('nav.services') }}</NuxtLink>
        <NuxtLink to="/san-pham">{{ t('nav.products') }}</NuxtLink>
        <NuxtLink to="/du-an">{{ t('nav.projects') }}</NuxtLink>
        <NuxtLink to="/bai-viet">{{ t('nav.news') }}</NuxtLink>
      </div>
      <div class="footer-column">
        <h3>{{ t('footer.services_title') }}</h3>
        <NuxtLink to="/dich-vu">{{ t('services.design_title') }}</NuxtLink>
        <NuxtLink to="/dich-vu">{{ t('services.build_title') }}</NuxtLink>
        <NuxtLink to="/dich-vu">{{ t('nav.quote') }}</NuxtLink>
        <NuxtLink to="/process">{{ t('nav.process') }}</NuxtLink>
        <NuxtLink to="/pricing">{{ t('nav.pricing') }}</NuxtLink>
      </div>
      <div class="footer-column footer-contact">
        <h3>{{ t('footer.contact_title') }}</h3>
        <span class="contact-address"><strong>{{ t('footer.address_label') }}</strong> {{ t('footer.address_val') }}</span>
        <span><strong>{{ t('footer.hotline_label') }}</strong> <a href="tel:0903006985">0903 006 985</a></span>
        <span><strong>{{ t('footer.fax_label') }}</strong> (028) 3920 8137</span>
        <span><strong>{{ t('footer.email_label') }}</strong> <a href="mailto:info@wecons.vn">info@wecons.vn</a></span>
        <span><strong>{{ t('footer.website_label') }}</strong> <a href="https://wecons.vn">wecons.vn</a> · <a href="https://xaydungwecons.com">xaydungwecons.com</a></span>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© {{ new Date().getFullYear() }} WECONS JSC ({{ t('footer.legal_name') }}). {{ t('footer.rights') }}</span>
      <span>GPKD/MST: 0305361561 · {{ t('footer.address_val') }}</span>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()
</script>

<style scoped>
.site-footer { padding: 74px max(24px, calc((100vw - 1280px) / 2)) 22px; border-top: 1px solid rgba(214, 179, 106, 0.2); background: #070707; color: #aaa7a0; }
.footer-main { display: grid; grid-template-columns: 1.5fr 0.8fr 0.9fr 1.1fr; gap: clamp(28px, 5vw, 76px); max-width: 1280px; margin: 0 auto; padding-bottom: 55px; }
.footer-wordmark { display: inline-flex; align-items: center; gap: 12px; color: #f5f2eb; font-size: 12px; font-weight: 600; letter-spacing: 1.6px; text-decoration: none; }
.footer-monogram { display: grid; width: 36px; height: 36px; place-items: center; border: 1px solid rgba(214, 179, 106, 0.7); color: #e8d6ae; font-family: Georgia, serif; font-size: 16px; letter-spacing: -2px; }
.footer-brand p { max-width: 360px; margin-top: 22px; color: #aaa7a0; font-size: 13px; line-height: 1.9; }
.company-legal-name { margin-top: 16px; color: #e8d6ae; font-size: 13px; font-weight: 700; letter-spacing: 0.5px; line-height: 1.5; }
.company-en-name { margin-top: 4px !important; color: #9c9993 !important; font-size: 11px !important; font-style: italic; line-height: 1.4 !important; }
.company-license-info { margin-top: 14px; display: flex; flex-direction: column; gap: 6px; font-size: 11.5px; color: #aaa7a0; line-height: 1.5; }
.company-license-info strong { color: #f5f2eb; font-weight: 500; }
.contact-address { line-height: 1.6 !important; }
.footer-column { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; }
.footer-column h3 { margin-bottom: 8px; color: #e8d6ae; font-size: 11px; font-weight: 600; letter-spacing: 1.7px; }
.footer-column a, .footer-column span { color: #aaa7a0; font-size: 12px; line-height: 1.65; text-decoration: none; }
.footer-column a:hover { color: #e8d6ae; }
.footer-contact { gap: 10px; }
.footer-contact a { color: #e8d6ae; font-weight: 500; }
.footer-social { padding-top: 5px; color: #9c9993 !important; }
.footer-bottom { display: flex; justify-content: space-between; gap: 20px; max-width: 1280px; margin: 0 auto; padding-top: 19px; border-top: 1px solid rgba(245, 242, 235, 0.1); color: #9c9993; font-size: 11px; }
@media (max-width: 800px) { .footer-main { grid-template-columns: 1fr 1fr; } .footer-brand { grid-column: 1 / -1; } }
@media (max-width: 520px) { .site-footer { padding: 54px 22px 20px; } .footer-main { grid-template-columns: 1fr 1fr; gap: 34px 20px; } .footer-bottom { flex-direction: column; font-size: 9px; } }
</style>
