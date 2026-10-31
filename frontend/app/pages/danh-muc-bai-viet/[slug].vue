<template>
  <main class="category-blog-page">
    <EditorialPageHero
      title-id="cat-blog-title"
      :eyebrow="t('blog_page.section_eyebrow')"
      :title="categoryTitle"
      :description="t('blog_page.hero_desc')"
      image="/images/pg.webp"
      :image-alt="categoryTitle"
      :caption="t('blog_page.hero_caption')"
    />

    <section class="category-blog-content">
      <AppBreadcrumb :items="breadcrumbItems" />

      <BlogLoadingState v-if="loading" :label="t('blog_page.loading')" />
      <div v-else-if="formattedPosts.length" class="article-grid">
        <BlogCard
          v-for="post in formattedPosts"
          :key="post.id"
          :post="post"
        />
      </div>
      <div v-else class="blog-state">
        <h2>{{ t('blog_page.empty_title') }}</h2>
        <p>{{ t('blog_page.empty_desc') }}</p>
        <NuxtLink class="text-link" to="/tin-tuc">
          {{ t('article_detail.back_to_blog') }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppBreadcrumb from '~/components/common/AppBreadcrumb.vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import { useBlog, getDefaultPostImage } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { getImageUrl, truncateText } from '~/utils/formatters'
import seoArticlesData from '~/data/seoArticles.json'

const route = useRoute()
const { t } = useI18n()
const { getPosts } = useBlog()
const { siteUrl } = useNavigation()

const slug = computed(() => String(route.params.slug || ''))
const categoryTitle = computed(() => {
  const firstCat = rawPosts.value?.[0]?.categories?.[0]?.name
  if (firstCat) return firstCat
  return slug.value.replace(/-/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
})
const breadcrumbItems = computed(() => [
  { label: t('article_detail.breadcrumb_home'), to: '/' },
  { label: t('article_detail.breadcrumb_blog'), to: '/tin-tuc' },
  { label: categoryTitle.value },
])

const { data: rawPosts, pending: loading } = await useAsyncData(
  `category-blog-${slug.value}`,
  async () => {
    try {
      const res = await getPosts({ category: slug.value, per_page: 12 })
      if (res && res.success && Array.isArray(res.data) && res.data.length > 0) {
        return res.data
      }
    } catch (error) {
      console.error('[Category blog] Failed to load posts:', error)
    }

    // SSR fallback to local SEO articles
    return seoArticlesData.slice(0, 6).map(item => ({
      id: item.source_code,
      slug: item.clean_slug,
      name: item.meta_title.split('|')[0].trim(),
      description: item.meta_description,
      image: getDefaultPostImage(item.source_code),
      categories: [{ name: slug.value.replace(/-/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) }],
      created_at: '2026-03-01',
    }))
  },
  { watch: [slug] },
)

const posts = computed(() => rawPosts.value || [])

function normalizePost(item: any): ArticleSummary {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const imagePath = typeof imageValue === 'string'
    ? imageValue
    : imageValue?.url || imageValue?.thumb || ''
  const seed = item.id || item.slugable?.key || item.slug || ''
  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || String(item.id),
    title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
    excerpt: truncateText(item.description || item.excerpt || '', 180),
    image: getImageUrl(imagePath, '') || getDefaultPostImage(seed),
    category: item.categories?.[0]?.name || categoryTitle.value,
    date: item.created_at || item.published_at || '',
  }
}

const formattedPosts = computed(() => posts.value.map(normalizePost))

const metaTitle = computed(() => `${categoryTitle.value} | ${t('blog_page.meta_title')}`)
const metaDesc = computed(() => `${t('blog_page.meta_desc')} - ${categoryTitle.value}`)

const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/danh-muc-bai-viet/${encodeURIComponent(slug.value)}`)

const categorySchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'CollectionPage',
  name: metaTitle.value,
  description: metaDesc.value,
  url: canonicalUrl.value,
  publisher: {
    '@type': 'Organization',
    name: 'WE Construction',
    logo: {
      '@type': 'ImageObject',
      url: `${siteUrl.replace(/\/$/, '')}/images/logo.png`,
    },
  },
}))

const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: t('article_detail.breadcrumb_home'),
      item: siteUrl,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: t('article_detail.breadcrumb_blog'),
      item: `${siteUrl.replace(/\/$/, '')}/tin-tuc`,
    },
    {
      '@type': 'ListItem',
      position: 3,
      name: categoryTitle.value,
      item: canonicalUrl.value,
    },
  ],
}))

useSeoMeta({
  title: metaTitle,
  description: metaDesc,
  robots: 'index,follow',
  ogType: 'website',
  ogTitle: metaTitle,
  ogDescription: metaDesc,
  ogUrl: canonicalUrl,
  ogImage: `${siteUrl.replace(/\/$/, '')}/images/logo.png`,
  twitterCard: 'summary_large_image',
  twitterTitle: metaTitle,
  twitterDescription: metaDesc,
  twitterImage: `${siteUrl.replace(/\/$/, '')}/images/logo.png`,
})

useHead({
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(categorySchema.value),
    },
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(breadcrumbSchema.value),
    },
  ],
})

await useCmsPageMeta('articleCategory', {
  title: metaTitle,
  description: metaDesc,
})
</script>

<style scoped>
.category-blog-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.category-blog-content {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: 40px 0 110px;
}

.breadcrumb {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  color: var(--color-subtle);
  font-size: 8px;
  letter-spacing: 1.1px;
  margin-bottom: 45px;
}

.breadcrumb a {
  color: var(--color-muted);
  text-decoration: none;
  transition: color 0.25s ease;
}

.breadcrumb a:hover {
  color: var(--color-gold);
}

.breadcrumb span[aria-current='page'] {
  color: var(--color-gold);
  text-transform: capitalize;
}

.article-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 34px 22px;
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

.blog-state .text-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 20px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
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
