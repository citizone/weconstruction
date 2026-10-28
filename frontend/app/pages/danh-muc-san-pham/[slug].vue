<template>
  <main class="model-detail-page">
    <div v-if="pending && !model" class="page-state" role="status">
      {{ t('product_detail.loading') }}
    </div>

    <section v-else-if="!model" class="page-state" role="alert">
      <p class="eyebrow"><span></span>{{ t('product_detail.not_found_eyebrow') }}</p>
      <h1>{{ t('product_detail.not_found_title') }}</h1>
      <p>{{ t('product_detail.not_found_desc') }}</p>
      <button v-if="apiError" type="button" class="text-link" @click="retryLoad">
        {{ t('product_detail.retry') }} <span aria-hidden="true">↻</span>
      </button>
      <NuxtLink v-else class="text-link" to="/danh-muc-san-pham">
        {{ t('product_detail.back_to_collection') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </section>

    <article v-else class="model-detail">
      <section class="product-hero">
        <div class="content-shell">
          <AppBreadcrumb :items="breadcrumbItems" />
          <div class="hero-grid">
          <div class="hero-copy">
            <h1>{{ model.title }}</h1>
              <div v-if="heroFacts.length" class="hero-facts">
                <div v-for="fact in heroFacts" :key="fact.label" class="hero-fact">
                  <span>{{ fact.label }}</span>
                  <strong>{{ fact.value }}</strong>
                </div>
              </div>
              <NuxtLink class="text-link" :to="consultationLink">
                {{ t('product_detail.cta_consult_estimate') }} <span aria-hidden="true">›</span>
              </NuxtLink>
            </div>
            <figure class="model-hero-visual">
              <img :src="model.image" :alt="model.imageAlt" width="1200" height="820" fetchpriority="high" @error="onImageError">
            </figure>
          </div>
        </div>
      </section>

      <section class="story-section">
        <div class="content-shell story-grid">
          <figure class="story-image">
            <img :src="storyImage" :alt="model.imageAlt" width="1000" height="760" loading="lazy" @error="onImageError">
          </figure>
          <div class="story-copy">
            <h2>{{ t('product_detail.story_title') }}</h2>
            <p v-for="(paragraph, index) in storyParagraphs" :key="index">{{ paragraph }}</p>
            <NuxtLink class="text-link" :to="consultationLink">
              {{ t('product_detail.cta_consult_estimate') }} <span aria-hidden="true">›</span>
            </NuxtLink>
          </div>
        </div>
      </section>

      <section v-if="galleryImages.length" class="gallery-section content-shell">
        <figure class="gallery-main">
          <img
            :key="activeImage"
            :src="activeImage"
            :alt="t('product_detail.gallery_image', { number: activeImageIndex + 1 })"
            width="1600"
            height="1000"
            loading="lazy"
            @error="onImageError"
          >
        </figure>
        <div v-if="galleryImages.length > 1" class="gallery-thumbnails" :aria-label="t('product_detail.gallery_navigation')">
          <button
            v-for="(image, index) in galleryImages"
            :key="image"
            type="button"
            class="gallery-thumbnail"
            :class="{ 'is-active': index === activeImageIndex }"
            :aria-label="t('product_detail.gallery_image', { number: index + 1 })"
            :aria-pressed="index === activeImageIndex"
            @click="activeImageIndex = index"
          >
            <img :src="image" alt="" loading="lazy" @error="onImageError">
          </button>
        </div>
      </section>

      <section v-if="detailRows.length" class="information-section content-shell">
        <h2>{{ t('product_detail.information_title') }}</h2>
        <dl class="information-table">
          <div v-for="row in detailRows" :key="row.label" class="information-row">
            <dt>{{ row.label }}</dt>
            <dd>{{ row.value }}</dd>
          </div>
        </dl>
      </section>

      <section class="description-section content-shell" :class="{ 'has-feature-details': detailFallback?.feature_images?.length }">
        <div class="description-copy">
          <template v-if="detailFallback?.feature_images?.length">
            <template v-for="(featureImage, index) in detailFallback.feature_images" :key="featureImage.src">
              <figure class="detail-feature-image">
                <img :src="featureImage.src" :alt="model.imageAlt" loading="lazy" @error="onImageError">
                <figcaption v-if="featureImage.caption || featureImage.caption_en">
                  {{ localizedFallback(featureImage.caption, featureImage.caption_en) }}
                </figcaption>
              </figure>
              <p v-if="descriptionParagraphs[index]">{{ descriptionParagraphs[index] }}</p>
            </template>
          </template>
          <template v-else>
            <p class="eyebrow"><span></span>{{ t('product_detail.description_title') }}</p>
            <template v-for="(block, index) in descriptionBlocks" :key="`${block.kind}-${index}`">
              <h3 v-if="block.kind === 'heading'">{{ block.text }}</h3>
              <blockquote v-else-if="block.kind === 'quote'">{{ block.text }}</blockquote>
              <p v-else-if="block.kind === 'paragraph' || block.kind === 'list-item'">{{ block.text }}</p>
            </template>
          </template>
        </div>
        <div class="documents">
          <h2>{{ localizedFallback(detailFallback?.documents_title, detailFallback?.documents_title_en) || t('product_detail.documents_title') }}</h2>
          <ul>
            <li v-for="document in architectureDocuments" :key="document">{{ document }}</li>
          </ul>
          <p>{{ localizedFallback(detailFallback?.documents_note, detailFallback?.documents_note_en) || t('product_detail.documents_note') }}</p>
          <p v-for="(paragraph, index) in closingParagraphs" :key="index">{{ paragraph }}</p>
        </div>
      </section>

      <section class="closing-cta content-shell">
        <img class="cta-image" :src="detailFallback?.cta_image || model.image" alt="" loading="lazy" @error="onImageError">
        <div class="cta-overlay"></div>
        <div class="cta-copy">
          <p class="eyebrow"><span></span>{{ t('product_detail.cta_eyebrow') }}</p>
          <h2>{{ t('product_detail.cta_title') }} <em>{{ t('product_detail.cta_title_accent') }}</em></h2>
          <p>{{ localizedFallback(detailFallback?.cta_description, detailFallback?.cta_description_en) || t('product_detail.cta_desc') }}</p>
        </div>
        <div class="cta-actions">
          <NuxtLink class="button-gold" :to="consultationLink">
            {{ t('product_detail.cta_contact') }} <span aria-hidden="true">↗</span>
          </NuxtLink>
          <NuxtLink class="button-outline" to="/bao-gia">{{ t('product_detail.cta_estimate') }}</NuxtLink>
        </div>
      </section>
    </article>
  </main>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppBreadcrumb from '~/components/common/AppBreadcrumb.vue'
import defaultSettings from '~/data/defaultSettings.json'
import homeData from '~/data/homeContent.json'
import { useI18n } from '~/composables/useI18n'
import { useNavigation } from '~/composables/useNavigation'
import { useRealEstate } from '~/composables/useRealEstate'
import type { HomeImageItem } from '~/types/content'
import { articleContentToBlocks } from '~/utils/articleContent'
import { getImageUrl, truncateText } from '~/utils/formatters'

interface ApiProperty {
  [key: string]: unknown
  data?: ApiProperty
}

interface PropertyResponse {
  success?: boolean
  data?: ApiProperty | null
  message?: string
}

interface DetailModel {
  title: string
  projectName: string
  category: string
  image: string
  imageAlt: string
  images: string[]
  description: string
  content: string
  area: string
  floors: string
  type: string
  heroStyle: string
  style: string
  year: string
  materials: string
  location: string
}

interface ProductDetailFallback {
  title?: string
  title_en?: string
  project_name?: string
  project_name_en?: string
  area?: string
  floors?: string
  floors_en?: string
  type?: string
  type_en?: string
  year?: string
  style?: string
  style_en?: string
  hero_style?: string
  hero_style_en?: string
  materials?: string
  materials_en?: string
  location?: string
  location_en?: string
  story?: string[]
  story_en?: string[]
  description?: string[]
  description_en?: string[]
  feature_images?: Array<{ src: string; caption?: string; caption_en?: string }>
  architecture_documents?: string[]
  architecture_documents_en?: string[]
  documents_note?: string
  documents_note_en?: string
  documents_title?: string
  documents_title_en?: string
  cta_image?: string
  cta_description?: string
  cta_description_en?: string
  closing_paragraphs?: string[]
  closing_paragraphs_en?: string[]
}

const route = useRoute()
const { t, locale } = useI18n()
const { siteUrl } = useNavigation()
const { getProperty } = useRealEstate()
const slug = computed(() => String(route.params.slug || ''))
const localDetailGallery = computed(() => slug.value === 'biet-thu-tan-co-dien-thanh-lich'
  ? Array.from({ length: 8 }, (_, index) => `/images/mau-nha-detail/${index + 1}.png`)
  : [])
const designs = homeData.designs as Array<HomeImageItem & { slug?: string; categorySlug: string }>
const fallbackDesign = computed(() => designs.find(item => item.slug === slug.value) || null)
const fallbackContent = defaultSettings.product_detail_fallback
const productDetailFallbacks = defaultSettings.product_detail_by_slug as Record<string, ProductDetailFallback>
const detailFallback = computed(() => productDetailFallbacks[slug.value] || null)
const activeImageIndex = ref(0)

const { data: response, pending, error, refresh } = await useAsyncData<PropertyResponse | null>(
  () => `catalog-product-${slug.value}`,
  () => slug.value ? getProperty(slug.value) as Promise<PropertyResponse> : Promise.resolve(null),
  { watch: [slug], default: () => null },
)

const apiProperty = computed<ApiProperty | null>(() => {
  const result = response.value
  if (!result?.success || !result.data) return null
  return result.data.data || result.data
})

function getString(value: unknown): string {
  if (typeof value === 'string' || typeof value === 'number') return String(value).trim()
  if (value && typeof value === 'object') {
    const record = value as Record<string, unknown>
    return getString(record.label || record.name || record.value || record.title)
  }
  return ''
}

function getImage(value: unknown): string {
  if (typeof value === 'string') return getImageUrl(value, '')
  if (value && typeof value === 'object') {
    const record = value as Record<string, unknown>
    return getImage(record.url || record.thumb || record.value)
  }
  return ''
}

function normalizeProperty(item: ApiProperty): DetailModel {
  const fallback = fallbackDesign.value
  const categories = Array.isArray(item.categories) ? item.categories.map(getString).filter(Boolean) : []
  const content = getString(item.content)
  const contentImages = articleContentToBlocks(content)
    .filter(block => block.kind === 'image')
    .map(block => block.text)
    .filter(Boolean)
  const apiImages = Array.isArray(item.images) ? item.images.map(getImage).filter(Boolean) : []
  const images = [...new Set([...apiImages, ...contentImages])]
  const image = localDetailGallery.value[0]
    || getImage(item.image || item.thumbnail || item.feature_image)
    || images[0]
    || (fallback ? getImageUrl(fallback.image, '') : '')
  const specific = detailFallback.value
  const areaValue = getString(item.square || item.area)
  const areaNumber = Number(areaValue.replace(/[,\s]/g, ''))
  const area = areaValue && !/[a-z²]/i.test(areaValue) && Number.isFinite(areaNumber)
    ? `${new Intl.NumberFormat(locale.value === 'vi' ? 'vi-VN' : 'en-US').format(areaNumber)} m²`
    : areaValue

  return {
    title: localizedFallback(specific?.title, specific?.title_en) || getString(item.name || item.title) || fallback?.title || slug.value,
    projectName: localizedFallback(specific?.project_name, specific?.project_name_en) || getString(item.name || item.title) || fallback?.title || slug.value,
    category: categories.join(' · ') || fallback?.category || '',
    image,
    imageAlt: fallback?.alt || getString(item.name || item.title),
    images: [...new Set([image, ...images].filter(Boolean))],
    description: getString(item.description),
    content,
    area: specific?.area || area,
    floors: localizedFallback(specific?.floors, specific?.floors_en) || getString(item.number_floor || item.number_floors || item.floors),
    type: localizedFallback(specific?.type, specific?.type_en) || getString(item.building_type || item.project_type || item.property_type) || fallback?.category || '',
    heroStyle: localizedFallback(specific?.hero_style, specific?.hero_style_en) || getString(item.style || item.architectural_style || item.style_name),
    style: localizedFallback(specific?.style, specific?.style_en) || getString(item.style || item.architectural_style || item.style_name),
    year: specific?.year || getString(item.year || item.completion_year),
    materials: localizedFallback(specific?.materials, specific?.materials_en) || getString(item.materials || item.material),
    location: localizedFallback(specific?.location, specific?.location_en) || getString(item.location),
  }
}

const model = computed<DetailModel | null>(() => {
  if (apiProperty.value) return normalizeProperty(apiProperty.value)
  const item = fallbackDesign.value
  if (!item) return null
  const specific = detailFallback.value
  return {
    title: localizedFallback(specific?.title, specific?.title_en) || item.title,
    projectName: localizedFallback(specific?.project_name, specific?.project_name_en) || item.title,
    category: item.category,
    image: localDetailGallery.value[0] || getImageUrl(item.image, '/images/pg.webp'),
    imageAlt: item.alt,
    images: localDetailGallery.value.length ? localDetailGallery.value : [getImageUrl(item.image, '/images/pg.webp')],
    description: '',
    content: '',
    area: specific?.area || '',
    floors: localizedFallback(specific?.floors, specific?.floors_en),
    type: localizedFallback(specific?.type, specific?.type_en) || item.category,
    heroStyle: localizedFallback(specific?.hero_style, specific?.hero_style_en),
    style: localizedFallback(specific?.style, specific?.style_en),
    year: specific?.year || '',
    materials: localizedFallback(specific?.materials, specific?.materials_en),
    location: localizedFallback(specific?.location, specific?.location_en),
  }
})

const apiError = computed(() => Boolean(error.value || (response.value && !response.value.success && response.value.message)))
function localizedFallback(vietnamese?: string, english?: string): string {
  return locale.value === 'en' ? english || vietnamese || '' : vietnamese || ''
}

const storyParagraphs = computed(() => {
  const specificParagraphs = locale.value === 'en'
    ? detailFallback.value?.story_en
    : detailFallback.value?.story
  if (specificParagraphs?.length) return specificParagraphs
  const apiParagraphs = articleContentToBlocks(model.value?.description)
    .map(block => block.text)
    .filter(Boolean)
  if (apiParagraphs.length) return apiParagraphs
  return [locale.value === 'vi' ? fallbackContent.story : t('product_detail.fallback_story')]
})
const storyText = computed(() => storyParagraphs.value.join(' '))
const architectureDocuments = computed(() => {
  const projectDocuments = locale.value === 'en'
    ? detailFallback.value?.architecture_documents_en
    : detailFallback.value?.architecture_documents
  if (projectDocuments?.length) return projectDocuments
  return locale.value === 'vi'
    ? fallbackContent.architecture_documents
    : [
        t('product_detail.document_1'),
        t('product_detail.document_2'),
        t('product_detail.document_3'),
        t('product_detail.document_4'),
      ]
})
const descriptionBlocks = computed(() => {
  const blocks = articleContentToBlocks(model.value?.content)
    .filter(block => block.kind !== 'image' && block.kind !== 'video')
  if (blocks.length) return blocks
  const specificParagraphs = locale.value === 'en'
    ? detailFallback.value?.description_en
    : detailFallback.value?.description
  if (specificParagraphs?.length) {
    return specificParagraphs.map(text => ({ kind: 'paragraph' as const, text }))
  }
  const text = locale.value === 'vi' ? fallbackContent.description : t('product_detail.fallback_description')
  return [{ kind: 'paragraph' as const, text }]
})
const contentImages = computed(() => articleContentToBlocks(model.value?.content)
  .filter(block => block.kind === 'image')
  .map(block => getImage(block.text))
  .filter(Boolean))
const galleryImages = computed(() => localDetailGallery.value.length
  ? localDetailGallery.value
  : [...new Set([
      ...(model.value?.images || []),
      ...contentImages.value,
    ].filter(Boolean))])
const activeImage = computed(() => galleryImages.value[activeImageIndex.value] || model.value?.image || '')
const storyImage = computed(() => galleryImages.value[1] || galleryImages.value[0] || model.value?.image || '')
const descriptionParagraphs = computed(() => {
  const specificParagraphs = localizedFallbackList(detailFallback.value?.description, detailFallback.value?.description_en)
  if (specificParagraphs.length) return specificParagraphs
  const apiParagraphs = articleContentToBlocks(model.value?.content)
    .filter(block => block.kind === 'paragraph' || block.kind === 'list-item')
    .map(block => block.text)
    .filter(Boolean)
  if (apiParagraphs.length) return apiParagraphs
  return []
})
const closingParagraphs = computed(() => localizedFallbackList(
  detailFallback.value?.closing_paragraphs,
  detailFallback.value?.closing_paragraphs_en,
))
function localizedFallbackList(vietnamese?: string[], english?: string[]): string[] {
  return locale.value === 'en' ? english || vietnamese || [] : vietnamese || []
}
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
    { label: t('product_detail.style'), value: model.value.style },
    { label: t('product_detail.interior_area'), value: model.value.area },
    { label: t('product_detail.materials'), value: model.value.materials },
  ].filter(row => row.value)
})
const breadcrumbItems = computed(() => [
  { label: t('product_detail.breadcrumb_home'), to: '/' },
  { label: t('product_detail.breadcrumb_collection'), to: '/danh-muc-san-pham' },
  { label: model.value?.title || slug.value },
])
const consultationLink = computed(() => ({
  path: '/lien-he',
  hash: '#consultation-form',
  query: { model: model.value?.title || slug.value },
}))
const pageTitle = computed(() => model.value
  ? `${model.value.title} | ${t('product_detail.meta_title_suffix')}`
  : t('product_detail.not_found_title'))
const pageDescription = computed(() => truncateText(storyText.value, 160))
const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/danh-muc-san-pham/${encodeURIComponent(slug.value)}`)

watch(slug, () => {
  activeImageIndex.value = 0
})

function retryLoad(): void {
  void refresh()
}

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = '/images/pg.webp'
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

.content-shell,
.page-state {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
}

.product-hero {
  padding: 22px 0 clamp(56px, 7vw, 92px);
}

.product-hero :deep(.app-breadcrumb) {
  margin-bottom: clamp(28px, 4vw, 54px);
}

.product-hero :deep(.app-breadcrumb .breadcrumb-list) {
  font-size: 18px;
  text-transform: none;
}

.hero-grid,
.story-grid {
  display: grid;
  grid-template-columns: minmax(0, .92fr) minmax(0, 1.08fr);
  align-items: center;
  gap: clamp(34px, 6vw, 78px);
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--color-gold);
  font-size: 18px;
  font-weight: 600;
  letter-spacing: 1.6px;
  line-height: 1.5;
}

.eyebrow > span {
  width: 26px;
  height: 1px;
  flex: 0 0 26px;
  background: currentColor;
}

.hero-copy h1,
.story-copy h2,
.information-section > h2,
.closing-cta h2 {
  margin-top: 16px;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(36px, 5vw, 64px);
  font-weight: 400;
  letter-spacing: -1.5px;
  line-height: 1.13;
  text-wrap: balance;
}

.hero-facts {
  display: flex;
  margin-top: clamp(24px, 3.8vw, 40px);
  border: 1px solid var(--color-border);
}

.hero-fact {
  display: grid;
  align-content: center;
  gap: 9px;
  min-width: 0;
  min-height: 78px;
  padding: 13px clamp(12px, 2vw, 22px);
  border-right: 1px solid var(--color-border);
}

.hero-fact:last-child {
  border-right: 0;
}

.hero-fact span {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 18px;
  font-style: italic;
}

.hero-fact strong {
  color: var(--color-text);
  font-size: 18px;
  font-weight: 600;
}

.text-link {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  width: fit-content;
  margin-top: 26px;
  padding: 0 0 8px;
  border: 0;
  border-bottom: 1px solid rgba(214, 179, 106, .6);
  background: transparent;
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-size: 18px;
  text-decoration: none;
  cursor: pointer;
  transition: gap .2s ease, color .2s ease;
}

.text-link:hover {
  gap: 17px;
  color: var(--color-gold);
}

.model-hero-visual,
.story-image {
  overflow: hidden;
  background: var(--color-surface);
}

.model-hero-visual {
  aspect-ratio: 1.5;
}

.model-hero-visual img,
.story-image img,
.gallery-main img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.story-section {
  padding: clamp(48px, 6vw, 74px) 0;
  background: #292929;
}

.story-grid {
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
}

.story-image {
  aspect-ratio: 1.5;
}

.story-copy h2 {
  font-size: clamp(32px, 4.2vw, 52px);
}

.story-copy > p:not(.eyebrow) {
  margin-top: 16px;
  color: #d6d2ca;
  font-size: 18px;
  line-height: 1.9;
}

.gallery-section {
  padding-top: clamp(42px, 5vw, 72px);
}

.gallery-main {
  aspect-ratio: 1.5;
  overflow: hidden;
  background: var(--color-surface);
}

.gallery-main img {
  animation: image-enter .3s ease both;
}

.gallery-thumbnails {
  display: flex;
  gap: 12px;
  margin-top: 12px;
  overflow-x: auto;
  scrollbar-width: thin;
}

.gallery-thumbnail {
  flex: 1 0 0;
  min-width: 0;
  aspect-ratio: 1.5;
  overflow: hidden;
  padding: 0;
  border: 1px solid transparent;
  background: var(--color-surface);
  opacity: .62;
  cursor: pointer;
  transition: border-color .2s ease, opacity .2s ease;
}

.gallery-thumbnail:hover,
.gallery-thumbnail.is-active {
  border-color: var(--color-gold);
  opacity: 1;
}

.gallery-thumbnail img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.information-section {
  display: grid;
  grid-template-columns: minmax(220px, .7fr) minmax(0, 1.3fr);
  gap: clamp(30px, 7vw, 90px);
  padding-top: clamp(72px, 9vw, 110px);
}

.information-section > h2 {
  margin-top: 0;
}

.information-table {
  margin: 0;
}

.information-row {
  display: grid;
  grid-template-columns: minmax(130px, .7fr) minmax(0, 1.3fr);
  gap: 20px;
  padding: 13px 0;
  border-bottom: 1px solid var(--color-border);
  font-size: 18px;
  line-height: 1.6;
}

.information-row:first-child {
  padding-top: 3px;
}

.information-row dt {
  color: var(--color-text);
  font-weight: 600;
}

.information-row dd {
  margin: 0;
  color: var(--color-muted);
}

.description-section {
  display: grid;
  gap: clamp(38px, 6vw, 74px);
  padding-top: clamp(72px, 9vw, 110px);
}

.description-section.has-feature-details {
  gap: clamp(24px, 3vw, 40px);
}

.description-copy,
.documents {
  max-width: 100%;
  margin: 0 auto;
}

.description-copy {
  color: #d6d2ca;
  font-size: 18px;
  line-height: 1.95;
}

.detail-feature-image {
  margin: 0 0 22px;
}

.detail-feature-image + p {
  margin-top: 20px;
}

.detail-feature-image img {
  display: block;
  width: 100%;
  max-height: 760px;
  object-fit: cover;
}

.detail-feature-image figcaption {
  margin-top: 10px;
  color: var(--color-muted);
  font-size: 18px;
  text-align: center;
}

.description-copy .eyebrow {
  margin-bottom: 20px;
}

.description-copy h3 {
  margin: 28px 0 12px;
  color: var(--color-text);
  font-size: 18px;
  font-weight: 600;
}

.description-copy p + p {
  margin-top: 14px;
}

.description-copy blockquote {
  margin: 22px 0;
  padding-left: 18px;
  border-left: 1px solid var(--color-gold);
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-size: 20px;
}

.documents {
  color: #d6d2ca;
  font-size: 18px;
  line-height: 1.8;
}

.documents h2 {
  margin-bottom: 12px;
  color: var(--color-text);
  font-size: 20px;
  font-weight: 600;
}

.documents ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

.documents li {
  position: relative;
  padding-left: 16px;
}

.documents li::before {
  position: absolute;
  left: 0;
  color: var(--color-gold);
  content: '–';
}

.documents > p {
  margin-top: 10px;
  color: var(--color-muted);
  font-size: 18px;
}

.closing-cta {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 36px;
  min-height: 230px;
  margin-top: clamp(64px, 9vw, 110px);
  padding: clamp(30px, 5vw, 54px);
  overflow: hidden;
  border: 1px solid var(--color-border);
}

.cta-image,
.cta-overlay {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
}

.cta-image {
  object-fit: cover;
  filter: brightness(.28);
}

.cta-overlay {
  background: linear-gradient(90deg, rgba(13, 13, 13, .92), rgba(13, 13, 13, .55));
}

.cta-copy,
.cta-actions {
  position: relative;
  z-index: 1;
}

.closing-cta h2 {
  max-width: 580px;
  font-size: clamp(34px, 4.7vw, 58px);
}

.closing-cta h2 em {
  color: var(--color-champagne);
  font-weight: 400;
}

.cta-copy > p:last-child {
  max-width: 520px;
  margin-top: 12px;
  color: rgba(255, 255, 255, .76);
  font-size: 18px;
  line-height: 1.8;
}

.cta-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

.button-gold,
.button-outline {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  min-height: 44px;
  padding: 0 17px;
  border: 1px solid var(--color-gold);
  color: var(--color-text);
  font-size: 18px;
  font-weight: 600;
  letter-spacing: .7px;
  text-align: center;
  text-decoration: none;
  transition: background .2s ease, color .2s ease, border-color .2s ease;
}

.button-gold {
  background: var(--color-gold);
  color: #171615;
}

.button-gold:hover {
  background: var(--color-champagne);
  border-color: var(--color-champagne);
}

.button-outline {
  border-color: rgba(255, 255, 255, .55);
  background: rgba(0, 0, 0, .18);
}

.button-outline:hover {
  border-color: var(--color-gold);
  color: var(--color-champagne);
}

.page-state {
  min-height: 50vh;
  padding: clamp(70px, 10vw, 120px) 0;
  color: var(--color-muted);
  font-size: 18px;
  line-height: 1.8;
}

.page-state h1 {
  margin-top: 16px;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(36px, 5vw, 58px);
  font-weight: 400;
}

.page-state > p:not(.eyebrow) {
  margin-top: 12px;
}

.page-state .text-link {
  margin-top: 22px;
}

@media (max-width: 900px) {
  .information-section {
    grid-template-columns: minmax(180px, .65fr) minmax(0, 1.35fr);
    gap: 32px;
  }

  .closing-cta {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 680px) {
  .product-hero {
    padding-top: 16px;
  }

  .hero-grid,
  .story-grid,
  .information-section {
    grid-template-columns: 1fr;
  }

  .hero-grid,
  .story-grid {
    gap: 28px;
  }

  .hero-copy h1 {
    font-size: clamp(38px, 10vw, 54px);
    letter-spacing: -.8px;
  }

  .hero-facts {
    margin-top: 25px;
  }

  .hero-fact {
    flex: 1 1 0;
    padding: 12px 10px;
  }

  .hero-fact strong {
    font-size: 18px;
  }

  .model-hero-visual,
  .story-image {
    aspect-ratio: 1.25;
  }

  .gallery-main {
    aspect-ratio: 1.25;
  }

  .gallery-thumbnails {
    gap: 8px;
  }

  .gallery-thumbnail {
    flex: 0 0 clamp(76px, 20vw, 112px);
  }

  .information-section {
    gap: 24px;
  }

  .information-row {
    grid-template-columns: minmax(115px, .8fr) minmax(0, 1.2fr);
    gap: 14px;
    font-size: 18px;
  }

  .closing-cta {
    gap: 26px;
    padding: 28px 22px;
  }

  .cta-actions {
    align-items: stretch;
    flex-direction: column;
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: .01ms !important;
    animation-iteration-count: 1 !important;
    scroll-behavior: auto !important;
    transition-duration: .01ms !important;
  }
}
</style>
