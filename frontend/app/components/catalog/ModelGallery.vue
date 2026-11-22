<template>
  <section
    v-if="images.length"
    class="gallery-section content-shell"
    :class="{ 'has-thumbnails': images.length > 1 }"
    @pointerenter="onPointerEnter"
    @pointerleave="onPointerLeave"
    @focusin="onFocusIn"
    @focusout="onFocusOut"
  >
    <figure ref="galleryMain" class="gallery-main">
      <Transition name="gallery-image">
        <img
          :key="activeImage"
          :src="activeImage"
          :alt="t('product_detail.gallery_image', { number: activeIndex + 1 })"
          width="1600"
          height="1000"
          loading="lazy"
          @error="onImageError"
        >
      </Transition>
    </figure>
    <div
      v-if="images.length > 1"
      class="gallery-thumbnail-rail"
      :style="galleryMainHeight ? { height: `${galleryMainHeight}px` } : undefined"
    >
      <div
        ref="galleryThumbnails"
        class="gallery-thumbnails"
        :aria-label="t('product_detail.gallery_navigation')"
        @scroll.passive="updateThumbnailScrollState"
      >
        <button
          v-for="(image, index) in images"
          :key="image"
          type="button"
          class="gallery-thumbnail"
          :class="{ 'is-active': index === activeIndex }"
          :aria-label="t('product_detail.gallery_image', { number: index + 1 })"
          :aria-pressed="index === activeIndex"
          @click="selectImage(index)"
        >
          <img :src="image" alt="" loading="lazy" @error="onImageError">
        </button>
      </div>
      <span
        v-if="canScrollThumbnails"
        class="gallery-scroll-indicator"
        :class="{ 'is-at-top': !hasMoreThumbnailsBelow }"
        aria-hidden="true"
      >
        <i class="fa-solid" :class="hasMoreThumbnailsBelow ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
      </span>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from '~/composables/useI18n'

const props = defineProps<{
  images: string[]
  fallbackImage: string
}>()

const { t } = useI18n()
const activeIndex = ref(0)
const activeImage = computed(() => props.images[activeIndex.value] || props.fallbackImage || '')
const galleryMain = ref<HTMLElement | null>(null)
const galleryThumbnails = ref<HTMLElement | null>(null)
const galleryMainHeight = ref(0)
const canScrollThumbnails = ref(false)
const hasMoreThumbnailsBelow = ref(false)
const isPointerOver = ref(false)
const isFocusWithin = ref(false)
const prefersReducedMotion = ref(false)
let galleryResizeObserver: ResizeObserver | undefined
let autoplayTimer: ReturnType<typeof setInterval> | undefined
let motionPreference: MediaQueryList | undefined

function updateThumbnailScrollState(): void {
  const thumbnails = galleryThumbnails.value
  if (!thumbnails) {
    canScrollThumbnails.value = false
    hasMoreThumbnailsBelow.value = false
    return
  }

  const hasMoreAbove = thumbnails.scrollTop > 1
  hasMoreThumbnailsBelow.value = thumbnails.scrollTop + thumbnails.clientHeight < thumbnails.scrollHeight - 1
  canScrollThumbnails.value = hasMoreAbove || hasMoreThumbnailsBelow.value
}

function updateGalleryMainHeight(): void {
  if (galleryMain.value) {
    galleryMainHeight.value = galleryMain.value.getBoundingClientRect().height
  }
  requestAnimationFrame(updateThumbnailScrollState)
}

function updateAutoplay(): void {
  if (autoplayTimer) {
    clearInterval(autoplayTimer)
    autoplayTimer = undefined
  }

  if (
    typeof document === 'undefined'
    || props.images.length < 2
    || isPointerOver.value
    || isFocusWithin.value
    || prefersReducedMotion.value
    || document.visibilityState === 'hidden'
  ) return

  autoplayTimer = setInterval(() => {
    activeIndex.value = (activeIndex.value + 1) % props.images.length
  }, 4500)
}

function onPointerEnter(event: PointerEvent): void {
  if (event.pointerType !== 'mouse') return
  isPointerOver.value = true
  updateAutoplay()
}

function onPointerLeave(event: PointerEvent): void {
  if (event.pointerType !== 'mouse') return
  isPointerOver.value = false
  updateAutoplay()
}

function onFocusIn(): void {
  isFocusWithin.value = true
  updateAutoplay()
}

function onFocusOut(event: FocusEvent): void {
  const section = event.currentTarget
  if (section instanceof HTMLElement && event.relatedTarget instanceof Node && section.contains(event.relatedTarget)) return

  isFocusWithin.value = false
  updateAutoplay()
}

function onMotionPreferenceChange(event: MediaQueryListEvent): void {
  prefersReducedMotion.value = event.matches
  updateAutoplay()
}

function selectImage(index: number): void {
  activeIndex.value = index
  updateAutoplay()
}

function onVisibilityChange(): void {
  updateAutoplay()
}

watch(() => props.images.length, async () => {
  await nextTick()
  if (activeIndex.value >= props.images.length) activeIndex.value = 0
  if (galleryMain.value) {
    galleryResizeObserver?.observe(galleryMain.value)
    updateGalleryMainHeight()
  }
  updateThumbnailScrollState()
  updateAutoplay()
}, { flush: 'post' })

onMounted(() => {
  motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)')
  prefersReducedMotion.value = motionPreference.matches
  motionPreference.addEventListener('change', onMotionPreferenceChange)
  document.addEventListener('visibilitychange', onVisibilityChange)

  galleryResizeObserver = new ResizeObserver(updateGalleryMainHeight)
  if (galleryMain.value) {
    galleryResizeObserver.observe(galleryMain.value)
    updateGalleryMainHeight()
  }
  updateAutoplay()
})

onBeforeUnmount(() => {
  galleryResizeObserver?.disconnect()
  motionPreference?.removeEventListener('change', onMotionPreferenceChange)
  document.removeEventListener('visibilitychange', onVisibilityChange)
  if (autoplayTimer) clearInterval(autoplayTimer)
})

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = '/images/pg.webp'
}
</script>

<style scoped>
.gallery-section {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  align-items: stretch;
  gap: clamp(10px, 1.5vw, 18px);
  padding: clamp(36px, 5vw, 64px) 0;
}

.gallery-section.has-thumbnails {
  grid-template-columns: minmax(0, 1fr) clamp(72px, 10vw, 132px);
}

.content-shell {
  width: min(1515px, calc(100% - var(--page-gutter, 24px) * 2));
  margin: 0 auto;
}

.gallery-main {
  position: relative;
  min-width: 0;
  align-self: start;
  margin: 0;
  overflow: hidden;
  aspect-ratio: 16 / 10;
  border-radius: 4px;
}

.gallery-main img {
  position: absolute;
  inset: 0;
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.gallery-image-enter-active,
.gallery-image-leave-active {
  transition: opacity .45s ease;
}

.gallery-image-enter-from,
.gallery-image-leave-to {
  opacity: 0;
}

.gallery-thumbnails {
  display: flex;
  min-height: 0;
  flex-direction: column;
  gap: 10px;
  overflow-y: auto;
}

.gallery-thumbnail {
  width: 100%;
  flex: 0 0 auto;
  aspect-ratio: 16 / 10;
  padding: 0;
  border: 2px solid transparent;
  background: transparent;
  border-radius: 4px;
  cursor: pointer;
  overflow: hidden;
  opacity: .5;
  transition: all .2s;
}

.gallery-thumbnail-rail {
  position: relative;
  min-height: 0;
}

.gallery-thumbnails {
  height: 100%;
}

.gallery-scroll-indicator {
  position: absolute;
  right: 0;
  bottom: 0;
  left: 0;
  display: grid;
  height: 28px;
  place-items: center;
  background: linear-gradient(transparent, rgba(20, 20, 20, .9));
  color: var(--color-champagne);
  font-size: var(--font-size-small);
  pointer-events: none;
}

.gallery-scroll-indicator.is-at-top {
  top: 0;
  bottom: auto;
  background: linear-gradient(rgba(20, 20, 20, .9), transparent);
}

.gallery-thumbnail:hover,
.gallery-thumbnail.is-active {
  opacity: 1;
  border-color: var(--color-gold);
}

.gallery-thumbnail img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

@media (max-width: 600px) {
  .gallery-section {
    gap: 8px;
    padding: 28px 0;
  }

  .gallery-section.has-thumbnails {
    grid-template-columns: minmax(0, 1fr) clamp(60px, 20vw, 92px);
  }

  .gallery-thumbnails {
    gap: 8px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .gallery-image-enter-active,
  .gallery-image-leave-active {
    transition: none;
  }
}
</style>
