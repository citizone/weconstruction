<template>
  <main class="blog-page category-page">
    <EditorialPageHero
      v-if="currentCategory"
      class="blog-hero"
      title-id="category-title"
      cms-only
      :eyebrow="t('blog_page.category_eyebrow', 'CHUYÊN MỤC BÀI VIẾT')"
      :title="currentCategory?.name || ''"
      :title-accent="''"
      :description="currentCategory?.description || ''"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="currentCategory?.name || ''"
      :compact="true"
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-parent="{ label: t('blog_page.banner_title', 'Bài viết'), to: '/tin-tuc' }"
      :breadcrumb-label="currentCategory?.name || slug"
    />

    <div class="blog-content">
      <div v-if="categoriesError" class="blog-state" role="alert">
        <p>{{ categoriesError.message }}</p>
      </div>
      <div v-else-if="notFound" class="blog-state" role="alert">
        <p>{{ t('blog_page.category_not_found', 'Chuyên mục không tồn tại hoặc đã được chuyển hướng.') }}</p>
        <NuxtLink to="/tin-tuc" class="text-link">
          {{ t('blog_page.back_to_blog', 'Quay lại danh sách bài viết') }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </div>

      <BlogLoadingState v-else-if="loading && !posts.length" :label="t('blog_page.loading')" />
      <div v-else-if="errorMessage" class="blog-state" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadPosts(1)">
          {{ t('blog_page.retry') }} <span aria-hidden="true">↻</span>
        </button>
      </div>

      <section
        v-else
        ref="allArticlesSection"
        class="blog-section all-articles-section"
        aria-labelledby="category-articles-heading"
        :aria-busy="loading"
      >
        <div class="category-header">
          <h2 id="category-articles-heading" class="visually-hidden">
            {{ currentCategory?.name }}
          </h2>
          <p v-if="currentCategory?.description" class="category-description">
            {{ currentCategory.description }}
          </p>
        </div>

        <div class="article-toolbar">
          <div class="category-tabs-wrap">
            <div
              ref="categoryTabs"
              class="category-tabs"
              role="group"
              :aria-label="t('blog_page.filter_categories')"
            >
              <NuxtLink to="/tin-tuc">
                {{ t('blog_page.all_categories') }}
              </NuxtLink>
              <NuxtLink
                v-for="cat in categories"
                :key="cat.id"
                :to="cat.slug ? `/tin-tuc/danh-muc/${cat.slug}` : '/tin-tuc'"
                :class="{ 'is-active': cat.slug === slug || String(cat.id) === slug }"
              >
                {{ cat.name }}
              </NuxtLink>
            </div>
          </div>

          <form class="article-search" role="search" @submit.prevent="loadPosts(1)">
            <label class="visually-hidden" for="category-article-search">{{ t('blog_page.search_label') }}</label>
            <input
              id="category-article-search"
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
        <p v-else class="no-results">
          {{ t('blog_page.category_empty', 'Chưa có bài viết nào trong chuyên mục này.') }}
        </p>

        <AppPagination
          v-if="pageCount > 1"
          :current-page="page"
          :page-count="pageCount"
          :loading="loading"
          :aria-label="t('blog_page.pagination_label')"
          @change="handlePageChange"
        />
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import AppPagination from '~/components/common/AppPagination.vue'
import { useBlog } from '~/composables/useBlog'
import type { BlogPost } from '~/composables/useBlog'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import { usePostCategories } from '~/composables/usePostCategories'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { normalizeImageUrl } from '~/utils/imageHelper'

const route = useRoute()
const { t, locale } = useI18n()
const { siteUrl } = useNavigation()
const { settings } = useSiteSettings()
const { getPosts } = useBlog()
const { categories: allCategories, error: categoriesError } = await usePostCategories()

const slug = computed(() => String(route.params.slug || ''))

const slugAliases: Record<string, string> = {
  'quan-ly-thi-cong-anh-gia-nha-thau': 'quan-ly-thi-cong-danh-gia-nha-thau',
  '5': 'kinh-nghiem-xay-dung',
  'van-phong': 'van-phong-va-tham-my-vien',
  'tham-my-vien-nhieu-tang': 'cai-tao-tham-my-vien-nhieu-tang-tphcm-chi-phi-quy-trinh-we-construction',
}

const aliasTarget = slugAliases[slug.value]
if (aliasTarget) {
  await navigateTo(`/tin-tuc/danh-muc/${encodeURIComponent(aliasTarget)}`, { redirectCode: 301, replace: true })
}
if (slug.value === 'tin-tuc') {
  await navigateTo('/tin-tuc', { redirectCode: 301, replace: true })
}

const categories = computed(() => allCategories.value || [])
const currentCategory = computed(() => {
  const found = categories.value.find(c =>
    c.slug === slug.value
    || String(c.id) === slug.value
    || (aliasTarget && c.slug === aliasTarget),
  )
  if (found) return found

  return null
})

const notFound = computed(() => !categoriesError.value && !currentCategory.value)

const heroImage = computed(() => settings.value?.news_banner || '')
const heroImageMobile = computed(() => settings.value?.news_banner || settings.value?.default_page_banner_mobile || '')

const posts = ref<ArticleSummary[]>([])
const loading = ref(true)
const errorMessage = ref('')
const page = ref(1)
const pageCount = ref(1)
const pageSize = 16
const searchInput = ref('')
const searchQuery = ref('')
const allArticlesSection = ref<HTMLElement | null>(null)

function truncateText(value: string, maxLength: number): string {
  const clean = value.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  if (clean.length <= maxLength) return clean
  return `${clean.slice(0, maxLength - 1).replace(/[,\s]+[^\s]*$/, '')}...`
}

function normalizePost(item: BlogPost): ArticleSummary {
  const resolvedImage = typeof item.image === 'string'
    ? normalizeImageUrl(item.image)
    : typeof item.image === 'object' && item.image
      ? normalizeImageUrl(item.image.url || item.image.thumb)
      : ''

  const categoryName = Array.isArray(item.categories) && item.categories.length
    ? item.categories.map(category => category.name).filter(Boolean).join(', ')
    : currentCategory.value?.name || ''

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

async function fetchCategoryPostPage(targetPage: number) {
  const category = currentCategory.value
  if (!category) {
    return { posts: [], pageCount: 1 }
  }

  const expectedPostCount = category.postsCount
  const requiredPostCount = expectedPostCount > 0
    ? Math.min(targetPage * pageSize, expectedPostCount)
    : targetPage * pageSize
  const matchingPosts: BlogPost[] = []
  const seenPostIds = new Set<string>()
  let apiPage = 1
  let apiLastPage = 1

  do {
    const response = await getPosts({
      category_id: category.id,
      per_page: 50,
      page: apiPage,
      order_by: 'created_at',
      order: 'desc',
      ...(searchQuery.value ? { keyword: searchQuery.value } : {}),
    }, { cmsOnly: true })

    if (!response.success || !Array.isArray(response.data)) {
      throw new Error(response.message || t('blog_page.empty_desc'))
    }

    response.data.forEach((post) => {
      const postId = String(post.id)
      const belongsToCategory = post.categories?.some(
        postCategory => String(postCategory.id) === String(category.id),
      )

      if (belongsToCategory && !seenPostIds.has(postId)) {
        seenPostIds.add(postId)
        matchingPosts.push(post)
      }
    })

    const responseLastPage = Number(response.meta?.last_page)
    const responseTotal = Number(response.meta?.total)
    const responsePerPage = Number(response.meta?.per_page) || 50
    apiLastPage = responseLastPage > 0
      ? responseLastPage
      : responseTotal > 0
        ? Math.ceil(responseTotal / responsePerPage)
        : response.meta?.has_more
          ? apiPage + 1
          : apiPage
    apiPage += 1
  } while (apiPage <= apiLastPage && matchingPosts.length < requiredPostCount)

  const apiResultsExhausted = apiPage > apiLastPage
  const filteredPostCount = apiResultsExhausted
    ? matchingPosts.length
    : expectedPostCount || matchingPosts.length

  return {
    posts: matchingPosts
      .slice((targetPage - 1) * pageSize, targetPage * pageSize)
      .map(normalizePost)
      .filter(post => post.id && post.title),
    pageCount: Math.max(1, Math.ceil(filteredPostCount / pageSize)),
  }
}

async function loadPosts(targetPage = 1): Promise<void> {
  if (!currentCategory.value) {
    loading.value = false
    return
  }

  loading.value = true
  errorMessage.value = ''

  try {
    const result = await fetchCategoryPostPage(targetPage)
    posts.value = result.posts
    page.value = targetPage
    pageCount.value = result.pageCount
  } catch (error) {
    console.error('[Category Page] Failed to fetch articles:', error)
    errorMessage.value = error instanceof Error ? error.message : 'Failed to load articles from Admin API.'
  } finally {
    loading.value = false
  }
}

async function handlePageChange(targetPage: number): Promise<void> {
  await loadPosts(targetPage)
  await nextTick()

  allArticlesSection.value?.scrollIntoView({
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    block: 'start',
  })
}

// Initial SSR load
if (currentCategory.value) {
  const { data: initialData } = await useAsyncData(
    `category-posts-${currentCategory.value.id}-${locale.value}`,
    async () => {
      try {
        const result = await fetchCategoryPostPage(1)
        return { ...result, error: '' }
      } catch (error) {
        console.error('[Category Page] Failed to fetch articles during SSR:', error)
        return {
          posts: [],
          pageCount: 1,
          error: error instanceof Error ? error.message : 'Failed to load articles from Admin API.',
        }
      }
    },
    { default: () => ({ posts: [], pageCount: 1, error: '' }) },
  )

  posts.value = initialData.value.posts
  pageCount.value = initialData.value.pageCount
  errorMessage.value = initialData.value.error
  loading.value = false
} else {
  loading.value = false
}

const visiblePosts = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()
  if (!query) return posts.value
  return posts.value.filter(p =>
    p.title.toLowerCase().includes(query) || p.excerpt.toLowerCase().includes(query),
  )
})

watch(searchInput, (val) => {
  if (!val.trim() && searchQuery.value) {
    searchQuery.value = ''
    void loadPosts(1)
  }
})

// SEO
const canonicalUrl = computed(() =>
  `${siteUrl.replace(/\/$/, '')}/tin-tuc/danh-muc/${encodeURIComponent(currentCategory.value?.slug || slug.value)}`,
)

const pageTitle = computed(() => {
  if (!currentCategory.value) return `Chuyên mục bài viết | WE Construction`
  const base = `${currentCategory.value.name} | WE Construction`
  return base.length <= 60 ? base : currentCategory.value.name
})

const pageDescription = computed(() => {
  let desc = currentCategory.value?.description?.trim() || ''
  if (desc.length < 120) {
    desc = `Tổng hợp các bài viết, cẩm nang và kinh nghiệm chuyên sâu về ${currentCategory.value?.name || slug.value} từ các chuyên gia thiết kế và thi công xây dựng WECONS.`
  }
  if (desc.length > 155) {
    desc = `${desc.slice(0, 152).replace(/[\s,.-]+[^\s]*$/, '')}...`
  }
  return desc
})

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
      name: t('blog_page.banner_title', 'Bài viết'),
      item: `${siteUrl.replace(/\/$/, '')}/tin-tuc`,
    },
    {
      '@type': 'ListItem',
      position: 3,
      name: currentCategory.value?.name || slug.value,
      item: canonicalUrl.value,
    },
  ],
}))

const collectionSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'CollectionPage',
  name: pageTitle.value,
  description: pageDescription.value,
  url: canonicalUrl.value,
  publisher: {
    '@id': 'https://wecons.vn/#organization',
  },
}))

useSeoMeta({
  title: pageTitle,
  description: pageDescription,
  robots: () => notFound.value ? 'noindex, nofollow' : 'index, follow',
  ogType: 'website',
  ogTitle: pageTitle,
  ogDescription: pageDescription,
  ogUrl: canonicalUrl,
  ogImage: () => `${siteUrl.replace(/\/$/, '')}/images/logo.png`,
  twitterCard: 'summary_large_image',
  twitterTitle: pageTitle,
  twitterDescription: pageDescription,
  twitterImage: () => `${siteUrl.replace(/\/$/, '')}/images/logo.png`,
})

useHead({
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(breadcrumbSchema.value),
    },
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(collectionSchema.value),
    },
  ],
})
</script>

<style scoped>
.blog-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  --blog-surface: #141414;
  --blog-line: rgba(214, 179, 106, .24);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.blog-page :deep(.editorial-hero-shade) {
  background: linear-gradient(0deg, rgba(7, 7, 8, .64), rgba(7, 7, 8, .44));
}

.blog-page :deep(.editorial-hero--compact .editorial-hero-copy) {
  width: min(1720px, 100%);
  padding-right: var(--page-gutter);
  padding-left: var(--page-gutter);
}

.blog-page :deep(.editorial-hero--compact h1) {
  font-size: clamp(38px, 5.5vw, 68px);
}

.blog-content {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: 60px 0 110px;
}

.category-description {
  max-width: 860px;
  margin-bottom: 32px;
  color: var(--color-muted);
  font-size: 15px;
  line-height: 1.7;
}

.all-articles-section {
  scroll-margin-top: 100px;
}

.blog-state {
  display: grid;
  min-height: 300px;
  place-content: center;
  gap: 16px;
  text-align: center;
}

.text-link {
  color: var(--color-champagne);
  text-decoration: underline;
  text-underline-offset: 4px;
}

.article-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  margin: 7px 0 23px;
}

.category-tabs-wrap {
  position: relative;
  flex: 1 1 auto;
  min-width: 0;
}

.category-tabs {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 7px 21px;
  min-width: 0;
}

.category-tabs a {
  position: relative;
  display: inline-flex;
  flex: 0 0 auto;
  min-height: 28px;
  align-items: center;
  padding: 10px 14px;
  border: 1px solid rgba(245, 242, 235, .22);
  background: transparent;
  color: rgba(245, 242, 235, .65);
  font-size: 15px;
  line-height: 1.4;
  white-space: nowrap;
  text-decoration: none;
  cursor: pointer;
  transition:
    color .2s ease,
    transform .28s cubic-bezier(.22, 1, .36, 1),
    box-shadow .28s ease,
    background-color .2s ease,
    border-color .2s ease;
}

.category-tabs a::after {
  position: absolute;
  right: 100%;
  bottom: 0;
  left: 0;
  height: 1px;
  background: var(--color-gold);
  content: '';
  transition: right .2s ease;
}

.category-tabs a:hover,
.category-tabs a:focus-visible,
.category-tabs a.is-active {
  color: var(--color-gold);
}

.category-tabs a:hover::after,
.category-tabs a.is-active::after {
  right: 0;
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
  font-size: 14px;
}

.article-search input::placeholder {
  color: rgba(245, 242, 235, .62);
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

.article-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 32px 20px;
  align-items: start;
}

.no-results {
  padding: 48px 0;
  color: var(--color-muted);
  text-align: center;
}

@media (max-width: 1200px) {
  .article-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .article-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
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
  .article-grid {
    grid-template-columns: 1fr;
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

  .article-search {
    width: min(360px, 100%);
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-tabs a,
  .category-tabs a::after,
  .article-search button {
    transition: none;
  }
}
</style>
