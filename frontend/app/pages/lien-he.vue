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
      :image="cmsPage?.image || '/images/pg.webp'"
      :image-mobile="cmsPage?.image || '/images/pg-mobile.webp'"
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

        <aside class="contact-details" :aria-label="t('contact_page.section_title')">
          <ul class="contact-details-list">
            <li>
              <span class="contact-detail-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" /><circle cx="12" cy="10" r="2.5" /></svg>
              </span>
              <p><strong>{{ t('contact_page.address_title') }}</strong><span>{{ address }}</span></p>
            </li>
            <li>
              <span class="contact-detail-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M21 16.5v3a1.5 1.5 0 0 1-1.65 1.5A18.9 18.9 0 0 1 11.1 18a18.6 18.6 0 0 1-5.7-5.7 18.9 18.9 0 0 1-3-8.3A1.5 1.5 0 0 1 3.9 2.3h3A1.5 1.5 0 0 1 8.4 3.6c.1.9.4 1.8.7 2.6a1.5 1.5 0 0 1-.3 1.6L7.5 9.1a15 15 0 0 0 7.4 7.4l1.3-1.3a1.5 1.5 0 0 1 1.6-.3c.8.3 1.7.6 2.6.7a1.5 1.5 0 0 1 .6.9Z" /></svg>
              </span>
              <p><strong>{{ t('contact_page.hotline_title') }}</strong><a :href="`tel:${hotline.replace(/\s+/g, '')}`">{{ hotline }}</a></p>
            </li>
            <li>
              <span class="contact-detail-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m4 7 8 6 8-6" /></svg>
              </span>
              <p><strong>{{ t('contact_page.email_title') }}</strong><a :href="`mailto:${contactEmail}`">{{ contactEmail }}</a></p>
            </li>
            <li>
              <span class="contact-detail-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
              </span>
              <p><strong>{{ t('contact_page.working_hours_title') }}</strong><span>{{ workingHours }}</span></p>
            </li>
          </ul>
          <img
            class="contact-interior-image"
            src="/images/image-3.png"
            :alt="t('contact_page.interior_image_alt')"
            loading="lazy"
            width="1400"
            height="900"
          >
        </aside>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ConsultationLeadForm from '~/components/consultation/ConsultationLeadForm.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { hotline, contactEmail, address, workingHours } = useSiteSettings()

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

.contact-details {
  padding: clamp(20px, 2vw, 30px);
  background: #252523;
}

.contact-details-list {
  display: grid;
  gap: 0;
  list-style: none;
}

.contact-details-list li {
  display: grid;
  grid-template-columns: 26px minmax(0, 1fr);
  align-items: center;
  gap: 12px;
  min-width: 0;
  padding: 0 0 14px;
}

.contact-details-list li + li {
  padding-top: 12px;
  border-top: 1px solid rgba(245, 242, 235, .09);
}

.contact-detail-icon {
  display: grid;
  width: 25px;
  height: 25px;
  place-items: center;
  border: 1px solid rgba(214, 179, 106, .42);
  border-radius: 50%;
  color: var(--color-gold);
}

.contact-detail-icon svg {
  width: 13px;
  height: 13px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.4;
}

.contact-details-list p {
  display: flex;
  min-width: 0;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 5px 9px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.6;
}

.contact-details-list strong {
  color: var(--color-text);
  font-size: 11px;
  font-weight: 600;
}

.contact-details-list a {
  color: var(--color-muted);
  text-decoration: none;
  overflow-wrap: anywhere;
  transition: color .2s ease;
}

.contact-details-list a:hover {
  color: var(--color-gold);
}

.contact-interior-image {
  display: block;
  width: 100%;
  max-height: 340px;
  margin-top: 8px;
  aspect-ratio: 1.6;
  object-fit: cover;
}

@media (max-width: 900px) {
  .consultation-form-layout {
    grid-template-columns: 1fr;
    gap: 28px;
  }

  .contact-details {
    display: grid;
    grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr);
    align-items: center;
    gap: 20px;
  }

  .contact-interior-image {
    margin-top: 0;
  }
}

@media (max-width: 600px) {
  .consultation-form-section {
    padding: 24px 0;
  }

  .consultation-form-layout {
    padding: 22px 18px;
  }

  .contact-details {
    grid-template-columns: 1fr;
    padding: 18px;
  }

  .contact-interior-image {
    aspect-ratio: 1.45;
  }
}
</style>
