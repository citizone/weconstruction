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
      image="/images/pg.webp"
      image-mobile="/images/pg-mobile.webp"
      :image-alt="t('consultation_page.hero_title_1')"
    />

    <ConsultationValues />

    <section id="consultation-form" class="consultation-form-section" aria-labelledby="consultation-form-title">
      <div class="consultation-form-layout">
        <div class="consultation-form-copy">
          <p class="consultation-eyebrow"><span></span> {{ t('consultation_page.form_eyebrow') }}</p>
          <h2 id="consultation-form-title">
            {{ t('consultation_page.form_title_1') }}<br>
            <em>{{ t('consultation_page.form_title_2') }}</em>
          </h2>
          <p class="consultation-form-intro">
            {{ t('consultation_page.form_intro') }}
          </p>
          <a class="consultation-form-backlink" href="#consultation-steps">
            {{ t('consultation_page.form_backlink') }} <span aria-hidden="true">↗</span>
          </a>
        </div>
        <ConsultationLeadForm />
      </div>
    </section>

    <ConsultationSteps />

    <ConsultationClosing />
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ConsultationValues from '~/components/consultation/ConsultationValues.vue'
import ConsultationSteps from '~/components/consultation/ConsultationSteps.vue'
import ConsultationClosing from '~/components/consultation/ConsultationClosing.vue'
import ConsultationLeadForm from '~/components/consultation/ConsultationLeadForm.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()
const { siteUrl } = useNavigation()

const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/lien-he`
const pageTitle = computed(() => t('consultation_page.meta_title'))
const pageDescription = computed(() => t('consultation_page.meta_desc'))

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription },
    { property: 'og:type', content: 'website' },
    { property: 'og:url', content: canonicalUrl },
  ],
  link: [
    { rel: 'canonical', href: canonicalUrl },
  ],
})

await useCmsPageMeta('consultation')
</script>

<style scoped>
.consultation-page {
  --consultation-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.consultation-form-section {
  padding: clamp(75px, 9vw, 130px) 0;
  background: #0d0d0d;
  border-bottom: 1px solid var(--color-border);
}

.consultation-form-layout {
  display: grid;
  grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
  gap: clamp(40px, 6vw, 90px);
  width: min(1320px, calc(100% - var(--consultation-gutter) * 2));
  margin: 0 auto;
  align-items: start;
}

.consultation-eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.consultation-eyebrow > span {
  width: 32px;
  height: 1px;
  background: currentColor;
}

.consultation-form-copy h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(34px, 4.2vw, 56px);
  font-weight: 400;
  line-height: 1.14;
  letter-spacing: -1.4px;
}

.consultation-form-copy h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-style: italic;
  font-weight: 400;
}

.consultation-form-intro {
  margin-top: 20px;
  color: var(--color-muted);
  font-size: clamp(14px, 1.2vw, 16px);
  line-height: 1.8;
}

.consultation-form-backlink {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 32px;
  color: var(--color-gold);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 1px;
  text-decoration: none;
  transition: gap 0.25s ease;
}

.consultation-form-backlink:hover {
  gap: 12px;
}

@media (max-width: 900px) {
  .consultation-form-layout {
    grid-template-columns: 1fr;
    gap: 40px;
  }
}
</style>
