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
          :src="getOptimizedImageUrl(activeImage, 1366)"
          :srcset="getImageSrcset(activeImage, [768, 1024, 1366, 1600, 1920])"
          sizes="(max-width: 1199px) 100vw, 1100px"
          :alt="t('product_detail.gallery_image', { number: activeIndex + 1 })"
          width="1600"
          height="1000"
          loading="lazy"
          decoding="async"
          @error="onResponsiveImageError($event, activeImage)"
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
          <img :src="getOptimizedImageUrl(image, 320)" :srcset="getImageSrcset(image, [320, 480])" sizes="160px" alt="" loading="lazy" decoding="async" @error="onResponsiveImageError($event, image)">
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
          <div
            ref="lightboxStage"
            class="gallery-lightbox-stage"
            :class="{ 'is-zoomed': zoomScale > MIN_ZOOM, 'is-dragging': isDragging }"
            @click.self="onStageClick"
            @dblclick="onLightboxDoubleClick"
            @pointerdown="onLightboxPointerDown"
            @pointermove="onLightboxPointerMove"
            @pointerup="onLightboxPointerEnd"
            @pointercancel="onLightboxPointerEnd"
          >
            <img
              ref="lightboxImage"
              class="gallery-lightbox-image"
              :src="activeImage"
              :alt="t('product_detail.gallery_image', { number: activeIndex + 1 })"
              :style="lightboxImageStyle"
              draggable="false"
              @error="onImageError"
            >
          </div>
          <div class="gallery-lightbox-toolbar">
            <span class="gallery-lightbox-zoom-level" aria-live="polite">{{ zoomPercent }}%</span>
            <button
              type="button"
              class="gallery-lightbox-button"
              :aria-label="t('product_detail.gallery_zoom_out')"
              :disabled="zoomScale <= MIN_ZOOM"
              @click="zoomOut"
            >
              <i class="fa-solid fa-minus" aria-hidden="true"></i>
            </button>
            <button
              type="button"
              class="gallery-lightbox-button"
              :aria-label="t('product_detail.gallery_zoom_in')"
              :disabled="zoomScale >= MAX_ZOOM"
              @click="zoomIn"
            >
              <i class="fa-solid fa-plus" aria-hidden="true"></i>
            </button>
            <button
              type="button"
              class="gallery-lightbox-button gallery-lightbox-close"
              :aria-label="t('product_detail.gallery_close')"
              @click="closeLightbox"
            >
              <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
          </div>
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
            <span v-if="caption">{{ caption }}</span>
            <span v-if="images.length > 1">{{ activeIndex + 1 }} / {{ images.length }}</span>
          </p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { getImageSrcset, getOptimizedImageUrl, getThumbnailVariantUrl, onResponsiveImageError } from '~/utils/imageHelper'
import { useI18n } from '~/composables/useI18n'

const props = withDefaults(defineProps<{
  images: string[]
  fallbackImage: string
  caption?: string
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
const lightboxStage = ref<HTMLElement | null>(null)
const lightboxImage = ref<HTMLImageElement | null>(null)
const lightboxTrigger = ref<HTMLElement | null>(null)

// Lightbox zoom/pan state. The image element is laid out at its
// contain-fitted size (max-width/max-height: 100%), so a CSS transform of
// translate(pan) scale(zoom) with a centre origin maps cleanly: a point at
// screen offset `origin` from the stage centre stays put when the pan is
// recomputed as origin - (origin - pan) * (nextZoom / zoom).
const MIN_ZOOM = 1
const MAX_ZOOM = 4
const ZOOM_STEP = 0.5
const DOUBLE_CLICK_ZOOM = 2.5
const zoomScale = ref(MIN_ZOOM)
const panX = ref(0)
const panY = ref(0)
const isDragging = ref(false)
let dragStart: { pointerId: number, startX: number, startY: number, panX: number, panY: number } | null = null

const zoomPercent = computed(() => Math.round(zoomScale.value * 100))
const lightboxImageStyle = computed(() => ({
  transform: `translate(${panX.value}px, ${panY.value}px) scale(${zoomScale.value})`,
  transition: isDragging.value || prefersReducedMotion.value ? 'none' : 'transform .2s ease',
}))

function resetZoom(): void {
  zoomScale.value = MIN_ZOOM
  panX.value = 0
  panY.value = 0
  dragStart = null
  isDragging.value = false
}

function clampPan(): void {
  const stage = lightboxStage.value
  const image = lightboxImage.value
  if (!stage || !image) return
  const stageRect = stage.getBoundingClientRect()
  const maxX = Math.max(0, (image.offsetWidth * zoomScale.value - stageRect.width) / 2)
  const maxY = Math.max(0, (image.offsetHeight * zoomScale.value - stageRect.height) / 2)
  panX.value = Math.min(maxX, Math.max(-maxX, panX.value))
  panY.value = Math.min(maxY, Math.max(-maxY, panY.value))
}

function applyZoom(targetScale: number, originX = 0, originY = 0): void {
  const nextScale = Math.min(MAX_ZOOM, Math.max(MIN_ZOOM, targetScale))
  const ratio = nextScale / zoomScale.value
  if (ratio !== 1) {
    panX.value = originX - (originX - panX.value) * ratio
    panY.value = originY - (originY - panY.value) * ratio
    zoomScale.value = nextScale
  }
  if (nextScale === MIN_ZOOM) {
    panX.value = 0
    panY.value = 0
    return
  }
  clampPan()
}

function zoomIn(): void {
  applyZoom(zoomScale.value + ZOOM_STEP)
}

function zoomOut(): void {
  applyZoom(zoomScale.value - ZOOM_STEP)
}

function stagePointOrigin(event: MouseEvent | WheelEvent): { x: number, y: number } {
  const stage = lightboxStage.value
  if (!stage) return { x: 0, y: 0 }
  const rect = stage.getBoundingClientRect()
  return {
    x: event.clientX - (rect.left + rect.width / 2),
    y: event.clientY - (rect.top + rect.height / 2),
  }
}

function onLightboxWheel(event: WheelEvent): void {
  event.preventDefault()
  const origin = stagePointOrigin(event)
  const factor = event.deltaY < 0 ? 1.2 : 1 / 1.2
  applyZoom(zoomScale.value * factor, origin.x, origin.y)
}

function onLightboxDoubleClick(event: MouseEvent): void {
  if (zoomScale.value > MIN_ZOOM) {
    applyZoom(MIN_ZOOM)
    return
  }
  const origin = stagePointOrigin(event)
  applyZoom(DOUBLE_CLICK_ZOOM, origin.x, origin.y)
}

function onLightboxPointerDown(event: PointerEvent): void {
  if (zoomScale.value <= MIN_ZOOM || event.button > 0) return
  const stage = lightboxStage.value
  if (!stage) return
  event.preventDefault()
  dragStart = {
    pointerId: event.pointerId,
    startX: event.clientX,
    startY: event.clientY,
    panX: panX.value,
    panY: panY.value,
  }
  isDragging.value = true
  stage.setPointerCapture(event.pointerId)
}

function onLightboxPointerMove(event: PointerEvent): void {
  if (!dragStart || event.pointerId !== dragStart.pointerId) return
  panX.value = dragStart.panX + (event.clientX - dragStart.startX)
  panY.value = dragStart.panY + (event.clientY - dragStart.startY)
  clampPan()
}

function onLightboxPointerEnd(event: PointerEvent): void {
  if (!dragStart || event.pointerId !== dragStart.pointerId) return
  dragStart = null
  isDragging.value = false
}

function onStageClick(): void {
  // Clicking the empty stage area closes the lightbox, as the padded
  // backdrop did before. Only at zoom 1: after a pan drag the pointer is
  // captured by the stage, so the click lands here too — but a drag only
  // starts while zoomed, so the guard keeps that click from closing.
  if (zoomScale.value === MIN_ZOOM) closeLightbox()
}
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

function selectImage(index: number): void {
  activeIndex.value = index
  updateAutoplay()
}

function openLightbox(index: number, event: Event): void {
  activeIndex.value = index
  resetZoom()
  lightboxTrigger.value = event.currentTarget instanceof HTMLElement ? event.currentTarget : null
  isLightboxOpen.value = true
  updateAutoplay()
  nextTick(() => {
    lightboxDialog.value?.focus()
    // Attached imperatively so the listener is non-passive and
    // preventDefault() reliably stops the page scrolling behind.
    lightboxStage.value?.addEventListener('wheel', onLightboxWheel, { passive: false })
  })
}

function closeLightbox(): void {
  lightboxStage.value?.removeEventListener('wheel', onLightboxWheel)
  resetZoom()
  isLightboxOpen.value = false
  updateAutoplay()
  nextTick(() => lightboxTrigger.value?.focus())
}

function navigateLightbox(direction: -1 | 1): void {
  if (props.images.length < 2) return
  activeIndex.value = (activeIndex.value + direction + props.images.length) % props.images.length
  resetZoom()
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
  lightboxStage.value?.removeEventListener('wheel', onLightboxWheel)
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
  width: min(1180px, calc(100% - var(--page-gutter, 24px) * 2));
  margin: 0 auto;
}

.gallery-main {
  position: relative;
  min-width: 0;
  align-self: start;
  margin: 0;
  overflow: hidden;
  aspect-ratio: 16 / 9;
  border-radius: 14px;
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
  width: 100dvw;
  height: 100dvh;
  background: rgba(10, 10, 10, .92);
  backdrop-filter: blur(6px);
}

.gallery-lightbox-dialog {
  position: relative;
  width: 100%;
  height: 100%;
  outline: none;
}

.gallery-lightbox-stage {
  position: absolute;
  inset: clamp(16px, 4vw, 56px);
  display: grid;
  place-items: center;
  overflow: hidden;
  cursor: zoom-in;
  touch-action: none;
}

.gallery-lightbox-stage.is-zoomed {
  cursor: grab;
}

.gallery-lightbox-stage.is-dragging {
  cursor: grabbing;
}

.gallery-lightbox-image {
  display: block;
  width: auto;
  height: auto;
  max-width: min(86vw, 1440px);
  max-height: 82dvh;
  border-radius: 10px;
  box-shadow: 0 24px 80px rgba(0, 0, 0, .55);
  transform-origin: center;
  user-select: none;
  -webkit-user-select: none;
}

.gallery-lightbox-toolbar {
  position: absolute;
  z-index: 2;
  top: 14px;
  right: 14px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.gallery-lightbox-toolbar .gallery-lightbox-button {
  position: static;
}

.gallery-lightbox-zoom-level {
  min-width: 54px;
  padding: 7px 10px;
  border: 1px solid rgba(255, 255, 255, .35);
  border-radius: 999px;
  background: rgba(0, 0, 0, .55);
  color: #fff;
  font-size: 13px;
  line-height: 1;
  text-align: center;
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

.gallery-lightbox-button:disabled {
  opacity: .35;
  cursor: default;
}

.gallery-lightbox-button:disabled:hover {
  border-color: rgba(255, 255, 255, .5);
  background: rgba(0, 0, 0, .55);
}

.gallery-lightbox-previous,
.gallery-lightbox-next {
  top: 50%;
  transform: translateY(-50%);
}

.gallery-lightbox-previous {
  left: 14px;
}

.gallery-lightbox-next {
  right: 14px;
}

.gallery-lightbox-count {
  position: absolute;
  z-index: 2;
  display: flex;
  gap: 14px;
  align-items: center;
  bottom: 16px;
  left: 50%;
  transform: translateX(-50%);
  margin: 0;
  padding: 7px 14px;
  border-radius: 999px;
  background: rgba(0, 0, 0, .55);
  color: #fff;
  font-size: 14px;
  line-height: 1;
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

@media (max-width: 1024px) {
  .gallery-section.has-thumbnails {
    grid-template-columns: minmax(0, 1fr);
  }

  .gallery-thumbnail-rail {
    height: auto !important;
  }

  .gallery-thumbnails {
    flex-direction: row;
    overflow-x: auto;
    overflow-y: hidden;
    padding-bottom: 4px;
  }

  .gallery-thumbnail {
    width: 104px;
  }

  .gallery-scroll-indicator {
    display: none;
  }
}

@media (max-width: 600px) {
  .gallery-main {
    aspect-ratio: 4 / 3;
    border-radius: 10px;
  }

  .gallery-section.has-thumbnails {
    grid-template-columns: minmax(0, 1fr);
  }

  .gallery-thumbnail {
    width: 76px;
  }

  .gallery-lightbox-stage {
    inset: 12px;
  }

  .gallery-lightbox-image {
    max-width: 94vw;
    max-height: 78dvh;
  }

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

  .gallery-lightbox-toolbar {
    top: 10px;
    right: 10px;
    gap: 8px;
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
