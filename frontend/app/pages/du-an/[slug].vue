<template>
  <main class="model-detail-page">
    <div v-if="pending && !project" class="page-state" role="status">
      {{ t('project_detail.loading') }}
    </div>

    <section v-else-if="!project" class="page-state" role="alert">
      <p class="eyebrow"><span></span>{{ t('project_detail.not_found_eyebrow') }}</p>
      <h1>{{ t('project_detail.not_found_title') }}</h1>
      <p>{{ t('project_detail.not_found_desc') }}</p>
      <button v-if="apiError" type="button" class="text-link" @click="retryLoad">
        {{ t('project_detail.retry') }} <span aria-hidden="true">↻</span>
      </button>
      <NuxtLink v-else class="text-link" to="/du-an">
        {{ t('project_detail.back_to_projects') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </section>

    <article v-else class="model-detail">
      <ModelHero
        :model="model"
        :breadcrumb-items="breadcrumbItems"
        :hero-facts="heroFacts"
        :info-rows="detailRows"
        :consultation-link="consultationLink"
      />

      <ModelStory
        :image="storyImage"
        :image-alt="model.imageAlt"
        :paragraphs="storyParagraphs"
        :consultation-link="consultationLink"
      />

      <ModelDescription
        :detail-fallback="descriptionDetailFallback"
        :image-alt="model.imageAlt"
        :description-paragraphs="descriptionParagraphs"
        :description-blocks="descriptionBlocks"
        :architecture-documents="architectureDocuments"
        :closing-paragraphs="closingParagraphs"
      />

      <ModelGallery
        v-if="galleryImages.length"
        :images="galleryImages.slice(0, 5)"
        :fallback-image="model.image"
      />

      <ModelClosingCta
        :image="detailFallback?.cta_image || model.image"
        :description="localized(detailFallback?.cta_description, detailFallback?.cta_description_en)"
        :consultation-link="consultationLink"
      />

      <section
        v-if="sameCategoryProjects.length"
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
              v-for="(design, index) in sameCategoryProjects"
              :key="design.slug || design.title"
              class="related-design-card"
              role="listitem"
            >
              <ModelCard :model="design" :index="index" base-url="/du-an" />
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
        v-if="otherProjects.length"
        class="related-designs"
        :aria-labelledby="'other-designs-title'"
      >
        <h2 id="other-designs-title">{{ t('product_detail.other_designs_title') }}</h2>
        <div
          class="related-designs-track-wrap"
          :class="{
            'can-scroll-left': canScrollOtherProjectsLeft,
            'can-scroll-right': canScrollOtherProjectsRight,
          }"
        >
          <div
            ref="otherProjectsTrack"
            class="related-designs-track"
            role="list"
            @scroll.passive="updateOtherProjectsScroll"
          >
            <div
              v-for="(design, index) in otherProjects"
              :key="design.slug || design.title"
              class="related-design-card"
              role="listitem"
            >
              <ModelCard :model="design" :index="index" base-url="/du-an" />
            </div>
          </div>
          <span v-if="canScrollOtherProjectsLeft" class="related-designs-scroll-hint related-designs-scroll-hint-left" aria-hidden="true">
            <i class="fa-solid fa-angles-left"></i>
          </span>
          <span v-if="canScrollOtherProjectsRight" class="related-designs-scroll-hint related-designs-scroll-hint-right" aria-hidden="true">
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
import ModelDescription from '~/components/catalog/ModelDescription.vue'
import ModelClosingCta from '~/components/catalog/ModelClosingCta.vue'
import ModelCard from '~/components/catalog/ModelCard.vue'
import defaultSettings from '~/data/defaultSettings.json'
import homeData from '~/data/homeContent.json'
import { useI18n } from '~/composables/useI18n'
import { useNavigation } from '~/composables/useNavigation'
import { useRealEstate } from '~/composables/useRealEstate'
import { useScrollableTabs } from '~/composables/useScrollableTabs'
import type { HomeImageItem } from '~/types/content'
import { articleContentToBlocks } from '~/utils/articleContent'
import { truncateText, getImageUrl } from '~/utils/formatters'
import type { DetailModel, ProductDetailFallback } from '~/utils/catalogHelper'
import { localizedFallback, localizedFallbackList, getImage, getString } from '~/utils/catalogHelper'

interface ProjectApiResponse {
  success?: boolean
  data?: Record<string, any> | null
  message?: string
}

const route = useRoute()
const { t, locale } = useI18n()
const { siteUrl } = useNavigation()
const { getProject, getProjectPage, getProjects } = useRealEstate()
const slug = computed(() => String(route.params.slug || ''))

const {
  containerRef: sameCategoryTrack,
  canScrollLeft: canScrollSameCategoryLeft,
  canScrollRight: canScrollSameCategoryRight,
  updateTabs: updateSameCategoryScroll,
  refreshTabs: refreshSameCategoryScroll,
} = useScrollableTabs()

const {
  containerRef: otherProjectsTrack,
  canScrollLeft: canScrollOtherProjectsLeft,
  canScrollRight: canScrollOtherProjectsRight,
  updateTabs: updateOtherProjectsScroll,
  refreshTabs: refreshOtherProjectsScroll,
} = useScrollableTabs()

const fallbackProjectsList = (homeData.projects || []) as Array<HomeImageItem & { slug?: string; idProject?: string }>
const fallbackProject = computed(() => {
  return fallbackProjectsList.find(item => item.idProject === slug.value || item.slug === slug.value) || null
})

const fallbackContent = defaultSettings.product_detail_fallback
const productDetailFallbacks = (defaultSettings.product_detail_by_slug || {}) as Record<string, ProductDetailFallback>
const defaultDetailFallback = productDetailFallbacks['biet-thu-tan-co-dien-thanh-lich'] || null
const specificDetailFallback = computed(() => productDetailFallbacks[slug.value] || null)
const detailFallback = computed(() => specificDetailFallback.value || defaultDetailFallback)
const localDetailGallery = Array.from({ length: 8 }, (_, index) => `/images/mau-nha-detail/${index + 1}.webp`)

const { data: response, pending, error, refresh } = await useAsyncData<ProjectApiResponse | null>(
  () => `project-detail-${slug.value}`,
  async () => {
    if (!slug.value) return null
    const pageResponse = await getProjectPage(slug.value) as ProjectApiResponse
    return pageResponse.success
      ? pageResponse
      : getProject(slug.value) as Promise<ProjectApiResponse>
  },
  { watch: [slug], default: () => null },
)

const apiProjectPage = computed<Record<string, any> | null>(() => {
  const result = response.value
  if (!result?.success || !result.data) return null
  const projectData = result.data.data || result.data
  return Array.isArray(projectData) ? null : projectData
})

const apiProject = computed<Record<string, any> | null>(() => {
  const project = apiProjectPage.value?.project || apiProjectPage.value
  return Array.isArray(project) ? null : project
})

const { data: relatedProjectsResponse } = await useAsyncData(
  'project-detail-related-list',
  () => getProjects({ per_page: 24 }),
)

const allProjectsList = computed<HomeImageItem[]>(() => {
  const apiRelatedProjects = apiProjectPage.value?.related_projects
  const list = Array.isArray(apiRelatedProjects) && apiRelatedProjects.length
    ? apiRelatedProjects
    : relatedProjectsResponse.value?.data
  if (Array.isArray(list) && list.length) {
    return list.map((item: any) => {
      const imageValues = Array.isArray(item.images) ? item.images : Object.values(item.images || {})
      const raw = getImage(item.image || item.thumbnail || item.feature_image || imageValues[0])
      const image = (!raw || /600x600|resido\.local/i.test(raw)) ? '/images/pg.webp' : raw
      const categoryNames = item.categories?.map((c: any) => c.name).filter(Boolean) as string[] || (item.category?.name ? [item.category.name] : [])
      return {
        title: item.name || item.title || t('project_detail.breadcrumb_fallback'),
        category: categoryNames.join(' · ') || item.project_type || item.type || t('projects_page.default_category'),
        detail: item.location || item.city?.name || '',
        image,
        alt: item.name || item.title || '',
        slug: item.slug || item.slugable?.key || String(item.id),
      }
    })
  }
  return fallbackProjectsList.map(item => ({
    title: item.title,
    category: item.category || t('projects_page.default_category'),
    detail: item.detail || '',
    image: item.image || '/images/pg.webp',
    alt: item.title,
    slug: item.idProject,
  }))
})

function normalizeProjectToDetailModel(item: Record<string, any>): DetailModel {
  const categories = Array.isArray(item.categories)
    ? item.categories.map((c: any) => typeof c === 'string' ? c : c?.name).filter(Boolean)
    : (item.category?.name ? [item.category.name] : [])
  const content = getString(item.content)
  const contentImages = articleContentToBlocks(content)
    .filter(block => block.kind === 'image')
    .map(block => block.text)
    .filter(Boolean)
  const apiImageValues = Array.isArray(item.images) ? item.images : Object.values(item.images || {})
  const apiImages = apiImageValues.map(getImage).filter(Boolean)
  const images = [...new Set([...apiImages, ...contentImages])]
  const image = getImage(item.image || item.thumbnail || item.feature_image || item.floor_plans?.image)
    || images[0]
    || localDetailGallery[0]
    || '/images/pg.webp'

  const areaValue = getString(item.area || item.square)
  const areaNumber = Number(areaValue.replace(/[,\s]/g, ''))
  const area = areaValue && !/[a-z²]/i.test(areaValue) && Number.isFinite(areaNumber)
    ? `${new Intl.NumberFormat(locale.value === 'vi' ? 'vi-VN' : 'en-US').format(areaNumber)} m²`
    : areaValue

  const customFields: Record<string, string> = {}
  if (Array.isArray(item.custom_fields)) {
    item.custom_fields.forEach((f: any) => {
      if (f && f.name && f.value) {
        customFields[String(f.name).trim()] = String(f.value).trim()
      }
    })
  }

  const investorName = item.investor?.name || getString(item.investor)
  const finishDate = item.date_finish ? new Date(item.date_finish).getFullYear().toString() : ''
  const year = finishDate || customFields['Năm hoàn thành'] || customFields['Năm'] || ''
  const floors = item.number_floor ? `${item.number_floor} tầng` : (customFields['Số tầng'] || '')
  const style = customFields['Phong cách'] || customFields['Kiến trúc'] || item.project_type || ''
  const materials = customFields['Vật liệu'] || customFields['Vật liệu chính'] || ''
  const location = item.location || (item.city?.name ? `${item.city.name}` : '')

  return {
    title: getString(item.name || item.title) || slug.value,
    projectName: getString(item.name || item.title) || slug.value,
    category: categories.join(' · ') || item.project_type || item.type || t('projects_page.default_category'),
    image,
    imageAlt: getString(item.name || item.title) || slug.value,
    images: [...new Set([image, ...images].filter(Boolean))],
    description: getString(item.description),
    content,
    area: area || customFields['Diện tích'] || '',
    floors,
    type: item.project_type || item.type || categories[0] || '',
    heroStyle: style,
    style,
    year,
    materials,
    location,
  }
}

const mockModel = computed<DetailModel | null>(() => {
  const item = fallbackProject.value
  const specific = specificDetailFallback.value
  const defaults = specific || (item ? defaultDetailFallback : null)
  if (!item && !defaults) return null

  const title = localized(specific?.title, specific?.title_en) || item?.title || localized(defaults?.title, defaults?.title_en) || slug.value
  const fallbackImage = item?.image || '/images/pg.webp'

  return {
    title,
    projectName: localized(specific?.project_name, specific?.project_name_en) || item?.title || localized(defaults?.project_name, defaults?.project_name_en) || title,
    category: item?.category || localized(specific?.type, specific?.type_en) || localized(defaults?.type, defaults?.type_en) || t('projects_page.default_category'),
    image: localDetailGallery[0] || fallbackImage,
    imageAlt: item?.alt || title,
    images: localDetailGallery,
    description: '',
    content: '',
    area: specific?.area || defaults?.area || '',
    floors: localized(specific?.floors, specific?.floors_en) || localized(defaults?.floors, defaults?.floors_en) || '',
    type: localized(specific?.type, specific?.type_en) || item?.category || localized(defaults?.type, defaults?.type_en) || '',
    heroStyle: localized(specific?.hero_style, specific?.hero_style_en) || localized(defaults?.hero_style, defaults?.hero_style_en) || '',
    style: localized(specific?.style, specific?.style_en) || localized(defaults?.style, defaults?.style_en) || '',
    year: specific?.year || defaults?.year || '',
    materials: localized(specific?.materials, specific?.materials_en) || localized(defaults?.materials, defaults?.materials_en) || '',
    location: localized(specific?.location, specific?.location_en) || localized(defaults?.location, defaults?.location_en) || item?.detail || '',
  }
})

const project = computed<DetailModel | null>(() => {
  if (apiProject.value) {
    return normalizeProjectToDetailModel(apiProject.value)
  }
  return mockModel.value
})

const model = computed<DetailModel>(() => {
  return project.value || {
    title: '',
    projectName: '',
    category: '',
    image: '/images/pg.webp',
    imageAlt: '',
    images: [],
    description: '',
    content: '',
    area: '',
    floors: '',
    type: '',
    heroStyle: '',
    style: '',
    year: '',
    materials: '',
    location: '',
  }
})

function normalizeCategory(value: string): string {
  return value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

const currentCategorySlug = computed(() => normalizeCategory(model.value?.category || ''))

const sameCategoryProjects = computed(() => {
  if (!currentCategorySlug.value) return []
  return allProjectsList.value.filter(item =>
    item.slug !== slug.value
    && normalizeCategory(item.category) === currentCategorySlug.value,
  )
})

const otherProjects = computed(() => {
  return allProjectsList.value.filter(item =>
    item.slug !== slug.value
    && (!currentCategorySlug.value || normalizeCategory(item.category) !== currentCategorySlug.value),
  )
})

watch([sameCategoryProjects, otherProjects], async () => {
  await nextTick()
  refreshSameCategoryScroll()
  refreshOtherProjectsScroll()
}, { immediate: true })

if (import.meta.server && !pending.value && !project.value) {
  const event = useRequestEvent()
  if (event) setResponseStatus(event, 404)
}

const apiError = computed(() => Boolean(error.value || (response.value && !response.value.success && response.value.message)))

function retryLoad(): void {
  void refresh()
}

function localized(vietnamese?: string, english?: string): string {
  return localizedFallback(locale.value, vietnamese, english)
}

function localizedList(vietnamese?: string[], english?: string[]): string[] {
  return localizedFallbackList(locale.value, vietnamese, english)
}

const storyParagraphs = computed(() => {
  const apiParagraphs = articleContentToBlocks(model.value?.description)
    .map(block => block.text)
    .filter(Boolean)
  if (apiParagraphs.length) return apiParagraphs
  const specificParagraphs = locale.value === 'en'
    ? detailFallback.value?.story_en
    : detailFallback.value?.story
  if (specificParagraphs?.length) return specificParagraphs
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

const galleryImages = computed(() => [...new Set([
  ...(model.value?.images || []),
  ...contentImages.value,
].filter(Boolean))])

const storyImage = computed(() => galleryImages.value[1] || galleryImages.value[0] || model.value?.image || '')

const descriptionParagraphs = computed(() => {
  const apiParagraphs = articleContentToBlocks(model.value?.content)
    .filter(block => block.kind === 'paragraph' || block.kind === 'list-item')
    .map(block => block.text)
    .filter(Boolean)
  if (apiParagraphs.length) return apiParagraphs
  return localizedList(detailFallback.value?.description, detailFallback.value?.description_en)
})

const descriptionDetailFallback = computed(() => {
  if (!detailFallback.value) return null
  if (apiProject.value && (model.value?.content || model.value?.description)) {
    return { ...detailFallback.value, feature_images: undefined }
  }
  return detailFallback.value
})

const closingParagraphs = computed(() => localizedList(
  detailFallback.value?.closing_paragraphs,
  detailFallback.value?.closing_paragraphs_en,
))

const heroFacts = computed(() => {
  if (!model.value) return []
  if (apiProject.value) {
    const projectData = apiProject.value
    const statusValue = getString(projectData.status?.value || projectData.status).toLowerCase()
    const statusLabel = statusValue === 'selling'
      ? t('project_detail.status_selling')
      : statusValue === 'upcoming'
        ? t('project_detail.status_upcoming')
        : statusValue === 'sold'
          ? t('project_detail.status_sold')
          : getString(projectData.status)
    const numberFormat = new Intl.NumberFormat(locale.value === 'vi' ? 'vi-VN' : 'en-US')
    const priceFrom = projectData.price_from
    const priceTo = projectData.price_to
    const prices = priceFrom === null || priceFrom === undefined || priceTo === null || priceTo === undefined
      ? []
      : [Number(priceFrom), Number(priceTo)]
    const priceRange = prices.length === 2 && prices.every(Number.isFinite)
      ? prices.sort((first, second) => first - second).map(price => numberFormat.format(price)).join(' – ')
      : ''

    return [
      { label: t('project_detail.categories'), value: model.value.category },
      { label: t('project_detail.blocks'), value: getString(projectData.number_block) },
      { label: t('product_detail.floors'), value: getString(projectData.number_floor) },
      { label: t('project_detail.units'), value: getString(projectData.number_flat) },
      { label: t('project_detail.price_range'), value: priceRange },
      { label: t('project_detail.status'), value: statusLabel },
    ].map(fact => ({ ...fact, value: fact.value || '—' }))
  }

  // Chỉ show year + area + location — không lặp lại với bảng dưới
  return [
    model.value.year ? { label: t('product_detail.year'), value: model.value.year } : null,
    model.value.area ? { label: t('product_detail.area'), value: model.value.area } : null,
    model.value.location ? { label: t('product_detail.location'), value: model.value.location } : null,
  ].filter((fact): fact is { label: string; value: string } => Boolean(fact))
})

const detailRows = computed(() => {
  if (!model.value) return []
  if (apiProject.value) {
    const projectData = apiProject.value
    const floorPlans = projectData.floor_plans || {}
    const features = Array.isArray(projectData.features)
      ? projectData.features.map((feature: any) => getString(feature?.name || feature)).filter(Boolean).join(', ')
      : ''
    const facilities = Array.isArray(projectData.facilities)
      ? projectData.facilities.map((facility: any) => {
          const name = getString(facility?.name || facility)
          const distance = getString(facility?.pivot?.distance)
          return name && distance ? `${name} (${distance})` : name
        }).filter(Boolean).join(', ')
      : ''
    const investor = getString(projectData.investor?.name || projectData.investor)

    return [
      { label: t('product_detail.location'), value: model.value.location },
      { label: t('project_detail.finish_date'), value: formatProjectDate(projectData.date_finish) },
      { label: t('project_detail.sale_date'), value: formatProjectDate(projectData.date_sell) },
      { label: t('project_detail.investor'), value: investor },
      { label: t('project_detail.bedrooms'), value: getString(floorPlans.bedrooms) },
      { label: t('project_detail.bathrooms'), value: getString(floorPlans.bathrooms) },
      { label: t('project_detail.features'), value: features },
      { label: t('project_detail.facilities'), value: facilities },
    ].filter(row => Boolean(row.value))
  }

  // style: ưu tiên customField 'Phong cách', không fallback sang category
  const styleVal = model.value.style || model.value.heroStyle || ''
  // type: loại hình dự án (project_type), không dùng danh mục
  const typeVal = model.value.type || ''
  // category chỉ hiện khi khác type
  const categoryVal = model.value.category && model.value.category !== typeVal ? model.value.category : ''
  return [
    { label: t('product_detail.project_name'), value: model.value.projectName },
    { label: t('product_detail.type'), value: typeVal || model.value.category },
    { label: t('product_detail.floors'), value: model.value.floors },
    { label: t('product_detail.style'), value: styleVal },
    { label: t('product_detail.materials'), value: model.value.materials },
    { label: 'Danh mục', value: categoryVal },
    { label: 'Đơn vị thực hiện', value: 'WECONS – Tổng thầu thiết kế & thi công' },
  ].filter(row => Boolean(row.value))
})

function formatProjectDate(value: unknown): string {
  const dateValue = getString(value)
  if (!dateValue) return ''

  const date = new Date(dateValue)
  return Number.isNaN(date.getTime())
    ? dateValue
    : new Intl.DateTimeFormat(locale.value === 'vi' ? 'vi-VN' : 'en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
      }).format(date)
}

const breadcrumbItems = computed(() => [
  { label: t('project_detail.breadcrumb_home'), to: '/' },
  { label: t('project_detail.breadcrumb_projects'), to: '/du-an' },
  { label: model.value?.title || slug.value },
])

const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/du-an/${encodeURIComponent(slug.value)}`)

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

const pageTitle = computed(() => model.value?.title
  ? `${model.value.title} | ${t('project_detail.meta_title_suffix')}`
  : t('project_detail.not_found_title'))

const pageDescription = computed(() => {
  let clean = truncateText(storyText.value, 155)
  if (clean.length < 120) {
    clean = `${clean} - Khám phá dự án thiết kế kiến trúc và thi công trọn gói từ WE Construction.`
  }
  if (clean.length > 155) {
    clean = `${clean.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...`
  }
  return clean
})

useHead(() => ({
  title: pageTitle.value,
  meta: [
    { name: 'description', content: pageDescription.value },
    { property: 'og:type', content: 'article' },
    { property: 'og:title', content: pageTitle.value },
    { property: 'og:description', content: pageDescription.value },
    { property: 'og:url', content: canonicalUrl.value },
    { property: 'og:image', content: model.value?.image || '' },
    { name: 'robots', content: project.value ? 'index, follow' : 'noindex, nofollow' },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl.value }],
  script: project.value ? [{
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
