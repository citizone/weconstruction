<template>
  <main class="blog-page">
    <p v-if="newsPageError" class="cms-page-error" role="alert">{{ newsPageError }}</p>
    <template v-else>
    <EditorialPageHero
      class="blog-hero"
      title-id="blog-title"
      cms-only
      :eyebrow="heroContent.eyebrow || ''"
      :title="heroContent.title || ''"
      :title-accent="heroContent.title_accent || ''"
      :description="heroContent.description || ''"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="heroContent.image_alt || ''"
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

      <BlogLoadingState v-if="loading && !posts.length" :label="t('blog_page.loading')" />
      <div v-else-if="errorMessage" class="blog-state" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadPosts()">
          {{ t('blog_page.retry') }} <span aria-hidden="true">↻</span>
        </button>
      </div>
      <template v-else>
        <section
          v-if="(featuredPosts.length || featuredPageCount > 1) && (!selectedCategory || showFeaturedWhenFiltered)"
          ref="featuredSection"
          class="blog-section featured-section"
          aria-labelledby="featured-heading"
          :aria-busy="featuredLoading"
        >
          <h2 id="featured-heading">{{ featuredContent.title || '' }}</h2>
          <div class="article-grid featured-grid">
            <BlogCard
              v-for="post in featuredPosts"
              :key="post.id"
              :post="post"
              show-category
              cms-only
            />
          </div>

          <AppPagination
            :current-page="featuredPage"
            :page-count="featuredPageCount"
            :loading="featuredLoading"
            :aria-label="t('blog_page.pagination_label')"
            @change="handleFeaturedPageChange"
          />
        </section>

        <section
          ref="allArticlesSection"
          class="blog-section all-articles-section"
          aria-labelledby="all-articles-heading"
          :aria-busy="loading"
        >
          <h2 id="all-articles-heading">{{ archiveContent.title || '' }}</h2>
          <div class="article-toolbar">
            <div v-if="categoriesFilterEnabled" class="category-tabs-wrap">
              <div
                class="category-tabs"
                role="group"
                :aria-label="t('blog_page.filter_categories')"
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
              show-category
              cms-only
            />
          </div>
          <p v-else-if="archiveContent.empty_message" class="no-results">{{ archiveContent.empty_message }}</p>

          <AppPagination
            :current-page="page"
            :page-count="pageCount"
            :loading="loading"
            :aria-label="t('blog_page.pagination_label')"
            @change="handlePageChange"
          />
        </section>

        <!-- <section v-if="seoGuides.length && !selectedCategory" class="blog-section guides-section" aria-labelledby="guides-heading">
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
        </section> -->

      </template>
    </div>
    </template>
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
import { useBlog } from '~/composables/useBlog'
import { usePostCategories } from '~/composables/usePostCategories'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useApi } from '~/composables/useApi'
import { getImageUrl, truncateText, toSafeText } from '~/utils/formatters'
import { getSectionContent as getCmsSectionContent } from '~/utils/cmsHelper'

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

interface BlogFeaturedData {
  posts: ArticleSummary[]
  page: number
  pageCount: number
}

const route = useRoute()
const router = useRouter()
const { t, locale } = useI18n()
const { getPosts, getPost } = useBlog()
const { categories: allPostCategories, rootCategories, error: categoriesError } = await usePostCategories()
const { siteUrl } = useNavigation()
const { fetchApi } = useApi()
const newsPageError = ref('')

const { data: newsPageData } = await useAsyncData<NewsPageData | null>(
  'frontend-page-news',
  async () => {
    try {
      const response = await fetchApi<NewsPageData>('frontend-pages/news')
      if (!response.success || !response.data || !Array.isArray(response.data.sections)) {
        newsPageError.value = response.message || 'Failed to load the news page from Admin API.'
        console.error('[News page] Frontend page API request failed or returned invalid data:', response.message)
        return null
      }

      return response.data
    } catch (error) {
      newsPageError.value = error instanceof Error ? error.message : 'Failed to load the news page from Admin API.'
      console.error('[News page] Frontend page API request failed:', error)
      return null
    }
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
const heroImage = computed(() => {
  const img = heroContent.value.image?.trim()
  if (img && !img.includes('ca8c5fab-5a72-48f3-a251-4a2762b70b2f')) {
    return img
  }
  return ''
})
const heroImageMobile = computed(() => heroContent.value.image_mobile || '')
const pageSize = computed(() => {
  const configuredSize = Number(archiveContent.value.per_page)
  return Number.isInteger(configuredSize) && configuredSize > 0 ? configuredSize : 16
})
const categoriesFilterEnabled = computed(() => archiveContent.value.categories_filter_enabled !== false)
const searchEnabled = computed(() => archiveContent.value.search_enabled !== false)
const showFeaturedWhenFiltered = computed(() => featuredContent.value.show_when_filtered === true)
// "Is featured?" posts are paginated in their own section. The CMS `limit`
// for the featured section is the page size (4 by default, matching the grid).
const featuredPageSize = computed(() => {
  const configuredSize = Number(featuredContent.value.limit)
  return Number.isInteger(configuredSize) && configuredSize > 0 ? configuredSize : 4
})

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

const categories = computed<ArticleCategory[]>(() => rootCategories.value.map(category => ({
  id: category.id,
  name: category.name,
  slug: category.slug,
})))
const loading = ref(true)
const errorMessage = ref('')
function parseRoutePage(value: unknown): number {
  const parsed = Number(Array.isArray(value) ? value[0] : value)
  return Number.isInteger(parsed) && parsed > 0 ? parsed : 1
}

const page = ref(parseRoutePage(route.query.page))
const pageCount = ref(1)
// Featured pagination uses its own query param so it never clashes with the
// archive's ?page= (changing one section's page preserves the other's).
const featuredPage = ref(parseRoutePage(route.query.featured_page))
const featuredPageCount = ref(1)
const featuredLoading = ref(false)
const featuredSection = ref<HTMLElement | null>(null)
const selectedCategory = ref(typeof route.query.category_id === 'string' ? route.query.category_id : '')
const searchInput = ref('')
const searchQuery = ref('')
const allArticlesSection = ref<HTMLElement | null>(null)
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
    title: item.name || item.title || '',
    excerpt: truncateText(item.description || item.excerpt || '', 180),
    image: resolvedImage,
    category: categoryName,
    date: item.created_at || item.published_at || '',
    isFeatured: item.is_featured === true || item.is_featured === 1 || item.is_featured === '1',
    authorName: typeof item.author === 'string' ? item.author : item.author?.name || '',
    authorExpertise: typeof item.author === 'object' && item.author ? item.author.expertise || '' : '',
    authorAvatar: typeof item.author === 'object' && item.author ? item.author.avatar_url || '' : '',
  }
}

async function fetchFeaturedPosts(targetPage: number): Promise<BlogFeaturedData> {
  try {
    const response = await getPosts(
      {
        per_page: featuredPageSize.value,
        page: targetPage,
        is_featured: 1,
        order_by: 'created_at',
        order: 'desc',
      },
      { cmsOnly: true },
    )
    if (response.success && Array.isArray(response.data)) {
      const flaggedPosts = response.data
        .map(normalizePost)
        .filter((post: ArticleSummary) => !!post.id && !!post.title && post.isFeatured)
      const lastPage = Number(response.meta?.last_page)
      const total = Number(response.meta?.total)
      const pageCount = lastPage > 0
        ? lastPage
        : total > 0
          ? Math.ceil(total / featuredPageSize.value)
          : 1

      // A page beyond the last one (stale/shared link) lands on the last
      // page instead of rendering an empty section.
      if (targetPage > pageCount && total > 0) {
        return fetchFeaturedPosts(pageCount)
      }

      if (flaggedPosts.length || total > 0) {
        return { posts: flaggedPosts, page: targetPage, pageCount }
      }
    }
  } catch (error) {
    console.error('[News page] Failed to load featured articles:', error)
  }

  // Fallback only when no post is flagged "Is featured?" at all: the
  // manually configured items from the CMS featured section.
  const items = featuredContent.value.items
  if (!Array.isArray(items) || !items.length) return { posts: [], page: 1, pageCount: 1 }

  const requestedItems = items.slice(0, featuredPageSize.value)
  const results = await Promise.all(requestedItems.map(async (item) => {
    const identifier = item.id ?? item.slug
    if (identifier === undefined || identifier === null || identifier === '') return null

    try {
      const response = await getPost(identifier, { cmsOnly: true })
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

  return {
    posts: results.filter((post): post is ArticleSummary => !!post && !!post.id && !!post.title),
    page: 1,
    pageCount: 1,
  }
}

const initialFeaturedPage = featuredPage.value
const { data: initialFeatured } = await useAsyncData<BlogFeaturedData>(
  `frontend-page-news-featured-${locale.value}-p${initialFeaturedPage}`,
  () => fetchFeaturedPosts(initialFeaturedPage),
  { default: () => ({ posts: [], page: 1, pageCount: 1 }) },
)
featuredPosts.value = initialFeatured.value.posts
featuredPage.value = initialFeatured.value.page
featuredPageCount.value = initialFeatured.value.pageCount

async function loadFeaturedPosts(targetPage = 1): Promise<void> {
  featuredLoading.value = true
  try {
    const result = await fetchFeaturedPosts(targetPage)
    featuredPosts.value = result.posts
    featuredPage.value = result.page
    featuredPageCount.value = result.pageCount

    // Keep ?featured_page= in sync (preserving ?page= and any other params)
    // so featured page links are shareable and refresh renders the same page.
    if (parseRoutePage(route.query.featured_page) !== result.page) {
      const query = { ...route.query }
      if (result.page > 1) query.featured_page = String(result.page)
      else delete query.featured_page
      void router.replace({ path: route.path, query })
    }
  } finally {
    featuredLoading.value = false
  }
}

watch(
  () => route.query.featured_page,
  (value) => {
    const targetPage = parseRoutePage(value)
    if (targetPage !== featuredPage.value) void loadFeaturedPosts(targetPage)
  },
)

async function handleFeaturedPageChange(targetPage: number): Promise<void> {
  await loadFeaturedPosts(targetPage)
  await nextTick()

  featuredSection.value?.scrollIntoView({
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    block: 'start',
  })
}

const initialCategoryId = selectedCategory.value
const initialPage = page.value
const { data: initialArchive } = await useAsyncData<BlogArchiveData>(
  `frontend-page-news-archive-${locale.value}-${initialCategoryId || 'all'}-p${initialPage}`,
  async () => {
    const params: Record<string, string | number> = {
      per_page: pageSize.value,
      page: initialPage,
      order_by: 'created_at',
      order: 'desc',
    }
    if (initialCategoryId) params.category_id = initialCategoryId

    try {
      const response = await getPosts(params, { cmsOnly: true })
      if (!response.success || !Array.isArray(response.data)) {
        return {
          posts: [],
          pageCount: 1,
          errorMessage: response.message || 'The Admin API returned no articles.',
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
        errorMessage: error instanceof Error ? error.message : 'Failed to load articles from Admin API.',
      }
    }
  },
  { default: () => ({ posts: [], pageCount: 1, errorMessage: '' }) },
)
posts.value = initialArchive.value.posts
pageCount.value = initialArchive.value.pageCount
errorMessage.value = initialArchive.value.errorMessage
loading.value = false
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
    order_by: 'created_at',
    order: 'desc',
  }
  if (selectedCategory.value) params.category_id = selectedCategory.value
  if (searchQuery.value) params.keyword = searchQuery.value

  try {
    const response = await getPosts(params, { cmsOnly: true })
    if (!response.success || !Array.isArray(response.data)) {
      errorMessage.value = response.message || 'The Admin API returned no articles.'
      return
    }

    const result = response.data
      .map(normalizePost)
      .filter((post: ArticleSummary) => post.id && post.title)
    posts.value = result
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

    // Keep ?page= in sync so page links are shareable and a refresh
    // renders the same page server-side.
    if (parseRoutePage(route.query.page) !== targetPage) {
      const query = { ...route.query }
      if (targetPage > 1) query.page = String(targetPage)
      else delete query.page
      void router.replace({ path: route.path, query })
    }
  } catch (error) {
    console.error('[Blog listing] Failed to load posts:', error)
    errorMessage.value = error instanceof Error ? error.message : 'Failed to load articles from Admin API.'
  } finally {
    loading.value = false
  }
}

watch(
  () => route.query.page,
  (value) => {
    const targetPage = parseRoutePage(value)
    if (targetPage !== page.value) void loadPosts(targetPage)
  },
)

async function handlePageChange(targetPage: number): Promise<void> {
  await loadPosts(targetPage)
  await nextTick()

  allArticlesSection.value?.scrollIntoView({
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    block: 'start',
  })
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

const pageTitle = computed(() => text(newsPageData.value?.seo?.title))
const pageDescription = computed(() => {
  const raw = text(newsPageData.value?.seo?.description)
  let clean = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  if (clean.length > 155) {
    clean = `${clean.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...`
  }
  return clean
})
const breadcrumbLabel = computed(() =>
  `${heroContent.value.title || ''} ${heroContent.value.title_accent || ''}`.trim(),
)

const absoluteUrl = (value: string) => {
  if (!value) return ''
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const canonicalUrl = computed(() => absoluteUrl(text(newsPageData.value?.seo?.canonical_url)))
const socialTitle = computed(() => text(newsPageData.value?.seo?.og_title, pageTitle.value))
const socialDescription = computed(() => text(newsPageData.value?.seo?.og_description, pageDescription.value))
const socialImage = computed(() => absoluteUrl(text(newsPageData.value?.seo?.og_image)))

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
  keywords: computed(() => text(newsPageData.value?.seo?.keywords)),
  robots: computed(() => text(newsPageData.value?.seo?.robots)),
  ogType: 'website',
  ogTitle: socialTitle,
  ogDescription: socialDescription,
  ogUrl: canonicalUrl,
  ogImage: socialImage,
  twitterCard: computed(() => text(newsPageData.value?.seo?.twitter_card)),
  twitterTitle: computed(() => text(newsPageData.value?.seo?.twitter_title, socialTitle.value)),
  twitterDescription: computed(() => text(newsPageData.value?.seo?.twitter_description, socialDescription.value)),
  twitterImage: computed(() =>
    absoluteUrl(text(newsPageData.value?.seo?.twitter_image)),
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
  font-size: clamp(36px, 5vw, 52px);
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
  font-size: 12px;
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
  font-size: clamp(30px, 4vw, 52px);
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

.all-articles-section,
.featured-section {
  scroll-margin-top: 100px;
}

.category-tabs {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 7px 21px;
  min-width: 0;
}

.category-tabs-wrap {
  position: relative;
  flex: 1 1 auto;
  min-width: 0;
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
  transition:
    color .2s ease,
    transform .28s cubic-bezier(.22, 1, .36, 1),
    box-shadow .28s ease,
    background-color .2s ease,
    border-color .2s ease;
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

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
  .category-tabs a:hover,
  .category-tabs a:focus-visible {
    z-index: 1;
    border-color: rgba(214, 179, 106, .65);
    box-shadow: -1px 6px 11px rgba(0, 0, 0, .34), 0 3px 8px rgba(214, 179, 106, .12);
    transform: perspective(600px) translate3d(2px, -5px, 8px) rotateX(2deg) rotateY(-4deg);
  }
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
  font-size: 12px;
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
  font-size: 12px;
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
  font-size: 12px;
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
    font-size: clamp(34px, 8vw, 52px);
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

  .category-tabs button {
    flex: 0 0 auto;
    font-size: 12px;
    white-space: nowrap;
  }

  .pagination {
    gap: 6px;
    margin-top: 36px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-tabs button,
  .category-tabs button::after,
  .category-tabs a,
  .category-tabs a::after,
  .pagination button,
  .article-search button {
    transition: none;
  }
}
</style>
