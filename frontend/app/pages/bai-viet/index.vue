<template>
  <main class="blog-page">
    <EditorialPageHero
      title-id="blog-title"
      :eyebrow="t('blog_page.hero_eyebrow')"
      :title="t('blog_page.hero_title')"
      :title-accent="t('blog_page.hero_title_accent')"
      :description="t('blog_page.hero_desc')"
      image="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1800&q=85"
      :image-alt="t('blog_page.hero_image_alt')"
      :caption="t('blog_page.hero_caption')"
    />

    <section class="blog-content" aria-labelledby="blog-list-heading">
      <div class="blog-heading">
        <p class="eyebrow"><span></span> {{ t('blog_page.section_eyebrow') }}</p>
        <h2 id="blog-list-heading">
          {{ t('blog_page.section_title') }}<br>
          <em>{{ t('blog_page.section_title_accent') }}</em>
        </h2>
      </div>

      <BlogLoadingState v-if="loading" :label="t('blog_page.loading')" />
      <div v-else-if="errorMessage" class="blog-state" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadPosts(true)">
          {{ t('blog_page.retry') }} <span aria-hidden="true">↻</span>
        </button>
      </div>
      <template v-else-if="posts.length">
        <BlogFeaturedCard v-if="featuredPost" :post="featuredPost" />

        <div v-if="remainingPosts.length" class="article-grid">
          <BlogCard
            v-for="post in remainingPosts"
            :key="post.id"
            :post="post"
          />
        </div>

        <button
          v-if="hasMore"
          class="load-more"
          type="button"
          :disabled="loadingMore"
          @click="loadPosts(false)"
        >
          {{ loadingMore ? t('blog_page.loading_more') : t('blog_page.load_more') }} <span aria-hidden="true">↓</span>
        </button>
        <p v-if="loadMoreError" class="blog-state" role="alert">{{ loadMoreError }}</p>
      </template>
      <div v-else class="blog-state">
        <h2>{{ t('blog_page.empty_title') }}</h2>
        <p>{{ t('blog_page.empty_desc') }}</p>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import BlogFeaturedCard from '~/components/blog/BlogFeaturedCard.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import { useBlog, getDefaultPostImage } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { getImageUrl, truncateText } from '~/utils/formatters'

definePageMeta({ alias: ['/blog'] })

const { t } = useI18n()
const { getPosts } = useBlog()
const { siteUrl } = useNavigation()

const posts = ref<ArticleSummary[]>([])
const loading = ref(true)
const loadingMore = ref(false)
const errorMessage = ref('')
const loadMoreError = ref('')
const page = ref(1)
const hasMore = ref(false)

const featuredPost = computed(() => posts.value[0])
const remainingPosts = computed(() => posts.value.slice(1))

function normalizePost(item: any): ArticleSummary {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const seed = item.id || item.slugable?.key || item.slug || item.name || ''
  let resolvedImage = ''
  if (typeof imageValue === 'string' && imageValue.trim()) {
    resolvedImage = getImageUrl(imageValue.trim(), '')
  } else if (typeof imageValue === 'object' && imageValue !== null) {
    resolvedImage = getImageUrl(imageValue.url || imageValue.thumb || '', '')
  }

  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || String(item.id),
    title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
    excerpt: truncateText(item.description || item.excerpt || '', 180),
    image: resolvedImage || getDefaultPostImage(seed),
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
      const message = response.message || t('blog_page.empty_desc')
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
    if (reset) errorMessage.value = t('blog_page.empty_desc')
    else loadMoreError.value = t('blog_page.empty_desc')
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

const pageTitle = computed(() => t('blog_page.meta_title'))
const pageDescription = computed(() => t('blog_page.meta_desc'))

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription }
  ],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/blog` }],
})

onMounted(() => loadPosts(true))

await useCmsPageMeta('articles')
</script>

<style scoped>
.blog-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.blog-content {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(82px, 9vw, 125px) 0;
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

.blog-heading {
  margin-bottom: 45px;
}

.blog-heading h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
}

.blog-heading h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.article-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 34px 22px;
  margin-top: 48px;
}

.blog-state {
  padding: 42px 0;
  border-top: 1px solid var(--color-border);
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.blog-state h2 {
  color: var(--color-text);
  font-size: 20px;
  font-weight: 500;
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

.load-more {
  display: block;
  margin: 45px auto 0;
  padding: 14px 20px;
  border: 1px solid var(--color-border);
  background: transparent;
  color: var(--color-champagne);
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1.2px;
  cursor: pointer;
  transition: border-color 0.25s ease, color 0.25s ease;
}

.load-more:hover:not(:disabled) {
  border-color: var(--color-gold);
  color: var(--color-gold);
}

.load-more:disabled {
  opacity: 0.55;
  cursor: wait;
}

.load-more:focus-visible,
.blog-state button:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 4px;
}

@media (max-width: 800px) {
  .article-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .article-grid {
    grid-template-columns: 1fr;
    gap: 30px;
  }
}
</style>
