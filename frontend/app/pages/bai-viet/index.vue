<template>
  <main class="blog-page news-demo-page">
    <EditorialPageHero
      class="blog-hero"
      title-id="news-demo-title"
      :eyebrow="t('blog_page.hero_eyebrow')"
      title="Tin tức"
      :description="t('blog_page.hero_desc')"
      :image="settings?.news_banner || '/images/pg.webp'"
      :image-mobile="settings?.default_page_banner_mobile || '/images/pg-mobile.webp'"
      :image-alt="t('blog_page.hero_image_alt')"
      :compact="true"
      breadcrumb-label="Bài viết"
    />

    <div class="blog-content news-demo-content">
      <section class="blog-section news-demo-section" aria-labelledby="news-demo-heading">
        <h2 id="news-demo-heading">Cập nhật mới nhất</h2>

        <div class="news-demo-tabs" role="tablist" aria-label="Sắp xếp bài viết">
          <button
            v-for="tab in tabs"
            :key="tab.value"
            type="button"
            role="tab"
            :aria-selected="selectedTab === tab.value"
            :class="{ 'is-active': selectedTab === tab.value }"
            @click="selectedTab = tab.value"
          >
            {{ tab.label }}
          </button>
        </div>

        <div class="news-demo-layout">
          <aside class="news-demo-filters" aria-label="Bộ lọc bài viết">
            <div class="filter-heading">
              <h3>Bộ lọc</h3>
              <button type="button" @click="clearFilters">Xóa lọc</button>
            </div>

            <fieldset class="filter-group">
              <legend>Danh mục</legend>
              <label class="filter-option">
                <input v-model="selectedCategory" type="radio" value="">
                <span>Tất cả danh mục</span>
              </label>
              <label v-for="category in categories" :key="category.id" class="filter-option">
                <input v-model="selectedCategory" type="radio" :value="String(category.id)">
                <span>{{ category.name }}</span>
                <small v-if="category.postsCount">{{ category.postsCount }}</small>
              </label>
            </fieldset>

            <fieldset class="filter-group">
              <legend>Thời gian</legend>
              <label v-for="year in years" :key="year" class="filter-option">
                <input v-model="selectedYear" type="radio" :value="year">
                <span>{{ year === 'all' ? 'Tất cả thời gian' : year }}</span>
              </label>
            </fieldset>
          </aside>

          <div class="news-demo-results">
            <div class="news-demo-toolbar">
              <p>
                Đang hiển thị <strong>{{ visiblePosts.length }}</strong> bài viết
              </p>
              <form class="article-search" role="search" @submit.prevent="loadPosts(1)">
                <label class="visually-hidden" for="news-demo-search">Tìm bài viết</label>
                <input
                  id="news-demo-search"
                  v-model="searchInput"
                  type="search"
                  placeholder="Tìm kiếm bài viết..."
                >
                <button type="submit" aria-label="Tìm kiếm">
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.3" />
                    <path d="m15.5 15.5 4.2 4.2" />
                  </svg>
                </button>
              </form>
            </div>

            <BlogLoadingState v-if="loading" :label="t('blog_page.loading')" />
            <div v-else-if="errorMessage" class="blog-state" role="alert">
              <p>{{ errorMessage }}</p>
              <button type="button" @click="loadPosts(page)">Thử lại <span aria-hidden="true">↻</span></button>
            </div>
            <template v-else>
              <div v-if="visiblePosts.length" class="article-grid news-demo-grid">
                <article v-for="post in visiblePosts" :key="post.id" class="news-demo-card">
                  <div class="news-demo-image">
                    <NuxtLink :to="`/tin-tuc/${encodeURIComponent(post.slug)}`">
                      <img :src="getOptimizedImageUrl(post.image, 768)" :srcset="getImageSrcset(post.image, [320, 480, 768, 1024])" sizes="(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 400px" :alt="post.title" loading="lazy" decoding="async" @error="onResponsiveImageError($event, post.image)">
                    </NuxtLink>
                  </div>
                  <div class="news-demo-card-copy">
                    <p class="article-meta">
                      <span>{{ post.category || t('blog_page.default_category') }}</span>
                      <time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time>
                    </p>
                    <h3><NuxtLink :to="`/tin-tuc/${encodeURIComponent(post.slug)}`">{{ post.title }}</NuxtLink></h3>
                    <p class="news-demo-excerpt">{{ post.excerpt }}</p>
                  </div>
                </article>
              </div>
              <p v-else class="no-results">{{ t('blog_page.no_results') }}</p>

              <AppPagination
                :current-page="page"
                :page-count="pageCount"
                :loading="loading"
                :aria-label="t('blog_page.pagination_label')"
                @change="loadPosts"
              />
            </template>
          </div>
        </div>
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import AppPagination from '~/components/common/AppPagination.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import { useBlog, getDefaultPostImage, type BlogPost } from '~/composables/useBlog'
import { usePostCategories } from '~/composables/usePostCategories'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { formatDate, getImageUrl, truncateText } from '~/utils/formatters'
import { getImageSrcset, getOptimizedImageUrl, onResponsiveImageError } from '~/utils/imageHelper'

const POSTS_PER_PAGE = 16
const tabs = [
  { label: 'Mới nhất', value: 'latest' },
  { label: 'Xem nhiều', value: 'popular' },
] as const

const { t } = useI18n()
const { getPosts } = useBlog()
const { categories, error: categoriesError } = await usePostCategories()
const { settings } = useSiteSettings()

type NewsDemoPost = ArticleSummary & { views: number }

interface NewsDemoArchive {
  posts: NewsDemoPost[]
  pageCount: number
  errorMessage: string
}

const posts = ref<NewsDemoPost[]>([])
const loading = ref(true)
const errorMessage = ref('')
const page = ref(1)
const pageCount = ref(1)
const selectedTab = ref<'latest' | 'popular'>('latest')
const selectedCategory = ref('')
const selectedYear = ref('all')
const searchInput = ref('')
const searchQuery = ref('')

const currentYear = useState('news-demo-current-year', () => new Date().getFullYear())
const years = computed(() =>
  ['all', ...Array.from({ length: 6 }, (_, index) => String(currentYear.value - index))],
)

const visiblePosts = computed(() => {
  const query = searchQuery.value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()

  return posts.value
    .filter((post) => {
      const postYear = post.date ? new Date(post.date).getFullYear().toString() : ''
      const searchableText = `${post.title} ${post.excerpt}`
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()

      return (selectedYear.value === 'all' || postYear === selectedYear.value)
        && (!query || searchableText.includes(query))
    })
    .sort((first, second) => selectedTab.value === 'popular'
      ? Number(second.views || 0) - Number(first.views || 0)
      : new Date(second.date).getTime() - new Date(first.date).getTime())
})

function normalizePost(item: BlogPost): ArticleSummary & { views: number } {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const seed = item.id || item.slugable?.key || item.slug || item.name || ''
  let image = ''

  if (typeof imageValue === 'string' && imageValue.trim()) {
    image = getImageUrl(imageValue.trim(), '')
  } else if (imageValue && typeof imageValue === 'object') {
    image = getImageUrl(imageValue.url || imageValue.thumb || '', '')
  }

  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || String(item.id),
    title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
    excerpt: truncateText(item.description || item.excerpt || '', 180),
    image: image || getDefaultPostImage(seed),
    category: item.categories?.[0]?.name || '',
    date: item.created_at || item.published_at || '',
    views: Number(item.views) || 0,
  }
}

const { data: initialArchive } = await useAsyncData<NewsDemoArchive>(
  'bai-viet-initial-archive',
  async () => {
    try {
      const response = await getPosts({ per_page: POSTS_PER_PAGE, page: 1 })
      if (!response.success || !Array.isArray(response.data)) {
        return {
          posts: [],
          pageCount: 1,
          errorMessage: response.message || t('blog_page.empty_desc'),
        }
      }

      const initialPosts = response.data
        .map(normalizePost)
        .filter(post => post.id && post.title)
      const lastPage = Number(response.meta?.last_page)
      const total = Number(response.meta?.total)

      return {
        posts: initialPosts,
        pageCount: lastPage > 0
          ? lastPage
          : total > 0
            ? Math.ceil(total / POSTS_PER_PAGE)
            : response.meta?.has_more
              ? 2
              : 1,
        errorMessage: '',
      }
    } catch (error) {
      console.error('[News archive] Failed to load articles during SSR:', error)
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

async function loadPosts(targetPage = 1): Promise<void> {
  loading.value = true
  errorMessage.value = ''
  searchQuery.value = searchInput.value.trim()

  const params: Record<string, string | number> = {
    per_page: POSTS_PER_PAGE,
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

    posts.value = response.data
      .map(normalizePost)
      .filter(post => post.id && post.title)
    page.value = targetPage

    const lastPage = Number(response.meta?.last_page)
    const total = Number(response.meta?.total)
    pageCount.value = lastPage > 0
      ? lastPage
      : total > 0
        ? Math.ceil(total / POSTS_PER_PAGE)
        : response.meta?.has_more
          ? targetPage + 1
          : targetPage
  } catch (error) {
    console.error('[News demo] Failed to load posts:', error)
    errorMessage.value = t('blog_page.empty_desc')
  } finally {
    loading.value = false
  }
}

function clearFilters(): void {
  selectedCategory.value = ''
  selectedYear.value = 'all'
  searchInput.value = ''
  searchQuery.value = ''
  void loadPosts(1)
}

function onImageError(event: Event, post: ArticleSummary): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = getDefaultPostImage(post.id || post.slug)
}

watch(selectedCategory, () => {
  void loadPosts(1)
})

watch(categoriesError, (error) => {
  if (error) console.error('[News demo] Failed to load categories:', error)
}, { immediate: true })

onMounted(() => {
  if (errorMessage.value && !posts.value.length) {
    void loadPosts()
  }
})

useHead({
  title: 'Tin tức kiến trúc & xây dựng | WECONS',
  meta: [{ name: 'robots', content: 'noindex,follow' }],
  link: [{ rel: 'canonical', href: 'https://wecons.vn/tin-tuc' }],
})
</script>

<style scoped>
.news-demo-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: #2b2b2b;
  color: var(--color-text);
}

.news-demo-page :deep(.editorial-hero--compact) {
  min-height: clamp(560px, 42vw, 720px);
}

.news-demo-page :deep(.editorial-hero--compact .editorial-hero-shade) {
  background: linear-gradient(0deg, rgba(7, 7, 8, .64), rgba(7, 7, 8, .44));
}

.news-demo-page :deep(.editorial-hero--compact .editorial-hero-copy) {
  width: min(1720px, 100%);
  padding-right: var(--page-gutter);
  padding-left: var(--page-gutter);
}

.news-demo-page :deep(.editorial-hero--compact h1) {
  font-size: clamp(62px, 7vw, 96px);
}

.news-demo-content {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  padding-top: 82px;
  margin: auto;
}

.news-demo-section {
  margin-top: 0 !important;
  padding-top: 0 !important;
  border-top: 0 !important;
}

.news-demo-section h2 {
  margin-bottom: 24px;
  color: #f5f2eb;
  font-family: var(--font-serif);
  font-size: clamp(36px, 4vw, 58px);
  font-weight: 400;
  letter-spacing: -1.5px;
  line-height: 1.12;
}

.news-demo-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 7px 21px;
  margin: 0 0 30px;
  border-bottom: 1px solid rgba(223, 223, 223, .24);
}

.news-demo-tabs button {
  position: relative;
  padding: 4px 0 12px;
  border: 0;
  background: transparent;
  color: rgba(245, 242, 235, .65);
  font-size: 16px;
  cursor: pointer;
  transition: color .2s ease;
}

.news-demo-tabs button::after {
  position: absolute;
  right: 100%;
  bottom: 0;
  left: 0;
  height: 1px;
  background: var(--color-gold);
  content: "";
  transition: right .2s ease;
}

.news-demo-tabs button:hover,
.news-demo-tabs button.is-active {
  color: var(--color-champagne);
}

.news-demo-tabs button:hover::after,
.news-demo-tabs button.is-active::after {
  right: 0;
}

.news-demo-layout {
  display: grid;
  grid-template-columns: minmax(210px, 250px) minmax(0, 1fr);
  gap: clamp(28px, 4vw, 58px);
}

.news-demo-filters {
  align-self: start;
  border-top: 1px solid rgba(223, 223, 223, .34);
}

.filter-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 0;
  border-bottom: 1px solid rgba(223, 223, 223, .2);
}

.filter-heading h3,
.filter-group legend {
  color: #f5f2eb;
  font-family: var(--font-serif);
  font-size: 22px;
  font-weight: 400;
}

.filter-heading button {
  padding: 5px 0;
  border: 0;
  background: transparent;
  color: var(--color-champagne);
  font-size: 12px;
  cursor: pointer;
}

.filter-group {
  display: grid;
  gap: 13px;
  margin: 0;
  padding: 22px 0;
  border: 0;
  border-bottom: 1px solid rgba(223, 223, 223, .2);
}

.filter-group legend {
  float: left;
  width: 100%;
  margin-bottom: 15px;
}

.filter-option {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--color-muted);
  font-size: 13px;
  cursor: pointer;
}

.filter-option input {
  width: 14px;
  height: 14px;
  accent-color: var(--color-gold);
}

.filter-option input:checked + span {
  color: var(--color-champagne);
}

.filter-option small {
  margin-left: auto;
  color: var(--color-subtle);
}

.news-demo-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin: 0 0 25px;
}

.news-demo-toolbar > p {
  margin: 0;
  color: var(--color-muted);
  font-size: 12px;
}

.news-demo-toolbar strong {
  color: var(--color-champagne);
}

.news-demo-toolbar .article-search {
  width: min(280px, 100%);
  flex-basis: 280px;
}

.article-search {
  display: flex;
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

.news-demo-grid {
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 38px 22px;
}

.news-demo-card {
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.news-demo-image {
  display: block;
  overflow: hidden;
  background: var(--color-surface);
  aspect-ratio: 1.48;
}

.news-demo-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .5s cubic-bezier(.22, 1, .36, 1);
}

.news-demo-card:hover .news-demo-image img {
  transform: scale(1.025);
}

.news-demo-card-copy {
  display: flex;
  flex: 1;
  flex-direction: column;
  padding-top: 12px;
}

.news-demo-card .article-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 14px;
  margin: 0;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1px;
}

.news-demo-card .article-meta time {
  color: var(--color-subtle);
}

.news-demo-card h3 {
  display: -webkit-box;
  overflow: hidden;
  margin-top: 9px;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--type-h3);
  font-weight: 600;
  line-height: 1.5;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.news-demo-card h3 a {
  color: inherit;
  text-decoration: none;
}

.news-demo-excerpt {
  display: -webkit-box;
  overflow: hidden;
  margin-top: 9px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.8;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.news-demo-page .no-results {
  border-top: 1px solid rgba(223, 223, 223, .24);
}

.news-demo-page .blog-state {
  border-top: 1px solid rgba(223, 223, 223, .24);
}

.news-demo-page .blog-state button:focus-visible,
.news-demo-tabs button:focus-visible,
.filter-heading button:focus-visible,
.article-search button:focus-visible,
.filter-option input:focus-visible {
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
  .news-demo-layout {
    grid-template-columns: minmax(180px, 220px) minmax(0, 1fr);
    gap: 24px;
  }

  .news-demo-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 650px) {
  .news-demo-page :deep(.editorial-hero--compact) {
    min-height: clamp(380px, 62svh, 520px);
  }

  .news-demo-page :deep(.editorial-hero--compact h1) {
    font-size: clamp(48px, 13vw, 66px);
  }

  .news-demo-content {
    padding-top: 55px;
    padding-bottom: 72px;
  }

  .news-demo-section h2 {
    font-size: 38px;
  }

  .news-demo-layout {
    grid-template-columns: 1fr;
  }

  .news-demo-filters {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 18px;
  }

  .filter-heading {
    grid-column: 1 / -1;
  }

  .news-demo-toolbar {
    align-items: flex-start;
    flex-direction: column;
  }

  .news-demo-toolbar .article-search {
    width: 100%;
    flex-basis: auto;
  }

  .news-demo-grid {
    grid-template-columns: 1fr;
    gap: 30px;
  }

  .news-demo-card {
    flex-direction: row;
    align-items: center;
  }

  .news-demo-image {
    flex: 0 0 35%;
    aspect-ratio: 1.5;
  }

  .news-demo-card-copy {
    min-width: 0;
    padding: 0 0 0 12px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .news-demo-tabs button,
  .news-demo-tabs button::after,
  .news-demo-image img {
    transition: none;
  }
}
</style>
