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
        ref="imageRef"
        :src="displayImage"
        :alt="post.imageAlt || post.title"
        loading="lazy"
        width="900"
        height="620"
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
      <NuxtLink class="text-link" :to="postHref">
        {{ post.actionLabel || t('blog_page.read_link') }}
        <span aria-hidden="true">{{ post.actionIcon || '›' }}</span>
      </NuxtLink>
    </div>
  </article>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import { formatDate } from '~/utils/formatters'
import { getThumbnailVariantUrl, normalizeImageUrl } from '~/utils/imageHelper'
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
  imageLoadingEffect?: boolean
  cmsOnly?: boolean
}>(), {
  showCategory: false,
  imageLoadingEffect: false,
  cmsOnly: false,
})

const { t } = useI18n()
const FALLBACK_IMAGE = '/images/pg.webp'
const displayImage = computed(() => props.post.image ? normalizeImageUrl(props.post.image) : FALLBACK_IMAGE)
const imageRef = ref<HTMLImageElement | null>(null)
const imageLoaded = ref(false)
const imageFailed = ref(false)
const postHref = computed(() => props.post.href || (props.post.slug ? `/tin-tuc/${props.post.slug}` : '/tin-tuc'))

function markImageLoaded(): void {
  imageLoaded.value = true
  imageFailed.value = false
}

function onImageError(event: Event): void {
  handleImageFailure(event.target as HTMLImageElement)
}

function handleImageFailure(image: HTMLImageElement): void {
  // Never hide a failed image: an earlier cms-only guard hid it and left an
  // empty black frame whenever a CMS image URL was missing on the server.
  // First retry with the surviving 150x150 thumbnail of the same upload,
  // then swap once to a fallback image.
  if (!image.dataset.thumbTried) {
    image.dataset.thumbTried = 'true'
    const thumb = getThumbnailVariantUrl(image.src)
    if (thumb && thumb !== image.src) {
      image.src = thumb
      return
    }
  }

  if (image.dataset.fallbackApplied) {
    imageFailed.value = true
    return
  }

  image.dataset.fallbackApplied = 'true'
  image.hidden = false
  image.src = props.cmsOnly ? FALLBACK_IMAGE : getDefaultPostImage(props.post.id || props.post.slug)
}

watch(() => props.post.image, () => {
  imageLoaded.value = false
  imageFailed.value = false
  if (imageRef.value) {
    delete imageRef.value.dataset.fallbackApplied
    delete imageRef.value.dataset.thumbTried
  }
})

onMounted(() => {
  const image = imageRef.value
  if (!image?.complete) return

  if (image.naturalWidth > 0) markImageLoaded()
  else handleImageFailure(image)
})
</script>

<style scoped>
.article-card {
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.article-image {
  position: relative;
  display: block;
  overflow: hidden;
  background: #222;
  aspect-ratio: 1.48;
}

.article-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}

.article-image:hover img {
  transform: scale(1.025);
}

.article-image.has-loading-effect img {
  opacity: 0;
  transform: scale(1.035);
  transition:
    opacity 550ms ease,
    transform 900ms cubic-bezier(.2, .8, .2, 1);
}

.article-image.has-loading-effect.is-loaded img {
  opacity: 1;
  transform: scale(1);
}

.article-image.has-loading-effect.is-loaded:hover img {
  transform: scale(1.025);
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
  flex-grow: 1;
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
  margin-top: 17px;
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
    flex-direction: row;
    justify-content: space-evenly;
    align-items: center;
  }
  .article-image {
    aspect-ratio: 1.5;
    flex: 12;
    height: fit-content;
  }
  .article-image > img {
    width: 120px;
    height: 60px;
  }
  .article-card .article-card-copy {
    padding-left: 12px;
    padding-top: 0;
    flex-grow: 1;
    width: 70%;
  }
  .article-card .article-card-copy h3 a {
    font-size: var(--type-h3);
  }
  .article-card .text-link {
    display: none;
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
