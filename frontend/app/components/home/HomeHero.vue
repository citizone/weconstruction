<template>
  <div class="hero-scroll-track" aria-hidden="true">
    <div class="hero-section">
      <span
        v-if="backdropImage"
        class="hero-backdrop"
        :style="{ backgroundImage: `url('${backdropImage}')` }"
        aria-hidden="true"
      ></span>
      <picture
        v-if="resolvedPoster || resolvedImageMobile"
        class="hero-image hero-picture"
      >
        <source
          v-if="resolvedImageMobile"
          media="(max-width: 768px)"
          :srcset="resolvedImageMobile"
        >
        <img
          :src="resolvedPoster || resolvedImageMobile"
          :alt="props.imageAlt || ''"
          width="1920"
          height="1080"
          loading="eager"
          fetchpriority="high"
          decoding="async"
        >
      </picture>
      <video
        v-if="hasValidVideo && !hasVideoError"
        class="hero-image"
        :src="resolvedVideoUrl"
        :poster="resolvedPoster"
        autoplay
        muted
        loop
        playsinline
        preload="auto"
        width="1920"
        height="1080"
        @error="onVideoError"
      >
        <track kind="captions">
      </video>
      <div class="hero-shade"></div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'

const props = defineProps<{
  videoUrl?: string
  poster?: string
  imageMobile?: string
  imageAlt?: string
}>()

const hasVideoError = ref(false)

const isVideoUrl = (url?: string): boolean => {
  if (!url || typeof url !== 'string') return false
  const clean = url.trim().toLowerCase().split('?')[0].split('#')[0]
  if (/\.(jpg|jpeg|png|webp|avif|gif|svg)$/i.test(clean)) return false
  return /\.(mp4|webm|ogg|mov|m4v)$/i.test(clean)
}

const isImageUrl = (url?: string): boolean => {
  if (!url || typeof url !== 'string') return false
  const clean = url.trim().toLowerCase().split('?')[0].split('#')[0]
  return /\.(jpg|jpeg|png|webp|avif|gif|svg)$/i.test(clean)
}

const resolvedPoster = computed(() => {
  const customPoster = props.poster?.trim()
  if (customPoster) return customPoster

  const customVideoAsImage = props.videoUrl?.trim()
  if (customVideoAsImage && isImageUrl(customVideoAsImage)) {
    return customVideoAsImage
  }

  return ''
})

const resolvedImageMobile = computed(() => {
  const url = props.imageMobile?.trim()
  if (url && isImageUrl(url)) return url
  return ''
})

// Blurred frame fill behind the hero image: on mobile it mirrors the
// image actually shown there (the dedicated mobile image when set).
const backdropImage = computed(() => resolvedImageMobile.value || resolvedPoster.value)

const hasValidVideo = computed(() => {
  const url = props.videoUrl?.trim()
  return !!url && isVideoUrl(url)
})

const resolvedVideoUrl = computed(() => {
  const url = props.videoUrl?.trim()
  if (url && isVideoUrl(url)) return url
  return ''
})

const onVideoError = () => {
  hasVideoError.value = true
}
</script>

