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
          v-if="mobileSrcset"
          media="(max-width: 768px)"
          :srcset="mobileSrcset"
          sizes="100vw"
        >
        <img
          :src="heroSrc"
          :srcset="heroSrcset"
          sizes="100vw"
          :alt="props.imageAlt || ''"
          width="1920"
          height="1080"
          loading="eager"
          fetchpriority="high"
          decoding="async"
          @error="onResponsiveImageError($event, resolvedPoster || resolvedImageMobile)"
        >
      </picture>
      <video
        v-if="hasValidVideo && !hasVideoError"
        ref="videoElement"
        class="hero-image"
        :poster="posterSrc"
        muted
        loop
        playsinline
        preload="none"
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
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { getImageSrcset, getOptimizedImageUrl, onResponsiveImageError } from '~/utils/imageHelper'

const props = defineProps<{
  videoUrl?: string
  poster?: string
  imageMobile?: string
  imageAlt?: string
}>()

const hasVideoError = ref(false)
const videoElement = ref<HTMLVideoElement | null>(null)
let videoObserver: IntersectionObserver | undefined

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

// The hero is the LCP element: serve it from the responsive ladder
// (never the 4K master) and preload exactly the candidate set the
// browser will pick from, instead of a generic placeholder.
const heroMaster = computed(() => resolvedPoster.value || resolvedImageMobile.value)
const heroSrc = computed(() => getOptimizedImageUrl(heroMaster.value, 1600))
const heroSrcset = computed(() => getImageSrcset(heroMaster.value, [768, 1024, 1366, 1600, 1920, 2560]))
const mobileSrcset = computed(() =>
  resolvedImageMobile.value
    ? getImageSrcset(resolvedImageMobile.value, [480, 768, 1024]) || resolvedImageMobile.value
    : undefined,
)
const posterSrc = computed(() => getOptimizedImageUrl(heroMaster.value, 1366))

useHead(() => {
  if (!heroSrcset.value) return {}
  // Preload the candidate set each viewport will actually use: with a
  // dedicated mobile hero, preloading the desktop banner on phones
  // wasted bandwidth and delayed the real LCP image by ~1s.
  const link = mobileSrcset.value
    ? [
        {
          rel: 'preload',
          as: 'image',
          media: '(max-width: 768px)',
          imagesrcset: mobileSrcset.value,
          imagesizes: '100vw',
          fetchpriority: 'high',
          tagPriority: 'critical',
        },
        {
          rel: 'preload',
          as: 'image',
          media: '(min-width: 769px)',
          imagesrcset: heroSrcset.value,
          imagesizes: '100vw',
          fetchpriority: 'high',
          tagPriority: 'critical',
        },
      ]
    : [{
        rel: 'preload',
        as: 'image',
        imagesrcset: heroSrcset.value,
        imagesizes: '100vw',
        fetchpriority: 'high',
        tagPriority: 'critical',
      }]
  return { link }
})

// Blurred frame fill behind the hero image: the smallest ladder rung is
// plenty under a blur, and it must never compete with the LCP download.
const backdropImage = computed(() =>
  getOptimizedImageUrl(resolvedImageMobile.value || resolvedPoster.value, 480),
)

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

// Hero video is decoration over an already-painted poster: only fetch it
// once the browser is idle, the hero is on screen, and the visitor is
// not on a data-saver / reduced-motion setting. Pause it off-screen.
onMounted(() => {
  const video = videoElement.value
  if (!video || !resolvedVideoUrl.value) return

  const connection = (navigator as any).connection
  if (connection?.saveData || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

  let started = false
  const startVideo = () => {
    if (started) return
    started = true
    video.src = resolvedVideoUrl.value
    video.load()
    video.play().catch(() => {})
  }

  if ('requestIdleCallback' in window) {
    window.requestIdleCallback(startVideo, { timeout: 2500 })
  } else {
    window.setTimeout(startVideo, 1500)
  }

  if ('IntersectionObserver' in window) {
    videoObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!started) return
        if (entry.isIntersecting) video.play().catch(() => {})
        else video.pause()
      })
    }, { threshold: 0.05 })
    videoObserver.observe(video)
  }
})

onBeforeUnmount(() => {
  videoObserver?.disconnect()
})
</script>
