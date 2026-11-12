<template>
  <div class="hero-scroll-track" aria-hidden="true">
    <div class="hero-section">
      <video
        class="hero-image"
        :src="resolvedVideoUrl"
        :poster="resolvedPoster"
        autoplay
        muted
        loop
        playsinline
        preload="none"
        width="1920"
        height="1080"
      >
        <track kind="captions">
      </video>
      <div class="hero-shade"></div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useSiteSettings } from '../../composables/useSiteSettings'

const props = defineProps<{
  videoUrl?: string
  poster?: string
}>()

const { heroVideoUrl } = useSiteSettings()

const defaultPoster = computed(() => {
  if (import.meta.client && window.innerWidth > 768) {
    return '/images/pg.webp'
  }
  return '/images/pg-mobile.webp'
})
const resolvedVideoUrl = computed(() => props.videoUrl?.trim() || heroVideoUrl.value)
const resolvedPoster = computed(() => props.poster?.trim() || defaultPoster.value)
</script>
