<template>
  <section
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
      <div class="home-estimate-controls">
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
        :class="{ 'is-sticky': isSummarySticky }"
        aria-live="polite"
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
          <div>
            <dt>{{ t('home.estimate.land_area') }}</dt>
            <dd>{{ result ? formatArea(result.land_area) : '—' }}</dd>
          </div>
          <div>
            <dt>{{ t('home.estimate.floor_area') }}</dt>
            <dd>
              {{ result ? `${formatArea(result.building_area)} (${result.floors} ${t('home.estimate.floors_suffix')})` : '—' }}
            </dd>
          </div>
          <div>
            <dt>{{ t('home.estimate.equivalent_area') }}</dt>
            <dd>{{ result ? formatArea(result.total_converted_area) : '—' }}</dd>
          </div>
          <div>
            <dt>{{ t('home.estimate.applied_rate') }}</dt>
            <dd>{{ result ? `${formatNumber(result.package_price)} ${t('common.unit_rate')}` : '—' }}</dd>
          </div>
        </dl>
        <p v-if="config.note" class="home-estimate-disclaimer">{{ config.note }}</p>
        <NuxtLink v-if="ctaText && ctaLink" class="home-estimate-cta" :to="ctaLink">
          {{ ctaText }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </aside>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useEstimateCalculator } from '~/composables/useEstimateCalculator'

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

const estimatePanel = ref<HTMLElement | null>(null)
const estimateSummary = ref<HTMLElement | null>(null)
const isSummarySticky = ref(false)
let stickyExitScrollY: number | null = null

function updateSummaryStickyState() {
  const panel = estimatePanel.value
  const summary = estimateSummary.value
  if (!panel || !summary) return

  const summaryBounds = summary.getBoundingClientRect()
  if (!window.matchMedia('(max-width: 600px)').matches) {
    stickyExitScrollY = null
    isSummarySticky.value = false
    return
  }

  const isCompact = summary.classList.contains('is-sticky')
  const panelBottom = panel.getBoundingClientRect().bottom
  const isPinnedToBottom = Math.abs(summaryBounds.bottom - window.innerHeight) <= 2
  const canStick = isPinnedToBottom && panelBottom > window.innerHeight + 2

  if (isCompact) {
    if (canStick) {
      isSummarySticky.value = true
      return
    }

    stickyExitScrollY = window.scrollY
    isSummarySticky.value = false
    return
  }

  if (stickyExitScrollY !== null) {
    if (window.scrollY < stickyExitScrollY - 12 && canStick) {
      stickyExitScrollY = null
      isSummarySticky.value = true
    }
    return
  }

  isSummarySticky.value = canStick
}

onMounted(() => {
  updateSummaryStickyState()
  window.addEventListener('scroll', updateSummaryStickyState, { passive: true })
  window.addEventListener('resize', updateSummaryStickyState)
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateSummaryStickyState)
  window.removeEventListener('resize', updateSummaryStickyState)
})
</script>
