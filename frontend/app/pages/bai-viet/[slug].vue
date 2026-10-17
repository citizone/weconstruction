<template>
  <main class="article-page">
    <nav class="article-breadcrumb" aria-label="Breadcrumb">
      <NuxtLink to="/">Trang chủ</NuxtLink><span aria-hidden="true">/</span><NuxtLink to="/blog">Kiến thức</NuxtLink><span aria-hidden="true">/</span><span aria-current="page">{{ post?.title || 'Bài viết' }}</span>
    </nav>

    <p v-if="loading" class="article-state" role="status">Đang tải bài viết…</p>
    <section v-else-if="notFound" class="article-state article-not-found" role="alert">
      <p class="eyebrow"><span></span> ARTICLE NOT FOUND</p>
      <h1>Không tìm thấy bài viết</h1>
      <p>Bài viết có thể đã được gỡ hoặc đường dẫn không chính xác.</p>
      <NuxtLink class="text-link" to="/blog">QUAY LẠI KIẾN THỨC <span aria-hidden="true">↗</span></NuxtLink>
    </section>
    <section v-else-if="errorMessage" class="article-state" role="alert">
      <p>{{ errorMessage }}</p>
      <button type="button" @click="loadArticle">THỬ LẠI</button>
    </section>
    <article v-else-if="post" class="article-content">
      <header class="article-header">
        <p class="eyebrow"><span></span>{{ post.category || 'WE CONSTRUCTION · KIẾN THỨC' }}</p>
        <h1>{{ post.title }}</h1>
        <div class="article-byline">
          <time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time>
          <span v-if="post.author">Tác giả: {{ post.author }}</span>
        </div>
      </header>

      <figure v-if="post.image" class="article-cover">
        <img :src="post.image" :alt="post.title" fetchpriority="high" width="1440" height="900">
      </figure>

      <div class="article-layout">
        <div class="article-body">
          <p v-if="post.excerpt" class="article-lead">{{ post.excerpt }}</p>
          <template v-for="(block, index) in contentBlocks" :key="`${block.kind}-${index}`">
            <h2 v-if="block.kind === 'heading'">{{ block.text }}</h2>
            <blockquote v-else-if="block.kind === 'quote'">{{ block.text }}</blockquote>
            <p v-else>{{ block.text }}</p>
          </template>
          <NuxtLink class="text-link article-consult-cta" to="/consultation#consultation-form">
            TRAO ĐỔI VỀ CÔNG TRÌNH CỦA BẠN <span aria-hidden="true">↗</span>
          </NuxtLink>
        </div>
        <aside v-if="relatedPosts.length" class="related-articles">
          <p class="eyebrow"><span></span> BÀI VIẾT LIÊN QUAN</p>
          <article v-for="related in relatedPosts" :key="related.id">
            <NuxtLink :to="`/blog/${related.slug}`">{{ related.title }} <span aria-hidden="true">↗</span></NuxtLink>
          </article>
          <NuxtLink class="back-to-blog" to="/blog">← TẤT CẢ BÀI VIẾT</NuxtLink>
        </aside>
      </div>
    </article>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useBlog } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { articleContentToBlocks } from '~/utils/articleContent'
import { formatDate, getImageUrl, truncateText } from '~/utils/formatters'

definePageMeta({ alias: ['/blog/:slug'] })

interface Article {
  id: number | string
  slug: string
  title: string
  excerpt: string
  content: string
  image: string
  category: string
  date: string
  author: string
}

const route = useRoute()
const { getPost, getPosts } = useBlog()
const { siteUrl } = useNavigation()
const post = ref<Article | null>(null)
const relatedPosts = ref<Array<{ id: number | string; slug: string; title: string }>>([])
const loading = ref(true)
const notFound = ref(false)
const errorMessage = ref('')
const slug = computed(() => String(route.params.slug || ''))
const contentBlocks = computed(() => articleContentToBlocks(post.value?.content))
const title = computed(() => post.value ? `${post.value.title} | WE Construction` : 'Bài viết | WE Construction')
const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/blog/${encodeURIComponent(slug.value)}`)
const description = computed(() => post.value?.excerpt || 'Bài viết kiến trúc và xây dựng từ WE Construction.')

function normalizeArticle(item: any): Article {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const categories = item.categories
  const author = item.author
  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || slug.value,
    title: item.name || item.title || 'Bài viết',
    excerpt: truncateText(item.description || item.excerpt || '', 220),
    content: item.content || item.body || '',
    image: typeof imageValue === 'string' ? getImageUrl(imageValue, '') : getImageUrl(imageValue?.url || imageValue?.thumb, ''),
    category: Array.isArray(categories) ? categories[0]?.name || '' : '',
    date: item.created_at || item.published_at || '',
    author: typeof author === 'string' ? author : author?.name || '',
  }
}

async function loadArticle(): Promise<void> {
  if (!slug.value) {
    notFound.value = true
    loading.value = false
    return
  }

  loading.value = true
  notFound.value = false
  errorMessage.value = ''
  post.value = null

  try {
    const response = await getPost(slug.value)
    if (!response.success || !response.data) {
      if (/not found|404/i.test(response.message || '')) notFound.value = true
      else errorMessage.value = response.message || 'Không thể tải bài viết lúc này.'
      return
    }

    post.value = normalizeArticle(response.data)
    const relatedResponse = await getPosts({ per_page: 4 })
    if (relatedResponse.success && Array.isArray(relatedResponse.data)) {
      relatedPosts.value = relatedResponse.data
        .filter((item: any) => String(item.id) !== String(post.value?.id))
        .slice(0, 3)
        .map((item: any) => ({
          id: item.id,
          slug: item.slugable?.key || item.slug || String(item.id),
          title: item.name || item.title || 'Bài viết',
        }))
    }
  } catch (error) {
    console.error('[Blog article] Failed to load article:', error)
    errorMessage.value = 'Không thể tải bài viết lúc này.'
  } finally {
    loading.value = false
  }
}

useHead({
  title,
  meta: [
    { name: 'description', content: description },
    { property: 'og:title', content: title },
    { property: 'og:description', content: description },
    { property: 'og:type', content: 'article' },
    { property: 'og:url', content: canonicalUrl },
    { property: 'og:image', content: computed(() => post.value?.image || '') },
    { name: 'robots', content: computed(() => notFound.value ? 'noindex, nofollow' : 'index, follow') },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
})

onMounted(loadArticle)
watch(slug, () => {
  if (import.meta.client) void loadArticle()
})
</script>

<style scoped>
.article-page { --page-gutter: clamp(22px,5.4vw,78px); min-height: 55vh; overflow: clip; background: var(--color-bg); color: var(--color-text); }
.article-breadcrumb { display: flex; flex-wrap: wrap; gap: 10px; width: min(1280px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding: 28px 0; color: var(--color-subtle); font-size: 9px; letter-spacing: .5px; }
.article-breadcrumb a { color: var(--color-muted); text-decoration: none; }
.article-breadcrumb a:hover { color: var(--color-champagne); }
.article-breadcrumb [aria-current="page"] { color: var(--color-champagne); }
.article-content { padding-bottom: 100px; }
.article-header { width: min(920px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding: 32px 0 38px; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 8px; font-weight: 600; letter-spacing: 1.5px; }
.eyebrow > span { width: 26px; height: 1px; background: currentColor; }
.article-header h1 { margin-top: 19px; color: var(--color-text); font-size: clamp(38px,5vw,66px); font-weight: 500; letter-spacing: -2px; line-height: 1.12; text-wrap: balance; }
.article-byline { display: flex; flex-wrap: wrap; gap: 12px 24px; margin-top: 20px; color: var(--color-muted); font-size: 10px; }
.article-cover { width: min(1280px,calc(100% - var(--page-gutter)*2)); max-height: 700px; margin: 0 auto; overflow: hidden; background: var(--color-surface); }
.article-cover img { display: block; width: 100%; max-height: 700px; object-fit: cover; }
.article-layout { display: grid; grid-template-columns: minmax(0,760px) minmax(180px,260px); gap: clamp(40px,8vw,110px); width: min(1040px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding-top: 56px; }
.article-body { color: #d3d0c9; font-size: 15px; line-height: 1.95; }
.article-lead { margin-bottom: 26px; color: var(--color-text); font-family: var(--font-serif); font-size: 21px; line-height: 1.65; }
.article-body > p:not(.article-lead) { margin-top: 16px; }
.article-body h2 { margin: 34px 0 11px; color: var(--color-text); font-size: 24px; font-weight: 500; line-height: 1.4; }
.article-body blockquote { margin: 26px 0; padding: 8px 0 8px 20px; border-left: 1px solid var(--color-gold); color: var(--color-champagne); font-family: var(--font-serif); font-size: 19px; line-height: 1.65; }
.article-consult-cta { margin-top: 30px; }
.related-articles { align-self: start; padding-top: 5px; }
.related-articles article { padding: 15px 0; border-bottom: 1px solid var(--color-border); }
.related-articles article a { color: var(--color-text); font-size: 11px; line-height: 1.65; text-decoration: none; }
.related-articles article span { color: var(--color-gold); }
.back-to-blog { display: inline-block; margin-top: 21px; color: var(--color-champagne); font-size: 8px; letter-spacing: 1px; text-decoration: none; }
.article-state { width: min(920px,calc(100% - var(--page-gutter)*2)); margin: 20px auto 100px; padding: 50px 0; border-top: 1px solid var(--color-border); color: var(--color-muted); font-size: 13px; line-height: 1.8; }
.article-not-found h1 { margin-top: 18px; color: var(--color-text); font-size: clamp(32px,4vw,48px); font-weight: 500; }
.article-not-found > p:not(.eyebrow) { margin-top: 12px; }
.article-not-found .text-link { margin-top: 22px; }
.article-state button { margin-top: 12px; padding: 10px 0; border: 0; background: transparent; color: var(--color-champagne); cursor: pointer; }
@media(max-width:760px) { .article-layout { grid-template-columns: 1fr; gap: 38px; } .related-articles { border-top: 1px solid var(--color-border); padding-top: 25px; } }
@media(max-width:600px) { .article-header { padding-top: 20px; } .article-header h1 { font-size: clamp(34px,9vw,48px); letter-spacing: -1.4px; } .article-cover { aspect-ratio: 1.15; } .article-cover img { height: 100%; } .article-layout { padding-top: 36px; } .article-body { font-size: 14px; } .article-lead { font-size: 18px; } }
</style>
