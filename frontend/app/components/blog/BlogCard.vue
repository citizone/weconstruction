<template>
  <article class="article-card">
    <NuxtLink
      class="article-image"
      :class="{
        'has-loading-effect': props.imageLoadingEffect,
        'is-loaded': imageLoaded,
        'has-failed': imageFailed,
      }"
      :to="postHref"
      :aria-label="post.imageLinkLabel || t('blog_page.read_article_aria', { title: post.title })"
    >
      <img
        class="article-image-backdrop"
        :src="getOptimizedImageUrl(currentImageSrc, 320)"
        alt=""
        aria-hidden="true"
        loading="lazy"
        decoding="async"
      >
      <img
        ref="imageRef"
        class="article-image-main"
        :src="currentImageSrc"
        :srcset="imageSrcset"
        sizes="(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 480px"
        :alt="post.imageAlt || post.title"
        loading="lazy"
        decoding="async"
        :class="{ 'is-loaded': imageLoaded, 'has-failed': imageFailed }"
        @load="markImageLoaded"
        @error="onImageError"
      >
      <span
        v-if="props.imageLoadingEffect"
        class="article-image-skeleton"
        aria-hidden="true"
      ></span>
      <span v-if="post.imageIndex" class="article-image-index" aria-hidden="true">
        {{ post.imageIndex }}
      </span>
    </NuxtLink>
    <div class="article-card-copy">
      <span v-if="post.isFeatured" class="featured-label">{{ t('blog_page.featured_label') }}</span>
      <p
        v-if="post.date || (props.showCategory && post.category) || post.metaItems?.length"
        class="article-meta"
      >
        <svg v-if="post.date" viewBox="0 0 20 20" aria-hidden="true">
          <rect x="3" y="5" width="14" height="12" rx="1.5" />
          <path d="M6.5 3v4M13.5 3v4M3 8.5h14M6.5 11.5h.01M10 11.5h.01M13.5 11.5h.01" />
        </svg>
        <time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time>
        <span v-if="props.showCategory && post.category" class="article-category">
          {{ post.category }}
        </span>
        <span v-for="item in post.metaItems" :key="item" class="article-meta-item">
          {{ item }}
        </span>
      </p>
      <h3>
        <NuxtLink :to="postHref">{{ post.title }}</NuxtLink>
      </h3>
      <p v-if="props.showExcerpt && post.excerpt" class="article-card-excerpt">
        {{ post.excerpt }}
      </p>
      <NuxtLink class="text-link" :to="postHref" :aria-label="`${post.actionLabel || t('blog_page.read_link')}: ${post.title}`">
        {{ post.actionLabel || t('blog_page.read_link') }}
        <span aria-hidden="true">{{ post.actionIcon || '›' }}</span>
      </NuxtLink>
    </div>
  </article>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import { formatDate } from '~/utils/formatters'
import { getImageSrcset, getOptimizedImageUrl, getThumbnailVariantUrl, normalizeImageUrl } from '~/utils/imageHelper'
import { getDefaultPostImage } from '~/composables/useBlog'
import type { ArticleSummary } from './BlogFeaturedCard.vue'
import { computed, onMounted, ref, watch } from 'vue'

interface BlogCardPost extends ArticleSummary {
  actionLabel?: string
  actionIcon?: string
  href?: string
  imageAlt?: string
  imageIndex?: string
  imageLinkLabel?: string
  metaItems?: string[]
}

const props = withDefaults(defineProps<{
  post: BlogCardPost
  showCategory?: boolean
  showExcerpt?: boolean
  imageLoadingEffect?: boolean
  cmsOnly?: boolean
}>(), {
  showCategory: false,
  showExcerpt: false,
  imageLoadingEffect: false,
  cmsOnly: false,
})

const { t } = useI18n()
const FALLBACK_IMAGE = '/images/pg.webp'
const displayImage = computed(() => props.post.image ? normalizeImageUrl(props.post.image) : FALLBACK_IMAGE)
// Single reactive source shared by the blurred backdrop and the main image,
// so the error fallback chain below swaps both layers to the same URL.
const currentImageSrc = ref(getOptimizedImageUrl(displayImage.value, 768))
const imageSrcset = computed(() =>
  fallbackApplied.value ? undefined : getImageSrcset(displayImage.value, [480, 768, 1024]),
)
const thumbTried = ref(false)
const fallbackApplied = ref(false)
const imageRef = ref<HTMLImageElement | null>(null)
const imageLoaded = ref(false)
const imageFailed = ref(false)
const postHref = computed(() => props.post.href || (props.post.slug ? `/tin-tuc/${props.post.slug}` : '/tin-tuc'))

function markImageLoaded(): void {
  imageLoaded.value = true
  imageFailed.value = false
}

function onImageError(): void {
  handleImageFailure()
}

function handleImageFailure(): void {
  // Never hide a failed image: an earlier cms-only guard hid it and left an
  // empty black frame whenever a CMS image URL was missing on the server.
  // First retry with the surviving 150x150 thumbnail of the same upload,
  // then swap once to a fallback image. Both image layers bind to
  // currentImageSrc, so every swap updates the backdrop and the main
  // image together.
  if (!thumbTried.value) {
    thumbTried.value = true
    const thumb = getThumbnailVariantUrl(currentImageSrc.value)
    if (thumb && thumb !== currentImageSrc.value) {
      currentImageSrc.value = thumb
      return
    }
  }

  if (fallbackApplied.value) {
    imageFailed.value = true
    return
  }

  fallbackApplied.value = true
  currentImageSrc.value = props.cmsOnly ? FALLBACK_IMAGE : getDefaultPostImage(props.post.id || props.post.slug)
}

watch(() => props.post.image, () => {
  imageLoaded.value = false
  imageFailed.value = false
  thumbTried.value = false
  fallbackApplied.value = false
  currentImageSrc.value = displayImage.value
})

onMounted(() => {
  const image = imageRef.value
  if (!image?.complete) return

  if (image.naturalWidth > 0) markImageLoaded()
  else handleImageFailure()
})
</script>

<style scoped>
.article-card {
  min-width: 0;
  height: 100%;
  display: flex;
  flex-direction: column;
}

.article-image {
  position: relative;
  display: block;
  aspect-ratio: 1200 / 850;
  overflow: hidden;
  background: #222;
}

.article-image-backdrop {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  filter: blur(22px) brightness(0.5);
  transform: scale(1.2);
  pointer-events: none;
}

.article-image-main {
  position: absolute;
  inset: 0;
  display: block;
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.article-image.has-loading-effect img {
  opacity: 0;
  transition: opacity 550ms ease;
}

.article-image.has-loading-effect.is-loaded img {
  opacity: 1;
}

.article-image-skeleton {
  position: absolute;
  inset: 0;
  background:
    linear-gradient(105deg, transparent 30%, rgba(212, 175, 106, .12) 48%, transparent 64%),
    repeating-linear-gradient(135deg, rgba(212, 175, 106, .035) 0 1px, transparent 1px 9px),
    #1f1e1b;
  background-size: 200% 100%, auto, auto;
  opacity: 1;
  pointer-events: none;
  transition: opacity 350ms ease, visibility 350ms ease;
  animation: article-image-skeleton 1.8s linear infinite;
}

.article-image.is-loaded .article-image-skeleton {
  visibility: hidden;
  opacity: 0;
}

.article-image.has-failed .article-image-skeleton {
  background:
    repeating-linear-gradient(135deg, rgba(212, 175, 106, .045) 0 1px, transparent 1px 9px),
    #1f1e1b;
  animation: none;
}

.article-image-index {
  position: absolute;
  z-index: 2;
  top: 12px;
  left: 14px;
  color: rgba(232, 199, 127, .82);
  font-family: var(--font-editorial, Georgia, serif);
  font-size: 42px;
  line-height: 1;
  text-shadow: 0 1px 12px rgba(0, 0, 0, .35);
}

.article-card-copy {
  padding-top: 12px;
  display: flex;
  flex-direction: column;
  flex: 1;
}

.featured-label {
  align-self: flex-start;
  margin-bottom: 5px;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.8px;
  text-transform: uppercase;
}

.article-card h3 {
  margin-top: 7px;
  font-family: var(--font-heading);
  font-size: var(--type-h3);
  font-weight: 600;
  line-height: 1.55;
}

.article-card h3 a {
  display: -webkit-box;
  overflow: hidden;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  color: var(--color-text);
  text-decoration: none;
  transition: color 0.25s ease;
}

.article-card h3 a:hover {
  color: var(--color-gold);
}

.article-card-excerpt {
  display: -webkit-box;
  margin: 8px 0 0;
  overflow: hidden;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.55;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.article-meta {
  display: flex;
  align-items: center;
  gap: 7px;
  margin: 0;
  color: #b7bbc0;
  font-size: 12px;
  line-height: 1.4;
}

.article-category {
  margin-left: auto;
  overflow: hidden;
  color: var(--color-gold);
  font-size: 12px;
  text-align: right;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.article-meta-item {
  margin-left: auto;
  color: var(--color-muted);
  font-size: 15px;
  line-height: 1.5;
  text-align: right;
}

.article-meta svg {
  width: 17px;
  height: 17px;
  flex: 0 0 17px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.2;
}

.article-card .text-link {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 7px;
  margin-top: auto;
  padding-top: 17px;
  padding-bottom: 8px;
  border-bottom: 1px solid rgba(245, 242, 235, .75);
  color: #f5f2eb;
  font-family: var(--font-serif);
  font-size: 14px;
  font-weight: 400;
  text-decoration: none;
  transition: gap 0.25s ease, color 0.25s ease, border-color 0.25s ease;
}

.article-card .text-link:hover {
  gap: 10px;
  border-color: var(--color-gold);
  color: var(--color-champagne);
}

@keyframes article-image-skeleton {
  to { background-position: -200% 0, 0 0, 0 0; }
}

@media (max-width: 600px) {
  .article-card {
    flex-direction: column;
    align-items: stretch;
  }

  .article-image-main {
    width: 100%;
    height: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .article-image img,
  .article-image.has-loading-effect img,
  .article-image-skeleton {
    transition: none;
    animation: none;
  }
}
</style>
