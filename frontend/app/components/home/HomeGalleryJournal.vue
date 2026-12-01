<template>
  <JournalSection
    section-id="journal"
    section-class="section"
    heading-id="journal-title"
    :eyebrow="section?.eyebrow?.trim() || ''"
    :title="section?.title?.trim() || ''"
    :link-href="viewAllUrl"
    :link-text="viewAllText"
    :link-text-mobile="viewAllText"
    :articles="articles"
    cms-only
  />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import JournalSection from '~/components/blog/JournalSection.vue'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { useBlog } from '~/composables/useBlog'
import type { BlogPost } from '~/composables/useBlog'

const { getPost, getPosts } = useBlog()

const props = defineProps<{
  section?: {
    title?: string
    eyebrow?: string
    button?: {
      url?: string
      title?: string
    }
    items?: Array<{
      id?: number | string
      slug?: string
    }>
  }
}>()

const viewAllUrl = computed(() => {
  const url = props.section?.button?.url?.trim()
  if (!url) return ''
  if (/^https?:\/\//i.test(url)) return url
  return url.startsWith('/') ? url : `/${url}`
})
const viewAllText = computed(() => props.section?.button?.title?.trim() || '')

function formatDate(val?: string): string {
  if (!val) return ''
  try {
    const d = new Date(val)
    if (isNaN(d.getTime())) return ''
    const day = String(d.getDate()).padStart(2, '0')
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const year = d.getFullYear()
    return `${day}/${month}/${year}`
  } catch {
    return ''
  }
}

type HomeJournalPost = {
  id?: number | string
  title: string
  category: string
  image: string
  alt: string
  detail: string
  slug: string
  date: string
}

function mapLatestPost(item: BlogPost): HomeJournalPost {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const imagePath = typeof imageValue === 'string'
    ? imageValue.trim()
    : imageValue && typeof imageValue === 'object'
      ? (imageValue.url || imageValue.thumb || '').trim()
      : ''

  return {
    id: item.id,
    title: (item.name || item.title || '').trim(),
    category: item.categories?.[0]?.name || '',
    image: normalizeImageUrl(imagePath),
    alt: (item.name || item.title || '').trim(),
    detail: item.description || item.excerpt || '',
    slug: item.slugable?.key || item.slug || '',
    date: formatDate(item.created_at),
  }
}

const { data: blogPosts } = await useAsyncData(
  `home-journal-posts-${(props.section?.items || []).map(item => item.id ?? item.slug ?? '').join('-') || 'latest'}`,
  async () => {
    const journalItems = props.section?.items
    if (Array.isArray(journalItems) && journalItems.length >= 4) {
      const fetchedPosts = await Promise.all(journalItems.map(async (journalItem, index) => {
        const postId = journalItem.id ?? journalItem.slug
        if (postId === undefined || postId === null || postId === '') {
          console.error(`[Home journal] Item ${index + 1} has no post ID or slug.`)
          return null
        }

        try {
          const response = await getPost(postId, { cmsOnly: true })
          if (!response?.success || !response.data || typeof response.data !== 'object' || Array.isArray(response.data)) {
            console.error(`[Home journal] Post API returned no valid data for ID ${postId}.`)
            return null
          }

          const post = response.data
          const postTitle = (post.name || post.title || '').trim()
          if (!postTitle) {
            console.error(`[Home journal] Post API returned no title for ID ${postId}.`)
            return null
          }
          const postImage = typeof post.image === 'string'
            ? post.image.trim()
            : typeof post.image === 'object' && post.image
              ? (post.image.url || post.image.thumb || '').trim()
              : ''
          const image = normalizeImageUrl(postImage)
          const slug = journalItem.slug?.trim() || post.slugable?.key || post.slug || ''

          return {
            id: post.id || postId,
            title: postTitle,
            category: post.categories?.[0]?.name || '',
            image,
            alt: postTitle,
            detail: post.description || post.excerpt || '',
            slug,
            date: formatDate(post.published_at || post.created_at),
          }
        } catch (error) {
          console.error(`[Home journal] Failed to load post ID ${postId}:`, error)
          return null
        }
      }))

      const validPosts = fetchedPosts.filter((post): post is HomeJournalPost => post !== null)
      if (validPosts.length >= 4) return validPosts.slice(0, 4)
      console.warn('[Home journal] Fewer than four configured posts loaded; using latest API posts.')
    }

    try {
      const res = await getPosts({
        per_page: 4,
        order_by: 'created_at',
        order: 'desc',
      }, { cmsOnly: true })
      if (res && res.success && Array.isArray(res.data) && res.data.length > 0) {
        return res.data.slice(0, 4).map(mapLatestPost)
      }
    } catch (error) {
      console.error('[Home journal] Failed to load posts from the API.', error)
    }
    return []
  },
  { default: () => [] },
)

const articles = computed<ArticleSummary[]>(() =>
  (blogPosts.value || []).map((article, index) => ({
    id: article.id || article.slug || `home-journal-${index}`,
    slug: article.slug || '',
    title: article.title,
    excerpt: article.detail,
    image: normalizeImageUrl(article.image),
    category: article.category,
    date: article.date || '',
  })),
)
</script>
