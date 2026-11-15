<template>
  <section class="quote-section quote-calc-section" aria-labelledby="calc-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">01</span>
      <h2 id="calc-section-title">Thông tin dự án & Các thông số tính toán</h2>
    </div>
    <p v-if="intro?.eyebrow" class="quote-intro-eyebrow">{{ intro.eyebrow }}</p>
    <p v-if="intro?.description" class="quote-intro-description">{{ intro.description }}</p>

    <div class="quote-project-layout">
      <div class="quote-project-fields">
        <!-- 1. Diện tích xây dựng -->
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

        <!-- 2. Loại hình công trình -->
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

        <!-- 3. Gói dịch vụ -->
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

        <!-- 5. Gác lửng có không? -->
        <div class="quote-calc-field">
          <label for="quote-mezzanine">5. Gác lửng</label>
          <CustomSelect
            id="quote-mezzanine"
            size="compact"
            :model-value="String(calcMezzanine)"
            :options="mezzanineOptions"
            @update:model-value="calcMezzanine = Number($event)"
          />
        </div>

        <!-- 6. Móng nhà -->
        <div class="quote-calc-field">
          <label for="quote-foundation">6. Móng nhà</label>
          <CustomSelect
            id="quote-foundation"
            size="compact"
            :model-value="String(calcFoundation)"
            :options="foundationOptions"
            :disabled="!foundationList?.length"
            @update:model-value="calcFoundation = Number($event)"
          />
        </div>

        <!-- 7. Mái nhà -->
        <div class="quote-calc-field">
          <label for="quote-roof">7. Mái nhà</label>
          <CustomSelect
            id="quote-roof"
            size="compact"
            :model-value="String(calcRoof)"
            :options="roofOptions"
            :disabled="!roofList?.length"
            @update:model-value="calcRoof = Number($event)"
          />
        </div>

        <!-- 8. Sân trước / sau -->
        <div class="quote-calc-field">
          <label for="quote-yard">8. Sân trước / Sân sau</label>
          <CustomSelect
            id="quote-yard"
            size="compact"
            :model-value="String(calcYard)"
            :options="yardOptions"
            @update:model-value="calcYard = Number($event)"
          />
        </div>

        <!-- Phong cách thiết kế (bổ trợ) -->
        <div class="quote-calc-field">
          <label for="quote-design-style">Phong cách thiết kế</label>
          <CustomSelect
            id="quote-design-style"
            size="compact"
            :model-value="designStyle"
            :options="designStyleOptions"
            @update:model-value="designStyle = $event"
          />
        </div>
      </div>

      <!-- 4. Số tầng -->
      <fieldset class="quote-floor-selector">
        <legend>4. Chọn các tầng xây dựng</legend>
        <div class="quote-floor-mobile">
          <div class="quote-floor-mobile-selectors">
            <div class="quote-floor-mobile-field">
              <label for="quote-floor-mobile-level">Tầng</label>
              <CustomSelect
                id="quote-floor-mobile-level"
                size="compact"
                :model-value="mobileFloorSelection"
                :options="mobileFloorSelectOptions"
                :disabled="!mobileFloorOptions.length"
                @update:model-value="updateMobileFloorSelection"
              />
            </div>
            <div class="quote-floor-mobile-field">
              <label for="quote-floor-mobile-roof">Nóc</label>
              <CustomSelect
                id="quote-floor-mobile-roof"
                size="compact"
                :model-value="mobileRoofSelection"
                :options="mobileRoofSelectOptions"
                :disabled="!mobileRoofOptions.length"
                @update:model-value="updateMobileRoofSelection"
              />
            </div>
          </div>
          <div class="quote-floor-options quote-floor-options--mobile">
            <div v-for="(column, index) in mobileFloorColumns" :key="index" class="quote-floor-column">
              <label v-for="floor in column" :key="floor.id || floor.value" class="quote-floor-option">
                <input v-model="selectedFloorIds" type="checkbox" :value="getFloorSelectionId(floor)">
                <span>{{ floor.name }}</span>
              </label>
            </div>
            <p v-if="!floorList?.length" class="quote-floor-empty">Chưa có dữ liệu tầng.</p>
          </div>
        </div>
        <div class="quote-floor-options quote-floor-options--desktop">
          <div v-for="(column, index) in floorColumns" :key="index" class="quote-floor-column">
            <label v-for="floor in column" :key="floor.id || floor.value" class="quote-floor-option">
              <input v-model="selectedFloorIds" type="checkbox" :value="getFloorSelectionId(floor)">
              <span>{{ floor.name }}</span>
            </label>
          </div>
          <p v-if="!floorList?.length" class="quote-floor-empty">Chưa có dữ liệu tầng.</p>
        </div>
      </fieldset>
    </div>
  </section>

  <!-- BẢNG DỰ TOÁN CHI TIẾT & DIỆN TÍCH QUY ĐỔI (THEO MẪU XHOME) -->
  <section class="quote-section quote-breakdown-section" aria-labelledby="breakdown-section-title">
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

    <!-- KHUNG TÍNH DỰ TOÁN NGÂN SÁCH -->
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

    <!-- <div class="quote-cta-wrapper">
      <button type="button" class="quote-calc-cta" @click="handleCtaClick">
        <span>{{ ctaButtonText }}</span>
        <svg class="cta-arrow-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="7" y1="17" x2="17" y2="7" />
          <polyline points="7 7 17 7 17 17" />
        </svg>
      </button>
    </div> -->
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import CustomSelect from '~/components/common/CustomSelect.vue'
import { formatArea, formatNumber } from '~/utils/formatters'

interface BuildingTypeOption {
  id?: string
  name: string
  unit_price: number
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
  heightList?: HeightOption[]
  roofList?: PercentageOption[]
  yardList?: PercentageOption[]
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
const calcFoundation = ref(50)
const calcFloors = ref<number>(props.floors || 0)
const calcRoof = ref(50)
const calcMezzanine = ref(0)
const calcYard = ref(0)
const calcSelectedPrice = ref(0)
const selectedBuildingType = ref('townhouse')
const selectedFloorIds = ref<string[]>([])
const designStyle = ref('neo-classical')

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

const mezzanineOptions = computed(() => {
  if (props.mezzanineList && props.mezzanineList.length) {
    return props.mezzanineList.map(m => ({
      value: String(m.percent),
      label: m.percent > 0 ? `${m.name} (${m.percent}%)` : m.name,
    }))
  }
  return [
    { value: '0', label: 'Không có gác lửng (0%)' },
    { value: '50', label: 'Có gác lửng (50% diện tích)' },
    { value: '65', label: 'Có gác lửng (65% diện tích)' },
  ]
})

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

const floorColumns = computed(() => {
  const list = props.floorList || []
  const midpoint = Math.ceil(list.length / 2)
  return [list.slice(0, midpoint), list.slice(midpoint)]
})

const mobileSelectorFloorIds = ['flr_2', 'flr_4', 'flr_5', 'flr_6', 'flr_7']
const mobileSelectorRoofIds = ['flr_8', 'flr_9']
const mobileSelectorIds = [...mobileSelectorFloorIds, ...mobileSelectorRoofIds]

function getFloorSelectionId(floor: FloorOption): string {
  return floor.id || String(floor.value)
}

const mobileFloorColumns = computed(() =>
  floorColumns.value.map(column => column.filter(floor => !mobileSelectorIds.includes(getFloorSelectionId(floor)))),
)

function makeFloorOptions(ids: string[]): SelectOption[] {
  const floorsById = new Map<string, FloorOption>()
  floorColumns.value.flat().forEach((floor) => {
    if (floor.id) floorsById.set(floor.id, floor)
  })

  return ids
    .flatMap((id) => {
      const floor = floorsById.get(id)
      if (!floor?.id) return []
      return [{ value: floor.id, label: floor.name }]
    })
}

const mobileFloorOptions = computed(() => makeFloorOptions(mobileSelectorFloorIds))
const mobileRoofOptions = computed(() => makeFloorOptions(mobileSelectorRoofIds))
const mobileFloorSelectOptions = computed(() => [{ value: '', label: 'Chọn tầng' }, ...mobileFloorOptions.value])
const mobileRoofSelectOptions = computed(() => [{ value: '', label: 'Chọn nóc' }, ...mobileRoofOptions.value])

function getMobileFloorSelection(options: SelectOption[]): string {
  const selectedValues = options
    .filter(option => selectedFloorIds.value.includes(option.value))

  return selectedValues[selectedValues.length - 1]?.value || ''
}

const mobileFloorSelection = computed(() => getMobileFloorSelection(mobileFloorOptions.value))
const mobileRoofSelection = computed(() => getMobileFloorSelection(mobileRoofOptions.value))

function updateMobileFloorGroupSelection(value: string, options: SelectOption[]) {
  const groupValues = options.map(option => option.value)

  if (!value) {
    selectedFloorIds.value = selectedFloorIds.value.filter(floorId => !groupValues.includes(floorId))
    return
  }

  const selectedIndex = groupValues.indexOf(value)
  if (selectedIndex < 0) return

  const selectedGroupValues = groupValues.slice(0, selectedIndex + 1)

  selectedFloorIds.value = [
    ...selectedFloorIds.value.filter(floorId => !groupValues.includes(floorId)),
    ...selectedGroupValues,
  ]
}

function updateMobileFloorSelection(value: string) {
  updateMobileFloorGroupSelection(value, mobileFloorOptions.value)
}

function updateMobileRoofSelection(value: string) {
  const roofValues = mobileRoofOptions.value.map(option => option.value)

  if (value && !roofValues.includes(value)) return

  selectedFloorIds.value = [
    ...selectedFloorIds.value.filter(floorId => !roofValues.includes(floorId)),
    ...(value ? [value] : []),
  ]
}

// Đồng bộ watchers
watch(calcLandArea, (val) => emit('update:landArea', Number(val) || 0))
watch(calcFloors, (val) => emit('update:floors', Math.max(0, Number(val) || 0)))
watch(selectedFloorIds, values => {
  calcFloors.value = values.length
}, { deep: true, immediate: true })

watch(() => props.landArea, (value) => {
  if (value && value !== calcLandArea.value) calcLandArea.value = value
})
watch(() => props.floors, (value) => {
  if (value && value !== calcFloors.value) calcFloors.value = value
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

watch(() => props.floorList, (list) => {
  if (list && list.length && !selectedFloorIds.value.length) {
    selectedFloorIds.value = list.slice(0, 2).map(getFloorSelectionId)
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

  // 2. Sàn trệt (luôn có)
  rows.push({
    name: 'Sàn trệt',
    real_area: base,
    factor: 100,
    converted_area: base,
  })

  // 3. Các lầu đã chọn (từ checkbox)
  const floorsList = props.floorList || []
  const activeFloors = floorsList.filter(f => selectedFloorIds.value.includes(getFloorSelectionId(f)))
  activeFloors.forEach((fl) => {
    // Tránh trùng nếu floor có tên trệt
    if (!fl.name.toLowerCase().includes('trệt')) {
      rows.push({
        name: fl.name,
        real_area: base,
        factor: 100,
        converted_area: base,
      })
    }
  })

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

watch(totalEstimatedCost, (val) => emit('update:totalCost', Number(val) || 0))
onMounted(() => emit('update:totalCost', Number(totalEstimatedCost.value) || 0))

const ctaButtonText = computed(() => {
  const custom = props.content?.cta_label || props.quotationConfig?.cta_text
  if (!custom || /^(cta\s*button\s*text|cta_text|cta_button_text)$/i.test(custom.trim())) {
    return 'Liên hệ tư vấn & Nhận báo giá'
  }
  return custom
})

function handleCtaClick() {
  const selectedPkg = props.packageList?.find(p => p.price === calcSelectedPrice.value)
  const selectedFound = props.foundationList?.find(f => f.percent === calcFoundation.value)
  const selectedRoof = props.roofList?.find(r => r.percent === calcRoof.value)
  const selectedMez = props.mezzanineList?.find(m => m.percent === calcMezzanine.value)
  const selectedY = props.yardList?.find(y => y.percent === calcYard.value)

  emit('request-quote', {
    landArea: calcLandArea.value,
    floors: calcFloors.value,
    selectedFloors: (props.floorList || [])
      .filter(floor => selectedFloorIds.value.includes(getFloorSelectionId(floor)))
      .map(floor => floor.name),
    buildingType: selectedBuildingType.value,
    buildingTypeName: selectedBuildingTypeName.value,
    designStyle: designStyleOptions.find(option => option.value === designStyle.value)?.label || 'Hiện đại',
    selectedPackageName: selectedPkg?.name || 'Gói tiêu chuẩn',
    selectedPrice: calcSelectedPrice.value,
    unitPrice: effectiveUnitPrice.value,
    mezzanineName: selectedMez?.name || (calcMezzanine.value ? `${calcMezzanine.value}%` : 'Không có'),
    foundationName: selectedFound?.name || `${calcFoundation.value}%`,
    roofName: selectedRoof?.name || `${calcRoof.value}%`,
    yardName: selectedY?.name || (calcYard.value ? `${calcYard.value}%` : 'Không có'),
    convertedArea: totalConvertedArea.value,
    totalCost: totalEstimatedCost.value,
  })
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
  grid-template-columns: minmax(0, 2fr) minmax(260px, 1fr);
  gap: 32px;
}

.quote-project-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 28px;
  row-gap: 20px;
}

.quote-project-fields .quote-calc-field:nth-child(odd) {
  padding-right: 28px;
  border-right: 1px solid #2b2518;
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
  height: 40px;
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

@media (max-width: 860px) {
  .quote-project-layout {
    grid-template-columns: 1fr;
  }
  .quote-project-fields .quote-calc-field:nth-child(odd) {
    padding-right: 0;
    border-right: none;
  }
  .quote-project-fields {
    grid-template-columns: 1fr;
  }
  .quote-floor-selector {
    padding: 20px 0 0;
    border-top: 1px solid #332d20;
    border-left: 0;
  }
}

@media (max-width: 580px) {
  .budget-summary-banner {
    flex-direction: column;
    align-items: flex-start;
  }
  .budget-total-amount {
    font-size: 26px;
  }
}

@media (max-width: 639.98px) {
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
}
</style>
