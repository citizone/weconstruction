<template>
  <section id="journal" class="section journal-section" aria-labelledby="journal-title">
    <SectionHeading
      :eyebrow="t('home.journal.eyebrow')"
      :title="t('home.journal.title')"
      heading-id="journal-title"
      link-href="/tin-tuc"
      :link-text="t('home.journal.view_all')"
    />
    <div class="journal-grid">
      <article v-for="article in articles" :key="article.title" class="journal-card">
        <NuxtLink class="journal-image" :to="article.slug ? `/tin-tuc/${article.slug}` : '/tin-tuc'">
          <img
            :src="getOptimizedImageUrl(article.image, 600)"
            :srcset="getImageSrcset(article.image, [360, 600, 900])"
            sizes="(max-width: 768px) 100vw, 400px"
            :alt="article.alt"
            loading="lazy"
            width="900"
            height="620"
            @error="onImgError"
          >
          <span aria-hidden="true">↗</span>
        </NuxtLink>
        <div class="journal-meta"><span>{{ article.category }}</span><span>{{ t('home.journal.badge', 'WECONS JOURNAL') }}</span></div>
        <h3><NuxtLink :to="article.slug ? `/tin-tuc/${article.slug}` : '/tin-tuc'">{{ article.title }}</NuxtLink></h3>
        <p>{{ article.detail }}</p>
        <NuxtLink class="read-link" :to="article.slug ? `/tin-tuc/${article.slug}` : '/tin-tuc'">{{ t('home.journal.read_article') }} <span aria-hidden="true">→</span></NuxtLink>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import homeData from '~/data/homeContent.json'
import type { HomeImageItem } from '~/types/content'
import { getOptimizedImageUrl, getImageSrcset, normalizeImageUrl } from '~/utils/imageHelper'
import { useI18n } from '~/composables/useI18n'
import { useBlog } from '~/composables/useBlog'
import SectionHeading from '~/components/common/SectionHeading.vue'

const { t } = useI18n()
const { getPosts } = useBlog()

function onImgError(e: Event) {
  const target = e.target as HTMLImageElement
  if (target && !target.dataset.fallbackApplied) {
    target.dataset.fallbackApplied = 'true'
    target.src = '/images/image-1.webp'
  }
}

const { data: blogPosts } = await useAsyncData(
  'home-journal-posts',
  async () => {
    try {
      const res = await getPosts({ per_page: 4 })
      if (res && res.success && Array.isArray(res.data) && res.data.length > 0) {
        return res.data.map((item: any) => {
          const imageValue = item.image || item.thumbnail || item.feature_image
          let imagePath = ''
          if (typeof imageValue === 'string') {
            imagePath = imageValue.trim()
          } else if (imageValue && typeof imageValue === 'object') {
            imagePath = (imageValue.url || imageValue.thumb || '').trim()
          }
          const isPlaceholder = !imagePath || imagePath.includes('resido.local') || imagePath.includes('600x600')
          const resolvedImage = isPlaceholder ? '' : normalizeImageUrl(imagePath)
          return {
            title: item.name || item.title,
            category: item.categories?.[0]?.name || 'TIN TỨC',
            image: resolvedImage || '/images/image-1.webp',
            alt: item.name || item.title,
            detail: item.description || item.excerpt || '',
            slug: item.slugable?.key || item.slug,
          }
        })
      }
    } catch {
      // fallback
    }
    return homeData.articles as HomeImageItem[]
  },
  { default: () => homeData.articles as HomeImageItem[] },
)

const articles = computed(() => ((blogPosts.value && blogPosts.value.length > 0) ? blogPosts.value : homeData.articles) as HomeImageItem[])
</script>
