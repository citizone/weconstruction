<template>
  <div class="hero-scroll-track" aria-hidden="true">
    <div class="hero-section">
      <video
        class="hero-image"
        :src="heroVideoUrl"
        :poster="heroPoster"
        autoplay
        muted
        loop
        playsinline
        preload="none"
        tabindex="-1"
        width="1920"
        height="1080"
      ></video>
      <div class="hero-shade"></div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useSiteSettings } from '~/composables/useSiteSettings'

const { heroVideoUrl } = useSiteSettings()

const heroPoster = computed(() => {
  if (import.meta.client && window.innerWidth > 768) {
    return '/images/pg.webp'
  }
  return '/images/pg-mobile.webp'
})
</script>
