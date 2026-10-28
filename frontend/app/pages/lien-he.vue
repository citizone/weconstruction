<template>
  <main class="consultation-page">
    <EditorialPageHero
      title-id="contact-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('consultation_page.banner_title')"
      :eyebrow="t('consultation_page.hero_eyebrow')"
      :title="t('consultation_page.banner_title')"
      :description="t('consultation_page.hero_desc')"
      :image="cmsPage?.image || settings?.contact_banner || '/images/pg.webp'"
      :image-mobile="cmsPage?.image || settings?.default_page_banner_mobile || '/images/pg-mobile.webp'"
      :image-alt="t('consultation_page.hero_title_1')"
    />

    <section class="consultation-form-section" aria-labelledby="consultation-form-title">
      <div class="consultation-form-layout">
        <div class="consultation-form-copy">
          <header class="contact-form-heading">
            <h2 id="consultation-form-title">{{ t('contact_page.form_title') }}</h2>
            <p>{{ t('contact_page.form_intro') }}</p>
          </header>
          <ConsultationLeadForm />
        </div>

        <ContactInfoSidebar :image="settings?.contact_sidebar_image || '/images/image-3.webp'" />
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ConsultationLeadForm from '~/components/consultation/ConsultationLeadForm.vue'
import ContactInfoSidebar from '~/components/contact/ContactInfoSidebar.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { settings, hotline, contactEmail, address, footerCompanyName, footerTaxId, logo } = useSiteSettings()

const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/lien-he`
const pageTitle = computed(() => t('consultation_page.meta_title'))
const pageDescription = computed(() => t('consultation_page.meta_desc'))

useHead({
  meta: [
    { property: 'og:type', content: 'website' },
    { property: 'og:url', content: canonicalUrl },
  ],
  link: [
    { rel: 'canonical', href: canonicalUrl },
  ],
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(
        buildOrganizationJsonLd({
          name: footerCompanyName.value,
          url: canonicalUrl,
          logo: logo.value,
          hotline: hotline.value,
          address: address.value,
          taxId: footerTaxId.value,
        }),
      ),
    },
  ],
})

const cmsPage = await useCmsPageMeta('consultation', {
  title: pageTitle,
  description: pageDescription,
})
</script>

<style scoped>
.consultation-page {
  --contact-width: 1515px;
  --contact-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.consultation-form-section {
  padding: clamp(30px, 4.2vw, 64px) 0;
  background: #292929;
}

.consultation-form-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: clamp(24px, 3vw, 44px);
  width: min(var(--contact-width), calc(100% - var(--contact-gutter) * 2));
  margin: 0 auto;
  align-items: start;
  padding: clamp(24px, 3vw, 46px);
  background: #111110;
}

.consultation-form-copy,
.contact-details {
  min-width: 0;
}

.contact-form-heading {
  margin-bottom: 24px;
}

.contact-form-heading h2 {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: clamp(26px, 3.1vw, 42px);
  font-weight: 400;
  line-height: 1.2;
}

.contact-form-heading p {
  max-width: 620px;
  margin-top: 10px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.7;
}

@media (max-width: 900px) {
  .consultation-form-layout {
    grid-template-columns: 1fr;
    gap: 28px;
  }
}

@media (max-width: 600px) {
  .consultation-form-section {
    padding: 24px 0;
  }

  .consultation-form-layout {
    padding: 22px 18px;
  }
}
</style>
