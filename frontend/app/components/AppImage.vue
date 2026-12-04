<script setup lang="ts">
import { computed, ref, watch } from 'vue'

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
 */
const props = withDefaults(defineProps<{
  src?: string
  alt?: string
  ratio?: string
  fit?: 'frame' | 'natural' | 'cover'
  eager?: boolean
  fallback?: string
}>(), {
  fit: 'frame',
  alt: '',
  fallback: '/images/pg.webp',
})

const currentSrc = ref('')

watch(
  () => props.src,
  value => {
    currentSrc.value = (value || '').trim() || props.fallback
  },
  { immediate: true },
)

const onError = () => {
  if (currentSrc.value !== props.fallback) {
    currentSrc.value = props.fallback
  }
}

const frameStyle = computed(() => (props.ratio ? { aspectRatio: props.ratio } : undefined))
</script>

<template>
  <span class="app-image" :class="`app-image--${fit}`" :style="frameStyle">
    <span
      v-if="fit === 'frame'"
      class="app-image__backdrop"
      :style="{ backgroundImage: `url('${currentSrc}')` }"
      aria-hidden="true"
    />
    <img
      class="app-image__img"
      :src="currentSrc"
      :alt="alt"
      :loading="eager ? 'eager' : 'lazy'"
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
