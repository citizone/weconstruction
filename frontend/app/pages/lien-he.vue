<template>
  <main class="contact-page">
    <EditorialPageHero
      title-id="contact-title"
      :eyebrow="t('contact_page.hero_eyebrow')"
      :title="t('contact_page.hero_title')"
      :title-accent="t('contact_page.hero_title_accent')"
      :description="t('contact_page.hero_desc')"
      image="/images/pg.webp"
      :image-alt="t('contact_page.hero_image_alt')"
      :cta-label="t('contact_page.hero_cta')"
      cta-to="#contact-form-section"
      :caption="t('contact_page.hero_caption')"
    />

    <section class="contact-section" aria-labelledby="contact-heading">
      <div class="contact-intro">
        <p class="eyebrow"><span></span> {{ t('contact_page.section_eyebrow') }}</p>
        <h2 id="contact-heading">
          {{ t('contact_page.section_title') }}<br>
          <em>{{ t('contact_page.section_title_accent') }}</em>
        </h2>
      </div>

      <div class="contact-layout">
        <ContactInfoCards />

        <div id="contact-form-section" class="contact-form-wrapper">
          <div class="form-header">
            <p class="eyebrow"><span></span> {{ t('contact_page.form_eyebrow') }}</p>
            <h3>{{ t('contact_page.form_title') }}</h3>
          </div>
          <ConsultForm :show-detailed-fields="false" />
        </div>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ContactInfoCards from '~/components/contact/ContactInfoCards.vue'
import ConsultForm from '~/components/ConsultForm.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

definePageMeta({ alias: ['/contact'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()

const pageTitle = computed(() => t('contact_page.meta_title'))
const pageDescription = computed(() => t('contact_page.meta_desc'))

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription },
  ],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/lien-he` }],
})

await useCmsPageMeta('contact')
</script>

<style scoped>
.contact-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.contact-section {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(80px, 9vw, 130px) 0;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: var(--color-gold);
}

.contact-intro {
  margin-bottom: 45px;
}

.contact-intro h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
}

.contact-intro h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.contact-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(320px, 0.9fr);
  gap: clamp(40px, 6vw, 80px);
  align-items: start;
}

.contact-form-wrapper {
  padding: 36px 32px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
}

.form-header {
  margin-bottom: 24px;
}

.form-header h3 {
  margin-top: 12px;
  color: var(--color-text);
  font-size: 20px;
  font-weight: 500;
}

@media (max-width: 900px) {
  .contact-layout {
    grid-template-columns: 1fr;
    gap: 45px;
  }
}
</style>
