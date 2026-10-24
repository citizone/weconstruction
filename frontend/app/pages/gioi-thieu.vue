<template>
  <main class="editorial-page">
    <EditorialPageHero
      title-id="about-title"
      :eyebrow="t('about_page.hero_eyebrow')"
      :title="t('about_page.hero_title')"
      :title-accent="t('about_page.hero_title_accent')"
      :description="t('about_page.hero_desc')"
      image="/images/pg.webp"
      :image-alt="t('about_page.hero_image_alt')"
      :cta-label="t('about_page.hero_cta')"
      cta-to="/consultation#consultation-form"
      :caption="t('about_page.hero_caption')"
    />

    <AboutStory />

    <AboutValues :values="companyValues" />

    <AboutCta />
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import AboutStory from '~/components/about/AboutStory.vue'
import AboutValues from '~/components/about/AboutValues.vue'
import AboutCta from '~/components/about/AboutCta.vue'
import pageData from '~/data/pageContent.json'
import type { CompanyValue } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

definePageMeta({ alias: ['/about'] })

const { t } = useI18n()
const { siteUrl } = useNavigation()
const companyValues = pageData.companyValues as CompanyValue[]

const pageTitle = computed(() => t('about_page.meta_title'))
const pageDescription = computed(() => t('about_page.meta_desc'))

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription },
  ],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/gioi-thieu` }],
})

await useCmsPageMeta('about')
</script>

<style scoped>
.editorial-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}
</style>
