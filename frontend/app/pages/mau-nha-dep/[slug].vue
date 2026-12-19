<template>
  <main class="model-detail-page">
    <div v-if="pending && !model" class="page-state" role="status">
      {{ t('product_detail.loading') }}
    </div>

    <section v-else-if="!model" class="page-state" role="alert">
      <p class="eyebrow"><span></span>{{ t('product_detail.not_found_eyebrow') }}</p>
      <h1>{{ t('product_detail.not_found_title') }}</h1>
      <p>{{ t('product_detail.not_found_desc') }}</p>
      <p v-if="apiError" class="api-error">{{ apiError }}</p>
      <button v-if="apiError" type="button" class="text-link" @click="retryLoad">
        {{ t('product_detail.retry') }} <span aria-hidden="true">↻</span>
      </button>
      <NuxtLink v-else class="text-link" to="/mau-nha-dep">
        {{ t('product_detail.back_to_collection') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </section>

    <article v-else class="model-detail">
      <ModelHero
        cms-only
        :model="model"
        :breadcrumb-items="breadcrumbItems"
        :hero-facts="heroFacts"
        :info-rows="detailRows"
        :consultation-link="consultationLink"
      />

      <ModelStory
        v-if="storyParagraphs.length"
        cms-only
        :image="storyImage"
        :image-alt="model.imageAlt"
        :paragraphs="storyParagraphs"
        :consultation-link="consultationLink"
      />

      <!--
      <ModelGallery
        :images="galleryImages.slice(0, 5)"
        :fallback-image="model.image"
        :caption="model.title"
      />
      -->

      <!-- <ModelInfoTable :rows="detailRows" /> -->

      <ModelDescription
        v-if="descriptionBlocks.length"
        cms-only
        :detail-fallback="null"
        :image-alt="model.imageAlt"
        :description-paragraphs="descriptionParagraphs"
        :description-blocks="descriptionBlocks"
        :architecture-documents="architectureDocuments"
        :closing-paragraphs="closingParagraphs"
      />

      <ModelGallery
        :images="galleryImages.slice(0, 5)"
        fallback-image=""
        :caption="model.title"
        cms-only
      />

      <ModelClosingCta
        v-if="closingContent.image || closingContent.description"
        cms-only
        :image="closingContent.image"
        :description="closingContent.description"
        :consultation-link="consultationLink"
      />

      <section
        v-if="sameCategoryDesigns.length"
        class="related-designs"
        :aria-labelledby="'same-category-title'"
      >
        <h2 id="same-category-title">{{ t('product_detail.same_category_title') }}</h2>
        <div
          class="related-designs-track-wrap"
          :class="{
            'can-scroll-left': canScrollSameCategoryLeft,
            'can-scroll-right': canScrollSameCategoryRight,
          }"
        >
          <div
            ref="sameCategoryTrack"
            class="related-designs-track"
            role="list"
            @scroll.passive="updateSameCategoryScroll"
          >
            <div
              v-for="(design, index) in sameCategoryDesigns"
              :key="design.slug || design.title"
              class="related-design-card"
              role="listitem"
            >
              <ModelCard :model="design" :index="index" cms-only />
            </div>
          </div>
          <span v-if="canScrollSameCategoryLeft" class="related-designs-scroll-hint related-designs-scroll-hint-left" aria-hidden="true">
            <i class="fa-solid fa-angles-left"></i>
          </span>
          <span v-if="canScrollSameCategoryRight" class="related-designs-scroll-hint related-designs-scroll-hint-right" aria-hidden="true">
            <i class="fa-solid fa-angles-right"></i>
          </span>
        </div>
      </section>

      <section
        v-if="otherDesigns.length"
        class="related-designs"
        :aria-labelledby="'other-designs-title'"
      >
        <h2 id="other-designs-title">{{ t('product_detail.other_designs_title') }}</h2>
        <div
          class="related-designs-track-wrap"
          :class="{
            'can-scroll-left': canScrollOtherDesignsLeft,
            'can-scroll-right': canScrollOtherDesignsRight,
          }"
        >
          <div
            ref="otherDesignsTrack"
            class="related-designs-track"
            role="list"
            @scroll.passive="updateOtherDesignsScroll"
          >
            <div
              v-for="(design, index) in otherDesigns"
              :key="design.slug || design.title"
              class="related-design-card"
              role="listitem"
            >
              <ModelCard :model="design" :index="index" cms-only />
            </div>
          </div>
          <span v-if="canScrollOtherDesignsLeft" class="related-designs-scroll-hint related-designs-scroll-hint-left" aria-hidden="true">
            <i class="fa-solid fa-angles-left"></i>
          </span>
          <span v-if="canScrollOtherDesignsRight" class="related-designs-scroll-hint related-designs-scroll-hint-right" aria-hidden="true">
            <i class="fa-solid fa-angles-right"></i>
          </span>
        </div>
      </section>
    </article>
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, watch } from 'vue'
import { setResponseStatus } from 'h3'
import { useRoute } from 'vue-router'
import ModelHero from '~/components/catalog/ModelHero.vue'
import ModelStory from '~/components/catalog/ModelStory.vue'
import ModelGallery from '~/components/catalog/ModelGallery.vue'
import ModelInfoTable from '~/components/catalog/ModelInfoTable.vue'
import ModelDescription from '~/components/catalog/ModelDescription.vue'
import ModelClosingCta from '~/components/catalog/ModelClosingCta.vue'
import ModelCard from '~/components/catalog/ModelCard.vue'
import { useI18n } from '~/composables/useI18n'
import { useNavigation } from '~/composables/useNavigation'
import { useRealEstate } from '~/composables/useRealEstate'
import { useScrollableTabs } from '~/composables/useScrollableTabs'
import { articleContentToBlocks } from '~/utils/articleContent'
import { truncateText } from '~/utils/formatters'
import type { ApiProperty, DetailModel } from '~/utils/catalogHelper'
import {
  normalizeProperty,
  getString,
  getImage,
} from '~/utils/catalogHelper'

interface PropertyResponse {
  success?: boolean
  data?: ApiProperty | null
  message?: string
}

const route = useRoute()
const { t, locale } = useI18n()
const { siteUrl } = useNavigation()
const { getProperty } = useRealEstate()
const slug = computed(() => String(route.params.slug || ''))
const {
  containerRef: sameCategoryTrack,
  canScrollLeft: canScrollSameCategoryLeft,
  canScrollRight: canScrollSameCategoryRight,
  updateTabs: updateSameCategoryScroll,
  refreshTabs: refreshSameCategoryScroll,
} = useScrollableTabs()
const {
  containerRef: otherDesignsTrack,
  canScrollLeft: canScrollOtherDesignsLeft,
  canScrollRight: canScrollOtherDesignsRight,
  updateTabs: updateOtherDesignsScroll,
  refreshTabs: refreshOtherDesignsScroll,
} = useScrollableTabs()

const { data: response, pending, error, refresh } = await useAsyncData<PropertyResponse | null>(
  () => `catalog-product-${slug.value}`,
  () => slug.value ? getProperty(slug.value) as Promise<PropertyResponse> : Promise.resolve(null),
  { watch: [slug], default: () => null },
)

const apiProperty = computed<ApiProperty | null>(() => {
  const result = response.value
  if (!result?.success || !result.data) return null
  const property = result.data.data || result.data
  return Array.isArray(property) ? null : property
})

const model = computed<DetailModel | null>(() => {
  const property = apiProperty.value
  if (!property) return null
  return normalizeProperty(
    property,
    null,
    null,
    locale.value,
    [],
    '',
  )
})

const sameCategoryDesigns = computed(() => [])
const otherDesigns = computed(() => [])

watch([sameCategoryDesigns, otherDesigns], async () => {
  await nextTick()
  refreshSameCategoryScroll()
  refreshOtherDesignsScroll()
}, { immediate: true })

if (import.meta.server && !pending.value && !model.value) {
  const event = useRequestEvent()
  if (event) setResponseStatus(event, 404)
}

const apiError = computed(() =>
  error.value?.message
  || (response.value && !response.value.success ? response.value.message : '')
  || '',
)

const storyParagraphs = computed(() => {
  const apiParagraphs = articleContentToBlocks(model.value?.description)
    .map(block => block.text)
    .filter(Boolean)
  return apiParagraphs
})

const storyText = computed(() => storyParagraphs.value.join(' '))

const architectureDocuments = computed(() => [])

const descriptionBlocks = computed(() => {
  const blocks = articleContentToBlocks(model.value?.content)
    .filter(block => block.kind !== 'image' && block.kind !== 'video')
  if (blocks.length) return blocks
  return blocks
})

const contentImages = computed(() => articleContentToBlocks(model.value?.content)
  .filter(block => block.kind === 'image')
  .map(block => getImage(block.text))
  .filter(Boolean))

const galleryImages = computed(() => [...new Set([
  ...(model.value?.images || []),
  ...contentImages.value,
].filter(Boolean))])

const storyImage = computed(() => galleryImages.value[1] || galleryImages.value[0] || model.value?.image || '')

const descriptionParagraphs = computed(() =>
  articleContentToBlocks(model.value?.content)
    .filter(block => block.kind === 'paragraph' || block.kind === 'list-item')
    .map(block => block.text)
    .filter(Boolean),
)

const closingContent = computed(() => ({
  image: getImage(apiProperty.value?.cta_image),
  description: getString(apiProperty.value?.cta_description),
}))
const closingParagraphs = computed(() => [])

const heroFacts = computed(() => {
  if (!model.value) return []
  return [
    model.value.area ? { label: t('product_detail.area'), value: model.value.area } : null,
    model.value.floors ? { label: t('product_detail.floors'), value: model.value.floors } : null,
    model.value.heroStyle || model.value.style || model.value.category
      ? { label: t('product_detail.style'), value: model.value.heroStyle || model.value.style || model.value.category }
      : null,
  ].filter((fact): fact is { label: string; value: string } => Boolean(fact))
})

const detailRows = computed(() => {
  if (!model.value) return []
  return [
    { label: t('product_detail.project_name'), value: model.value.projectName },
    { label: t('product_detail.type'), value: model.value.type || model.value.category },
    { label: t('product_detail.year'), value: model.value.year },
    { label: t('product_detail.floors'), value: model.value.floors },
    { label: t('product_detail.style'), value: model.value.style },
    { label: t('product_detail.interior_area'), value: model.value.area },
    { label: t('product_detail.materials'), value: model.value.materials },
    { label: t('product_detail.location'), value: model.value.location },
    { label: 'Phong cách hoàn thiện', value: model.value.heroStyle && model.value.heroStyle !== model.value.style ? model.value.heroStyle : '' },
    { label: 'Danh mục', value: model.value.category && model.value.category !== model.value.type ? model.value.category : '' },
    { label: 'Tiêu chuẩn thi công', value: model.value.materials ? 'Gói vật tư chất lượng cao' : '' },
    { label: 'Đơn vị thực hiện', value: 'WECONS – Tổng thầu thiết kế & thi công' },
  ].filter(row => Boolean(row.value))
})

const breadcrumbItems = computed(() => [
  { label: t('product_detail.breadcrumb_home'), to: '/' },
  { label: t('product_detail.breadcrumb_collection'), to: '/mau-nha-dep' },
  { label: model.value?.title || slug.value },
])
const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: breadcrumbItems.value.map((item, index) => ({
    '@type': 'ListItem',
    position: index + 1,
    name: item.label,
    item: index === breadcrumbItems.value.length - 1
      ? canonicalUrl.value
      : `${siteUrl.replace(/\/$/, '')}${item.to || '/'}`,
  })),
}))

const consultationLink = computed(() => ({
  path: '/lien-he',
  hash: '#consultation-form',
}))

const pageTitle = computed(() => model.value
  ? `${model.value.title} | ${t('product_detail.meta_title_suffix')}`
  : t('product_detail.not_found_title'))
const pageDescription = computed(() => {
  let clean = truncateText(storyText.value, 155)
  if (clean.length < 120) {
    clean = `${clean} - Khám phá mẫu thiết kế và phối cảnh kiến trúc cao cấp từ WE Construction.`
  }
  if (clean.length > 155) {
    clean = `${clean.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...`
  }
  return clean
})
const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/mau-nha-dep/${encodeURIComponent(slug.value)}`)

function retryLoad(): void {
  void refresh()
}

useHead(() => ({
  title: pageTitle.value,
  meta: [
    { name: 'description', content: pageDescription.value },
    { property: 'og:type', content: 'article' },
    { property: 'og:title', content: pageTitle.value },
    { property: 'og:description', content: pageDescription.value },
    { property: 'og:url', content: canonicalUrl.value },
    { property: 'og:image', content: model.value?.image || '' },
    { name: 'robots', content: model.value ? 'index, follow' : 'noindex, nofollow' },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl.value }],
  script: model.value ? [{
    type: 'application/ld+json',
    textContent: JSON.stringify(breadcrumbSchema.value),
  }] : [],
}))
</script>

<style scoped>
.model-detail-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  min-height: 70vh;
  overflow: clip;
  padding-bottom: clamp(72px, 9vw, 120px);
  background: var(--color-bg);
  color: var(--color-text);
  font-size: 18px;
}

.page-state {
  width: min(1515px, calc(100% - var(--page-gutter, 24px) * 2));
  margin: 0 auto;
  padding: 120px 0;
  text-align: center;
}

.eyebrow {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: var(--color-gold);
  font-size: 13px;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  margin-bottom: 16px;
}

.eyebrow span {
  width: 28px;
  height: 1px;
  background: var(--color-gold);
}

.page-state h1 {
  font-family: var(--font-serif);
  font-size: clamp(32px, 3.2vw, 48px);
  margin-bottom: 16px;
}

.page-state p {
  color: rgba(245, 242, 235, .7);
  margin-bottom: 28px;
}

.text-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-gold);
  text-decoration: none;
  font-size: 16px;
  background: none;
  border: none;
  cursor: pointer;
}

.related-designs {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: clamp(56px, 8vw, 100px) auto 0;
}

.related-designs h2 {
  margin-bottom: 24px;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(26px, 3vw, 38px);
  font-weight: 400;
  line-height: 1.25;
}

.related-designs-track {
  display: grid;
  grid-auto-columns: calc((100% - 36px) / 3);
  grid-auto-flow: column;
  gap: 18px;
  overflow-x: auto;
  padding: 2px;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
}

.related-designs-track::-webkit-scrollbar {
  display: none;
}

.related-designs-track-wrap {
  position: relative;
}

.related-designs-scroll-hint {
  position: absolute;
  z-index: 2;
  top: 50%;
  display: grid;
  width: 36px;
  height: 36px;
  place-items: center;
  color: var(--color-gold);
  font-size: 18px;
  pointer-events: none;
}

.related-designs-scroll-hint-left {
  left: 0;
  animation: related-scroll-hint-left 1s ease-in-out infinite;
}

.related-designs-scroll-hint-right {
  right: 0;
  animation: related-scroll-hint-right 1s ease-in-out infinite;
}

.related-designs-track-wrap.can-scroll-right::after,
.related-designs-track-wrap.can-scroll-left::before {
  position: absolute;
  z-index: 1;
  top: 0;
  bottom: 0;
  width: 38px;
  content: "";
  pointer-events: none;
}

.related-designs-track-wrap.can-scroll-right::after {
  right: 0;
  background: linear-gradient(90deg, transparent, rgba(17, 17, 17, .94));
}

.related-designs-track-wrap.can-scroll-left::before {
  left: 0;
  background: linear-gradient(270deg, transparent, rgba(17, 17, 17, .94));
}

@keyframes related-scroll-hint-right {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(4px, -50%); }
}

@keyframes related-scroll-hint-left {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(-4px, -50%); }
}

.related-design-card {
  min-width: 0;
  scroll-snap-align: start;
}

@media (max-width: 767px) {
  .related-designs-track {
    grid-auto-columns: min(82%, 360px);
    gap: 14px;
  }
}
</style>
