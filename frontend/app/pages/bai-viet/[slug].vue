<template>
  <main class="article-page">
    <nav class="article-breadcrumb" aria-label="Breadcrumb">
      <NuxtLink to="/">{{ t('article_detail.breadcrumb_home') }}</NuxtLink>
      <span aria-hidden="true">/</span>
      <NuxtLink to="/bai-viet">{{ t('article_detail.breadcrumb_blog') }}</NuxtLink>
      <span aria-hidden="true">/</span>
      <span aria-current="page">{{ post?.title || t('article_detail.breadcrumb_fallback') }}</span>
    </nav>

    <BlogLoadingState v-if="loading" :label="t('article_detail.loading')" />
    <section v-else-if="notFound" class="article-state article-not-found" role="alert">
      <p class="eyebrow"><span></span> {{ t('article_detail.not_found_eyebrow') }}</p>
      <h1>{{ t('article_detail.not_found_title') }}</h1>
      <p>{{ t('article_detail.not_found_desc') }}</p>
      <NuxtLink class="text-link" to="/bai-viet">
        {{ t('article_detail.back_to_blog') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </section>
    <section v-else-if="errorMessage" class="article-state" role="alert">
      <p>{{ errorMessage }}</p>
      <button type="button" @click="loadArticle">
        {{ t('article_detail.retry') }}
      </button>
    </section>
    <article v-else-if="post" class="article-content">
      <header class="article-header">
        <p class="eyebrow"><span></span>{{ post.category || t('article_detail.default_category') }}</p>
        <h1>{{ post.title }}</h1>
        <div class="article-byline">
          <time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time>
          <span v-if="post.author">{{ t('article_detail.author_label') }} {{ post.author }}</span>
        </div>
      </header>

      <figure v-if="post.image" class="article-cover">
        <img :src="post.image" :alt="post.title" fetchpriority="high" width="1440" height="900">
      </figure>

      <div class="article-layout">
        <ArticleContent
          :lead="post.excerpt"
          :blocks="contentBlocks"
        />
        <ArticleRelated
          :posts="relatedPosts"
        />
      </div>
    </article>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import ArticleContent from '~/components/blog/ArticleContent.vue'
import ArticleRelated from '~/components/blog/ArticleRelated.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import type { RelatedArticle } from '~/components/blog/ArticleRelated.vue'
import { useBlog, getDefaultPostImage, type BlogPost } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { articleContentToBlocks } from '~/utils/articleContent'
import { formatDate, getImageUrl, truncateText } from '~/utils/formatters'

import seoArticlesData from '~/data/seoArticles.json'

definePageMeta({
  alias: [
    '/blog/:slug',
    '/:slug(hoan-thien-nha-tho-tphcm-khao-sat-boq|chi-phi-xay-nha-tron-goi-tphcm|kinh-nghiem-chon-nha-thau-xay-nha-tron-goi|bang-vat-tu-xay-nha-tron-goi|thiet-ke-nha-pho-tphcm|hop-dong-xay-nha-tron-goi|quy-trinh-xay-nha-tron-goi|thu-tuc-xin-giay-phep-xay-dung-nha-o-tphcm|boc-tach-boq-du-toan-khach-san-10-tang|thiet-ke-khach-san-cao-tang-tphcm|so-sanh-tong-thau-thiet-ke-thi-cong-va-chia-goi-thau|thiet-ke-thi-cong-nha-hang-tphcm-cong-nang-bep-mep|bang-vat-tu-hoan-thien-nha-tho|checklist-ho-so-thiet-ke-khach-san|thi-cong-toa-nha-van-phong-5-20-tang-tong-thau-boq|cai-tao-tham-my-vien-nhieu-tang-tphcm-khao-sat-thi-cong|quan-ly-tien-do-gantt-toa-nha-10-tang-wbs|xay-biet-thu-tron-goi-tphcm-thiet-ke-vat-tu-ngan-sach|cach-danh-gia-chon-nha-thau-xay-dung-tphcm-uy-tin|hoan-thien-nha-lien-ke-moi-ban-giao-tphcm-checklist-du-toan|mau-cham-diem-nha-thau-100-diem-va-so-sanh-boq|mau-boq-hoan-thien-nha-tho-theo-phong|mau-bang-theo-doi-tien-do-toa-nha|xay-nha-tron-goi-tphcm)'
  ]
})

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
const { t } = useI18n()
const { getPost, getPosts } = useBlog()
const { siteUrl } = useNavigation()

const post = ref<Article | null>(null)
const relatedPosts = ref<RelatedArticle[]>([])
const loading = ref(true)
const notFound = ref(false)
const errorMessage = ref('')

const slug = computed(() => String(route.params.slug || ''))
const contentBlocks = computed(() => articleContentToBlocks(post.value?.content))

const matchedSeo = computed(() => {
  const current = slug.value.replace(/^\/|\/$/g, '')
  return seoArticlesData.find(item => item.clean_slug === current || item.slug.replace(/^\/|\/$/g, '') === current)
})

const pageTitle = computed(() => {
  if (matchedSeo.value?.meta_title) return matchedSeo.value.meta_title
  return post.value
    ? `${post.value.title} | ${t('article_detail.meta_title_suffix')}`
    : `${t('article_detail.breadcrumb_fallback')} | ${t('article_detail.meta_title_suffix')}`
})
const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/bai-viet/${encodeURIComponent(slug.value)}`)
const description = computed(() => {
  if (matchedSeo.value?.meta_description) return matchedSeo.value.meta_description
  return post.value?.excerpt || t('article_detail.meta_desc_default')
})
const keywords = computed(() => {
  if (matchedSeo.value) {
    return [matchedSeo.value.focus_keyword, ...(matchedSeo.value.secondary_keywords || [])].filter(Boolean).join(', ')
  }
  return ''
})
const robots = computed(() => matchedSeo.value?.robots || 'index,follow')

function normalizeArticle(item: BlogPost): Article {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const categories = item.categories
  const author = item.author
  const imagePath = typeof imageValue === 'string'
    ? imageValue
    : imageValue?.url || imageValue?.thumb || ''
  const seed = item.id || item.slugable?.key || item.slug || slug.value || ''
  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || slug.value,
    title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
    excerpt: truncateText(item.description || item.excerpt || '', 220),
    content: item.content || item.body || '',
    image: getImageUrl(imagePath, '') || getDefaultPostImage(seed),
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
      else errorMessage.value = response.message || t('article_detail.not_found_desc')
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
          title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
        }))
    }
  } catch (error) {
    console.error('[Article detail] Failed to load article:', error)
    errorMessage.value = t('article_detail.not_found_desc')
  } finally {
    loading.value = false
  }
}

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: description },
    { name: 'keywords', content: keywords },
    { name: 'robots', content: robots },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: description },
    { property: 'og:type', content: 'article' },
    { property: 'og:image', content: computed(() => post.value?.image || `${siteUrl}/images/logo.png`) },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
})

watch(() => route.params.slug, () => {
  void loadArticle()
})

onMounted(() => {
  void loadArticle()
})

await useCmsPageMeta('articleDetail')
</script>

<style scoped>
.article-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
  padding: 42px 0 110px;
}

.article-breadcrumb {
  width: min(1200px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto 35px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  color: var(--color-subtle);
  font-size: 8px;
  letter-spacing: 1.1px;
}

.article-breadcrumb a {
  color: var(--color-muted);
  text-decoration: none;
  transition: color 0.25s ease;
}

.article-breadcrumb a:hover {
  color: var(--color-gold);
}

.article-breadcrumb span[aria-current='page'] {
  color: var(--color-gold);
}

.article-content {
  width: min(1200px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
}

.article-header {
  max-width: 860px;
  margin-bottom: 35px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: currentColor;
}

.article-header h1 {
  margin-top: 18px;
  font-size: clamp(32px, 4.4vw, 54px);
  font-weight: 500;
  line-height: 1.18;
  letter-spacing: -1.2px;
}

.article-byline {
  margin-top: 20px;
  display: flex;
  flex-wrap: wrap;
  gap: 18px;
  color: var(--color-subtle);
  font-size: 8px;
  letter-spacing: 1.1px;
}

.article-byline time {
  color: var(--color-gold);
}

.article-cover {
  margin: 0 0 clamp(40px, 5vw, 65px);
  background: var(--color-surface);
  aspect-ratio: 1.78;
  overflow: hidden;
}

.article-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.article-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: clamp(30px, 5vw, 60px);
  align-items: start;
}

.article-state {
  width: min(1200px, calc(100% - var(--page-gutter) * 2));
  margin: 60px auto;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.article-not-found h1 {
  margin: 18px 0 10px;
  color: var(--color-text);
  font-size: 28px;
}

.article-not-found .text-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 24px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
}

.article-state button {
  margin-top: 16px;
  padding: 10px 18px;
  border: 1px solid var(--color-border);
  background: transparent;
  color: var(--color-champagne);
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1.2px;
  cursor: pointer;
}

.article-state button:hover {
  border-color: var(--color-gold);
  color: var(--color-gold);
}

@media (max-width: 900px) {
  .article-layout {
    grid-template-columns: 1fr;
  }
}
</style>
