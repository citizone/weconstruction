<template>
  <section id="pricing" class="section home-estimate-section" aria-labelledby="home-estimate-title">
    <div class="section-heading">
      <div>
        <h2 id="home-estimate-title">{{ t('home.estimate.title') }}</h2>
      </div>
    </div>

    <div ref="estimatePanel" class="home-estimate-panel">
      <div class="home-estimate-controls">
        <div class="home-estimate-field">
          <label for="home-land-area">Diện tích xây dựng (m²/sàn)</label>
          <div class="home-estimate-input-wrap">
            <input id="home-land-area" v-model.number="landArea" type="number" min="20" max="5000" step="1" inputmode="numeric">
            <span aria-hidden="true">m²</span>
          </div>
        </div>

        <div class="home-estimate-field">
          <label for="home-building-type">Loại hình công trình</label>
          <select id="home-building-type" v-model="buildingType">
            <option v-for="option in buildingTypeOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-floor-count">Số tầng (1 – 18)</label>
          <select id="home-floor-count" v-model.number="floorCount">
            <option v-for="floors in floorOptions" :key="floors" :value="floors">{{ floors }} tầng</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-basement-count">Số tầng hầm</label>
          <select id="home-basement-count" v-model.number="basementCount">
            <option v-for="count in basementOptions" :key="count" :value="count">{{ count }} hầm</option>
          </select>
        </div>

        <div v-if="basementCount > 0" class="home-estimate-field">
          <label for="home-basement-depth">Độ sâu tầng hầm</label>
          <select id="home-basement-depth" v-model="basementDepth">
            <option v-for="option in basementDepthOptions" :key="option.value" :value="option.value">
              {{ option.label }} ({{ option.percent }}%)
            </option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label class="home-estimate-checkbox" for="home-mezzanine">
            <input id="home-mezzanine" v-model="hasMezzanine" type="checkbox">
            <span>Có gác lửng (tính 50% diện tích sàn)</span>
          </label>
        </div>

        <fieldset class="calculator-fieldset">
          <legend>Gói xây dựng</legend>
          <div class="home-package-options">
            <label v-for="option in packages" :key="option.value" class="home-package-option" :class="{ 'is-selected': packageType === option.value }">
              <input v-model="packageType" type="radio" name="homeConstructionPackage" :value="option.value">
              <span>{{ option.label }}</span>
            </label>
          </div>
        </fieldset>

        <fieldset class="calculator-fieldset">
          <legend>Option thi công</legend>
          <div class="home-package-options">
            <label
              v-for="option in constructionOptions"
              :key="option.value"
              class="home-package-option"
              :class="{ 'is-selected': selectedOptions.includes(option.value) }"
            >
              <input
                type="checkbox"
                :checked="selectedOptions.includes(option.value)"
                @change="toggleOption(option.value, ($event.target as HTMLInputElement).checked)"
              >
              <span>{{ option.label }}</span>
            </label>
          </div>
          <p class="home-estimate-note">Chọn Tổng thầu trọn gói sẽ không cộng thêm 3 option còn lại.</p>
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
        <p class="home-estimate-total"><strong>{{ formatNumber(estimatedTotal) }}</strong><span>{{ t('common.currency') }}</span></p>
        <dl>
          <div><dt>Diện tích xây dựng quy đổi</dt><dd>{{ formatArea(totalConvertedArea) }}</dd></div>
          <div><dt>Đơn giá áp dụng</dt><dd>{{ formatNumber(effectiveUnitPrice) }} {{ t('common.unit_rate') }}</dd></div>
          <div><dt>Thành tiền tạm tính</dt><dd>{{ formatNumber(subtotal) }} {{ t('common.currency') }}</dd></div>
          <div v-if="surchargePercent > 0">
            <dt>Phụ phí số tầng (+{{ surchargePercent }}%)</dt>
            <dd>+ {{ formatNumber(surchargeAmount) }} {{ t('common.currency') }}</dd>
          </div>
        </dl>
        <NuxtLink class="home-estimate-cta" :to="ctaLink || '/lien-he#consultation-form'">{{ ctaText || t('home.estimate.cta') }} <span aria-hidden="true">↗</span></NuxtLink>
      </aside>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useEstimateCalculator } from '~/composables/useEstimateCalculator'
import { useEstimateBarem } from '~/composables/useEstimateBarem'

withDefaults(defineProps<{
  showMobileDisclaimer?: boolean
}>(), {
  showMobileDisclaimer: false,
})

const { t } = useI18n()
const estimatePanel = ref<HTMLElement | null>(null)
const estimateSummary = ref<HTMLElement | null>(null)
const isSummarySticky = ref(false)
let stickyExitScrollY: number | null = null

// Barem giá từ admin (trang Báo giá) — nạp trước khi khởi tạo bộ tính toán.
await useEstimateBarem()

const {
  landArea,
  buildingType,
  packageType,
  selectedOptions,
  toggleOption,
  floorCount,
  basementCount,
  basementDepth,
  hasMezzanine,
  buildingTypeOptions,
  constructionOptions,
  packages,
  basementDepthOptions,
  floorOptions,
  basementOptions,
  totalConvertedArea,
  effectiveUnitPrice,
  subtotal,
  surchargePercent,
  surchargeAmount,
  estimatedTotal,
  formatNumber,
  formatArea,
  ctaText,
  ctaLink
} = useEstimateCalculator()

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
