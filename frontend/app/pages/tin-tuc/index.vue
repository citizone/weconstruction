<template>
  <main class="blog-page">
    <EditorialPageHero
      class="blog-hero"
      title-id="blog-title"
      :eyebrow="heroContent.eyebrow || t('blog_page.hero_eyebrow')"
      :title="heroContent.title || t('blog_page.banner_title')"
      :title-accent="heroContent.title_accent || ''"
      :description="heroContent.description || t('blog_page.hero_desc')"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="heroContent.image_alt || t('blog_page.hero_image_alt')"
      :compact="true"
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="breadcrumbLabel"
    />

    <div class="blog-content">
      <!-- <section class="blog-section categories-section" aria-labelledby="categories-heading">
        <div class="categories-heading">
          <h2 id="categories-heading">{{ t('article_detail.categories_title') }}</h2>
          <button
            class="categories-toggle"
            type="button"
            :aria-expanded="isCategoriesVisible"
            aria-controls="blog-categories-content"
            @click="isCategoriesVisible = !isCategoriesVisible"
          >
            {{ t(isCategoriesVisible ? 'blog_page.categories_hide' : 'blog_page.categories_show') }}
            <i class="fa-solid" :class="isCategoriesVisible ? 'fa-angle-up' : 'fa-angle-down'" aria-hidden="true"></i>
          </button>
        </div>
        <div v-show="isCategoriesVisible" id="blog-categories-content">
          <p v-if="categoriesError" class="categories-state" role="alert">
            {{ t('blog_page.categories_error') }}
          </p>
          <p v-else-if="!rootCategories.length" class="categories-state">
            {{ t('blog_page.categories_empty') }}
          </p>
          <div v-else class="categories-grid">
            <NuxtLink
              v-for="category in rootCategories"
              :key="category.id"
              class="category-box"
              :to="{ path: '/tin-tuc', query: { category_id: String(category.id) } }"
            >
              <span class="category-box-title">{{ category.name }}</span>
              <span v-if="category.description" class="category-box-description">{{ category.description }}</span>
              <span class="category-box-count">{{ category.postsCount }} {{ t('blog_page.category_articles_count') }}</span>
            </NuxtLink>
          </div>
        </div>
      </section> -->

      <BlogLoadingState v-if="loading" :label="t('blog_page.loading')" />
      <div v-else-if="errorMessage" class="blog-state" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadPosts()">
          {{ t('blog_page.retry') }} <span aria-hidden="true">↻</span>
        </button>
      </div>
      <template v-else>
        <section v-if="featuredPosts.length && (!selectedCategory || showFeaturedWhenFiltered)" class="blog-section featured-section" aria-labelledby="featured-heading">
          <h2 id="featured-heading">{{ featuredContent.title || t('blog_page.featured_title') }}</h2>
          <div class="article-grid featured-grid">
            <BlogCard
              v-for="post in featuredPosts"
              :key="post.id"
              :post="post"
            />
          </div>
        </section>

        <section class="blog-section all-articles-section" aria-labelledby="all-articles-heading">
          <h2 id="all-articles-heading">{{ archiveContent.title || t('blog_page.all_articles') }}</h2>
          <div class="article-toolbar">
            <div
              v-if="categoriesFilterEnabled"
              class="category-tabs-wrap"
              :class="{
                'can-scroll-left': canScrollLeft,
                'can-scroll-right': canScrollRight,
              }"
            >
              <div
                ref="categoryTabs"
                class="category-tabs"
                role="group"
                :aria-label="t('blog_page.filter_categories')"
                @scroll.passive="updateCategoryTabs"
              >
                <NuxtLink
                  to="/tin-tuc"
                  :class="{ 'is-active': selectedCategory === '' }"
                >
                  {{ t('blog_page.all_categories') }}
                </NuxtLink>
                <NuxtLink
                  v-for="category in categories"
                  :key="category.id"
                  :to="category.slug ? `/tin-tuc/danh-muc/${category.slug}` : '/tin-tuc'"
                  :class="{ 'is-active': selectedCategory === String(category.id) }"
                >
                  {{ category.name }}
                </NuxtLink>
              </div>
              <span v-if="canScrollLeft" class="category-tabs-scroll-hint category-tabs-scroll-hint-left" aria-hidden="true">
                <i class="fa-solid fa-angles-left"></i>
              </span>
              <span v-if="canScrollRight" class="category-tabs-scroll-hint category-tabs-scroll-hint-right" aria-hidden="true">
                <i class="fa-solid fa-angles-right"></i>
              </span>
            </div>
            <form v-if="searchEnabled" class="article-search" role="search" @submit.prevent="loadPosts()">
              <label class="visually-hidden" for="article-search">{{ t('blog_page.search_label') }}</label>
              <input
                id="article-search"
                v-model="searchInput"
                type="search"
                :placeholder="t('blog_page.search_placeholder')"
              >
              <button type="submit" :aria-label="t('blog_page.search_label')">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <circle cx="10.8" cy="10.8" r="6.3" />
                  <path d="m15.5 15.5 4.2 4.2" />
                </svg>
              </button>
            </form>
          </div>

          <div v-if="visiblePosts.length" class="article-grid all-articles-grid">
            <BlogCard
              v-for="post in visiblePosts"
              :key="post.id"
              :post="post"
            />
          </div>
          <p v-else class="no-results">{{ archiveContent.empty_message || t('blog_page.no_results') }}</p>

          <AppPagination
            v-if="paginationEnabled"
            :current-page="page"
            :page-count="pageCount"
            :loading="loading"
            :aria-label="t('blog_page.pagination_label')"
            @change="loadPosts"
          />
        </section>

        <section v-if="seoGuides.length && !selectedCategory" class="blog-section guides-section" aria-labelledby="guides-heading">
          <header class="section-heading">
            <div>
              <p class="eyebrow"><span></span>{{ t('blog_page.guides_eyebrow', 'CẨM NANG THI CÔNG') }}</p>
              <h2 id="guides-heading">{{ t('blog_page.guides_title', 'Hướng dẫn kỹ thuật & Dự toán xây dựng') }}</h2>
            </div>
            <p class="section-lead">{{ t('blog_page.guides_desc', 'Tổng hợp hướng dẫn bóc tách BOQ, kiểm soát tiến độ và quy chuẩn thi công trọn gói tại TPHCM.') }}</p>
          </header>
          <div class="article-grid guides-grid">
            <BlogCard
              v-for="guide in seoGuides"
              :key="guide.id"
              :post="guide"
            />
          </div>
        </section>

      </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import AppPagination from '~/components/common/AppPagination.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import { useBlog, getDefaultPostImage } from '~/composables/useBlog'
import { usePostCategories } from '~/composables/usePostCategories'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useApi } from '~/composables/useApi'
import { getImageUrl, truncateText, toSafeText } from '~/utils/formatters'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'
import { useScrollableTabs } from '~/composables/useScrollableTabs'
import seoArticlesData from '~/data/seoArticles.json'

definePageMeta({ alias: ['/blog'] })

interface ArticleCategory {
  id: number | string
  name: string
  slug?: string
}

interface NewsPageData {
  seo?: Record<string, string | undefined>
  sections: Array<{ key: string; content: Record<string, unknown> }>
}

interface BlogArchiveData {
  posts: ArticleSummary[]
  pageCount: number
  errorMessage: string
}

const route = useRoute()
const router = useRouter()
const { t, locale } = useI18n()
const { getPosts, getPost } = useBlog()
const { categories: allPostCategories, rootCategories, error: categoriesError } = await usePostCategories()
const { siteUrl } = useNavigation()
const { settings } = useSiteSettings()
const { fetchApi } = useApi()

const { data: newsPageData } = await useAsyncData<NewsPageData | null>(
  'frontend-page-news',
  async () => {
    const response = await fetchApi<NewsPageData>('frontend-pages/news')
    if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
      console.error('[News page] Frontend page API request failed or returned invalid data:', response.message)
      return null
    }

    return response.data
  },
  { default: () => null },
)

const getSectionContent = <TContent extends Record<string, unknown>>(key: string): TContent | undefined => {
  return getCmsSectionContent<TContent>(newsPageData.value?.sections, key)
}
const text = toSafeText
const heroContent = computed(() => getSectionContent<{
  eyebrow?: string
  title?: string
  title_accent?: string
  description?: string
  image?: string
  image_mobile?: string
  image_alt?: string
}>('hero') || {})
const featuredContent = computed(() => getSectionContent<{
  title?: string
  limit?: number
  items?: Array<{ id?: number | string; slug?: string }>
  show_when_filtered?: boolean
}>('featured_articles') || {})
const archiveContent = computed(() => getSectionContent<{
  title?: string
  per_page?: number
  empty_message?: string
  categories_filter_enabled?: boolean
  search_enabled?: boolean
  pagination_enabled?: boolean
}>('article_archive') || {})
const heroImage = computed(() => heroContent.value.image || settings.value?.news_banner || '/images/pg.webp')
const heroImageMobile = computed(() =>
  heroContent.value.image_mobile || settings.value?.default_page_banner_mobile || '/images/pg-mobile.webp',
)
const pageSize = computed(() => {
  const configuredSize = Number(archiveContent.value.per_page)
  return Number.isInteger(configuredSize) && configuredSize > 0 ? configuredSize : 16
})
const categoriesFilterEnabled = computed(() => archiveContent.value.categories_filter_enabled !== false)
const searchEnabled = computed(() => archiveContent.value.search_enabled !== false)
const paginationEnabled = computed(() => archiveContent.value.pagination_enabled !== false)
const showFeaturedWhenFiltered = computed(() => featuredContent.value.show_when_filtered === true)

const isCategoriesVisible = ref(true)
const posts = ref<ArticleSummary[]>([])

const incomingCategoryParam = route.query.category || route.query.category_id
if (incomingCategoryParam) {
  const targetCategory = allPostCategories.value.find(c =>
    (route.query.category && c.slug === route.query.category)
    || (route.query.category_id && String(c.id) === String(route.query.category_id)),
  )
  if (targetCategory?.slug) {
    await navigateTo(`/tin-tuc/danh-muc/${encodeURIComponent(targetCategory.slug)}`, { redirectCode: 301, replace: true })
  }
}

const featuredPosts = ref<ArticleSummary[]>([])

const seoGuides = computed<ArticleSummary[]>(() => {
  return (seoArticlesData || []).map((item) => {
    const cleanSlug = item.clean_slug || item.slug.replace(/^\/|\/$/g, '')
    return {
      id: item.source_code,
      slug: cleanSlug,
      title: item.meta_title.split('|')[0].trim(),
      excerpt: item.meta_description,
      image: getDefaultPostImage(item.source_code),
      category: item.market || 'TP.HCM',
      date: '2026-11-10',
      isFeatured: false,
      authorName: 'WE Construction',
      authorExpertise: 'Tổng thầu & Quản lý thi công',
      authorAvatar: '',
    }
  })
})
const categories = computed<ArticleCategory[]>(() => rootCategories.value.map(category => ({
  id: category.id,
  name: category.name,
  slug: category.slug,
})))
const loading = ref(true)
const errorMessage = ref('')
const page = ref(1)
const pageCount = ref(1)
const selectedCategory = ref(typeof route.query.category_id === 'string' ? route.query.category_id : '')
const searchInput = ref('')
const searchQuery = ref('')
const {
  containerRef: categoryTabs,
  canScrollLeft,
  canScrollRight,
  updateTabs: updateCategoryTabs,
  refreshTabs: refreshCategoryTabs,
} = useScrollableTabs()

watch([categories, locale, loading], async () => {
  await nextTick()
  refreshCategoryTabs()
})

onMounted(() => {
  if (errorMessage.value && !posts.value.length) {
    void loadPosts()
  }
})

watch(categoriesError, (error) => {
  if (error) console.error('[Blog listing] Failed to load categories:', error)
}, { immediate: true })

function normalizePost(item: any): ArticleSummary {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const seed = item.id || item.slugable?.key || item.slug || item.name || ''
  let resolvedImage = ''
  if (typeof imageValue === 'string' && imageValue.trim()) {
    resolvedImage = getImageUrl(imageValue.trim(), '')
  } else if (typeof imageValue === 'object' && imageValue !== null) {
    resolvedImage = getImageUrl(imageValue.url || imageValue.thumb || '', '')
  }

  const category = item.categories?.[0]
  const categoryName = category?.name || ''

  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || String(item.id),
    title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
    excerpt: truncateText(item.description || item.excerpt || '', 180),
    image: resolvedImage || getDefaultPostImage(seed),
    category: categoryName,
    date: item.created_at || item.published_at || '',
    isFeatured: item.is_featured === true || item.is_featured === 1 || item.is_featured === '1',
    authorName: typeof item.author === 'string' ? item.author : item.author?.name || '',
    authorExpertise: typeof item.author === 'object' && item.author ? item.author.expertise || '' : '',
    authorAvatar: typeof item.author === 'object' && item.author ? item.author.avatar_url || '' : '',
  }
}

const { data: configuredFeaturedPosts } = await useAsyncData<ArticleSummary[]>(
  'frontend-page-news-featured',
  async () => {
    try {
      const response = await getPosts({ per_page: 4, is_featured: 1 })
      if (response.success && Array.isArray(response.data)) {
        const flaggedPosts = response.data
          .map(normalizePost)
          .filter((post: ArticleSummary) => !!post.id && !!post.title && post.isFeatured)

        if (flaggedPosts.length) return flaggedPosts
      }
    } catch (error) {
      console.error('[News page] Failed to load featured articles:', error)
    }

    const items = featuredContent.value.items
    if (!Array.isArray(items) || !items.length) return []

    const limit = Number(featuredContent.value.limit)
    const requestedItems = items.slice(0, Number.isInteger(limit) && limit > 0 ? limit : items.length)
    const results = await Promise.all(requestedItems.map(async (item) => {
      const identifier = item.id ?? item.slug
      if (identifier === undefined || identifier === null || identifier === '') return null

      try {
        const response = await getPost(identifier)
        if (!response.success || !response.data) {
          console.error(`[News page] Failed to load configured featured article ${identifier}:`, response.message)
          return null
        }
        return normalizePost(response.data)
      } catch (error) {
        console.error(`[News page] Failed to load configured featured article ${identifier}:`, error)
        return null
      }
    }))

    return results.filter((post): post is ArticleSummary => !!post && !!post.id && !!post.title)
  },
  { default: () => [] },
)
featuredPosts.value = configuredFeaturedPosts.value

const initialCategoryId = selectedCategory.value
const { data: initialArchive } = await useAsyncData<BlogArchiveData>(
  `frontend-page-news-archive-${locale.value}-${initialCategoryId || 'all'}`,
  async () => {
    const params: Record<string, string | number> = {
      per_page: pageSize.value,
      page: 1,
    }
    if (initialCategoryId) params.category_id = initialCategoryId

    try {
      const response = await getPosts(params)
      if (!response.success || !Array.isArray(response.data)) {
        return {
          posts: [],
          pageCount: 1,
          errorMessage: response.message || t('blog_page.empty_desc'),
        }
      }

      const result = response.data
        .map(normalizePost)
        .filter((post: ArticleSummary) => post.id && post.title)
      const lastPage = Number(response.meta?.last_page)
      const total = Number(response.meta?.total)

      return {
        posts: result,
        pageCount: lastPage > 0
          ? lastPage
          : total > 0
            ? Math.ceil(total / pageSize.value)
            : response.meta?.has_more
              ? 2
              : 1,
        errorMessage: '',
      }
    } catch (error) {
      console.error('[News page] Failed to load articles during SSR:', error)
      return {
        posts: [],
        pageCount: 1,
        errorMessage: t('blog_page.empty_desc'),
      }
    }
  },
  { default: () => ({ posts: [], pageCount: 1, errorMessage: '' }) },
)
posts.value = initialArchive.value.posts
pageCount.value = initialArchive.value.pageCount
errorMessage.value = initialArchive.value.errorMessage
loading.value = false
if (!featuredPosts.value.length && !initialCategoryId && !errorMessage.value) {
  featuredPosts.value = posts.value.slice(0, 4)
}

const visiblePosts = computed(() => {
  const query = searchQuery.value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()

  return posts.value.filter((post) => {
    const searchableText = `${post.title} ${post.excerpt}`
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
    return !query || searchableText.includes(query)
  })
})

async function loadPosts(targetPage = 1): Promise<void> {
  loading.value = true
  errorMessage.value = ''
  searchQuery.value = searchInput.value.trim()

  const params: Record<string, string | number> = {
    per_page: pageSize.value,
    page: targetPage,
  }
  if (selectedCategory.value) params.category_id = selectedCategory.value
  if (searchQuery.value) params.keyword = searchQuery.value

  try {
    const response = await getPosts(params)
    if (!response.success || !Array.isArray(response.data)) {
      errorMessage.value = response.message || t('blog_page.empty_desc')
      return
    }

    const result = response.data
      .map(normalizePost)
      .filter((post: ArticleSummary) => post.id && post.title)
    posts.value = result
    if (!featuredPosts.value.length && !selectedCategory.value && !searchQuery.value && targetPage === 1) {
      featuredPosts.value = result.slice(0, 4)
    }
    page.value = targetPage

    const lastPage = Number(response.meta?.last_page)
    const total = Number(response.meta?.total)
    pageCount.value = lastPage > 0
      ? lastPage
      : total > 0
        ? Math.ceil(total / pageSize.value)
        : response.meta?.has_more
          ? targetPage + 1
          : targetPage
  } catch (error) {
    console.error('[Blog listing] Failed to load posts:', error)
    errorMessage.value = t('blog_page.empty_desc')
  } finally {
    loading.value = false
  }
}

function selectCategory(categoryId: number | string): void {
  const selectedId = String(categoryId)
  if (selectedId === selectedCategory.value && route.path === '/tin-tuc') {
    void loadPosts(1)
    return
  }

  const query = { ...route.query }
  delete query.category
  if (selectedId) query.category_id = selectedId
  else delete query.category_id

  void router.push({ path: '/tin-tuc', query })
}

const pageTitle = computed(() => text(newsPageData.value?.seo?.title, t('blog_page.meta_title')))
const pageDescription = computed(() => {
  const raw = text(newsPageData.value?.seo?.description, t('blog_page.meta_desc'))
  let clean = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  if (clean.length < 120) {
    clean = `${clean} - Cẩm nang tư vấn và kinh nghiệm thi công xây dựng trọn gói uy tín từ WECONS.`
  }
  if (clean.length > 155) {
    clean = `${clean.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...`
  }
  return clean
})
const breadcrumbLabel = computed(() =>
  `${heroContent.value.title || t('blog_page.banner_title')} ${heroContent.value.title_accent || ''}`.trim(),
)

const absoluteUrl = (value: string) => {
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const canonicalUrl = computed(() => absoluteUrl(text(newsPageData.value?.seo?.canonical_url, '/tin-tuc')))
const socialTitle = computed(() => text(newsPageData.value?.seo?.og_title, pageTitle.value))
const socialDescription = computed(() => text(newsPageData.value?.seo?.og_description, pageDescription.value))
const socialImage = computed(() => absoluteUrl(text(newsPageData.value?.seo?.og_image, '/images/logo.png')))

const blogListSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'CollectionPage',
  name: pageTitle.value,
  description: pageDescription.value,
  url: canonicalUrl.value,
  publisher: {
    '@id': 'https://wecons.vn/#organization',
  },
}))

const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: t('nav.home'),
      item: `${siteUrl.replace(/\/$/, '')}/`,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: breadcrumbLabel.value,
      item: canonicalUrl.value,
    },
  ],
}))

useSeoMeta({
  title: pageTitle,
  description: pageDescription,
  keywords: computed(() => text(newsPageData.value?.seo?.keywords, '')),
  robots: computed(() => text(newsPageData.value?.seo?.robots, 'index,follow')),
  ogType: 'website',
  ogTitle: socialTitle,
  ogDescription: socialDescription,
  ogUrl: canonicalUrl,
  ogImage: socialImage,
  twitterCard: computed(() => text(newsPageData.value?.seo?.twitter_card, 'summary_large_image')),
  twitterTitle: computed(() => text(newsPageData.value?.seo?.twitter_title, socialTitle.value)),
  twitterDescription: computed(() => text(newsPageData.value?.seo?.twitter_description, socialDescription.value)),
  twitterImage: computed(() =>
    absoluteUrl(text(newsPageData.value?.seo?.twitter_image, socialImage.value)),
  ),
})

useHead({
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(blogListSchema.value),
    },
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(breadcrumbSchema.value),
    },
  ],
})

watch(() => route.query.category_id, (categoryId) => {
  selectedCategory.value = typeof categoryId === 'string' ? categoryId : ''
  void loadPosts()
})

</script>

<style scoped>
.blog-page {
  --blog-surface: #2b2b2b;
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--blog-surface);
  color: var(--color-text);
}

.blog-page :deep(.editorial-hero--compact) {
  min-height: clamp(560px, 42vw, 720px);
}

.blog-page :deep(.editorial-hero--compact .editorial-hero-shade) {
  background: linear-gradient(0deg, rgba(7, 7, 8, .64), rgba(7, 7, 8, .44));
}

.blog-page :deep(.editorial-hero--compact .editorial-hero-copy) {
  width: min(1720px, 100%);
  padding-right: var(--page-gutter);
  padding-left: var(--page-gutter);
}

.blog-page :deep(.editorial-hero--compact h1) {
  font-size: clamp(62px, 7vw, 96px);
}

.blog-content {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: 82px 0 110px;
}

.categories-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.categories-section h2 {
  margin-bottom: 24px;
}

.categories-toggle {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  gap: 9px;
  margin-bottom: 24px;
  padding: 8px 0 8px 12px;
  border: 0;
  background: transparent;
  color: var(--color-champagne);
  font-size: 13px;
  cursor: pointer;
}

.categories-toggle:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.categories-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.category-box {
  display: flex;
  min-height: 150px;
  flex-direction: column;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 22px;
  border: 1px solid rgba(223, 223, 223, .24);
  background: rgba(255, 255, 255, .025);
  color: var(--color-text);
  text-decoration: none;
  transition: border-color .2s ease, background-color .2s ease;
}

.category-box:hover,
.category-box:focus-visible {
  border-color: var(--color-gold);
  background: rgba(214, 179, 106, .07);
}

.category-box-title {
  font-family: var(--font-serif);
  font-size: clamp(20px, 2vw, 26px);
  line-height: 1.25;
}

.category-box-description {
  display: -webkit-box;
  overflow: hidden;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.6;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.category-box-count {
  color: var(--color-champagne);
  font-size: 11px;
}

.categories-state {
  padding: 20px;
  border: 1px solid rgba(223, 223, 223, .24);
  color: var(--color-muted);
}

.blog-section.guides-section > .section-heading {
  align-items: center;
}

.blog-section + .blog-section {
  margin-top: 70px;
  padding-top: 53px;
  border-top: 1px solid rgba(223, 223, 223, .34);
}

.blog-section h2 {
  margin-bottom: 24px;
  color: #f5f2eb;
  font-family: var(--font-serif);
  font-size: clamp(36px, 4vw, 58px);
  font-weight: 400;
  letter-spacing: -1.5px;
  line-height: 1.12;
}

.article-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  column-gap: 22px;
  row-gap: 42px;
}

.article-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  margin: 7px 0 23px;
}

.category-tabs {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 7px 21px;
  min-width: 0;
  overflow-x: auto;
  scrollbar-width: none;
}

.category-tabs-wrap {
  position: relative;
  flex: 1 1 0;
  min-width: 0;
  width: 0;
}

.category-tabs::-webkit-scrollbar {
  display: none;
}

.category-tabs-scroll-hint {
  position: absolute;
  z-index: 1;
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
  animation: category-scroll-hint-left 1s ease-in-out infinite;
}

.category-tabs-scroll-hint-right {
  right: 0;
  animation: category-scroll-hint-right 1s ease-in-out infinite;
}

.category-tabs-wrap.can-scroll-right::after,
.category-tabs-wrap.can-scroll-left::before {
  position: absolute;
  top: 0;
  bottom: 0;
  width: 38px;
  content: "";
  pointer-events: none;
}

.category-tabs-wrap.can-scroll-right::after {
  right: 0;
  background: linear-gradient(90deg, transparent, rgba(43, 43, 43, .94));
}

.category-tabs-wrap.can-scroll-left::before {
  left: 0;
  background: linear-gradient(270deg, transparent, rgba(43, 43, 43, .94));
}

@keyframes category-scroll-hint-right {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(4px, -50%); }
}

@keyframes category-scroll-hint-left {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(-4px, -50%); }
}

.category-tabs button,
.category-tabs a {
  position: relative;
  padding: 4px 0 8px;
  border: 0;
  background: transparent;
  color: rgba(245, 242, 235, .65);
  font-size: 16px;
  line-height: 1.4;
  text-decoration: none;
  cursor: pointer;
  transition: color .2s ease;
}

.category-tabs button::after,
.category-tabs a::after {
  position: absolute;
  right: 100%;
  bottom: 1px;
  left: 0;
  height: 1px;
  background: var(--color-gold);
  content: "";
  transition: right .2s ease;
}

.category-tabs button:hover,
.category-tabs button.is-active,
.category-tabs a:hover,
.category-tabs a.is-active {
  color: var(--color-champagne);
}

.category-tabs button:hover::after,
.category-tabs button.is-active::after,
.category-tabs a:hover::after,
.category-tabs a.is-active::after {
  right: 0;
}

.category-tabs a {
  display: inline-flex;
  flex: 0 0 auto;
  min-height: 28px;
  align-items: center;
  padding: 10px 14px;
  border: 1px solid rgba(245, 242, 235, .22);
  font-size: 15px;
  white-space: nowrap;
}

.category-tabs a::after {
  bottom: 0;
}

.category-tabs a:hover,
.category-tabs a:focus-visible,
.category-tabs a.is-active {
  color: var(--color-gold);
}

.category-tabs a:hover,
.category-tabs a:focus-visible {
  background: rgba(214, 179, 106, .06);
}

.category-tabs a.is-active {
  background: rgba(214, 179, 106, .09);
}

.article-search {
  display: flex;
  width: min(245px, 100%);
  flex: 0 0 245px;
  align-items: center;
  border-bottom: 1px solid rgba(245, 242, 235, .35);
}

.article-search input {
  width: 100%;
  min-width: 0;
  padding: 5px 0 8px 10px;
  border: 0;
  outline: 0;
  background: transparent;
  color: #f5f2eb;
  font-size: 18px;
}

.article-search input::placeholder {
  color: rgba(245, 242, 235, .62);
}

.article-search input::-webkit-search-cancel-button {
  cursor: pointer;
}

.article-search button {
  display: grid;
  width: 25px;
  height: 28px;
  flex: 0 0 25px;
  place-items: center;
  border: 0;
  background: transparent;
  color: rgba(245, 242, 235, .7);
  cursor: pointer;
}

.article-search svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-width: 1.3;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-top: 48px;
}

.pagination button {
  display: grid;
  min-width: 24px;
  height: 30px;
  place-items: center;
  border: 0;
  border-bottom: 1px solid transparent;
  background: transparent;
  color: rgba(245, 242, 235, .7);
  font-size: 10px;
  cursor: pointer;
  transition: color .2s ease, border-color .2s ease;
}

.pagination button:hover:not(:disabled),
.pagination button.is-active {
  border-bottom-color: var(--color-gold);
  color: var(--color-gold);
}

.pagination button:disabled {
  opacity: .35;
  cursor: not-allowed;
}

.pagination-arrow {
  font-size: 20px !important;
  line-height: 1;
}

.pagination-ellipsis {
  color: rgba(245, 242, 235, .65);
  font-size: 10px;
}

.no-results {
  padding: 30px 0;
  color: var(--color-muted);
  font-size: 12px;
}

.blog-state {
  padding: 42px 0;
  border-top: 1px solid rgba(223, 223, 223, .34);
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.blog-state h2 {
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: 28px;
}

.blog-state button {
  margin-top: 15px;
  padding: 9px 0;
  border: 0;
  background: transparent;
  color: var(--color-champagne);
  font-size: 9px;
  letter-spacing: 1px;
  cursor: pointer;
}

.blog-state button:focus-visible,
.category-tabs button:focus-visible,
.article-search button:focus-visible,
.pagination button:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  clip-path: inset(50%);
}

@media (max-width: 900px) {
  .categories-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .article-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 34px 20px;
  }

  .article-toolbar {
    flex-direction: column;
    align-items: stretch;
    gap: 15px;
  }

  .category-tabs-wrap {
    flex: 0 0 auto;
    width: 100%;
  }

  .article-search {
    width: min(360px, 100%);
    flex-basis: auto;
  }
}

@media (max-width: 600px) {
  .blog-page :deep(.editorial-hero--compact) {
    min-height: clamp(380px, 62svh, 520px);
  }

  .blog-page :deep(.editorial-hero--compact h1) {
    font-size: clamp(48px, 13vw, 66px);
  }

  .blog-content {
    padding: 55px 0 72px;
  }

  .categories-grid {
    grid-template-columns: 1fr;
  }

  .category-box {
    min-height: 130px;
    padding: 18px;
  }

  .blog-section + .blog-section {
    margin-top: 48px;
    padding-top: 36px;
  }

  .blog-section h2 {
    margin-bottom: 18px;
    font-size: 38px;
  }

  .categories-toggle {
    margin-bottom: 18px;
    font-size: 12px;
  }

  .article-grid {
    grid-template-columns: 1fr;
    gap: 30px;
  }

  .category-tabs {
    gap: 7px 16px;
  }

  .category-tabs-wrap {
    margin-left: calc(var(--page-gutter) * -1);
    margin-right: calc(var(--page-gutter) * -1);
    background: var(--blog-surface);
  }

  .category-tabs {
    padding: 0 var(--page-gutter);
  }

  .category-tabs-wrap.can-scroll-right::after {
    bottom: 5px;
    width: 94px;
  }

  .category-tabs-wrap.can-scroll-left::before {
    bottom: 5px;
    width: 38px;
  }

  .category-tabs button {
    flex: 0 0 auto;
    font-size: 10px;
    white-space: nowrap;
  }

  .pagination {
    gap: 6px;
    margin-top: 36px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-tabs-scroll-hint {
    animation: none;
  }

  .category-tabs button,
  .category-tabs button::after,
  .category-tabs a,
  .category-tabs a::after,
  .category-tabs-scroll-hint,
  .pagination button,
  .article-search button {
    transition: none;
  }
}
</style>
