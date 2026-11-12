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
    <div class="benefit-grid benefits-showcase">
      <div class="benefits-showcase-list">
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
            <!-- <span class="benefits-showcase-item-description">{{ benefit.body }}</span> -->
          </span>
        </button>
      </div>

      <div class="benefits-showcase-image" aria-live="polite">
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
  section?: {
    eyebrow?: string
    title?: string
    items?: Array<{ title?: string; description?: string; icon?: string; image?: BenefitImage; alt?: string }>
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
    }))
  }

  return items.slice(0, icons.length).map((item, index) => ({
    title: item.title?.trim() || homeData.benefits[index]?.title || '',
    body: item.description?.trim() || item.title?.trim() || homeData.benefits[index]?.body || '',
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
