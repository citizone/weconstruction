<template>
  <main class="projects-page">
    <EditorialPageHero
      title-id="projects-title"
      compact
      :breadcrumb-home="t('house_models_page.breadcrumb_home')"
      :breadcrumb-label="t('project_detail.breadcrumb_projects')"
      :eyebrow="projectsHero.eyebrow || t('projects_page.hero_eyebrow')"
      :title="projectsHero.title || t('projects_page.hero_title')"
      :description="projectsHero.description || t('projects_page.hero_desc')"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="t('projects_page.hero_image_alt')"
    />

    <FeaturedProjectsSlider
      v-if="featuredProjects.length"
      :projects="featuredProjects"
      :title="projectsHero.section_title || t('projects_page.section_title')"
      view-all-url="/du-an"
      :button-text="projectsHero.cta_text || t('projects_page.hero_cta')"
    />

    <section class="collection-section" aria-labelledby="projects-list-title">
      <div class="collection-heading">
        <p class="section-kicker">{{ projectsHero.section_eyebrow || t('projects_page.section_eyebrow') }}</p>
        <h2 id="projects-list-title">{{ projectsHero.section_title || t('projects_page.section_title') }}</h2>
        <p class="collection-description">
          {{ projectsHero.section_description || t('projects_page.section_desc') }}
        </p>
      </div>

      <div
        v-if="categoryTabsList.length > 1"
        class="category-tabs-wrap"
        :class="{
          'can-scroll-left': canScrollLeft,
          'can-scroll-right': canScrollRight,
        }"
      >
        <div
          ref="categoryTabs"
          class="category-tabs"
          :class="{ 'can-scroll': canScrollLeft || canScrollRight }"
          role="tablist"
          :aria-label="t('house_models_page.category_filter')"
          @scroll.passive="updateCategoryTabs"
        >
          <button
            v-for="cat in categoryTabsList"
            :key="cat.id"
            class="category-tab"
            :class="{ 'is-active': activeCategory === cat.id }"
            type="button"
            role="tab"
            :aria-selected="activeCategory === cat.id"
            @click="selectCategory(cat.id)"
          >
            {{ cat.label }}
          </button>
        </div>
        <span v-if="canScrollLeft" class="category-tabs-scroll-hint category-tabs-scroll-hint-left" aria-hidden="true">
          <i class="fa-solid fa-angles-left"></i>
        </span>
        <span v-if="canScrollRight" class="category-tabs-scroll-hint category-tabs-scroll-hint-right" aria-hidden="true">
          <i class="fa-solid fa-angles-right"></i>
          <span class="category-tabs-scroll-label">{{ t('house_models_page.swipe_categories') }}</span>
        </span>
      </div>

      <div v-if="loading && !projects.length" class="page-state" role="status">
        <AppFeedbackState type="loading" :description="t('projects_page.loading')" />
      </div>

      <div v-else-if="errorMessage && !projects.length" class="page-state" role="alert">
        <AppFeedbackState
          type="error"
          :description="errorMessage"
          :retry-label="t('projects_page.retry')"
          @retry="loadProjects"
        />
      </div>

      <div v-else-if="paginatedProjects.length" class="models-grid" role="tabpanel">
        <ModelCard
          v-for="(item, index) in paginatedProjects"
          :key="`${item.slug || item.title}-${index}`"
          :model="item"
          :index="(currentPage - 1) * pageSize + index"
          base-url="/du-an"
        />
      </div>

      <p v-else class="models-empty">
        {{ t('projects_page.empty_desc') }}
      </p>

      <nav v-if="pageCount > 1" class="pagination" :aria-label="t('house_models_page.pagination_label')">
        <button
          class="page-control"
          type="button"
          :disabled="currentPage === 1"
          :aria-label="t('house_models_page.previous_page')"
          @click="changePage(currentPage - 1)"
        >
          ‹
        </button>
        <button
          v-for="page in pageCount"
          :key="page"
          class="page-number"
          :class="{ 'is-active': page === currentPage }"
          type="button"
          :aria-current="page === currentPage ? 'page' : undefined"
          @click="changePage(page)"
        >
          {{ page }}
        </button>
        <span v-if="pageCount > 3" class="page-ellipsis" aria-hidden="true">…</span>
        <span v-if="pageCount > 3" class="page-total">{{ pageCount }}</span>
        <button
          class="page-control"
          type="button"
          :disabled="currentPage === pageCount"
          :aria-label="t('house_models_page.next_page')"
          @click="changePage(currentPage + 1)"
        >
          ›
        </button>
      </nav>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import ModelCard from '~/components/catalog/ModelCard.vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import AppFeedbackState from '~/components/common/AppFeedbackState.vue'
import type { HomeImageItem } from '~/types/content'
import type { ApiProject } from '~/types/project'
import { useRealEstate } from '~/composables/useRealEstate'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useContent } from '~/composables/useContent'
import { useScrollableTabs } from '~/composables/useScrollableTabs'
import { normalizeImageUrl } from '~/utils/imageHelper'

interface ProjectCardItem extends HomeImageItem {
  categorySlug?: string
  rawCategories?: string[]
}

const { t, locale } = useI18n()
const route = useRoute()
const { settings } = useSiteSettings()
const { getProjects } = useRealEstate()
const { siteUrl } = useNavigation()

const activeCategory = ref('all')
const currentPage = ref(1)
const pageSize = 12

const {
  containerRef: categoryTabs,
  canScrollLeft,
  canScrollRight,
  updateTabs: updateCategoryTabs,
  refreshTabs: refreshCategoryTabs,
} = useScrollableTabs()

const { data: response, pending: loading, error, refresh: loadProjects } = await useAsyncData(
  'projects-list-page',
  () => getProjects({ per_page: 60 }),
)

const errorMessage = computed(() => {
  if (error.value) return t('projects_page.error_load')
  if (response.value && !response.value.success && response.value.message) return response.value.message
  return ''
})

const defaultProjects = computed<ProjectCardItem[]>(() => {
  const fallbackList: Array<Record<string, any>> = []
  return fallbackList.map((item, index) => ({
    title: item.title || t('project_detail.breadcrumb_fallback'),
    category: item.category || t('projects_page.default_category'),
    detail: item.detail || '',
    image: item.image || '/images/pg.webp',
    alt: item.title || '',
    slug: item.idProject || `du-an-${index + 1}`,
    categorySlug: item.category ? normalizeCategorySlug(item.category) : '',
    rawCategories: item.category ? [item.category] : [],
  }))
})

function normalizeCategorySlug(val: string): string {
  return val
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

const projects = computed<ProjectCardItem[]>(() => {
  const data = response.value?.data
  if (Array.isArray(data) && data.length) {
    return data
      .filter((item: ApiProject): item is ApiProject & { id: number | string } => item?.id !== undefined && Boolean(item.name || item.title))
      .map((item: ApiProject) => {
        const raw = (typeof item.image === 'string' ? item.image : (item.image?.url || item.image?.thumb || item.images?.[0] || '')).trim()
        const image = (!raw || /600x600|resido\.local/i.test(raw)) ? '/images/pg.webp' : raw
        const categoryNames = item.categories?.map(c => c.name).filter(Boolean) as string[] || (item.category?.name ? [item.category.name] : [])
        const categoryStr = categoryNames.join(' · ') || (item.project_type || item.type || t('projects_page.default_category'))
        const areaStr = item.area || item.square ? `${item.area || item.square}` : ''
        const locationStr = item.location || item.city?.name || ''
        const detailParts = [areaStr, locationStr].filter(Boolean)
        const detail = detailParts.join(' · ')

        return {
          title: item.name || item.title || t('project_detail.breadcrumb_fallback'),
          category: categoryStr,
          detail,
          image,
          alt: item.name || item.title || '',
          slug: item.slug || item.slugable?.key || String(item.id),
          categorySlug: categoryNames[0] ? normalizeCategorySlug(categoryNames[0]) : '',
          rawCategories: categoryNames,
        }
      })
  }
  return defaultProjects.value
})

const categoryTabsList = computed(() => {
  const set = new Map<string, string>()
  projects.value.forEach(p => {
    p.rawCategories?.forEach(catName => {
      const slug = normalizeCategorySlug(catName)
      if (slug && !set.has(slug)) {
        set.set(slug, catName)
      }
    })
  })
  const list = Array.from(set.entries()).map(([slug, name]) => ({
    id: slug,
    label: name,
  }))
  return [
    { id: 'all', label: t('house_models_page.category_all') },
    ...list,
  ]
})

const filteredProjects = computed(() => {
  if (activeCategory.value === 'all') return projects.value
  return projects.value.filter(p => {
    return p.categorySlug === activeCategory.value
      || p.rawCategories?.some(cat => normalizeCategorySlug(cat) === activeCategory.value)
  })
})

const pageCount = computed(() => Math.ceil(filteredProjects.value.length / pageSize) || 1)
const paginatedProjects = computed(() => {
  const start = (currentPage.value - 1) * pageSize
  return filteredProjects.value.slice(start, start + pageSize)
})

const featuredProjects = computed<HomeImageItem[]>(() => {
  return projects.value.slice(0, 6)
})

const heroImage = computed(() =>
  normalizeImageUrl(projectsHero.value.image)
  || settings.value?.projects_banner
  || '/images/pg.webp',
)
const heroImageMobile = computed(() =>
  normalizeImageUrl(projectsHero.value.image_mobile)
  || settings.value?.default_page_banner_mobile
  || '/images/pg-mobile.webp',
)

watch([categoryTabsList, locale], async () => {
  await nextTick()
  refreshCategoryTabs()
})

watch(
  () => route.query.category,
  (categoryId) => {
    const match = categoryTabsList.value.find(item => item.id === categoryId)
    activeCategory.value = match?.id || 'all'
    currentPage.value = 1
  },
  { immediate: true },
)

function selectCategory(categoryId: string): void {
  activeCategory.value = categoryId
  currentPage.value = 1
}

function changePage(page: number): void {
  if (page < 1 || page > pageCount.value) return
  currentPage.value = page
}

// CMS hero content and SEO are managed in admin (Quản trị Website > Dự án);
// settings and i18n values remain as fallbacks.
const { getPage } = useContent()
const { data: projectsCmsPage } = await useAsyncData('frontend-page-projects', async () => {
  const response = await getPage('projects')
  return response?.success ? response.data : null
}, { default: () => null })
const projectsSeo = computed(() => (projectsCmsPage.value?.seo || {}) as Record<string, string>)
const projectsHero = computed(() => {
  const section = (projectsCmsPage.value?.sections || []).find((item: { key?: string }) => item.key === 'hero')
  return (section?.content || {}) as Record<string, string>
})
const title = computed(() => projectsSeo.value.title || t('projects_page.meta_title'))
const description = computed(() => projectsSeo.value.description || t('projects_page.meta_desc'))
const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/du-an`
const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: t('project_detail.breadcrumb_home'),
      item: `${siteUrl.replace(/\/$/, '')}/`,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: t('project_detail.breadcrumb_projects'),
      item: canonicalUrl,
    },
  ],
}))

useHead({
  title: title.value,
  meta: [
    { name: 'description', content: description.value },
    { property: 'og:title', content: title.value },
    { property: 'og:description', content: description.value },
    { property: 'og:url', content: canonicalUrl },
    { property: 'og:type', content: 'website' },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [{
    type: 'application/ld+json',
    textContent: JSON.stringify(breadcrumbSchema.value),
  }],
})
</script>

<style scoped>
.projects-page {
  --page-gutter: clamp(20px, 5vw, 76px);
  overflow: clip;
  background: #111;
  color: var(--color-text);
}

.section-kicker {
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.collection-section {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(58px, 7vw, 90px) 0 clamp(70px, 8vw, 100px);
}

.collection-heading {
  text-align: center;
}

.collection-heading h2 {
  margin-top: 9px;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(30px, 4vw, 52px);
  font-weight: 400;
  line-height: 1.2;
}

.collection-description {
  max-width: 650px;
  margin: 14px auto 0;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.7;
}

.category-tabs {
  gap: 0 14px;
  margin: 0;
  overflow-x: auto;
  padding-block: 8px;
  scrollbar-width: none;
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
  justify-content: flex-start;
}

.category-tabs.can-scroll {
  justify-content: flex-start;
}

.category-tabs-wrap {
  position: relative;
  margin: 30px 0 26px;
}

.category-tabs-scroll-hint {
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

.category-tabs-scroll-hint-left {
  left: 0;
  animation: model-scroll-hint-left 1s ease-in-out infinite;
}

.category-tabs-scroll-hint-right {
  right: 0;
  animation: model-scroll-hint-right 1s ease-in-out infinite;
}

.category-tabs-scroll-label {
  display: none;
}

.category-tabs-wrap.can-scroll-right::after,
.category-tabs-wrap.can-scroll-left::before {
  position: absolute;
  z-index: 1;
  top: 0;
  bottom: 0;
  width: 38px;
  content: "";
  pointer-events: none;
}

.category-tabs-wrap.can-scroll-right::after {
  right: 0;
  background: linear-gradient(90deg, transparent, rgba(17, 17, 17, .94));
}

.category-tabs-wrap.can-scroll-left::before {
  left: 0;
  background: linear-gradient(270deg, transparent, rgba(17, 17, 17, .94));
}

@keyframes model-scroll-hint-right {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(4px, -50%); }
}

@keyframes model-scroll-hint-left {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(-4px, -50%); }
}

.category-tabs::-webkit-scrollbar {
  display: none;
}

.category-tab {
  position: relative;
  flex: 0 0 auto;
  display: inline-flex;
  min-height: 28px;
  align-items: center;
  padding: 10px 14px;
  border: 1px solid rgba(245, 242, 235, .22);
  background: transparent;
  color: rgba(245, 242, 235, .72);
  font-size: 15px;
  line-height: 1.4;
  white-space: nowrap;
  cursor: pointer;
  transition:
    color .2s ease,
    transform .28s cubic-bezier(.22, 1, .36, 1),
    box-shadow .28s ease,
    background-color .2s ease,
    border-color .2s ease;
  margin-bottom: 10px;
}

.category-tab::after {
  position: absolute;
  right: 100%;
  bottom: 0;
  left: 0;
  height: 1px;
  background: var(--color-gold);
  content: "";
  transition: right .2s ease;
}

.category-tab:hover::after,
.category-tab:focus-visible::after,
.category-tab.is-active::after {
  right: 0;
}

.category-tab:hover,
.category-tab:focus-visible,
.category-tab.is-active {
  color: var(--color-gold);
}

.category-tab:hover,
.category-tab:focus-visible {
  background: rgba(214, 179, 106, .06);
}

.category-tab.is-active {
  background: rgba(214, 179, 106, .09);
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
  .category-tab:hover,
  .category-tab:focus-visible {
    z-index: 1;
    border-color: rgba(214, 179, 106, .65);
    box-shadow: -1px 6px 11px rgba(0, 0, 0, .34), 0 3px 8px rgba(214, 179, 106, .12);
    transform: perspective(600px) translate3d(2px, -5px, 8px) rotateX(2deg) rotateY(-4deg);
  }
}

.page-state,
.models-empty {
  padding: 18px;
  border: 1px solid rgba(223, 223, 223, .24);
  color: var(--color-muted);
  text-align: center;
}

.models-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 32px;
  color: var(--color-text);
}

.page-control,
.page-number {
  display: grid;
  min-width: 30px;
  height: 34px;
  place-items: center;
  border: 0;
  border-bottom: 1px solid transparent;
  background: transparent;
  color: inherit;
  font-size: 12px;
  cursor: pointer;
}

.page-control { font-size: 20px; }
.page-control:disabled { color: #62605b; cursor: default; }
.page-number:hover,
.page-number.is-active { border-bottom-color: var(--color-gold); color: var(--color-gold); }
.page-ellipsis,
.page-total { color: var(--color-muted); font-size: 12px; }

@media (max-width: 900px) {
  .category-tabs { justify-content: flex-start; scrollbar-width: none; }
  .models-grid { grid-template-columns: minmax(0, 1fr); }
}

@media (max-width: 600px) {
  .collection-section { padding-top: 52px; }
  .models-grid { gap: 22px; }
  .category-tabs-wrap {
    margin-left: calc(var(--page-gutter) * -1);
    margin-right: calc(var(--page-gutter) * -1);
  }
  .category-tabs { margin-right: 0; margin-left: 0; padding: 8px var(--page-gutter); }

  .category-tabs-wrap.can-scroll-right::after {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 6px;
    width: 94px;
    background: linear-gradient(90deg, transparent, rgba(17, 17, 17, .94) 35%);
    content: "";
    pointer-events: none;
  }

  .category-tabs-wrap.can-scroll-left::before {
    top: 0;
    bottom: 6px;
    width: 38px;
  }

  .category-tabs-scroll-hint {
    gap: 4px;
    width: auto;
    padding-left: 12px;
    color: var(--color-gold);
    font-size: 12px;
    white-space: nowrap;
  }

  .category-tabs-scroll-hint-left {
    left: 0;
    width: 36px;
    height: 36px;
    padding: 0;
  }

  .category-tabs-scroll-hint-right {
    right: 0;
    display: inline-flex;
    align-items: center;
    height: 36px;
  }

  .category-tabs-scroll-label {
    display: inline;
  }

  .category-tabs-scroll-hint i {
    font-size: 14px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-tabs-scroll-hint {
    animation: none;
  }

  .category-tab,
  .page-number { transition: none; }
}
</style>
