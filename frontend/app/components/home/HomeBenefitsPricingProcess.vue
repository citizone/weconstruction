<template>
  <section
    :id="props.sectionId || 'benefits'"
    class="section benefits-section"
    :aria-labelledby="props.titleId || 'benefits-title'"
  >
    <div class="benefits-heading">
      <p class="eyebrow"><span></span> {{ eyebrow }}</p>
      <h2 :id="props.titleId || 'benefits-title'">{{ title }}</h2>
    </div>
    <div
      class="benefit-grid benefits-showcase"
      :class="{ 'benefits-showcase-pricing': props.variant === 'pricing' }"
    >
      <div class="benefits-showcase-list">
        <template v-if="props.variant === 'pricing'">
          <button
            v-for="(benefit, index) in benefits"
            :key="benefit.title"
            class="benefit-showcase-item benefits-showcase-item pricing-package"
            :class="{ 'is-active': activeBenefitIndex === index }"
            type="button"
            :aria-pressed="activeBenefitIndex === index"
            @mouseenter="props.hoverToChangeImage && scheduleBenefitActivation(index)"
            @focus="activateBenefit(index)"
            @click="activateBenefit(index)"
          >
            <span class="benefits-showcase-copy">
              <span class="benefits-showcase-item-title">{{ benefit.title }}</span>
              <span
                v-if="activeBenefitIndex === index"
                class="benefit-showcase-inline-image"
                aria-live="polite"
              >
                <img :src="benefit.image" :alt="benefit.alt" width="1100" height="825">
              </span>
              <span class="pricing-package-price">{{ benefit.price }}</span>
              <span class="benefits-showcase-item-description">{{ benefit.body }}</span>
            </span>
          </button>
        </template>
        <template v-else>
          <button
            v-for="(benefit, index) in benefits"
            :key="benefit.title"
            class="benefit-showcase-item benefits-showcase-item"
            :class="{ 'is-active': activeBenefitIndex === index }"
            type="button"
            :aria-pressed="activeBenefitIndex === index"
            @mouseenter="scheduleBenefitActivation(index)"
            @focus="scheduleBenefitActivation(index)"
            @click="activateBenefit(index)"
          >
            <i
              v-if="benefit.iconClass"
              class="benefits-showcase-icon"
              :class="benefit.iconClass"
              aria-hidden="true"
            ></i>
            <svg
              v-else
              class="benefits-showcase-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.35"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path v-for="path in icons[index]" :key="path" :d="path" />
            </svg>
            <span class="benefits-showcase-copy">
              <span class="benefits-showcase-item-title">{{ benefit.title }}</span>
              <span
                v-if="activeBenefitIndex === index"
                class="benefit-showcase-inline-image"
                aria-live="polite"
              >
                <img :src="benefit.image" :alt="benefit.alt" width="1100" height="825">
              </span>
            </span>
          </button>
        </template>
        <p v-if="props.variant === 'pricing' && props.section?.note" class="pricing-note">
          {{ props.section.note }}
        </p>
      </div>

      <div v-if="props.variant === 'pricing'" class="pricing-gallery" aria-live="polite">
        <div class="pricing-main-image">
          <img
            :src="benefits[activeBenefitIndex]?.image || benefits[0]?.image"
            :alt="benefits[activeBenefitIndex]?.alt || benefits[0]?.alt || ''"
            width="1100"
            height="825"
          >
        </div>
        <div class="pricing-thumbnails">
          <button
            v-for="thumbnail in pricingThumbnails"
            :key="thumbnail.benefit.image"
            type="button"
            class="pricing-thumbnail"
            :aria-label="`Hiển thị ảnh ${thumbnail.benefit.title}`"
            :aria-pressed="false"
            @click="activateBenefit(thumbnail.index)"
          >
            <img
              :src="thumbnail.benefit.image"
              :alt="thumbnail.benefit.alt"
              loading="lazy"
              width="360"
              height="270"
            >
            <span>{{ thumbnail.benefit.title }}</span>
          </button>
        </div>
      </div>

      <div v-else class="benefits-showcase-image" aria-live="polite">
        <Transition
          v-for="(benefit, index) in benefits"
          :key="`${benefit.title}-${benefit.image}`"
          name="benefits-image-slide"
        >
          <img
            v-if="loadedBenefitImages.has(benefit.image)"
            v-show="activeBenefitIndex === index"
            :src="benefit.image"
            :alt="benefit.alt"
            :fetchpriority="activeBenefitIndex === index ? 'high' : 'low'"
            width="1100"
            height="825"
          >
        </Transition>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import homeData from '~/data/homeContent.json'
import { useI18n } from '~/composables/useI18n'
import { normalizeImageUrl } from '~/utils/imageHelper'

type BenefitImage = string | { url?: string; thumb?: string } | null

const props = defineProps<{
  sectionId?: string
  titleId?: string
  variant?: 'default' | 'pricing'
  hoverToChangeImage?: boolean
  section?: {
    eyebrow?: string
    title?: string
    note?: string
    items?: Array<{ title?: string; description?: string; price?: string; icon?: string; image?: BenefitImage; alt?: string }>
  }
}>()

const { t } = useI18n()
const eyebrow = computed(() => props.section?.eyebrow?.trim() || t('home.benefits.eyebrow'))
const title = computed(() => props.section?.title?.trim() || t('home.benefits.title'))
const fallbackBenefitImages = [
  '/images/image-5.webp',
  '/images/image-6.webp',
  '/images/image-4.webp',
  '/images/image-7.webp',
  '/images/image-1.webp',
  '/images/image-2.webp',
]
const icons = [
  ['M9 18h6', 'M10 22h4', 'M8.2 14.5A7 7 0 1 1 15.8 14.5c-.9.6-1.3 1.4-1.3 2.5h-5c0-1.1-.4-1.9-1.3-2.5Z'],
  ['M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3 21l1.9-5.6A8.5 8.5 0 1 1 21 11.5Z', 'M8 11.5h.01', 'M12 11.5h.01', 'M16 11.5h.01'],
  ['M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4l-3.1 3.1-3-3 3.1-3.1Z'],
  ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'm16 11 2 2 4-4', 'M17 3.5a4 4 0 0 1 4 4'],
  ['M5 3h11l4 4v14H5z', 'M16 3v5h4', 'M8 12h8', 'M8 16h4', 'M15 16h1', 'M14 11.5c0-.8.7-1.5 1.6-1.5s1.6.7 1.6 1.5-.7 1.5-1.6 1.5-1.6.7-1.6 1.5.7 1.5 1.6 1.5 1.6-.7 1.6-1.5'],
  ['M4 20 17.5 6.5', 'M14.5 5.5l4 4', 'M3 21l4-.8-.8-3.2z', 'M13 4l2-2 7 7-2 2'],
]
const getFontAwesomeClasses = (value?: string): string[] => {
  const classes = value?.trim().split(/\s+/) || []
  const isFontAwesomeClass = (name: string) =>
    /^(?:fa-[a-z0-9-]+|fa|fas|far|fab|fal|fad|fat|fass|fasr|fasl|fasds)$/i.test(name)

  return classes.length > 0 && classes.every(isFontAwesomeClass) && classes.some(name => name.startsWith('fa-'))
    ? classes
    : []
}

const benefits = computed(() => {
  const items = props.section?.items
  if (!Array.isArray(items) || items.length === 0) {
    return homeData.benefits.slice(0, icons.length).map((benefit, index) => ({
      title: benefit.title,
      body: benefit.body,
      image: fallbackBenefitImages[index] || '/images/pg.webp',
      alt: benefit.title,
      iconClass: '',
      price: '',
    }))
  }

  return items.slice(0, icons.length).map((item, index) => ({
    title: item.title?.trim() || homeData.benefits[index]?.title || '',
    body: item.description?.trim() || item.title?.trim() || homeData.benefits[index]?.body || '',
    price: item.price?.trim() || '',
    image: getBenefitImage(item.image, index),
    alt: item.alt?.trim() || item.title?.trim() || homeData.benefits[index]?.title || '',
    iconClass: getFontAwesomeClasses(item.icon).join(' '),
  }))
})

function getBenefitImage(image: BenefitImage | undefined, index: number): string {
  const imagePath = typeof image === 'string'
    ? image.trim()
    : image?.url?.trim() || image?.thumb?.trim() || ''

  return normalizeImageUrl(imagePath) || fallbackBenefitImages[index] || '/images/pg.webp'
}

const activeBenefitIndex = ref(0)
const loadedBenefitImages = ref(new Set<string>())
const pricingThumbnails = computed(() =>
  benefits.value
    .map((benefit, index) => ({ benefit, index }))
    .filter(item => item.index !== activeBenefitIndex.value)
    .slice(0, 2),
)
let benefitActivationTimer: ReturnType<typeof setTimeout> | undefined

watch(benefits, (items) => {
  if (!items[activeBenefitIndex.value]) activeBenefitIndex.value = 0
}, { immediate: true, flush: 'sync' })
watch([benefits, activeBenefitIndex], ([items, index]) => {
  const activeBenefit = items[index] ?? items[0]
  if (activeBenefit) loadedBenefitImages.value.add(activeBenefit.image)
}, { immediate: true })

function scheduleBenefitActivation(index: number): void {
  if (benefitActivationTimer) clearTimeout(benefitActivationTimer)
  benefitActivationTimer = setTimeout(() => {
    activeBenefitIndex.value = index
    benefitActivationTimer = undefined
  }, 300)
}

function activateBenefit(index: number): void {
  if (benefitActivationTimer) clearTimeout(benefitActivationTimer)
  benefitActivationTimer = undefined
  activeBenefitIndex.value = index
}

onBeforeUnmount(() => {
  if (benefitActivationTimer) clearTimeout(benefitActivationTimer)
})
</script>

<style scoped>
.benefit-showcase-inline-image {
  display: none;
}

.benefit-showcase-inline-image img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.benefits-showcase-pricing {
  display: grid;
  grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr);
  align-items: center;
  gap: clamp(30px, 5vw, 76px);
  max-width: min(1515px, calc(100% - 32px));
  padding: 0;
}

.benefits-showcase-pricing .benefits-showcase-list {
  min-width: 0;
  padding-left: 50px;
}

.pricing-package {
  display: block;
  min-height: 0;
  padding: 20px 4px;
}

.pricing-package .benefits-showcase-copy {
  gap: 7px;
}

.pricing-package-price {
  color: var(--color-champagne);
  font-family: var(--font-heading);
  font-size: clamp(20px, 2.2vw, 30px);
  font-weight: 600;
  line-height: 1.25;
}

.pricing-package .benefits-showcase-item-description {
  display: block;
  max-width: 420px;
}

.pricing-note {
  margin: 18px 0 0;
  color: var(--color-muted);
  font-size: 11px;
  line-height: 1.7;
}

.pricing-gallery {
  display: grid;
  min-width: 0;
  grid-template-columns: minmax(0, 1fr) 150px;
  gap: 12px;
}

.pricing-main-image {
  overflow: hidden;
  min-height: 360px;
  aspect-ratio: 1.15;
  background: #1b1b1b;
}

.pricing-main-image img,
.pricing-thumbnail img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.pricing-thumbnails {
  display: grid;
  grid-template-rows: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.pricing-thumbnail {
  position: relative;
  overflow: hidden;
  min-height: 0;
  padding: 0;
  border: 1px solid rgba(245, 242, 235, .2);
  background: #1b1b1b;
  color: #fff;
  cursor: pointer;
}

.pricing-thumbnail::after {
  position: absolute;
  inset: 45% 0 0;
  background: linear-gradient(transparent, rgba(0, 0, 0, .75));
  content: "";
}

.pricing-thumbnail img {
  position: absolute;
  inset: 0;
  transition: transform .3s ease;
}

.pricing-thumbnail:hover img {
  transform: scale(1.04);
}

.pricing-thumbnail span {
  position: absolute;
  z-index: 1;
  right: 8px;
  bottom: 8px;
  left: 8px;
  font-size: 10px;
  text-align: left;
}

.pricing-thumbnail:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

@media (max-width: 900px) {
  .benefits-showcase-pricing {
    grid-template-columns: minmax(0, 1fr);
    gap: 28px;
  }
}

@media (max-width: 767px) {
  .benefit-showcase-inline-image {
    display: block;
    overflow: hidden;
    width: 100%;
    aspect-ratio: 4 / 3;
    margin-top: 12px;
    background: #1b1b1b;
  }

  .benefits-showcase-image,
  .pricing-gallery {
    display: none;
  }

  .benefits-showcase-item.is-active {
    align-items: start;
  }
}

@media (max-width: 540px) {
  .benefits-showcase-pricing {
    max-width: calc(100% - 32px);
  }

}

@media (prefers-reduced-motion: reduce) {
  .pricing-thumbnail img {
    transition-duration: .01ms;
  }
}
</style>
