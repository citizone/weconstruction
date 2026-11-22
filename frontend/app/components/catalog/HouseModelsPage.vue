<template>
  <main class="house-models-page">
    <EditorialPageHero
      title-id="models-title"
      compact
      :breadcrumb-home="t('house_models_page.breadcrumb_home')"
      :breadcrumb-label="t('house_models_page.breadcrumb_current')"
      :eyebrow="heroContent.eyebrow || t('house_models_page.hero_eyebrow')"
      :title="heroContent.title || t('house_models_page.hero_title')"
      :description="heroContent.description || t('house_models_page.collection_desc')"
      :image="props.image"
      :image-mobile="props.imageMobile"
      :image-alt="heroContent.image_alt || t('house_models_page.hero_image_alt')"
    />

    <FeaturedProjectsSlider
      :projects="featuredProjects"
      :title="featuredProjectsContent.title"
      :view-all-url="featuredProjectsContent.viewAllUrl"
      :button-text="featuredProjectsContent.buttonText"
    />

    <section class="collection-section" aria-labelledby="collection-title">
      <div class="collection-heading">
        <p class="section-kicker">{{ collectionContent.eyebrow || t('house_models_page.collection_eyebrow') }}</p>
        <h2 id="collection-title">{{ collectionContent.title || t('house_models_page.collection_title') }}</h2>
        <p class="collection-description">
          {{ collectionContent.description || t('house_models_page.collection_desc') }}
        </p>
      </div>

      <div
        v-if="categoryFilterEnabled"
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
            v-for="category in categories"
            :key="category.id"
            class="category-tab"
            :class="{ 'is-active': activeCategory === category.id }"
            type="button"
            role="tab"
            :aria-selected="activeCategory === category.id"
            @click="selectCategory(category.id)"
          >
            {{ category.label }}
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
      <p v-if="categoryFilterEnabled && categoriesError" class="category-load-error" role="alert">
        {{ t('house_models_page.categories_error') }}
      </p>

      <div v-if="paginatedDesigns.length" class="models-grid" role="tabpanel">
        <ModelCard
          v-for="(model, index) in paginatedDesigns"
          :key="`${model.title}-${index}`"
          :model="model"
          :index="(currentPage - 1) * configuredPageSize + index"
        />
      </div>
      <p v-else class="models-empty">
        {{ catalogContent.empty_message || t('house_models_page.category_empty') }}
      </p>

      <nav v-if="paginationEnabled && pageCount > 1" class="pagination" :aria-label="t('house_models_page.pagination_label')">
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
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import ModelCard from '~/components/catalog/ModelCard.vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import homeData from '~/data/homeContent.json'
import type { HomeImageItem } from '~/types/content'
import { useI18n } from '~/composables/useI18n'
import { useHouseModelCategories } from '~/composables/useHouseModelCategories'
import { toSafeText } from '~/utils/formatters'
import { useScrollableTabs } from '~/composables/useScrollableTabs'

interface DesignItem extends HomeImageItem {
  categorySlug: string
}

interface ModelsPageData {
  sections?: Array<{
    key: string
    content?: Record<string, unknown>
  }>
}

const { t, locale } = useI18n()
const route = useRoute()
const designs = homeData.designs as DesignItem[]
const activeCategory = ref('all')
const currentPage = ref(1)
const {
  containerRef: categoryTabs,
  canScrollLeft,
  canScrollRight,
  updateTabs: updateCategoryTabs,
  refreshTabs: refreshCategoryTabs,
} = useScrollableTabs()

const props = withDefaults(defineProps<{
  image: string
  imageMobile?: string
  pageData?: ModelsPageData | null
}>(), {
  image: '/images/pg.webp',
  imageMobile: '/images/pg-mobile.webp',
  pageData: null,
})

const { categories, error: categoriesError } = await useHouseModelCategories()
const getSectionContent = (key: string): Record<string, unknown> => {
  const content = props.pageData?.sections?.find(section => section.key === key)?.content
  return content && typeof content === 'object' && !Array.isArray(content) ? content : {}
}
const heroContent = computed(() => ({
  eyebrow: toSafeText(getSectionContent('hero').eyebrow),
  title: toSafeText(getSectionContent('hero').title),
  description: toSafeText(getSectionContent('hero').description),
  image_alt: toSafeText(getSectionContent('hero').image_alt),
}))
const featuredProjectsContent = computed(() => {
  const content = getSectionContent('featured_projects_slider')
  const slides = Array.isArray(content.slides) ? content.slides : []
  const projects = slides
    .filter((slide): slide is Record<string, unknown> => !!slide && typeof slide === 'object' && !Array.isArray(slide))
    .map((slide): HomeImageItem => {
      const title = toSafeText(slide.title)
      const url = toSafeText(slide.url)
      const detailRoute = url.match(/^\/du-an\/([^/?#]+)/)
      return {
        title,
        category: toSafeText(slide.category),
        detail: toSafeText(slide.detail),
        image: toSafeText(slide.image),
        alt: toSafeText(slide.alt, title),
        slug: detailRoute?.[1],
      }
    })
  const rawButtonUrl = toSafeText(content.button_url || content.view_all_url || content['button-plug'])
  const viewAllUrl = !rawButtonUrl
    ? '/du-an'
    : rawButtonUrl.startsWith('/') || rawButtonUrl.startsWith('http')
      ? rawButtonUrl
      : `/${rawButtonUrl}`

  return {
    title: toSafeText(content.title),
    buttonText: toSafeText(content.button_text || content.button),
    viewAllUrl,
    projects: projects.length ? projects : homeData.projects as HomeImageItem[],
  }
})
const collectionContent = computed(() => {
  const content = getSectionContent('collection_header')
  return {
    eyebrow: toSafeText(content.eyebrow),
    title: toSafeText(content.title),
    description: toSafeText(content.description),
  }
})
const catalogContent = computed(() => getSectionContent('model_catalog'))
const categoryFilterEnabled = computed(() => catalogContent.value.category_filter_enabled !== false)
const paginationEnabled = computed(() => catalogContent.value.pagination_enabled !== false)
const configuredPageSize = computed(() => {
  const value = Number(catalogContent.value.page_size)
  return Number.isInteger(value) && value > 0 ? value : 12
})
const featuredProjects = computed(() => featuredProjectsContent.value.projects)

watch([categories, locale], async () => {
  await nextTick()
  refreshCategoryTabs()
})

watch(
  () => route.query.category,
  (categoryId) => {
    const category = categories.value.find(item => item.id === categoryId)
    activeCategory.value = category?.id || 'all'
    currentPage.value = 1
  },
  { immediate: true },
)

const filteredDesigns = computed(() =>
  !categoryFilterEnabled.value || activeCategory.value === 'all'
    ? designs
    : designs.filter((design) => {
        const category = categories.value.find(item => item.id === activeCategory.value)
        const normalizedCategoryName = category?.label
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '')
          .toLowerCase()
        const normalizedDesignCategory = design.category
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '')
          .toLowerCase()

        return design.categorySlug === activeCategory.value
          || Boolean(normalizedCategoryName && normalizedDesignCategory.includes(normalizedCategoryName))
      }),
)
const pageCount = computed(() => paginationEnabled.value
  ? Math.ceil(filteredDesigns.value.length / configuredPageSize.value)
  : 1)
const paginatedDesigns = computed(() => {
  if (!paginationEnabled.value) return filteredDesigns.value
  const start = (currentPage.value - 1) * configuredPageSize.value
  return filteredDesigns.value.slice(start, start + configuredPageSize.value)
})

function selectCategory(categoryId: string): void {
  activeCategory.value = categoryId
  currentPage.value = 1
}

function changePage(page: number): void {
  if (page < 1 || page > pageCount.value) return
  currentPage.value = page
}
</script>

<style scoped>
.house-models-page {
  --page-gutter: clamp(20px, 5vw, 76px);
  overflow: clip;
  background: #111;
  color: var(--color-text);
}


.section-kicker {
  color: var(--color-gold);
  font-size: var(--font-size-small);
  font-weight: 600;
  letter-spacing: 1.8px;
}

.collection-section {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(58px, 7vw, 90px) 0 clamp(70px, 8vw, 100px);
}

.collection-heading { text-align: center; }
.collection-heading h2 {
  margin-top: 9px;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: var(--font-size-large);
  font-weight: 400;
  line-height: 1.2;
}

.collection-description {
  max-width: 650px;
  margin: 14px auto 0;
  color: var(--color-muted);
  font-size: var(--font-size-small);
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
  font-size: var(--font-size-medium);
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
  font-size: var(--font-size-medium);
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

.category-load-error,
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
  font-size: var(--font-size-small);
  cursor: pointer;
}

.page-control { font-size: var(--font-size-medium); }
.page-control:disabled { color: #62605b; cursor: default; }
.page-number:hover,
.page-number.is-active { border-bottom-color: var(--color-gold); color: var(--color-gold); }
.page-ellipsis,
.page-total { color: var(--color-muted); font-size: var(--font-size-small); }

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
    font-size: var(--font-size-small);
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
    font-size: var(--font-size-medium);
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
