<template>
  <section id="work-in-motion" class="work-motion" aria-labelledby="work-motion-title">
    <div class="work-motion-heading">
      <div>
        <p class="work-motion-eyebrow">OUR WORK IN MOTION</p>
        <h2 id="work-motion-title">KIẾN TẠO KHÔNG GIAN SỐNG ĐẲNG CẤP</h2>
      </div>
      <p class="work-motion-description">
        Khám phá chất lượng thi công và những không gian sống được kiến tạo từ tâm huyết và sự chỉn chu trong từng chi tiết.
      </p>
    </div>

    <div class="work-motion-frame">
      <video
        ref="videoElement"
        class="work-motion-video"
        :autoplay="!prefersReducedMotion"
        muted
        loop
        playsinline
        preload="none"
        poster="/images/pg.png"
        aria-label="Video giới thiệu kiến trúc và không gian sống"
        @canplay="startPlayback"
      ></video>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

const videoSource = 'https://demo.awaikenthemes.com/assets/videos/livora-intro-video.mp4'
const videoElement = ref<HTMLVideoElement | null>(null)
const prefersReducedMotion = ref(false)

let observer: IntersectionObserver | undefined
let motionPreference: MediaQueryList | undefined
let hasLoadedSource = false

function loadVideo(): void {
  const video = videoElement.value
  if (!video || hasLoadedSource) return

  hasLoadedSource = true
  video.src = videoSource
  video.load()
}

function observeVideo(): void {
  const video = videoElement.value
  if (!video) return

  if (!('IntersectionObserver' in window)) {
    loadVideo()
    return
  }

  observer?.disconnect()
  observer = new IntersectionObserver((entries) => {
    if (entries.some(entry => entry.isIntersecting)) {
      loadVideo()
      observer?.disconnect()
    }
  }, { rootMargin: '320px 0px' })

  observer.observe(video)
}

function startPlayback(): void {
  const video = videoElement.value
  if (!video || prefersReducedMotion.value) return

  video.muted = true
  void video.play().catch(() => {
    video.pause()
  })
}

function updateMotionPreference(event: MediaQueryListEvent): void {
  prefersReducedMotion.value = event.matches

  if (event.matches) {
    videoElement.value?.pause()
    return
  }

  if (hasLoadedSource) {
    startPlayback()
  } else {
    observeVideo()
  }
}

onMounted(() => {
  motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)')
  prefersReducedMotion.value = motionPreference.matches
  motionPreference.addEventListener('change', updateMotionPreference)

  if (!prefersReducedMotion.value) observeVideo()
})

onBeforeUnmount(() => {
  observer?.disconnect()
  motionPreference?.removeEventListener('change', updateMotionPreference)
})
</script>

<style scoped>
.work-motion {
  width: min(1320px, calc(100% - var(--home-gutter) * 2));
  margin: 0 auto;
  padding: clamp(78px, 9vw, 128px) 0;
}

.work-motion-heading {
  display: grid;
  grid-template-columns: minmax(0, 1.2fr) minmax(260px, 0.65fr);
  align-items: end;
  gap: clamp(32px, 7vw, 96px);
  margin-bottom: 34px;
}

.work-motion-eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.8px;
  line-height: 1.5;
}

.work-motion-eyebrow::before {
  width: 30px;
  height: 1px;
  background: var(--color-gold);
  content: '';
}

.work-motion-heading h2 {
  max-width: 760px;
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(34px, 4.2vw, 58px);
  font-weight: 500;
  letter-spacing: -1.9px;
  line-height: 1.13;
  text-wrap: balance;
}

.work-motion-description {
  max-width: 440px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.9;
}

.work-motion-frame {
  position: relative;
  overflow: hidden;
  aspect-ratio: 16 / 9;
  border: 1px solid rgba(214, 179, 106, 0.2);
  border-radius: 4px;
  background: #141414;
}

.work-motion-video {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

@media (max-width: 820px) {
  .work-motion-heading {
    grid-template-columns: 1fr;
    gap: 18px;
  }
}

@media (max-width: 600px) {
  .work-motion {
    padding-top: 78px;
    padding-bottom: 78px;
  }

  .work-motion-heading h2 {
    font-size: clamp(32px, 9vw, 42px);
    letter-spacing: -1.6px;
  }

  .work-motion-frame {
    aspect-ratio: 4 / 3;
  }
}
</style>
