<template>
  <section
    ref="quoteCalcSection"
    class="quote-section quote-calc-section"
    aria-labelledby="calc-section-title"
  >
    <div class="section-title">
      <span class="section-number" aria-hidden="true">01</span>
      <h2 id="calc-section-title">Thông tin dự án & Các thông số tính toán</h2>
    </div>
    <p v-if="intro?.eyebrow" class="quote-intro-eyebrow">{{ intro.eyebrow }}</p>
    <p v-if="intro?.description" class="quote-intro-description">{{ intro.description }}</p>

    <div class="quote-project-layout">
      <div class="quote-project-fields">
        <div class="quote-calc-field">
          <label for="quote-land-area">1. Diện tích sàn xây dựng (m²)</label>
          <input
            id="quote-land-area"
            v-model.number="calcLandArea"
            type="number"
            min="1"
            max="50000"
            step="1"
            inputmode="numeric"
            placeholder="Ví dụ: 80"
          >
        </div>

        <div class="quote-calc-field">
          <label for="quote-building-type">2. Loại hình công trình</label>
          <CustomSelect
            id="quote-building-type"
            size="compact"
            :model-value="selectedBuildingType"
            :options="buildingTypeOptions"
            @update:model-value="selectedBuildingType = $event"
          />
        </div>

        <div class="quote-calc-field">
          <label for="quote-construction-package">3. Gói dịch vụ thi công</label>
          <CustomSelect
            id="quote-construction-package"
            size="compact"
            :model-value="String(calcSelectedPrice)"
            :options="packageOptions"
            :disabled="!packageList?.length"
            @update:model-value="calcSelectedPrice = Number($event)"
          />
        </div>

        <div class="quote-calc-field">
          <label for="quote-foundation">4. Móng nhà</label>
          <CustomSelect
            id="quote-foundation"
            size="compact"
            :model-value="String(calcFoundation)"
            :options="foundationOptions"
            :disabled="!foundationList?.length"
            @update:model-value="calcFoundation = Number($event)"
          />
        </div>

        <div class="quote-calc-field">
          <label for="quote-roof">5. Mái nhà</label>
          <CustomSelect
            id="quote-roof"
            size="compact"
            :model-value="String(calcRoof)"
            :options="roofOptions"
            :disabled="!roofList?.length"
            @update:model-value="calcRoof = Number($event)"
          />
        </div>

        <div class="quote-calc-field">
          <label for="quote-yard">6. Sân trước / Sân sau</label>
          <CustomSelect
            id="quote-yard"
            size="compact"
            :model-value="String(calcYard)"
            :options="yardOptions"
            @update:model-value="calcYard = Number($event)"
          />
        </div>

        <div
          class="quote-check-row"
          :class="{ 'has-basement': basementEnabled }"
        >
          <div class="quote-check-card quote-check-card--selector">
            <label class="quote-floor-count-label" for="quote-floor-count">6. Số tầng</label>
            <CustomSelect
              id="quote-floor-count"
              size="compact"
              :model-value="String(selectedFloorCount)"
              :options="floorCountOptions"
              @update:model-value="selectedFloorCount = Number($event)"
            />
          </div>

          <div class="quote-check-card quote-check-card--stacked">
            <div class="quote-check-stack">
              <label class="quote-checkbox-field" for="quote-mezzanine-checkbox">
                <input
                  id="quote-mezzanine-checkbox"
                  v-model="mezzanineEnabled"
                  type="checkbox"
                >
                <span>7. Gác lửng</span>
              </label>
              <div
                class="quote-basement-control"
                :class="{ 'is-enabled': basementEnabled }"
              >
                <label class="quote-checkbox-field" for="quote-basement-checkbox">
                  <input
                    id="quote-basement-checkbox"
                    v-model="basementEnabled"
                    type="checkbox"
                  >
                  <span>8. Tầng hầm</span>
                </label>
                <div v-if="basementEnabled" class="quote-calc-field quote-basement-depth">
                  <div class="quote-basement-depth__field">
                    <input
                      id="quote-basement-depth"
                      v-model.number="basementDepth"
                      type="number"
                      min="0.1"
                      step="0.1"
                      inputmode="decimal"
                      aria-label="Độ sâu tầng hầm (m)"
                      placeholder="2.5"
                    >
                    <span class="quote-basement-depth__unit" aria-hidden="true">m</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <aside
        ref="quoteSummaryPanel"
        class="quote-summary-panel"
        :class="{ 'is-expanded': isSummaryExpanded }"
        aria-label="Tổng dự toán và VAT"
      >
        <div class="quote-summary-panel__top">
          <span class="quote-summary-panel__eyebrow">Tổng chi phí</span>
          <strong class="quote-summary-panel__value">{{ formatNumber(totalEstimatedCost) }} đ</strong>
        </div>

        <div class="quote-summary-panel__meta">
          <span>Diện tích quy đổi</span>
          <strong>{{ formatArea(totalConvertedArea) }}</strong>
        </div>

        <label class="quote-vat-field" for="quote-vat-checkbox">
          <input
            id="quote-vat-checkbox"
            v-model="isVatEnabled"
            type="checkbox"
          >
          <span>VAT ({{ vatPercent }}%)</span>
          <strong class="quote-vat-field__amount">+ {{ formatNumber(vatAmount) }} đ</strong>
        </label>

        <div class="quote-summary-panel__total">
          <span>{{ isVatEnabled ? 'Tổng sau VAT' : 'Tổng chưa VAT' }}</span>
          <strong>{{ formatNumber(grandTotalWithVat) }} đ</strong>
        </div>

        <button type="button" class="quote-calc-cta quote-summary-cta" @click="handleCtaClick">
          <span>{{ ctaButtonText }}</span>
          <svg
            class="cta-arrow-icon"
            width="14"
            height="14"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <line x1="7" y1="17" x2="17" y2="7" />
            <polyline points="7 7 17 7 17 17" />
          </svg>
        </button>
      </aside>
    </div>
  </section>

  <!-- BẢNG DỰ TOÁN CHI TIẾT & DIỆN TÍCH QUY ĐỔI (THEO MẪU XHOME) -->
  <!-- <section class="quote-section quote-breakdown-section" aria-labelledby="breakdown-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">02</span>
      <h2 id="breakdown-section-title">Chi phí & Bảng diện tích quy đổi</h2>
    </div>

    <div class="table-container">
      <table class="xhome-style-table">
        <thead>
          <tr>
            <th scope="col" class="col-name text-left">PHẦN CÔNG TRÌNH</th>
            <th scope="col" class="col-area text-right">DIỆN TÍCH THỰC</th>
            <th scope="col" class="col-factor text-right">HỆ SỐ</th>
            <th scope="col" class="col-converted text-right">DIỆN TÍCH QUY ĐỔI</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, idx) in breakdownRows" :key="idx" class="table-row">
            <td class="col-name text-left font-medium">{{ row.name }}</td>
            <td class="col-area text-right">{{ formatArea(row.real_area) }}</td>
            <td class="col-factor text-right">{{ row.factor }}%</td>
            <td class="col-converted text-right font-medium text-gold">{{ formatArea(row.converted_area) }}</td>
          </tr>
        </tbody>
        <tfoot>
          <tr class="total-area-row">
            <td colspan="3" class="text-left total-label">Tổng diện tích xây dựng quy đổi</td>
            <td class="text-right total-value text-gold">{{ formatArea(totalConvertedArea) }}</td>
          </tr>
        </tfoot>
      </table>
      <ul class="mobile-breakdown-list" aria-label="Diện tích quy đổi theo từng hạng mục">
        <li v-for="(row, idx) in breakdownRows" :key="idx" class="mobile-breakdown-row">
          <div class="mobile-breakdown-row__details">
            <div class="mobile-breakdown-row__heading">
              <span class="mobile-breakdown-row__name">{{ row.name }}</span>
              <span v-if="row.factor !== 100" class="mobile-breakdown-row__factor">{{ row.factor }}%</span>
            </div>
            <span class="mobile-breakdown-row__formula">{{ formatArea(row.real_area) }} × {{ row.factor }}%</span>
          </div>
          <span class="mobile-breakdown-row__converted">{{ formatArea(row.converted_area) }}</span>
        </li>
      </ul>
      <div class="mobile-total-area">
        <span class="mobile-total-area__label">Tổng diện tích xây dựng quy đổi</span>
        <strong class="mobile-total-area__value">{{ formatArea(totalConvertedArea) }}</strong>
      </div>
    </div>

    <div class="budget-summary-banner">
      <div class="budget-formula-wrap">
        <div class="formula-label">Dự toán ngân sách thi công:</div>
        <div class="formula-math">
          <strong>{{ formatArea(totalConvertedArea) }}</strong> × <strong>{{ formatNumber(effectiveUnitPrice) }} đ/m²</strong>
        </div>
      </div>
      <div class="budget-total-amount">
        {{ formatNumber(totalEstimatedCost) }} <span class="currency-unit">đ</span>
      </div>
    </div>

    <p class="budget-note">
      * Đơn giá <strong>{{ formatNumber(effectiveUnitPrice) }} đ/m²</strong> áp dụng theo loại hình <strong>{{ selectedBuildingTypeName }}</strong> và gói dịch vụ đã chọn. Đơn giá mang tính chất tham khảo và có thể điều chỉnh tùy theo vị trí, điều kiện thi công thực tế. Dự toán chưa bao gồm phần ép cọc.
    </p>
  </section> -->
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import CustomSelect from '~/components/common/CustomSelect.vue'
import { formatArea, formatNumber } from '~/utils/formatters'

interface BuildingTypeOption {
  id?: string
  name: string
  unit_price: number
}

interface BasementOption {
  id?: string
  name: string
  count: number
  percent?: number
}

interface PercentageOption {
  id?: string
  name: string
  percent: number
  description?: string
}

interface FloorOption {
  id?: string
  name: string
  value: number
}

interface HeightOption {
  id?: string
  name: string
  extra_percent: number
}

interface PackageOption {
  id?: string
  name: string
  price: number
  description?: string
}

export interface EstimateSummaryData {
  landArea: number
  floors: number
  selectedFloors: string[]
  buildingType: string
  buildingTypeName: string
  designStyle: string
  selectedPackageName: string
  selectedPrice: number
  unitPrice: number
  mezzanineName: string
  basementName: string
  basementDepth: number | null
  foundationName: string
  roofName: string
  yardName: string
  convertedArea: number
  totalCost: number
}

const props = defineProps<{
  quotationConfig?: { cta_text?: string; default_land_area?: number } | null
  intro?: { eyebrow?: string; title?: string; description?: string }
  content?: { cta_label?: string; cta_url?: string }
  notice?: string
  buildingTypeList?: BuildingTypeOption[]
  packageList?: PackageOption[]
  floorList?: FloorOption[]
  mezzanineList?: PercentageOption[]
  foundationList?: PercentageOption[]
  basementList?: BasementOption[]
  heightList?: HeightOption[]
  roofList?: PercentageOption[]
  yardList?: PercentageOption[]
  vatPercent?: number
  vatEnabledDefault?: boolean
  landArea?: number
  floors?: number
  totalCost?: number
}>()

type SelectOption = {
  value: string
  label: string
}

const emit = defineEmits<{
  (e: 'update:landArea', value: number): void
  (e: 'update:floors', value: number): void
  (e: 'update:totalCost', value: number): void
  (e: 'request-quote', data: EstimateSummaryData): void
}>()

const calcLandArea = ref<number>(props.landArea || 80)
const quoteCalcSection = ref<HTMLElement | null>(null)
const quoteSummaryPanel = ref<HTMLElement | null>(null)
const isSummaryExpanded = ref(false)
const summaryPanelCollapsedHeight = 80
const calcFoundation = ref(50)
const selectedFloorCount = ref(Math.max(1, Math.min(5, Number(props.floors) || 2)))
const calcFloors = ref<number>(selectedFloorCount.value)
const calcRoof = ref(50)
const calcMezzanine = ref(0)
const calcYard = ref(0)
const calcSelectedPrice = ref(0)
const selectedBuildingType = ref('townhouse')
const mezzanineEnabled = computed({
  get: () => Number(calcMezzanine.value) > 0,
  set: (value: boolean) => {
    calcMezzanine.value = value ? (props.mezzanineList?.find(option => option.percent > 0)?.percent ?? 50) : 0
  },
})
const basementEnabled = ref(false)
const basementDepth = ref(2.5)
const isVatEnabled = ref(props.vatEnabledDefault ?? false)
const vatPercent = ref(
  Number.isFinite(Number(props.vatPercent)) ? Math.max(0, Number(props.vatPercent)) : 10,
)
const designStyle = ref('neo-classical')

function updateSummaryPanelState() {
  const section = quoteCalcSection.value
  if (!section || !window.matchMedia('(max-width: 639.98px)').matches) {
    isSummaryExpanded.value = false
    return
  }

  const sectionBottom = section.getBoundingClientRect().bottom
  const panelExpansion = isSummaryExpanded.value
    ? (quoteSummaryPanel.value?.getBoundingClientRect().height ?? summaryPanelCollapsedHeight)
      - summaryPanelCollapsedHeight
    : 0
  const sectionBottomWithoutExpansion = sectionBottom - panelExpansion
  isSummaryExpanded.value = sectionBottomWithoutExpansion <= window.innerHeight
    && sectionBottomWithoutExpansion > 0
}

onMounted(() => {
  updateSummaryPanelState()
  window.addEventListener('scroll', updateSummaryPanelState, { passive: true })
  window.addEventListener('resize', updateSummaryPanelState)
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateSummaryPanelState)
  window.removeEventListener('resize', updateSummaryPanelState)
})

const designStyleOptions: SelectOption[] = [
  { value: 'neo-classical', label: 'Tân cổ điển' },
  { value: 'modern', label: 'Hiện đại' },
  { value: 'luxury', label: 'Sang trọng (Luxury)' },
  { value: 'minimalism', label: 'Tối giản (Minimalism)' },
]

function makeSelectOptions<T>(
  items: readonly T[] | undefined,
  getValue: (item: T) => string | number,
  getLabel: (item: T) => string,
  emptyLabel = 'Chưa có dữ liệu',
): SelectOption[] {
  if (!items || !items.length) {
    return [{ value: '0', label: emptyLabel }]
  }
  return items.map(item => ({ value: String(getValue(item)), label: getLabel(item) }))
}

const buildingTypeOptions = computed(() => {
  if (props.buildingTypeList && props.buildingTypeList.length) {
    return props.buildingTypeList.map(bt => ({
      value: bt.id || bt.name,
      label: `${bt.name} (${formatNumber(bt.unit_price)} đ/m²)`,
    }))
  }
  return [
    { value: 'townhouse', label: 'Nhà phố (5.500.000 đ/m²)' },
    { value: 'villa', label: 'Biệt thự (6.800.000 đ/m²)' },
    { value: 'luxury_villa', label: 'Villa / Biệt thự cao cấp (8.500.000 đ/m²)' },
    { value: 'high_rise', label: 'Nhà cao tầng (6.000.000 đ/m²)' },
  ]
})

const packageOptions = computed(() =>
  makeSelectOptions(
    props.packageList,
    option => option.price,
    option => `${option.name}${option.price ? ` (+${formatNumber(option.price)} đ/m²)` : ''}`,
  ),
)

const foundationOptions = computed(() =>
  makeSelectOptions(props.foundationList, option => option.percent, option => `${option.name} (${option.percent}%)`),
)

const roofOptions = computed(() =>
  makeSelectOptions(props.roofList, option => option.percent, option => `${option.name} (${option.percent}%)`),
)

const yardOptions = computed(() => {
  if (props.yardList && props.yardList.length) {
    return props.yardList.map(y => ({
      value: String(y.percent),
      label: y.percent > 0 ? `${y.name} (${y.percent}%)` : y.name,
    }))
  }
  return [
    { value: '0', label: 'Không có sân (0%)' },
    { value: '50', label: 'Sân trước và sân sau (50%)' },
    { value: '70', label: 'Sân trước và sân sau (70%)' },
  ]
})

const floorCountOptions: SelectOption[] = Array.from({ length: 5 }, (_, index) => ({
  value: String(index + 1),
  label: `Tầng ${index + 1}`,
}))

const selectedFloorNames = computed(() =>
  Array.from({ length: selectedFloorCount.value }, (_, index) => {
    const level = index + 1
    const configuredFloor = props.floorList?.find(floor =>
      new RegExp(`^(?:tầng\\s*${level}\\b|${level}\\s*tầng\\b)`, 'i').test(floor.name.trim()),
    )
    return configuredFloor?.name || (level === 1 ? 'Tầng 1 (Trệt)' : `Tầng ${level}`)
  }),
)

const selectedBasementOption = computed(() =>
  props.basementList?.find(option => option.count === 1 && option.percent)
    || props.basementList?.find(option => option.count > 0 && option.percent)
)

// Đồng bộ watchers
watch(calcLandArea, (val) => emit('update:landArea', Number(val) || 0))
watch(calcFloors, (val) => emit('update:floors', Math.max(0, Number(val) || 0)))
watch(selectedFloorCount, (value) => {
  const count = Math.max(1, Math.min(5, Number(value) || 1))
  if (count !== value) selectedFloorCount.value = count
  calcFloors.value = count
}, { immediate: true })

watch(() => props.landArea, (value) => {
  if (value && value !== calcLandArea.value) calcLandArea.value = value
})
watch(() => props.vatPercent, (value) => {
  const parsed = Number(value)
  if (value !== undefined && Number.isFinite(parsed)) {
    vatPercent.value = Math.max(0, parsed)
  }
})
watch(() => props.vatEnabledDefault, (value) => {
  if (value !== undefined) isVatEnabled.value = value
})
watch(() => props.floors, (value) => {
  if (value && value !== selectedFloorCount.value) {
    selectedFloorCount.value = Math.max(1, Math.min(5, Number(value) || 1))
  }
})

watch(() => props.buildingTypeList, (list) => {
  if (list && list.length && !list.some(b => (b.id || b.name) === selectedBuildingType.value)) {
    selectedBuildingType.value = list[0]?.id || list[0]?.name || ''
  }
}, { immediate: true })

watch(() => props.foundationList, (list) => {
  if (list && list.length && !list.some(option => option.percent === calcFoundation.value)) {
    calcFoundation.value = list[0]?.percent ?? 50
  }
}, { immediate: true })

watch(() => props.roofList, (list) => {
  if (list && list.length && !list.some(option => option.percent === calcRoof.value)) {
    calcRoof.value = list[0]?.percent ?? 50
  }
}, { immediate: true })

watch(() => props.packageList, (list) => {
  if (list && list.length && !list.some(option => option.price === calcSelectedPrice.value)) {
    calcSelectedPrice.value = list[0]?.price ?? 0
  }
}, { immediate: true })

// 8 BƯỚC TÍNH DIỆN TÍCH QUY ĐỔI CHI TIẾT (THEO BẢNG XHOME)
const selectedBuildingTypeObj = computed(() => {
  return props.buildingTypeList?.find(b => (b.id || b.name) === selectedBuildingType.value)
})

const selectedBuildingTypeName = computed(() => {
  return selectedBuildingTypeObj.value?.name || (selectedBuildingType.value === 'villa' ? 'Biệt thự' : 'Nhà phố')
})

const selectedBuildingTypePrice = computed(() => {
  return selectedBuildingTypeObj.value?.unit_price ?? 5500000
})

const effectiveUnitPrice = computed(() => {
  return selectedBuildingTypePrice.value + (Number(calcSelectedPrice.value) || 0)
})

const breakdownRows = computed(() => {
  const base = Math.max(1, Number(calcLandArea.value) || 0)
  const rows: Array<{ name: string; real_area: number; factor: number; converted_area: number }> = []

  // 1. Móng
  const foundOpt = props.foundationList?.find(f => f.percent === calcFoundation.value)
  const foundName = foundOpt ? foundOpt.name : 'Móng'
  const fPercent = Number(calcFoundation.value) || 50
  rows.push({
    name: `${foundName} (chưa gồm cọc)`,
    real_area: base,
    factor: fPercent,
    converted_area: Math.round(base * (fPercent / 100) * 10) / 10,
  })

  // Số tầng được tính lũy kế từ tầng 1 đến tầng đã chọn, mỗi tầng đúng một lần.
  selectedFloorNames.value.forEach((floorName) => {
    rows.push({
      name: floorName,
      real_area: base,
      factor: 100,
      converted_area: base,
    })
  })

  // Tầng hầm chỉ được tính khi khách hàng bật lựa chọn.
  if (basementEnabled.value) {
    const basementPercent = Number(selectedBasementOption.value?.percent) || 150
    rows.push({
      name: selectedBasementOption.value?.name || 'Tầng hầm',
      real_area: base,
      factor: basementPercent,
      converted_area: Math.round(base * (basementPercent / 100) * 10) / 10,
    })
  }

  // 4. Gác lửng (nếu có)
  const mezPercent = Number(calcMezzanine.value) || 0
  if (mezPercent > 0) {
    const mezOpt = props.mezzanineList?.find(m => m.percent === mezPercent)
    rows.push({
      name: mezOpt?.name || 'Gác lửng',
      real_area: base,
      factor: mezPercent,
      converted_area: Math.round(base * (mezPercent / 100) * 10) / 10,
    })
  }

  // 5. Mái
  const roofPercent = Number(calcRoof.value) || 50
  if (roofPercent > 0) {
    const roofOpt = props.roofList?.find(r => r.percent === roofPercent)
    rows.push({
      name: roofOpt?.name || 'Mái bê tông cốt thép',
      real_area: base,
      factor: roofPercent,
      converted_area: Math.round(base * (roofPercent / 100) * 10) / 10,
    })
  }

  // 6. Sân trước / sân sau (nếu có)
  const yardPercent = Number(calcYard.value) || 0
  if (yardPercent > 0) {
    const yardOpt = props.yardList?.find(y => y.percent === yardPercent)
    rows.push({
      name: yardOpt?.name || 'Sân trước và sân sau',
      real_area: base,
      factor: yardPercent,
      converted_area: Math.round(base * (yardPercent / 100) * 10) / 10,
    })
  }

  return rows
})

const totalConvertedArea = computed(() => {
  return Math.round(breakdownRows.value.reduce((sum, r) => sum + r.converted_area, 0) * 10) / 10
})

const totalEstimatedCost = computed(() => {
  return Math.round(totalConvertedArea.value * effectiveUnitPrice.value)
})

const grandTotalWithVat = computed(() => {
  const base = Number(totalEstimatedCost.value) || 0
  const vatRate = Math.max(0, Number(vatPercent.value) || 0) / 100
  return isVatEnabled.value ? base + vatAmount.value : base
})
const vatAmount = computed(() => {
  const base = Number(totalEstimatedCost.value) || 0
  const vatRate = Math.max(0, Number(vatPercent.value) || 0) / 100
  return Math.round(base * vatRate)
})

watch(totalEstimatedCost, (val) => emit('update:totalCost', Number(val) || 0))
onMounted(() => emit('update:totalCost', Number(totalEstimatedCost.value) || 0))

const ctaButtonText = computed(() => {
  const custom = props.content?.cta_label || props.quotationConfig?.cta_text
  if (!custom || /^(cta\s*button\s*text|cta_text|cta_button_text)$/i.test(custom.trim())) {
    return 'Liên hệ tư vấn & Nhận báo giá'
  }
  return custom
})

async function handleCtaClick() {
  const selectedPkg = props.packageList?.find(p => p.price === calcSelectedPrice.value)
  const selectedFound = props.foundationList?.find(f => f.percent === calcFoundation.value)
  const selectedRoof = props.roofList?.find(r => r.percent === calcRoof.value)
  const selectedMez = props.mezzanineList?.find(m => m.percent === calcMezzanine.value)
  const selectedY = props.yardList?.find(y => y.percent === calcYard.value)
  const enteredBasementDepth = Number(basementDepth.value)

  emit('request-quote', {
    landArea: calcLandArea.value,
    floors: calcFloors.value,
    selectedFloors: selectedFloorNames.value,
    buildingType: selectedBuildingType.value,
    buildingTypeName: selectedBuildingTypeName.value,
    designStyle: designStyleOptions.find(option => option.value === designStyle.value)?.label || 'Hiện đại',
    selectedPackageName: selectedPkg?.name || 'Gói tiêu chuẩn',
    selectedPrice: calcSelectedPrice.value,
    unitPrice: effectiveUnitPrice.value,
    mezzanineName: selectedMez?.name || (calcMezzanine.value ? `${calcMezzanine.value}%` : 'Không có'),
    basementName: basementEnabled.value ? selectedBasementOption.value?.name || 'Tầng hầm' : 'Không có',
    basementDepth: basementEnabled.value && Number.isFinite(enteredBasementDepth) && enteredBasementDepth > 0
      ? enteredBasementDepth
      : null,
    foundationName: selectedFound?.name || `${calcFoundation.value}%`,
    roofName: selectedRoof?.name || `${calcRoof.value}%`,
    yardName: selectedY?.name || (calcYard.value ? `${calcYard.value}%` : 'Không có'),
    convertedArea: totalConvertedArea.value,
    totalCost: totalEstimatedCost.value,
  })

  await navigateTo('/lien-he')
}
</script>

<style scoped>
.quote-section {
  margin-top: 24px;
  padding: clamp(20px, 3vw, 32px);
  border: 1px solid rgba(214, 179, 106, 0.4);
  background: #121212;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 20px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: 22px;
  font-style: italic;
  font-weight: 700;
  padding-right: 16px;
  border-right: 1px solid #5b4b28;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(18px, 2vw, 24px);
  font-weight: 600;
  margin: 0;
}

.quote-intro-eyebrow {
  margin: -8px 0 8px 34px;
  color: #d6b36a;
  font-size: 11px;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.quote-intro-description {
  max-width: 760px;
  margin: 0 0 20px 34px;
  color: #b7bac2;
  line-height: 1.65;
}

.quote-project-layout {
  display: grid;
  grid-template-columns: minmax(0, 3fr) minmax(260px, 2fr);
  gap: 24px;
  align-items: stretch;
  min-height: 0;
}

.quote-project-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 20px;
  row-gap: 18px;
  min-width: 0;
}

.quote-project-fields .quote-calc-field:nth-child(odd) {
  padding-right: 18px;
  border-right: 1px solid rgba(214, 179, 106, 0.18);
}

.quote-calc-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.quote-calc-field label {
  color: #f0ede6;
  font-size: 14px;
  font-weight: 600;
}

.quote-calc-field input {
  width: 100%;
  height: 42px;
  background: #181818;
  color: #ffffff;
  border: 1px solid #3c3c3c;
  border-radius: 0;
  padding: 0 12px;
  font: inherit;
  font-size: 15px;
  outline: none;
  transition: border-color .2s;
}

.quote-calc-field input:focus {
  border-color: #d6b36a;
}

.quote-check-row {
  grid-column: 1 / -1;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-top: 6px;
  padding-top: 16px;
  border-top: 1px solid rgba(214, 179, 106, 0.2);
}

.quote-check-card {
  min-width: 0;
  display: flex;
  align-items: stretch;
  justify-content: flex-start;
  padding: 14px 12px;
  background: rgba(255, 255, 255, 0.02);
  border: 1px solid rgba(214, 179, 106, 0.18);
}

.quote-check-card--selector {
  flex-direction: row;
  align-items: center;
  gap: 10px;
}

.quote-check-card--selector > label {
  flex: 1;
}

.quote-check-card--selector > .custom-select {
  flex: 2;
}

.quote-check-card--stacked {
  align-items: stretch;
  justify-content: flex-start;
}

.quote-check-card--stacked > .quote-check-stack {
  flex-direction: row;
}

.quote-check-stack > .quote-checkbox-field {
  flex: 1;
  width: auto;
  min-width: 0;
}

.quote-check-stack > .quote-basement-control {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.quote-check-stack > .quote-basement-control.is-enabled {
  flex: 2;
}

.quote-basement-control > .quote-checkbox-field {
  flex: 0 0 auto;
  width: auto;
  min-width: 0;
}

.quote-check-stack {
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: 100%;
}

.quote-basement-control > .quote-basement-depth {
  flex: 1 1 80px;
  min-width: 0;
}

.quote-basement-depth__field {
  display: flex;
  align-items: center;
  gap: 8px;
}

.quote-basement-depth__field input {
  flex: 1;
  width: auto;
  min-width: 0;
}

.quote-basement-depth__unit {
  color: #b7bac2;
  font-size: 14px;
}

.quote-checkbox-field {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  color: #f0ede6;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.quote-checkbox-field input {
  appearance: none;
  width: 18px;
  height: 18px;
  margin: 0;
  border: 1px solid #626262;
  background: #181818;
  border-radius: 3px;
  cursor: pointer;
  position: relative;
}

.quote-checkbox-field input:checked {
  border-color: #d6b36a;
  background: #d6b36a;
  box-shadow: inset 0 0 0 3px #181818;
}

.quote-floor-count-label {
  color: #f0ede6;
  font-size: 14px;
  font-weight: 600;
}

.quote-summary-panel {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 18px;
  min-width: 0;
  padding: 20px 18px;
  background: linear-gradient(180deg, rgba(214, 179, 106, 0.08), rgba(255, 255, 255, 0.02));
  border: 1px solid rgba(214, 179, 106, 0.28);
}

.quote-summary-panel__top,
.quote-summary-panel__meta,
.quote-summary-panel__total {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.quote-summary-panel__eyebrow,
.quote-summary-panel__meta,
.quote-summary-panel__total {
  color: #d7dae2;
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: .08em;
}

.quote-summary-panel__total {
  flex-wrap: wrap;
}

.quote-summary-panel__value,
.quote-summary-panel__total strong {
  font-family: var(--font-serif, serif);
  font-size: clamp(28px, 3vw, 38px);
  font-weight: 700;
  color: #d6b36a;
  letter-spacing: .02em;
}

.quote-summary-cta {
  width: 100%;
  justify-content: center;
  margin-top: auto;
  padding: 0 16px;
}

.quote-vat-field {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #f0ede6;
  font-size: 14px;
  font-weight: 600;
}

.quote-vat-field input {
  width: 18px;
  height: 18px;
  margin: 0;
  accent-color: #d6b36a;
}

.quote-vat-field__amount {
  margin-left: auto;
  color: #d6b36a;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.quote-floor-selector {
  min-width: 0;
  margin: 0;
  padding: 0 0 0 28px;
  border: 0;
  border-left: 1px solid #332d20;
}

.quote-floor-selector legend {
  margin-bottom: 14px;
  color: #f0ede6;
  font-size: 15px;
  font-weight: 600;
}

.quote-floor-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 16px;
}

.quote-floor-mobile {
  display: none;
}

.quote-floor-mobile-selectors {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.quote-floor-mobile-field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 8px;
}

.quote-floor-mobile-field label {
  color: #f0ede6;
  font-size: 14px;
  font-weight: 600;
}

.quote-floor-column {
  display: grid;
  align-content: start;
  row-gap: 14px;
}

.quote-floor-option {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #e8e5de;
  font-size: 15px;
  line-height: 1.4;
  cursor: pointer;
}

.quote-floor-option input {
  appearance: none;
  flex: 0 0 18px;
  width: 18px;
  height: 18px;
  margin: 0;
  border: 1px solid #626262;
  background: #181818;
  cursor: pointer;
  border-radius: 2px;
}

.quote-floor-option input:checked {
  border-color: #d6b36a;
  background: #d6b36a;
  box-shadow: inset 0 0 0 3px #181818;
}

.quote-floor-empty {
  grid-column: 1 / -1;
  color: #898989;
  font-size: 13px;
}

/* BẢNG DỰ TOÁN THEO PHONG CÁCH XHOME */
.table-container {
  overflow-x: auto;
  margin-top: 16px;
}

.mobile-breakdown-list,
.mobile-total-area {
  display: none;
}

.xhome-style-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.xhome-style-table th {
  padding: 14px 18px;
  color: #b7bac2;
  font-weight: 600;
  font-size: 12px;
  letter-spacing: .08em;
  text-transform: uppercase;
  border-bottom: 1px solid #3d331f;
  background: rgba(255, 255, 255, 0.02);
}

.xhome-style-table td {
  padding: 14px 18px;
  color: #e8e5de;
  border-bottom: 1px solid #222222;
}

.table-row:hover td {
  background: rgba(214, 179, 106, 0.04);
}

.text-left { text-align: left; }
.text-right { text-align: right; }
.font-medium { font-weight: 500; }
.text-gold { color: #d6b36a !important; font-weight: 600; }

.total-area-row td {
  padding: 18px;
  font-size: 16px;
  font-weight: 700;
  color: #ffffff;
  border-top: 1px solid #5b4b28;
  border-bottom: 2px solid #d6b36a;
  background: rgba(214, 179, 106, 0.08);
}

.total-area-row .total-value {
  font-size: 18px;
}

/* BANNER DỰ TOÁN NGÂN SÁCH */
.budget-summary-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
  margin-top: 24px;
  padding: 20px 24px;
  background: #181818;
  border: 1px solid #3d331f;
  border-left: 4px solid #d6b36a;
}

.budget-formula-wrap {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.formula-label {
  color: #a9a9a9;
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: .05em;
}

.formula-math {
  color: #ffffff;
  font-size: 17px;
}

.budget-total-amount {
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: clamp(24px, 3.5vw, 34px);
  font-weight: 700;
  letter-spacing: .02em;
}

.currency-unit {
  font-size: 18px;
  font-weight: 400;
  color: #d6b36a;
}

.budget-note {
  margin-top: 14px;
  color: #8c909a;
  font-size: 13px;
  line-height: 1.6;
  font-style: italic;
}

.quote-cta-wrapper {
  margin-top: 28px;
  display: flex;
  justify-content: center;
}

.quote-calc-cta {
  min-height: 44px;
  padding: 0 32px;
  background: #d6b36a;
  color: #121212;
  font-weight: 700;
  font-size: 14px;
  letter-spacing: .04em;
  text-transform: uppercase;
  border: none;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  transition: all .2s;
}

.cta-arrow-icon {
  flex-shrink: 0;
  transition: transform .2s ease;
}

.quote-calc-cta:hover {
  background: #e2b629;
  transform: translateY(-1px);
}

.quote-calc-cta:hover .cta-arrow-icon {
  transform: translate(2px, -2px);
}

@media (min-width: 1101px) {
  .quote-check-row.has-basement {
    grid-template-columns: minmax(0, 0.75fr) minmax(0, 1.25fr);
  }
}

@media (min-width: 861px) and (max-width: 1100px) {
  .quote-check-row {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 860px) {
  .quote-project-layout {
    grid-template-columns: 1fr;
  }

  .quote-project-fields .quote-calc-field:nth-child(odd) {
    padding-right: 0;
    border-right: none;
  }

  .quote-project-fields {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .quote-check-row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .quote-check-card--stacked > .quote-check-stack {
    display: grid;
    grid-template-columns: 1fr;
    align-items: start;
  }

  .quote-check-stack > .quote-basement-control {
    width: 100%;
  }

  .quote-summary-panel {
    min-height: 0;
  }
}

@media (max-width: 580px) {
  .quote-section {
    padding: 16px;
  }

  .section-title {
    gap: 8px;
  }

  .section-number {
    font-size: 18px;
    padding-right: 8px;
  }

  .quote-project-fields {
    grid-template-columns: 1fr;
    row-gap: 16px;
  }

  .quote-check-row {
    grid-template-columns: 1fr;
  }

  .quote-summary-panel__top,
  .quote-summary-panel__meta,
  .quote-summary-panel__total {
    flex-direction: column;
    align-items: flex-start;
  }

  .budget-summary-banner {
    flex-direction: column;
    align-items: flex-start;
  }

  .budget-total-amount {
    font-size: 26px;
  }
}

@media (max-width: 639.98px) {
  .quote-summary-panel {
    position: sticky;
    z-index: 20;
    right: 0;
    bottom: 0;
    left: 0;
    align-self: start;
    box-sizing: border-box;
    gap: 0;
    height: 80px;
    overflow: hidden;
    padding: 8px 16px;
    background: #181818;
    box-shadow: 0 -8px 18px rgba(0, 0, 0, 0.24);
    transition: height 250ms ease, gap 250ms ease, padding 250ms ease;
  }

  .quote-summary-panel__top {
    min-height: 60px;
    flex-direction: row;
    align-items: center;
    gap: 8px;
  }

  .quote-summary-panel__value {
    font-size: clamp(20px, 5vw, 26px);
    text-align: right;
    white-space: nowrap;
  }

  .quote-summary-panel__meta,
  .quote-vat-field,
  .quote-summary-panel__total,
  .quote-summary-cta {
    display: none;
    visibility: hidden;
    opacity: 0;
    transition: opacity 180ms ease, visibility 0s linear 250ms;
  }

  .quote-summary-panel.is-expanded {
    gap: 14px;
    height: fit-content;
    padding: 16px;
    overflow-y: auto;
  }

  .quote-summary-panel.is-expanded .quote-summary-panel__meta,
  .quote-summary-panel.is-expanded .quote-vat-field,
  .quote-summary-panel.is-expanded .quote-summary-panel__total,
  .quote-summary-panel.is-expanded .quote-summary-cta {
    display: flex;
    visibility: visible;
    opacity: 1;
    transition-delay: 0s;
  }

  .quote-summary-panel.is-expanded .quote-summary-cta {
    display: inline-flex;
  }

  .quote-floor-options {
    display: flex;
    flex-direction: column;
    width: 100%;
  }

  .quote-floor-options--desktop {
    display: none;
  }

  .quote-floor-options--mobile {
    display: grid;
  }

  .quote-floor-mobile {
    display: block;
  }

  .quote-breakdown-section {
    padding: 18px 16px;
  }

  .quote-breakdown-section .section-title {
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 16px;
  }

  .quote-breakdown-section .section-number {
    padding-right: 10px;
    font-size: 18px;
  }

  .quote-breakdown-section .section-title h2 {
    max-width: 260px;
    font-size: clamp(17px, 5vw, 20px);
    line-height: 1.3;
  }

  .quote-breakdown-section .table-container {
    overflow: hidden;
    margin-top: 12px;
  }

  .quote-breakdown-section .xhome-style-table {
    display: none;
  }

  .mobile-breakdown-list {
    display: grid;
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .mobile-breakdown-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 14px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  }

  .mobile-breakdown-row__details {
    display: grid;
    min-width: 0;
    gap: 4px;
  }

  .mobile-breakdown-row__heading {
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 6px;
    min-width: 0;
  }

  .mobile-breakdown-row__name {
    min-width: 0;
    color: #ffffff;
    font-size: 15px;
    font-weight: 600;
    line-height: 1.4;
    overflow-wrap: break-word;
  }

  .mobile-breakdown-row__factor {
    flex: 0 0 auto;
    padding: 1px 6px;
    border: 1px solid rgba(214, 179, 106, 0.28);
    border-radius: 999px;
    background: rgba(214, 179, 106, 0.15);
    color: #f0d99f;
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    line-height: 1.5;
    white-space: nowrap;
  }

  .mobile-breakdown-row__formula {
    color: #c9c9c9;
    font-size: 13px;
    line-height: 1.4;
    white-space: nowrap;
  }

  .mobile-breakdown-row__converted {
    color: #d6b36a;
    font-size: 16px;
    font-variant-numeric: tabular-nums;
    font-weight: 700;
    text-align: right;
    white-space: nowrap;
  }

  .mobile-total-area {
    display: grid;
    justify-items: start;
    gap: 4px;
    margin-top: 14px;
    padding: 14px 12px;
    border-left: 3px solid #d6b36a;
    background: rgba(214, 179, 106, 0.1);
  }

  .mobile-total-area__label {
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.4;
  }

  .mobile-total-area__value {
    color: #d6b36a;
    font-size: clamp(24px, 7vw, 30px);
    font-variant-numeric: tabular-nums;
    font-weight: 700;
    white-space: nowrap;
  }

  .budget-summary-banner {
    gap: 8px;
    margin-top: 16px;
    padding: 14px 12px;
  }

  .budget-formula-wrap {
    min-width: 0;
    gap: 3px;
  }

  .formula-label {
    font-size: 12px;
  }

  .formula-math {
    font-size: clamp(12px, 3.8vw, 15px);
    white-space: nowrap;
  }

  .budget-total-amount {
    max-width: 100%;
    font-size: clamp(24px, 7vw, 32px);
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
    white-space: nowrap;
  }

  .currency-unit {
    font-size: 16px;
  }

  .quote-check-card.quote-check-card--selector, .quote-check-card.quote-check-card--stacked {
    margin: 0;
  }
}
</style>
