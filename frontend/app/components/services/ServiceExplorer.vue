<template>
  <section
    class="services-overview"
    :aria-labelledby="title ? 'services-catalog-title' : undefined"
    :aria-label="title ? undefined : t('services_page.section_title')"
  >
    <SectionHeading
      v-if="title"
      heading-id="services-catalog-title"
      :eyebrow="eyebrow"
      :title="title"
      :intro="description"
    />

    <div class="service-list">
      <ServiceOverviewCard
        v-for="service in serviceHighlights"
        :key="service.title"
        :service="service"
      />
    </div>

    <!-- Desktop Explorer (Accordion + Dynamic Feature Image) -->
    <div class="desktop-service-explorer">
      <ol class="desktop-service-accordion" @mouseleave="handleDesktopAccordionLeave">
        <li
          v-for="(service, index) in desktopServiceItems"
          :key="`${service.id}-${index}`"
          class="desktop-service-accordion-item"
          :class="{ 'is-open': openDesktopServiceIndex === index }"
          @mouseenter="openDesktopService(index)"
        >
          <div class="desktop-service-accordion-heading">
            <button
              class="desktop-service-accordion-trigger"
              type="button"
              :aria-expanded="openDesktopServiceIndex === index"
              :aria-controls="`desktop-service-description-${index}`"
              @click="toggleDesktopService(index)"
            >
              <span class="desktop-service-accordion-number">{{ String(index + 1).padStart(2, '0') }}</span>
              <span class="desktop-service-accordion-title">{{ service.title }}</span>
            </button>
            <button
              class="desktop-service-accordion-toggle"
              type="button"
              tabindex="-1"
              aria-hidden="true"
              @click="toggleDesktopService(index)"
            >
              <svg class="desktop-service-accordion-chevron" viewBox="0 0 20 20" aria-hidden="true">
                <path d="m5 7.5 5 5 5-5" />
              </svg>
            </button>
          </div>
          <div
            :id="`desktop-service-description-${index}`"
            class="desktop-service-accordion-panel"
            :aria-hidden="openDesktopServiceIndex !== index"
            :inert="openDesktopServiceIndex !== index"
          >
            <div class="desktop-service-accordion-panel-inner">
              <p>{{ service.description }}</p>
              <NuxtLink class="desktop-service-accordion-link" :to="serviceDetailPath(service)">
                Xem chi tiết <span aria-hidden="true">›</span>
              </NuxtLink>
            </div>
          </div>
        </li>
      </ol>

      <div v-if="activeDesktopService" class="desktop-service-feature-image">
        <Transition
          v-for="(service, index) in desktopServiceItems"
          :key="`${service.id}-${index}-${service.image}`"
          name="desktop-service-image-slide"
        >
          <img
            v-if="getDesktopServiceImage(service.image)"
            v-show="index === displayedDesktopServiceIndex"
            :src="getDesktopServiceImage(service.image)"
            :alt="service.title"
            loading="eager"
            :fetchpriority="index === displayedDesktopServiceIndex ? 'high' : 'low'"
            width="1100"
            height="825"
            @error="onDesktopServiceImageError"
          >
        </Transition>
      </div>
    </div>

    <!-- Mobile Explorer (Accordion) -->
    <div class="mobile-service-explorer">
      <ol class="service-accordion">
        <li
          v-for="(service, index) in serviceHighlights"
          :key="service.slug || service.title"
          class="service-accordion-item"
          :class="{ 'is-open': openServiceIndex === index }"
        >
          <button
            class="service-accordion-trigger"
            type="button"
            :aria-expanded="openServiceIndex === index"
            :aria-controls="`service-description-${index}`"
            @click="toggleService(index)"
          >
            <span class="service-accordion-number">{{ service.category }}</span>
            <span class="service-accordion-title">{{ service.title }}</span>
            <svg class="service-accordion-chevron" viewBox="0 0 20 20" aria-hidden="true">
              <path d="m5 7.5 5 5 5-5" />
            </svg>
          </button>
          <div
            :id="`service-description-${index}`"
            class="service-accordion-panel"
            :aria-hidden="openServiceIndex !== index"
            :inert="openServiceIndex !== index"
          >
            <div class="service-accordion-panel-inner">
              <p>{{ service.description }}</p>
              <NuxtLink
                class="service-accordion-link"
                :to="serviceDetailPath(service)"
              >
                {{ t('services_page.view_details') }} <span aria-hidden="true">›</span>
              </NuxtLink>
            </div>
          </div>
        </li>
      </ol>

      <div v-if="activeService" class="mobile-service-feature-image">
        <Transition name="mobile-service-image-fade" mode="out-in">
          <img
            v-if="getDesktopServiceImage(activeService.image)"
            :key="`${activeService.id}-${openServiceIndex}`"
            :src="getDesktopServiceImage(activeService.image)"
            :alt="activeService.alt || defaultServiceAlt"
            loading="lazy"
            width="1100"
            height="740"
            @error="onServiceImageError"
          >
        </Transition>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, toRef, watch } from 'vue'
import ServiceOverviewCard from '~/components/services/ServiceOverviewCard.vue'
import SectionHeading from '~/components/common/SectionHeading.vue'
import type { SharedServiceItem } from '~/composables/useServiceHighlights'
import { useI18n } from '~/composables/useI18n'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { slugify } from '~/utils/formatters'

const props = withDefaults(defineProps<{
  serviceHighlights: SharedServiceItem[]
  title?: string
  eyebrow?: string
  description?: string
  defaultServiceAlt?: string
  defaultServiceImage?: string
}>(), {
  title: '',
  eyebrow: '',
  description: '',
  defaultServiceAlt: '',
  defaultServiceImage: '',
})

const { t } = useI18n()

const desktopServiceItems = toRef(props, 'serviceHighlights')
const clickedDesktopServiceIndex = ref<number | null>(null)
const hoveredDesktopServiceIndex = ref<number | null>(null)
const suppressedDesktopHoverIndex = ref<number | null>(null)
const hasInteractedWithDesktopServices = ref(false)
const displayedDesktopServiceIndex = ref(0)
const desktopServiceImagePreloads = new Map<string, HTMLImageElement>()
const loadedDesktopServiceImages = ref(new Set<string>())
let desktopServiceImageDebounce: ReturnType<typeof setTimeout> | undefined

const openDesktopServiceIndex = computed(() => {
  if (
    suppressedDesktopHoverIndex.value !== null
    && suppressedDesktopHoverIndex.value === hoveredDesktopServiceIndex.value
  ) return -1
  if (hoveredDesktopServiceIndex.value !== null) return hoveredDesktopServiceIndex.value
  if (clickedDesktopServiceIndex.value !== null) return clickedDesktopServiceIndex.value
  return hasInteractedWithDesktopServices.value ? -1 : (desktopServiceItems.value.length ? 0 : -1)
})

const activeDesktopService = computed(
  () => desktopServiceItems.value[displayedDesktopServiceIndex.value] ?? desktopServiceItems.value[0],
)

function getDesktopServiceImage(image?: string): string {
  return normalizeImageUrl(image || '')
}

function preloadDesktopServiceImage(src: string, priority: 'high' | 'low'): void {
  if (!src || !import.meta.client) return

  const existing = desktopServiceImagePreloads.get(src)
  if (existing) {
    existing.fetchPriority = priority
    return
  }

  const image = new Image()
  image.fetchPriority = priority
  image.decoding = 'async'
  image.src = src
  if (image.complete) {
    loadedDesktopServiceImages.value.add(src)
  } else {
    image.onload = () => {
      loadedDesktopServiceImages.value.add(src)
    }
  }
  desktopServiceImagePreloads.set(src, image)
}

function scheduleDesktopServiceImageUpdate(immediate = false): void {
  if (desktopServiceImageDebounce) {
    clearTimeout(desktopServiceImageDebounce)
    desktopServiceImageDebounce = undefined
  }

  const activeIndex = openDesktopServiceIndex.value
  const nextIndex = activeIndex >= 0 && desktopServiceItems.value[activeIndex]
    ? activeIndex
    : displayedDesktopServiceIndex.value

  if (immediate) {
    displayedDesktopServiceIndex.value = nextIndex
    const nextService = desktopServiceItems.value[nextIndex]
    if (nextService) {
      const nextImage = getDesktopServiceImage(nextService.image)
      loadedDesktopServiceImages.value.add(nextImage)
      preloadDesktopServiceImage(nextImage, 'high')
    }
    return
  }

  desktopServiceImageDebounce = setTimeout(() => {
    displayedDesktopServiceIndex.value = nextIndex
    const nextService = desktopServiceItems.value[nextIndex]
    if (nextService) {
      const nextImage = getDesktopServiceImage(nextService.image)
      loadedDesktopServiceImages.value.add(nextImage)
      preloadDesktopServiceImage(nextImage, 'high')
      desktopServiceImagePreloads.forEach((image, imageUrl) => {
        if (imageUrl !== nextImage) image.fetchPriority = 'low'
      })
    }
    desktopServiceImageDebounce = undefined
  }, 150)
}

function toggleDesktopService(index: number): void {
  hasInteractedWithDesktopServices.value = true
  if (openDesktopServiceIndex.value === index) {
    clickedDesktopServiceIndex.value = null
    hoveredDesktopServiceIndex.value = null
    suppressedDesktopHoverIndex.value = index
  } else {
    clickedDesktopServiceIndex.value = index
    hoveredDesktopServiceIndex.value = index
    suppressedDesktopHoverIndex.value = null
  }

  scheduleDesktopServiceImageUpdate(true)
}

function openDesktopService(index: number): void {
  if (suppressedDesktopHoverIndex.value === index) return
  hasInteractedWithDesktopServices.value = true
  hoveredDesktopServiceIndex.value = index
  suppressedDesktopHoverIndex.value = null
}

function handleDesktopAccordionLeave(): void {
  hoveredDesktopServiceIndex.value = null
  suppressedDesktopHoverIndex.value = null
}

function serviceDetailPath(service: { slug?: string; title: string }): string {
  const s = service.slug || slugify(service.title)
  return `/dich-vu/${encodeURIComponent(s)}`
}

function onDesktopServiceImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  image.dataset.fallbackApplied = 'true'
}

watch(desktopServiceItems, (items) => {
  if (clickedDesktopServiceIndex.value !== null && !items[clickedDesktopServiceIndex.value]) {
    clickedDesktopServiceIndex.value = null
  }
  if (hoveredDesktopServiceIndex.value !== null && !items[hoveredDesktopServiceIndex.value]) {
    hoveredDesktopServiceIndex.value = null
  }
  if (!items.length) {
    if (desktopServiceImageDebounce) clearTimeout(desktopServiceImageDebounce)
    desktopServiceImageDebounce = undefined
    hasInteractedWithDesktopServices.value = false
    displayedDesktopServiceIndex.value = 0
    return
  }

  if (!items[displayedDesktopServiceIndex.value]) displayedDesktopServiceIndex.value = 0
  loadedDesktopServiceImages.value.add(getDesktopServiceImage(items[displayedDesktopServiceIndex.value]?.image))

  if (import.meta.client) {
    const activeIndex = openDesktopServiceIndex.value >= 0 ? openDesktopServiceIndex.value : 0
    items.forEach((item, index) => {
      void preloadDesktopServiceImage(
        getDesktopServiceImage(item.image),
        index === activeIndex ? 'high' : 'low',
      )
    })
  }
}, { immediate: true })

watch(openDesktopServiceIndex, () => {
  scheduleDesktopServiceImageUpdate(false)
})

onBeforeUnmount(() => {
  if (desktopServiceImageDebounce) clearTimeout(desktopServiceImageDebounce)
})

// Mobile state
const openServiceIndex = ref<number | null>(0)
const activeService = computed(() => props.serviceHighlights[openServiceIndex.value ?? 0] || props.serviceHighlights[0])
const loadedMobileServiceImages = ref(new Set<string>())

watch(activeService, (service) => {
  if (service) loadedMobileServiceImages.value.add(getDesktopServiceImage(service.image))
}, { immediate: true })

function toggleService(index: number): void {
  openServiceIndex.value = openServiceIndex.value === index ? null : index
}

function onServiceImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  image.dataset.fallbackApplied = 'true'
}
</script>

<style scoped>
.services-overview {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(80px, 9vw, 130px) 0 40px;
}

.desktop-service-explorer {
  display: none;
}

@media (min-width: 1024px) {
  .services-overview {
    width: 100%;
    margin: 0;
    padding: clamp(48px, 6vw, 88px) 0;
    background: #2b2b2b;
  }

  .service-list {
    display: none;
  }

  .desktop-service-explorer {
    display: grid;
    width: min(1515px, calc(100% - var(--page-gutter) * 2));
    grid-template-columns: 45% 55%;
    align-items: stretch;
    margin: 0 auto;
  }

  .desktop-service-accordion {
    display: flex;
    flex-direction: column;
    justify-content: center;
    margin: 0;
    padding: 0 clamp(28px, 3.2vw, 52px) 0 0;
    list-style: none;
  }

  .desktop-service-accordion-item {
    border-bottom: 1px solid rgba(255, 255, 255, .15);
  }

  .desktop-service-accordion-item:first-child {
    border-top: 1px solid rgba(255, 255, 255, .15);
  }

  .desktop-service-accordion-heading {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 44px;
    align-items: stretch;
  }

  .desktop-service-accordion-trigger {
    display: grid;
    width: 100%;
    min-height: clamp(76px, 7.6vw, 104px);
    grid-template-columns: 38px minmax(0, 1fr);
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border: 0;
    background: transparent;
    color: #fff;
    font: inherit;
    text-align: left;
    cursor: pointer;
  }

  .desktop-service-accordion-trigger:focus-visible,
  .desktop-service-accordion-toggle:focus-visible {
    outline: 2px solid var(--color-gold);
    outline-offset: -2px;
  }

  .desktop-service-accordion-toggle {
    display: grid;
    width: 44px;
    min-height: clamp(76px, 7.6vw, 104px);
    place-items: center;
    border: 0;
    background: transparent;
    cursor: pointer;
  }

  .desktop-service-accordion-number {
    color: #73777e;
    font-family: var(--font-serif);
    font-size: clamp(24px, 2.2vw, 32px);
    font-style: italic;
    line-height: 1;
    transition: color .3s ease;
  }

  .desktop-service-accordion-title {
    color: #fff;
    font-family: var(--font-heading);
    font-size: var(--type-h3);
    font-weight: 600;
    line-height: 1.2;
    transition: color .3s ease;
  }

  .desktop-service-accordion-chevron {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: #fff;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-width: 1.5;
    transform: rotate(90deg);
    transition: transform .3s ease;
  }

  .desktop-service-accordion-item.is-open .desktop-service-accordion-number,
  .desktop-service-accordion-item.is-open .desktop-service-accordion-title {
    color: var(--color-gold);
  }

  .desktop-service-accordion-item.is-open .desktop-service-accordion-chevron {
    transform: rotate(0);
  }

  .desktop-service-accordion-panel {
    display: grid;
    grid-template-rows: 0fr;
    opacity: 0;
    transition: grid-template-rows .3s ease, opacity .3s ease;
  }

  .desktop-service-accordion-item.is-open .desktop-service-accordion-panel {
    grid-template-rows: 1fr;
    opacity: 1;
  }

  .desktop-service-accordion-panel-inner {
    min-height: 0;
    overflow: hidden;
    padding: 0 0 0 50px;
  }

  .desktop-service-accordion-item.is-open .desktop-service-accordion-panel-inner {
    padding-bottom: clamp(20px, 2vw, 30px);
  }

  .desktop-service-accordion-panel p {
    margin: 0;
    color: rgba(255, 255, 255, .82);
    font-size: 14px;
    line-height: 1.6;
    text-align: justify;
  }

  .desktop-service-accordion-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 22px;
    padding-bottom: 8px;
    border-bottom: 1px solid rgba(255, 255, 255, .65);
    color: #fff;
    font-family: var(--font-serif);
    font-size: 16px;
    line-height: 1;
    text-decoration: none;
  }

  .desktop-service-accordion-link span {
    font-family: inherit;
    font-size: 20px;
    line-height: .8;
  }

  .desktop-service-feature-image {
    position: relative;
    height: clamp(450px, 42vw, 680px);
    overflow: hidden;
    align-self: center;
    background: var(--color-surface);
  }

  .desktop-service-feature-image img {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .desktop-service-image-slide-enter-active,
  .desktop-service-image-slide-leave-active {
    transition: transform .35s ease;
  }

  .desktop-service-image-slide-enter-from {
    transform: translateY(-100%);
  }

  .desktop-service-image-slide-leave-to {
    transform: translateY(100%);
  }
}

@media (min-width: 601px) {
  .mobile-service-explorer {
    display: none;
  }
}

@media (max-width: 760px) {
  .services-overview {
    padding-top: 42px;
  }
}

@media (max-width: 600px) {
  .services-overview {
    width: 100%;
    margin: 0;
    padding: 22px 0 0;
  }

  .service-list {
    display: none;
  }

  .mobile-service-explorer {
    display: block;
  }

  .service-accordion {
    margin: 0;
    padding: 0 16px;
    border-top: 1px solid var(--color-border);
    list-style: none;
  }

  .service-accordion-item {
    border-bottom: 1px solid rgba(245, 242, 235, .2);
  }

  .service-accordion-trigger {
    display: grid;
    grid-template-columns: 42px minmax(0, 1fr) 24px;
    min-height: 66px;
    width: 100%;
    align-items: center;
    gap: 10px;
    padding: 10px 0;
    border: 0;
    background: transparent;
    color: var(--color-text);
    text-align: left;
    cursor: pointer;
  }

  .service-accordion-trigger:focus-visible {
    outline: 2px solid var(--color-gold);
    outline-offset: -2px;
  }

  .service-accordion-number {
    color: var(--color-gold);
    font-family: var(--font-serif);
    font-size: 23px;
    font-style: italic;
    line-height: 1;
    transition: color .25s ease;
  }

  .service-accordion-title {
    font-size: 15px;
    font-weight: 500;
    line-height: 1.35;
    transition: color .25s ease;
  }

  .service-accordion-chevron {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: var(--color-text);
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-width: 1.4;
    transition: transform .25s ease, stroke .25s ease;
  }

  .service-accordion-item.is-open .service-accordion-number,
  .service-accordion-item.is-open .service-accordion-title {
    color: var(--color-gold);
  }

  .service-accordion-item.is-open .service-accordion-chevron {
    transform: rotate(180deg);
    stroke: var(--color-gold);
  }

  .service-accordion-panel {
    display: grid;
    grid-template-rows: 0fr;
    opacity: 0;
    transition: grid-template-rows .35s ease, opacity .25s ease;
  }

  .service-accordion-item.is-open .service-accordion-panel {
    grid-template-rows: 1fr;
    opacity: 1;
  }

  .service-accordion-panel-inner {
    min-height: 0;
    overflow: hidden;
    padding: 0 0 0 52px;
  }

  .service-accordion-item.is-open .service-accordion-panel-inner {
    padding-bottom: 17px;
  }

  .service-accordion-panel p {
    display: -webkit-box;
    max-height: 120px;
    overflow: hidden;
    color: rgba(245, 242, 235, .8);
    font-size: 13px;
    line-height: 1.7;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 5;
  }

  .service-accordion-link {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    gap: 7px;
    margin-top: 6px;
    color: var(--color-gold);
    font-family: var(--font-serif);
    font-size: 14px;
    text-decoration: underline;
    text-underline-offset: 4px;
  }

  .mobile-service-feature-image {
    position: relative;
    width: 100%;
    margin-top: 16px;
    overflow: hidden;
    aspect-ratio: 1.45;
    background: var(--color-surface);
  }

  .mobile-service-feature-image img {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .mobile-service-image-fade-enter-active,
  .mobile-service-image-fade-leave-active {
    transition: opacity .25s ease;
  }

  .mobile-service-image-fade-enter-from,
  .mobile-service-image-fade-leave-to {
    opacity: 0;
  }
}
</style>

