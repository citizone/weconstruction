<template>
  <div class="hero-scroll-track" aria-hidden="true">
    <div class="hero-section">
      <span
        v-if="resolvedPoster"
        class="hero-backdrop"
        :style="{ backgroundImage: `url('${resolvedPoster}')` }"
        aria-hidden="true"
      ></span>
      <img
        v-if="resolvedPoster"
        class="hero-image"
        :src="resolvedPoster"
        :alt="props.imageAlt || ''"
        width="1920"
        height="1080"
        loading="eager"
        fetchpriority="high"
        decoding="async"
      >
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

