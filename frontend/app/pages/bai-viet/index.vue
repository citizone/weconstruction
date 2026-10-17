<template>
  <main class="blog-page">
    <EditorialPageHero
      title-id="blog-title"
      eyebrow="THE JOURNAL"
      title="Góc nhìn về"
      title-accent="kiến trúc & xây dựng"
      description="Những bài viết và thông tin được công bố về không gian sống, kiến trúc và hành trình xây nhà."
      image="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1800&q=85"
      image-alt="Không gian nội thất đương đại với vật liệu tự nhiên"
      caption="INSIGHTS · WE CONSTRUCTION"
    />

    <section class="blog-content" aria-labelledby="blog-list-heading">
      <div class="blog-heading">
        <p class="eyebrow"><span></span> NOTES & STORIES</p>
        <h2 id="blog-list-heading">Đọc thêm về<br><em>không gian sống</em></h2>
      </div>

      <p v-if="loading" class="blog-state" role="status">Đang tải bài viết…</p>
      <div v-else-if="errorMessage" class="blog-state" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadPosts(true)">THỬ LẠI <span aria-hidden="true">↻</span></button>
      </div>
      <template v-else-if="posts.length">
        <article v-if="featuredPost" class="featured-article">
          <NuxtLink class="featured-image" :to="`/blog/${featuredPost.slug}`" :aria-label="`Đọc ${featuredPost.title}`">
            <img v-if="featuredPost.image" :src="featuredPost.image" :alt="featuredPost.title" fetchpriority="high" width="1200" height="850">
            <span aria-hidden="true">ĐỌC BÀI VIẾT ↗</span>
          </NuxtLink>
          <div class="featured-copy">
            <p class="article-meta"><span>{{ featuredPost.category || 'WE CONSTRUCTION' }}</span><time v-if="featuredPost.date" :datetime="featuredPost.date">{{ formatDate(featuredPost.date) }}</time></p>
            <h2><NuxtLink :to="`/blog/${featuredPost.slug}`">{{ featuredPost.title }}</NuxtLink></h2>
            <p>{{ featuredPost.excerpt }}</p>
            <NuxtLink class="text-link" :to="`/blog/${featuredPost.slug}`">ĐỌC TIẾP <span aria-hidden="true">↗</span></NuxtLink>
          </div>
        </article>

        <div v-if="remainingPosts.length" class="article-grid">
          <article v-for="post in remainingPosts" :key="post.id" class="article-card">
            <NuxtLink class="article-image" :to="`/blog/${post.slug}`" :aria-label="`Đọc ${post.title}`">
              <img v-if="post.image" :src="post.image" :alt="post.title" loading="lazy" width="900" height="620">
              <span aria-hidden="true">↗</span>
            </NuxtLink>
            <div class="article-card-copy">
              <p class="article-meta"><span>{{ post.category || 'WE CONSTRUCTION' }}</span><time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time></p>
              <h3><NuxtLink :to="`/blog/${post.slug}`">{{ post.title }}</NuxtLink></h3>
              <p>{{ post.excerpt }}</p>
              <NuxtLink class="text-link" :to="`/blog/${post.slug}`">ĐỌC BÀI VIẾT <span aria-hidden="true">↗</span></NuxtLink>
            </div>
          </article>
        </div>

        <button v-if="hasMore" class="load-more" type="button" :disabled="loadingMore" @click="loadPosts(false)">
          {{ loadingMore ? 'ĐANG TẢI…' : 'TẢI THÊM BÀI VIẾT' }} <span aria-hidden="true">↓</span>
        </button>
        <p v-if="loadMoreError" class="blog-state" role="alert">{{ loadMoreError }}</p>
      </template>
      <div v-else class="blog-state">
        <h2>Chưa có bài viết được công bố</h2>
        <p>Khi có nội dung mới, bài viết sẽ được cập nhật tại đây.</p>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import { useBlog } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { formatDate, getImageUrl, truncateText } from '~/utils/formatters'

definePageMeta({ alias: ['/blog'] })

interface ArticleSummary {
  id: number | string
  slug: string
  title: string
  excerpt: string
  image: string
  category: string
  date: string
}

const posts = ref<ArticleSummary[]>([])
const loading = ref(true)
const loadingMore = ref(false)
const errorMessage = ref('')
const loadMoreError = ref('')
const page = ref(1)
const hasMore = ref(false)
const { getPosts } = useBlog()
const featuredPost = computed(() => posts.value[0])
const remainingPosts = computed(() => posts.value.slice(1))

function normalizePost(item: any): ArticleSummary {
  const imageValue = item.image || item.thumbnail || item.feature_image
  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || String(item.id),
    title: item.name || item.title || 'Bài viết',
    excerpt: truncateText(item.description || item.excerpt || '', 180),
    image: typeof imageValue === 'string' ? getImageUrl(imageValue, '') : getImageUrl(imageValue?.url || imageValue?.thumb, ''),
    category: item.categories?.[0]?.name || '',
    date: item.created_at || item.published_at || '',
  }
}

async function loadPosts(reset: boolean): Promise<void> {
  if (reset) {
    page.value = 1
    loading.value = true
    errorMessage.value = ''
    loadMoreError.value = ''
  } else {
    loadingMore.value = true
    loadMoreError.value = ''
  }

  try {
    const requestedPage = reset ? 1 : page.value + 1
    const response = await getPosts({ per_page: 10, page: requestedPage })
    if (!response.success || !Array.isArray(response.data)) {
      const message = response.message || 'Không thể tải bài viết lúc này.'
      if (reset) errorMessage.value = message
      else loadMoreError.value = message
      return
    }
    const result = response.data.map(normalizePost).filter((post: ArticleSummary) => post.id && post.title)
    posts.value = reset ? result : [...posts.value, ...result]
    page.value = requestedPage
    hasMore.value = Boolean(response.meta?.has_more)
  } catch (error) {
    console.error('[Blog listing] Failed to load posts:', error)
    if (reset) errorMessage.value = 'Không thể tải bài viết lúc này.'
    else loadMoreError.value = 'Không thể tải thêm bài viết lúc này.'
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

const { siteUrl } = useNavigation()
const title = 'Kiến thức kiến trúc và xây dựng | WE Construction'
const description = 'Bài viết và thông tin được công bố về kiến trúc, xây dựng và không gian sống.'
useHead({
  title,
  meta: [{ name: 'description', content: description }, { property: 'og:title', content: title }, { property: 'og:description', content: description }],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/blog` }],
})

onMounted(() => loadPosts(true))
</script>

<style scoped>
.blog-page { --page-gutter: clamp(22px,5.4vw,78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.blog-content { width: min(1280px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding: clamp(82px,9vw,125px) 0; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.blog-heading { margin-bottom: 45px; }
.blog-heading h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(36px,4.4vw,58px); font-weight: 500; letter-spacing: -1.8px; line-height: 1.13; }
.blog-heading h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.featured-article { display: grid; grid-template-columns: minmax(0,1.15fr) minmax(300px,.85fr); gap: clamp(30px,5vw,70px); align-items: center; padding-bottom: 55px; border-bottom: 1px solid var(--color-border); }
.featured-image, .article-image { position: relative; display: block; overflow: hidden; background: var(--color-surface); }
.featured-image { aspect-ratio: 1.36; }
.featured-image img, .article-image img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s cubic-bezier(.22,1,.36,1); }
.featured-image:hover img, .article-image:hover img { transform: scale(1.025); }
.featured-image > span { position: absolute; right: 0; bottom: 0; padding: 13px 17px; background: #090909; color: var(--color-champagne); font-size: 8px; letter-spacing: 1px; }
.featured-copy h2 { margin-top: 17px; font-size: clamp(25px,3vw,38px); font-weight: 500; line-height: 1.28; }
.featured-copy h2 a, .article-card h3 a { color: var(--color-text); text-decoration: none; }
.featured-copy > p:not(.article-meta) { margin-top: 14px; color: var(--color-muted); font-size: 12px; line-height: 1.8; }
.article-meta { display: flex; flex-wrap: wrap; gap: 10px 18px; color: var(--color-gold); font-size: 7px; font-weight: 600; letter-spacing: 1.15px; }
.article-meta time { color: var(--color-subtle); }
.featured-copy .text-link { margin-top: 24px; }
.article-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 34px 22px; margin-top: 48px; }
.article-card { min-width: 0; }
.article-image { aspect-ratio: 1.42; }
.article-image > span { position: absolute; right: 11px; bottom: 11px; display: grid; width: 32px; height: 32px; place-items: center; background: var(--color-gold); color: #090909; font-size: 15px; }
.article-card-copy { padding-top: 16px; }
.article-card h3 { margin-top: 12px; font-size: 17px; font-weight: 500; line-height: 1.5; }
.article-card-copy > p:not(.article-meta) { min-height: 48px; margin-top: 8px; color: var(--color-muted); font-size: 10px; line-height: 1.8; }
.article-card .text-link { margin-top: 16px; font-size: 8px; }
.blog-state { padding: 42px 0; border-top: 1px solid var(--color-border); color: var(--color-muted); font-size: 13px; line-height: 1.8; }
.blog-state h2 { color: var(--color-text); font-size: 20px; font-weight: 500; }
.blog-state button { margin-top: 15px; padding: 9px 0; border: 0; background: transparent; color: var(--color-champagne); font-size: 9px; letter-spacing: 1px; cursor: pointer; }
.load-more { display: block; margin: 45px auto 0; padding: 14px 20px; border: 1px solid var(--color-border); background: transparent; color: var(--color-champagne); font-size: 8px; font-weight: 600; letter-spacing: 1.2px; cursor: pointer; }
.load-more:disabled { opacity: .55; cursor: wait; }
.load-more:focus-visible, .blog-state button:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 4px; }
@media(max-width:800px) { .featured-article { grid-template-columns: 1fr; gap: 25px; } .featured-copy { max-width: 650px; } .article-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media(max-width:600px) { .article-grid { grid-template-columns: 1fr; gap: 30px; } .article-image { aspect-ratio: 1.4; } .article-card-copy > p:not(.article-meta) { min-height: 0; } }
@media(prefers-reduced-motion:reduce) { .featured-image img, .article-image img { transition: none; } }
</style>
