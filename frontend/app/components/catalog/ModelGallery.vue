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
    <figure
      ref="galleryMain"
      class="gallery-main"
      role="button"
      tabindex="0"
      :aria-label="t('product_detail.gallery_image', { number: activeIndex + 1 })"
      @click="openLightbox(activeIndex, $event)"
      @keydown.enter.prevent="openLightbox(activeIndex, $event)"
      @keydown.space.prevent="openLightbox(activeIndex, $event)"
    >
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
          @click="openLightbox(index, $event)"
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

  <Teleport to="body">
    <Transition name="gallery-lightbox">
      <div
        v-if="isLightboxOpen"
        class="gallery-lightbox"
        @click.self="closeLightbox"
        @keydown.esc.stop.prevent="closeLightbox"
        @keydown.left.stop.prevent="navigateLightbox(-1)"
        @keydown.right.stop.prevent="navigateLightbox(1)"
        @keydown.tab="trapLightboxFocus"
      >
        <div
          ref="lightboxDialog"
          class="gallery-lightbox-dialog"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          :aria-label="t('product_detail.gallery_image', { number: activeIndex + 1 })"
        >
          <img
            class="gallery-lightbox-image"
            :src="activeImage"
            :alt="t('product_detail.gallery_image', { number: activeIndex + 1 })"
            @error="onImageError"
          >
          <button
            type="button"
            class="gallery-lightbox-button gallery-lightbox-close"
            :aria-label="t('product_detail.gallery_close')"
            @click="closeLightbox"
          >
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
          </button>
          <button
            v-if="images.length > 1"
            type="button"
            class="gallery-lightbox-button gallery-lightbox-previous"
            :aria-label="t('product_detail.gallery_previous')"
            @click="navigateLightbox(-1)"
          >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
          </button>
          <button
            v-if="images.length > 1"
            type="button"
            class="gallery-lightbox-button gallery-lightbox-next"
            :aria-label="t('product_detail.gallery_next')"
            @click="navigateLightbox(1)"
          >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
          </button>
          <p class="gallery-lightbox-count" aria-live="polite">
            {{ activeIndex + 1 }} / {{ images.length }}
          </p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { getThumbnailVariantUrl } from '~/utils/imageHelper'
import { useI18n } from '~/composables/useI18n'

const props = withDefaults(defineProps<{
  images: string[]
  fallbackImage: string
  cmsOnly?: boolean
}>(), {
  cmsOnly: false,
})

const { t } = useI18n()
const activeIndex = ref(0)
const activeImage = computed(() =>
  props.images[activeIndex.value] || (props.cmsOnly ? '' : props.fallbackImage) || '',
)
const isLightboxOpen = ref(false)
const galleryMain = ref<HTMLElement | null>(null)
const galleryThumbnails = ref<HTMLElement | null>(null)
const lightboxDialog = ref<HTMLElement | null>(null)
const lightboxTrigger = ref<HTMLElement | null>(null)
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
    || isLightboxOpen.value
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

function openLightbox(index: number, event: Event): void {
  activeIndex.value = index
  lightboxTrigger.value = event.currentTarget instanceof HTMLElement ? event.currentTarget : null
  isLightboxOpen.value = true
  updateAutoplay()
  nextTick(() => lightboxDialog.value?.focus())
}

function closeLightbox(): void {
  isLightboxOpen.value = false
  updateAutoplay()
  nextTick(() => lightboxTrigger.value?.focus())
}

function navigateLightbox(direction: -1 | 1): void {
  if (props.images.length < 2) return
  activeIndex.value = (activeIndex.value + direction + props.images.length) % props.images.length
}

function trapLightboxFocus(event: KeyboardEvent): void {
  const dialog = lightboxDialog.value
  const buttons = dialog?.querySelectorAll<HTMLButtonElement>('button:not(:disabled)')
  if (!dialog || !buttons?.length) return

  const firstButton = buttons[0]
  const lastButton = buttons[buttons.length - 1]
  if (event.shiftKey && (document.activeElement === firstButton || document.activeElement === dialog)) {
    event.preventDefault()
    lastButton.focus()
  } else if (!event.shiftKey && (document.activeElement === lastButton || document.activeElement === dialog)) {
    event.preventDefault()
    firstButton.focus()
  }
}

function onVisibilityChange(): void {
  updateAutoplay()
}

watch(() => props.images.length, async () => {
  await nextTick()
  if (activeIndex.value >= props.images.length) activeIndex.value = 0
  if (!props.images.length) isLightboxOpen.value = false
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
  if (!image) return
  // Never hide a failed image (the old cms-only guard did, leaving empty
  // frames). Retry with the surviving 150x150 thumbnail of the same
  // upload, then the standard placeholder.
  if (!image.dataset.thumbTried) {
    image.dataset.thumbTried = 'true'
    const thumb = getThumbnailVariantUrl(image.src)
    if (thumb && thumb !== image.src) {
      image.src = thumb
      return
    }
  }
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.hidden = false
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
  cursor: zoom-in;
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
  font-size: 13px;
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

.gallery-lightbox {
  position: fixed;
  z-index: 2000;
  inset: 0;
  display: grid;
  place-items: center;
  padding: clamp(16px, 4vw, 48px);
  background: rgba(0, 0, 0, .92);
}

.gallery-lightbox-dialog {
  position: relative;
  display: grid;
  width: min(1400px, 100%);
  height: min(88vh, 1000px);
  grid-template-rows: minmax(0, 1fr) auto;
  outline: none;
}

.gallery-lightbox-image {
  display: block;
  width: 100%;
  height: 100%;
  min-height: 0;
  object-fit: contain;
}

.gallery-lightbox-button {
  position: absolute;
  z-index: 1;
  display: grid;
  width: 48px;
  height: 48px;
  place-items: center;
  padding: 0;
  border: 1px solid rgba(255, 255, 255, .5);
  border-radius: 50%;
  background: rgba(0, 0, 0, .55);
  color: #fff;
  cursor: pointer;
  font-size: 20px;
  transition: background-color .2s, border-color .2s;
}

.gallery-lightbox-button:hover {
  border-color: #fff;
  background: rgba(0, 0, 0, .85);
}

.gallery-lightbox-close {
  top: 0;
  right: 0;
}

.gallery-lightbox-previous,
.gallery-lightbox-next {
  top: 50%;
  transform: translateY(-50%);
}

.gallery-lightbox-previous {
  left: 0;
}

.gallery-lightbox-next {
  right: 0;
}

.gallery-lightbox-count {
  margin: 12px 0 0;
  color: #fff;
  font-size: 14px;
  text-align: center;
}

.gallery-lightbox-enter-active,
.gallery-lightbox-leave-active {
  transition: opacity .2s ease;
}

.gallery-lightbox-enter-from,
.gallery-lightbox-leave-to {
  opacity: 0;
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

  .gallery-lightbox {
    padding: 12px;
  }

  .gallery-lightbox-dialog {
    height: min(82vh, 1000px);
  }

  .gallery-lightbox-button {
    width: 42px;
    height: 42px;
    font-size: 18px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .gallery-image-enter-active,
  .gallery-image-leave-active,
  .gallery-lightbox-enter-active,
  .gallery-lightbox-leave-active {
    transition: none;
  }
}
</style>
