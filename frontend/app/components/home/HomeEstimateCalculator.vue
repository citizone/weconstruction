<template>
  <section
    ref="estimateSection"
    v-if="config && !configurationError && isCalculationApiAvailable"
    id="pricing"
    class="section home-estimate-section"
    aria-labelledby="home-estimate-title"
  >
    <div class="section-heading">
      <div>
        <h2 id="home-estimate-title">{{ config.title }}</h2>
        <p v-if="config?.subtitle" class="section-intro">{{ config.subtitle }}</p>
      </div>
    </div>

    <div
      ref="estimatePanel"
      class="home-estimate-panel"
      :aria-busy="isCalculating"
    >
      <div
        ref="estimateControls"
        class="home-estimate-controls"
        @focusin="handleControlsFocusIn"
        @focusout="handleControlsFocusOut"
      >
        <div class="home-estimate-field">
          <label for="home-land-width">{{ t('home.estimate.land_width') }}</label>
          <div class="home-estimate-input-wrap">
            <input id="home-land-width" v-model.number="width" type="number" min="0.1" step="0.1" inputmode="decimal">
            <span aria-hidden="true">m</span>
          </div>
        </div>

        <div class="home-estimate-field">
          <label for="home-land-length">{{ t('home.estimate.land_length') }}</label>
          <div class="home-estimate-input-wrap">
            <input id="home-land-length" v-model.number="length" type="number" min="0.1" step="0.1" inputmode="decimal">
            <span aria-hidden="true">m</span>
          </div>
        </div>

        <div class="home-estimate-field">
          <label for="home-foundation">{{ t('home.estimate.foundation') }}</label>
          <select id="home-foundation" v-model="foundationId">
            <option v-for="option in config.foundations" :key="option.id" :value="option.id">
              {{ option.name }} ({{ option.percent }}%)
            </option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-floor-count">{{ t('home.estimate.floor_count') }}</label>
          <select id="home-floor-count" v-model="floorId">
            <option v-for="option in config.floors" :key="option.id" :value="option.id">
              {{ option.name }}
            </option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-roof">{{ t('home.estimate.roof') }}</label>
          <select id="home-roof" v-model="roofId">
            <option v-for="option in config.roofs" :key="option.id" :value="option.id">
              {{ option.name }} ({{ option.percent }}%)
            </option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-yard">{{ t('home.estimate.yard') }}</label>
          <select id="home-yard" v-model="yardId">
            <option v-for="option in config.yards" :key="option.id" :value="option.id">
              {{ option.name }} ({{ option.percent }}%)
            </option>
          </select>
        </div>

        <fieldset class="calculator-fieldset">
          <legend>{{ t('home.estimate.package') }}</legend>
          <div class="home-package-options">
            <label
              v-for="option in config.packages"
              :key="option.id"
              class="home-package-option"
              :class="{ 'is-selected': packageId === option.id }"
            >
              <input v-model="packageId" type="radio" name="homeCostEstimationPackage" :value="option.id">
              <span>{{ option.name }}</span>
            </label>
          </div>
        </fieldset>

        <p v-if="showMobileDisclaimer" class="home-estimate-disclaimer services-estimate-disclaimer">
          {{ t('home.estimate.disclaimer') }}
        </p>
      </div>

      <aside
        ref="estimateSummary"
        class="home-estimate-summary"
        :aria-live="barVisible ? 'off' : 'polite'"
      >
        <h3>{{ t('home.estimate.summary_title') }}</h3>
        <p class="home-estimate-total">
          <strong>{{ result ? formatNumber(result.total_price) : '—' }}</strong>
          <span>{{ t('common.currency') }}</span>
        </p>
        <p v-if="isCalculating" class="home-estimate-note" role="status">
          {{ t('common.loading') }}
        </p>
        <p v-if="calculationError" class="home-estimate-disclaimer" role="alert">
          {{ calculationError }}
        </p>
        <dl>
          <div v-for="row in estimateDetails" :key="row.label">
            <dt>{{ row.label }}</dt>
            <dd>{{ row.value }}</dd>
          </div>
        </dl>
        <p v-if="config.note" class="home-estimate-disclaimer">{{ config.note }}</p>
        <NuxtLink v-if="ctaText && ctaLink" class="home-estimate-cta" :to="ctaLink">
          {{ ctaText }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </aside>
    </div>

    <HomeEstimateStickyBar
      :is-mobile="isMobile"
      :visible="barVisible"
      :price="compactPrice"
      :rows="estimateDetails"
      :disclaimer="config.note"
      :cta-link="ctaLink"
    />
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useEstimateCalculator } from '~/composables/useEstimateCalculator'
import { formatCompactVND } from '~/utils/formatCompactVND'

withDefaults(defineProps<{
  showMobileDisclaimer?: boolean
}>(), {
  showMobileDisclaimer: false,
})

const { t } = useI18n()
const {
  config,
  configurationError,
  calculationError,
  isCalculating,
  isCalculationApiAvailable,
  result,
  width,
  length,
  foundationId,
  floorId,
  roofId,
  yardId,
  packageId,
  formatNumber,
  formatArea,
  ctaText,
  ctaLink,
} = await useEstimateCalculator()

const estimateSection = ref<HTMLElement | null>(null)
const estimateControls = ref<HTMLElement | null>(null)
const estimateSummary = ref<HTMLElement | null>(null)
const isMobile = ref(false)
const sectionInView = ref(false)
const summaryInView = ref(false)
const inputFocused = ref(false)
const mobileMenuOpen = ref(false)

const validTotal = computed(() => result.value?.total_price)
const priceIsValid = computed(() =>
  typeof validTotal.value === 'number'
  && Number.isFinite(validTotal.value)
  && validTotal.value > 0,
)
const compactPrice = computed(() => formatCompactVND(validTotal.value))
const estimateDetails = computed(() => [
  {
    label: t('home.estimate.land_area'),
    value: result.value ? formatArea(result.value.land_area) : '—',
  },
  {
    label: t('home.estimate.floor_area'),
    value: result.value
      ? `${formatArea(result.value.building_area)} (${result.value.floors} ${t('home.estimate.floors_suffix')})`
      : '—',
  },
  {
    label: t('home.estimate.equivalent_area'),
    value: result.value ? formatArea(result.value.total_converted_area) : '—',
  },
  {
    label: t('home.estimate.applied_rate'),
    value: result.value ? `${formatNumber(result.value.package_price)} ${t('common.unit_rate')}` : '—',
  },
])
const barVisible = computed(() =>
  isMobile.value
  && sectionInView.value
  && !summaryInView.value
  && !inputFocused.value
  && priceIsValid.value
  && !mobileMenuOpen.value,
)

let intersectionObserver: IntersectionObserver | undefined
let mobileMenuObserver: MutationObserver | undefined
let focusoutTimer: ReturnType<typeof setTimeout> | undefined
let mobileMediaQuery: MediaQueryList | undefined
let observedSection: HTMLElement | null = null
let observedSummary: HTMLElement | null = null

function handleIntersection(entries: IntersectionObserverEntry[]) {
  for (const entry of entries) {
    const intersectsViewport = entry.isIntersecting
      && entry.intersectionRect.width > 0
      && entry.intersectionRect.height > 0

    if (entry.target === observedSection) {
      sectionInView.value = intersectsViewport
    } else if (entry.target === observedSummary) {
      summaryInView.value = intersectsViewport
    }
  }
}

function handleMobileChange(event: MediaQueryListEvent) {
  isMobile.value = event.matches
  if (!event.matches) {
    inputFocused.value = false
    if (focusoutTimer) clearTimeout(focusoutTimer)
  }
}

function handleControlsFocusIn(event: FocusEvent) {
  if (!(event.target instanceof Element) || !event.target.matches('input, select, textarea')) return
  if (focusoutTimer) clearTimeout(focusoutTimer)
  inputFocused.value = true
}

function handleControlsFocusOut(event: FocusEvent) {
  if (!(event.target instanceof Element) || !event.target.matches('input, select, textarea')) return
  if (focusoutTimer) clearTimeout(focusoutTimer)

  focusoutTimer = setTimeout(() => {
    const activeElement = document.activeElement
    inputFocused.value = !!activeElement
      && !!estimateControls.value?.contains(activeElement)
      && activeElement instanceof Element
      && activeElement.matches('input, select, textarea')
  }, 100)
}

watch(isCalculationApiAvailable, async (isAvailable) => {
  intersectionObserver?.disconnect()
  observedSection = null
  observedSummary = null
  sectionInView.value = false
  summaryInView.value = false

  if (!isAvailable) return

  await nextTick()
  observedSection = estimateSection.value
  observedSummary = estimateSummary.value
  if (!observedSection || !observedSummary) return

  // Exclude the bar area so the summary counts as visible only above the fixed bar.
  intersectionObserver = new IntersectionObserver(handleIntersection, {
    threshold: 0,
    rootMargin: '0px 0px -64px 0px',
  })
  intersectionObserver.observe(observedSection)
  intersectionObserver.observe(observedSummary)
}, { flush: 'post' })

onMounted(() => {
  mobileMediaQuery = window.matchMedia('(max-width: 768px)')
  isMobile.value = mobileMediaQuery.matches
  mobileMediaQuery.addEventListener('change', handleMobileChange)

  const mobileMenuToggle = document.querySelector<HTMLButtonElement>(
    '.mobile-toggle[aria-controls="primary-navigation"]',
  )
  if (mobileMenuToggle) {
    const updateMenuState = () => {
      mobileMenuOpen.value = mobileMenuToggle.getAttribute('aria-expanded') === 'true'
    }
    updateMenuState()
    mobileMenuObserver = new MutationObserver(updateMenuState)
    mobileMenuObserver.observe(mobileMenuToggle, {
      attributes: true,
      attributeFilter: ['aria-expanded'],
    })
  }
})

onBeforeUnmount(() => {
  intersectionObserver?.disconnect()
  mobileMenuObserver?.disconnect()
  mobileMediaQuery?.removeEventListener('change', handleMobileChange)
  if (focusoutTimer) clearTimeout(focusoutTimer)
})

</script>
