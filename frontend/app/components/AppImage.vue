<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { getImageSrcset, getOptimizedImageUrl, getOriginalImageUrl } from '~/utils/imageHelper'

/**
 * Standard image display for the whole site:
 * - fit="frame" (default, for cards/grids): the FULL image is always visible
 *   (object-fit: contain, never cropped, never distorted) inside a frame of
 *   the given aspect ratio; the empty bands are filled with a blurred,
 *   darkened copy of the same image so the layout looks intentional on
 *   desktop, tablet and mobile alike.
 * - fit="natural": image at its natural aspect ratio, full width.
 * - fit="cover": full-bleed cover, reserved for hero backgrounds.
 * Broken or missing images fall back to the site placeholder automatically.
 *
 * CMS storage images are served from the pre-rendered WebP ladder
 * (srcset + sizes), never the 4K master; the blurred backdrop reuses the
 * smallest rung. If a variant is missing (backfill not run yet), the
 * error handler falls back to the master, then to the placeholder.
 */
const props = withDefaults(defineProps<{
  src?: string
  alt?: string
  ratio?: string
  fit?: 'frame' | 'natural' | 'cover'
  eager?: boolean
  fallback?: string
  /** Layout slot width hint for srcset picking. */
  sizes?: string
  /** Widest ladder rung this slot can need (CSS px x retina headroom). */
  maxWidth?: number
}>(), {
  fit: 'frame',
  alt: '',
  fallback: '/images/pg.webp',
  sizes: '(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 640px',
  maxWidth: 1366,
})

const masterSrc = computed(() => (props.src || '').trim() || props.fallback)

// 0 = ladder variants, 1 = master, 2 = placeholder
const fallbackStage = ref(0)

watch(
  () => props.src,
  () => {
    fallbackStage.value = 0
  },
)

const currentSrc = computed(() => {
  if (fallbackStage.value >= 2) return props.fallback
  if (fallbackStage.value === 1) return getOriginalImageUrl(masterSrc.value) || props.fallback
  return getOptimizedImageUrl(masterSrc.value, Math.min(props.maxWidth, 1024), 80, props.fallback)
})

const currentSrcset = computed(() => {
  if (fallbackStage.value > 0) return undefined
  const widths = [320, 480, 768, 1024, 1366, 1600, 1920, 2560].filter(w => w <= props.maxWidth)
  return getImageSrcset(masterSrc.value, widths.length ? widths : [320])
})

const backdropSrc = computed(() => {
  if (fallbackStage.value >= 2) return props.fallback
  return getOptimizedImageUrl(masterSrc.value, 480, 80, props.fallback)
})

const onError = () => {
  if (fallbackStage.value < 2) {
    fallbackStage.value += 1
  }
}

const frameStyle = computed(() => (props.ratio ? { aspectRatio: props.ratio } : undefined))
</script>

<template>
  <span class="app-image" :class="`app-image--${fit}`" :style="frameStyle">
    <span
      v-if="fit === 'frame'"
      class="app-image__backdrop"
      :style="{ backgroundImage: `url('${backdropSrc}')` }"
      aria-hidden="true"
    />
    <img
      class="app-image__img"
      :src="currentSrc"
      :srcset="currentSrcset"
      :sizes="currentSrcset ? sizes : undefined"
      :alt="alt"
      :loading="eager ? 'eager' : 'lazy'"
      :fetchpriority="eager ? 'high' : undefined"
      decoding="async"
      @error="onError"
    >
  </span>
</template>

<style scoped>
.app-image {
  display: block;
  position: relative;
  overflow: hidden;
  background: #1b1b1b;
}

.app-image--frame {
  width: 100%;
  height: 100%;
}

.app-image__backdrop {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  filter: blur(22px) brightness(0.5);
  transform: scale(1.2);
}

.app-image__img {
  position: relative;
  display: block;
}

.app-image--frame .app-image__img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.app-image--natural .app-image__img {
  width: 100%;
  height: auto;
}

.app-image--cover {
  width: 100%;
  height: 100%;
}

.app-image--cover .app-image__img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
