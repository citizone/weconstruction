<template>
  <section class="quote-section quote-calc-section" aria-labelledby="calc-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">01</span>
      <h2 id="calc-section-title">Thông tin dự án</h2>
    </div>
    <p v-if="intro?.eyebrow" class="quote-intro-eyebrow">{{ intro.eyebrow }}</p>
    <p v-if="intro?.description" class="quote-intro-description">{{ intro.description }}</p>

    <div class="quote-project-layout">
      <div class="quote-project-fields">
        <div class="quote-calc-field">
          <label for="quote-land-area">Diện tích đất (m²)</label>
          <input
            id="quote-land-area"
            v-model.number="calcLandArea"
            type="number"
            min="1"
            max="50000"
            step="1"
            inputmode="numeric"
          >
        </div>
        <div class="quote-calc-field">
          <label for="quote-building-area">Diện tích xây dựng (m²)</label>
          <output id="quote-building-area" class="quote-calc-output">{{ formatArea(buildingFloorArea) }}</output>
        </div>
        <div class="quote-calc-field">
          <label for="quote-building-type">Loại công trình</label>
          <CustomSelect
            id="quote-building-type"
            size="compact"
            :model-value="buildingType"
            :options="buildingTypeOptions"
            @update:model-value="buildingType = $event"
          />
        </div>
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
        <div class="quote-calc-field">
          <label for="quote-land-location">Vị trí khu đất</label>
          <CustomSelect
            id="quote-land-location"
            size="compact"
            :model-value="landLocation"
            :options="landLocationOptions"
            @update:model-value="landLocation = $event"
          />
        </div>
        <div class="quote-calc-field">
          <label for="quote-land-access">Cách thức tiếp cận khu đất</label>
          <CustomSelect
            id="quote-land-access"
            size="compact"
            :model-value="landAccess"
            :options="landAccessOptions"
            @update:model-value="landAccess = $event"
          />
        </div>
        <div class="quote-calc-field">
          <label for="quote-electrical-package">Gói vật tư điện nước</label>
          <CustomSelect
            id="quote-electrical-package"
            size="compact"
            :model-value="electricalPackage"
            :options="electricalPackageOptions"
            @update:model-value="electricalPackage = $event"
          />
        </div>
        <div class="quote-calc-field">
          <label for="quote-construction-package">Gói vật tư thi công thô và công nhân</label>
          <CustomSelect
            id="quote-construction-package"
            size="compact"
            :model-value="String(calcSelectedPrice)"
            :options="packageOptions"
            :disabled="!packageList.length"
            @update:model-value="calcSelectedPrice = Number($event)"
          />
        </div>
      </div>

      <fieldset class="quote-floor-selector">
        <legend>Chọn số tầng</legend>
        <div class="quote-floor-options">
          <div v-for="(column, index) in floorColumns" :key="index" class="quote-floor-column">
            <label v-for="floor in column" :key="floor.id || floor.value" class="quote-floor-option">
              <input v-model="selectedFloorValues" type="checkbox" :value="floor.value">
              <span>{{ floor.name }}</span>
            </label>
          </div>
          <p v-if="!floorList.length" class="quote-floor-empty">Chưa có dữ liệu tầng.</p>
        </div>
        </fieldset>
    </div>

    <!-- <dl class="quote-result-grid" aria-live="polite">
      <div>
        <dt>Diện tích quy đổi</dt>
        <dd>{{ formatArea(totalConvertedArea) }}</dd>
      </div>
      <div>
        <dt>Đơn giá áp dụng</dt>
        <dd>{{ formatNumber(calcSelectedPrice) }} đ/m²</dd>
      </div>
      <div>
        <dt>Tổng dự toán tham khảo</dt>
        <dd>{{ formatNumber(totalEstimatedCost) }} đ</dd>
      </div>
    </dl> -->

    <!-- <p v-if="notice" class="quote-section-note">* {{ notice }}</p>
    <button v-if="content?.cta_label || quotationConfig?.cta_text" type="button" class="quote-calc-cta" @click="handleCtaClick">
      {{ content?.cta_label || quotationConfig?.cta_text }} <span aria-hidden="true">↗</span>
    </button> -->
  </section>

  <section class="quote-section quote-structure-section" aria-labelledby="structure-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">02</span>
      <h2 id="structure-section-title">Kết cấu</h2>
    </div>

    <div class="quote-structure-grid">
      <div class="quote-calc-field">
        <label for="quote-foundation">Móng</label>
        <CustomSelect
          id="quote-foundation"
          size="compact"
          :model-value="String(calcFoundation)"
          :options="foundationOptions"
          :disabled="!foundationList.length"
          @update:model-value="calcFoundation = Number($event)"
        />
      </div>
      <div class="quote-calc-field">
        <label for="quote-ground-height">Tầng 1 (Trệt)</label>
        <CustomSelect
          id="quote-ground-height"
          size="compact"
          :model-value="String(calcHeightExtraPercent)"
          :options="heightOptions"
          :disabled="!heightList.length"
          @update:model-value="calcHeightExtraPercent = Number($event)"
        />
      </div>
      <div class="quote-calc-field">
        <label for="quote-roof">Mái</label>
        <CustomSelect
          id="quote-roof"
          size="compact"
          :model-value="String(calcRoof)"
          :options="roofOptions"
          :disabled="!roofList.length"
          @update:model-value="calcRoof = Number($event)"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import CustomSelect from '~/components/common/CustomSelect.vue'
import { formatArea, formatNumber } from '~/utils/formatters'

interface PercentageOption {
  id?: string
  name: string
  percent: number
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
}

export interface EstimateSummaryData {
  landArea: number
  floors: number
  selectedFloors: string[]
  buildingType: string
  designStyle: string
  landLocation: string
  landAccess: string
  electricalPackage: string
  selectedPackageName: string
  selectedPrice: number
  convertedArea: number
  totalCost: number
}

const props = defineProps<{
  quotationConfig: { cta_text?: string }
  intro?: { eyebrow?: string; title?: string; description?: string }
  content?: { cta_label?: string; cta_url?: string }
  notice?: string
  foundationList: PercentageOption[]
  floorList: FloorOption[]
  heightList: HeightOption[]
  roofList: PercentageOption[]
  packageList: PackageOption[]
  landArea: number
  floors: number
}>()

type SelectOption = {
  value: string
  label: string
}

const emit = defineEmits<{
  (e: 'update:landArea', value: number): void
  (e: 'update:floors', value: number): void
  (e: 'request-quote', data: EstimateSummaryData): void
}>()

const calcLandArea = ref(props.landArea)
const calcFoundation = ref(0)
const calcFloors = ref(props.floors)
const calcHeightExtraPercent = ref(0)
const calcRoof = ref(0)
const calcSelectedPrice = ref(0)
const selectedFloorValues = ref<number[]>([])
const buildingType = ref('villa')
const designStyle = ref('neo-classical')
const landLocation = ref('main-road')
const landAccess = ref('large-truck')
const electricalPackage = ref('standard')

const buildingTypeOptions: SelectOption[] = [
  { value: 'villa', label: 'Biệt thự' },
  { value: 'townhouse', label: 'Nhà phố' },
  { value: 'apartment', label: 'Căn hộ' },
]
const designStyleOptions: SelectOption[] = [
  { value: 'neo-classical', label: 'Tân cổ điển' },
  { value: 'modern', label: 'Hiện đại' },
  { value: 'classic', label: 'Cổ điển' },
]
const landLocationOptions: SelectOption[] = [
  { value: 'main-road', label: 'Mặt tiền đường chính' },
  { value: 'alley', label: 'Trong hẻm' },
  { value: 'corner', label: 'Góc 2 mặt tiền' },
]
const landAccessOptions: SelectOption[] = [
  { value: 'large-truck', label: 'Đường xe tải lớn (> 5 tấn)' },
  { value: 'small-truck', label: 'Đường xe tải nhỏ (≤ 5 tấn)' },
  { value: 'limited', label: 'Đường nhỏ, hạn chế tiếp cận' },
]
const electricalPackageOptions: SelectOption[] = [
  { value: 'standard', label: 'Tiêu chuẩn' },
  { value: 'premium', label: 'Cao cấp' },
]

function makeSelectOptions<T>(
  items: readonly T[],
  getValue: (item: T) => number,
  getLabel: (item: T) => string,
): SelectOption[] {
  return items.length
    ? items.map(item => ({ value: String(getValue(item)), label: getLabel(item) }))
    : [{ value: '0', label: 'Chưa có dữ liệu' }]
}

const foundationOptions = computed(() =>
  makeSelectOptions(props.foundationList, option => option.percent, option => option.name),
)
const heightOptions = computed(() =>
  makeSelectOptions(props.heightList, option => option.extra_percent, option => option.name),
)
const roofOptions = computed(() =>
  makeSelectOptions(props.roofList, option => option.percent, option => `${option.name} (${option.percent}%)`),
)
const packageOptions = computed(() =>
  makeSelectOptions(props.packageList, option => option.price, option => option.name),
)
const floorColumns = computed(() => {
  const midpoint = Math.ceil(props.floorList.length / 2)
  return [
    props.floorList.slice(0, midpoint),
    props.floorList.slice(midpoint),
  ]
})

watch(calcLandArea, (val) => emit('update:landArea', Number(val) || 0))
watch(calcFloors, (val) => emit('update:floors', Math.max(0, Number(val) || 0)))
watch(selectedFloorValues, values => {
  calcFloors.value = values.length
}, { deep: true, immediate: true })

watch(() => props.landArea, (value) => {
  calcLandArea.value = value
})
watch(() => props.floors, (value) => {
  calcFloors.value = value
})

watch(() => props.foundationList, (list) => {
  if (!list.some(option => option.percent === calcFoundation.value)) {
    calcFoundation.value = list[0]?.percent ?? 0
  }
}, { immediate: true })
watch(() => props.floorList, (list) => {
  const validValues = new Set(list.map(option => option.value))
  selectedFloorValues.value = selectedFloorValues.value.filter(value => validValues.has(value))
}, { deep: true })
watch(() => props.heightList, (list) => {
  if (!list.some(option => option.extra_percent === calcHeightExtraPercent.value)) {
    calcHeightExtraPercent.value = list[0]?.extra_percent ?? 0
  }
}, { immediate: true })
watch(() => props.roofList, (list) => {
  if (!list.some(option => option.percent === calcRoof.value)) {
    calcRoof.value = list[0]?.percent ?? 0
  }
}, { immediate: true })
watch(() => props.packageList, (list) => {
  if (!list.some(option => option.price === calcSelectedPrice.value)) {
    calcSelectedPrice.value = list[0]?.price ?? 0
  }
}, { immediate: true })

const buildingFloorArea = computed(() => {
  return Math.round(calcLandArea.value * calcFloors.value * 10) / 10
})

const totalConvertedArea = computed(() => {
  const base = Math.max(0, Number(calcLandArea.value) || 0)
  const floors = Math.max(0, Number(calcFloors.value) || 0)
  const buildingSqm = base * floors
  const foundationSqm = base * ((Number(calcFoundation.value) || 0) / 100)
  const roofSqm = base * ((Number(calcRoof.value) || 0) / 100)
  const heightSqm = base * ((Number(calcHeightExtraPercent.value) || 0) / 100)

  return Math.round((buildingSqm + foundationSqm + roofSqm + heightSqm) * 10) / 10
})

const totalEstimatedCost = computed(() => {
  return Math.round(totalConvertedArea.value * (Number(calcSelectedPrice.value) || 0))
})

function handleCtaClick() {
  const selectedPkgName = props.packageList.find(p => p.price === calcSelectedPrice.value)?.name || ''
  emit('request-quote', {
    landArea: calcLandArea.value,
    floors: calcFloors.value,
    selectedFloors: props.floorList
      .filter(floor => selectedFloorValues.value.includes(floor.value))
      .map(floor => floor.name),
    buildingType: buildingTypeOptions.find(option => option.value === buildingType.value)?.label || '',
    designStyle: designStyleOptions.find(option => option.value === designStyle.value)?.label || '',
    landLocation: landLocationOptions.find(option => option.value === landLocation.value)?.label || '',
    landAccess: landAccessOptions.find(option => option.value === landAccess.value)?.label || '',
    electricalPackage: electricalPackageOptions.find(option => option.value === electricalPackage.value)?.label || '',
    selectedPackageName: selectedPkgName,
    selectedPrice: calcSelectedPrice.value,
    convertedArea: totalConvertedArea.value,
    totalCost: totalEstimatedCost.value,
  })
}
</script>

<style scoped>
.quote-section  {
  margin-top: 16px;
  padding: clamp(22px, 3vw, 32px);
  padding-bottom: clamp(22px, 3vw, 32px) !important;
  border: 1px solid rgba(214, 179, 106, 0.4);
  background: #121212;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 12px;
  margin-bottom: 18px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: 22px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(18px, 2vw, 24px);
  font-weight: 600;
  margin: 0;
}

.quote-calc-section .section-title {
  gap: 16px;
}

.quote-calc-section .section-number {
  padding-right: 16px;
  border-right: 1px solid #5b4b28;
}

.quote-structure-section .section-title {
  gap: 16px;
  margin-bottom: 20px;
}

.quote-structure-section .section-number {
  padding-right: 16px;
  border-right: 1px solid #5b4b28;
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
  grid-template-columns: minmax(0, 2fr) minmax(250px, 1fr);
  gap: 28px;
}

.quote-project-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 28px;
  row-gap: 18px;
}

.quote-project-fields .quote-calc-field:nth-child(odd) {
  padding-right: 28px;
  border-right: 1px solid #332d20;
}

.quote-floor-selector {
  min-width: 0;
  margin: 0;
  padding: 0 0 0 28px;
  border: 0;
  border-left: 1px solid #332d20;
}

.quote-floor-selector legend {
  margin-bottom: 10px;
  color: #f0ede6;
  font-size: 15px;
  font-weight: 600;
}

.quote-floor-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 18px;
}

.quote-floor-column {
  display: grid;
  align-content: start;
  row-gap: 15px;
}

.quote-floor-option {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  color: #e8e5de;
  font-size: 16px;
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
  background: #141414;
  cursor: pointer;
}

.quote-floor-option input:checked {
  border-color: #d5a91f;
  background: #d5a91f;
  box-shadow: inset 0 0 0 3px #141414;
}

.quote-floor-option input:focus-visible {
  outline: 2px solid #d5a91f;
  outline-offset: 2px;
}

.quote-floor-empty {
  grid-column: 1 / -1;
  margin: 0;
  color: #898989;
  font-size: 12px;
}

.quote-project-fields .quote-calc-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding-bottom: 20px;
}

.quote-calc-field label {
  color: #f0ede6;
  font-size: 15px;
  font-weight: 600;
}

.quote-calc-field input,
.quote-calc-output {
  width: 100%;
  height: 36px;
  background: #141414;
  color: #ffffff;
  border: 1px solid #393939;
  border-radius: 0;
  padding: 0 12px;
  font: inherit;
  font-size: 15px;
  outline: none;
}

.quote-calc-output {
  display: flex;
  align-items: center;
}

.quote-calc-field input:focus {
  border-color: #d5a91f;
}

.quote-structure-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 28px;
}

.quote-structure-grid .quote-calc-field:not(:last-child) {
  padding-right: 28px;
  border-right: 1px solid #332d20;
}

.quote-result-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin: 22px 0 0;
  padding: 16px 0;
  border-top: 1px solid #303030;
  border-bottom: 1px solid #303030;
}

.quote-result-grid dt {
  color: #a9a9a9;
  font-size: 12px;
}

.quote-result-grid dd {
  margin: 6px 0 0;
  color: #f5f2eb;
  font-size: 16px;
  font-weight: 600;
}

.quote-calc-cta {
  min-height: 40px;
  margin: 16px auto 0;
  padding: 0 24px;
  background: #d5a91f;
  color: #161616;
  font-weight: 600;
  font-size: 13px;
  border: none;
  border-radius: 0;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.quote-calc-cta:hover {
  background: #e2b629;
}

.quote-section-note {
  color: #8c909a;
  font-size: 12px;
  line-height: 1.6;
  margin-top: 14px;
}

@media (max-width: 760px) {
  .quote-project-layout {
    grid-template-columns: 1fr;
  }

  .quote-project-fields .quote-calc-field {
    padding-right: 28px;
    border-right: 1px solid #332d20;
  }

  .quote-floor-selector {
    padding: 20px 0 0;
    border-top: 1px solid #332d20;
    border-left: 0;
  }

  .quote-structure-grid {
    grid-template-columns: 1fr;
  }

  .quote-structure-grid .quote-calc-field:not(:last-child) {
    padding: 0 0 16px;
    border-right: 0;
    border-bottom: 0;
  }
}

@media (max-width: 520px) {
  .quote-project-fields,
  .quote-result-grid {
    grid-template-columns: 1fr;
  }
}
</style>
