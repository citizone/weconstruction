<template>
  <section class="quote-section quote-calc-section" aria-labelledby="calc-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">01</span>
      <h2 id="calc-section-title">{{ intro?.title || quotationConfig?.title || 'Dự toán xây nhà trực tiếp' }}</h2>
    </div>
    <p v-if="intro?.eyebrow" class="quote-intro-eyebrow">{{ intro.eyebrow }}</p>
    <p v-if="intro?.description" class="quote-intro-description">{{ intro.description }}</p>

    <div class="quote-calc-panel">
      <div class="quote-calc-controls">
        <!-- Diện tích đất -->
        <div class="quote-calc-field">
          <label for="quote-land-area">Diện tích đất</label>
          <div class="quote-calc-input-wrap">
            <input
              id="quote-land-area"
              v-model.number="calcLandArea"
              type="number"
              min="1"
              max="50000"
              step="1"
              inputmode="numeric"
              placeholder="200"
            >
            <span aria-hidden="true">m²</span>
          </div>
        </div>

        <!-- Loại móng -->
        <div class="quote-calc-field">
          <label for="quote-foundation">Loại móng</label>
          <select id="quote-foundation" v-model="calcFoundation">
            <option v-for="opt in foundationList" :key="opt.id || opt.name" :value="opt.percent">
              {{ opt.name }} ({{ opt.percent }}%)
            </option>
          </select>
        </div>

        <!-- Số tầng -->
        <div class="quote-calc-field">
          <label for="quote-floor-count">Số tầng</label>
          <select id="quote-floor-count" v-model.number="calcFloors">
            <option v-for="opt in floorList" :key="opt.id || opt.value" :value="opt.value">
              {{ opt.name || opt.value }}
            </option>
          </select>
        </div>

        <!-- Số hầm -->
        <div class="quote-calc-field">
          <label for="quote-basement-count">Số hầm</label>
          <select id="quote-basement-count" v-model.number="calcBasementCount">
            <option v-for="opt in basementList" :key="opt.id || opt.count" :value="opt.count">
              {{ opt.name }}
            </option>
          </select>
        </div>

        <!-- Diện tích tầng hầm -->
        <div class="quote-calc-field">
          <label for="quote-basement-area">Diện tích tầng hầm</label>
          <div class="quote-calc-input-wrap">
            <input
              id="quote-basement-area"
              v-model.number="calcBasementArea"
              type="number"
              min="0"
              max="10000"
              step="1"
              inputmode="numeric"
              placeholder="20"
            >
            <span aria-hidden="true">m²</span>
          </div>
        </div>

        <!-- Chiều cao tầng trệt -->
        <div class="quote-calc-field">
          <label for="quote-ground-height">Chiều cao tầng trệt</label>
          <select id="quote-ground-height" v-model.number="calcHeightExtraPercent">
            <option v-for="opt in heightList" :key="opt.id || opt.name" :value="opt.extra_percent">
              {{ opt.name }}
            </option>
          </select>
        </div>

        <!-- Loại mái -->
        <div class="quote-calc-field">
          <label for="quote-roof">Loại mái</label>
          <select id="quote-roof" v-model="calcRoof">
            <option v-for="opt in roofList" :key="opt.id || opt.name" :value="opt.percent">
              {{ opt.name }} ({{ opt.percent }}%)
            </option>
          </select>
        </div>

        <!-- Sân trước / sau -->
        <div class="quote-calc-field">
          <label for="quote-yard">Sân trước / sau</label>
          <select id="quote-yard" v-model="calcYard">
            <option v-for="opt in yardList" :key="opt.id || opt.name" :value="opt.percent">
              {{ opt.name }}
            </option>
          </select>
        </div>

        <!-- Gói vật tư -->
        <div class="quote-calc-field quote-calc-field--full">
          <label>Gói vật tư</label>
          <div class="quote-package-options">
            <button
              v-for="pkg in packageList"
              :key="pkg.id || pkg.name"
              type="button"
              class="quote-package-btn"
              :class="{ 'is-active': calcSelectedPrice === pkg.price }"
              @click="calcSelectedPrice = pkg.price"
            >
              {{ pkg.name }}
            </button>
          </div>
        </div>
      </div>

      <!-- Bảng kết quả ước tính (Bên phải) -->
      <aside class="quote-calc-summary" aria-live="polite">
        <div class="summary-top">
          <div class="summary-label">Tổng Giá Trị Ước Tính</div>
          <div class="summary-price-wrap">
            <span class="summary-price">{{ formatNumber(totalEstimatedCost) }}</span>
            <span class="summary-currency">đồng</span>
          </div>
        </div>

        <hr class="summary-divider">

        <dl class="summary-list">
          <div class="summary-row">
            <dt>Diện tích đất</dt>
            <dd>{{ formatArea(calcLandArea) }}</dd>
          </div>
          <div class="summary-row">
            <dt>Diện tích sàn xây dựng</dt>
            <dd>{{ formatArea(buildingFloorArea) }} ({{ calcFloors }} tầng)</dd>
          </div>
          <div class="summary-row">
            <dt>Tổng m² quy đổi</dt>
            <dd>{{ formatArea(totalConvertedArea) }}</dd>
          </div>
          <div class="summary-row">
            <dt>Đơn giá áp dụng</dt>
            <dd>{{ formatNumber(calcSelectedPrice) }} đ/m²</dd>
          </div>
        </dl>

        <button type="button" class="quote-calc-cta" @click="handleCtaClick">
          {{ content?.cta_label || quotationConfig?.cta_text || 'Nhận dự toán chi tiết miễn phí' }} <span aria-hidden="true">↗</span>
        </button>
      </aside>
    </div>

    <p v-if="notice" class="quote-section-note mt-3">
      * {{ notice }}
    </p>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { formatArea, formatNumber } from '~/utils/formatters'

export interface EstimateSummaryData {
  landArea: number
  floors: number
  selectedPackageName: string
  selectedPrice: number
  convertedArea: number
  totalCost: number
}

const props = withDefaults(defineProps<{
  quotationConfig?: any
  intro?: { eyebrow?: string; title?: string; description?: string }
  content?: { cta_label?: string; cta_url?: string }
  notice?: string
  foundationList: any[]
  floorList: any[]
  basementList: any[]
  heightList: any[]
  roofList: any[]
  yardList: any[]
  packageList: any[]
  landArea?: number
  floors?: number
}>(), {
  landArea: 200,
  floors: 3,
})

const emit = defineEmits<{
  (e: 'update:landArea', value: number): void
  (e: 'update:floors', value: number): void
  (e: 'request-quote', data: EstimateSummaryData): void
}>()

const calcLandArea = ref(props.landArea)
const calcFoundation = ref(50)
const calcFloors = ref(props.floors)
const calcBasementCount = ref(0)
const calcBasementArea = ref(20)
const calcHeightExtraPercent = ref(1.5)
const calcRoof = ref(50)
const calcYard = ref(0)
const calcSelectedPrice = ref(11000000)

watch(calcLandArea, (val) => emit('update:landArea', Number(val) || 0))
watch(calcFloors, (val) => emit('update:floors', Number(val) || 1))

// Initialize default selected price from package list if available
watch(() => props.packageList, (list) => {
  if (Array.isArray(list) && list.length && !list.some(p => p.price === calcSelectedPrice.value)) {
    calcSelectedPrice.value = list[0].price
  }
}, { immediate: true })

const buildingFloorArea = computed(() => {
  return Math.round(calcLandArea.value * calcFloors.value * 10) / 10
})

const totalConvertedArea = computed(() => {
  const base = Math.max(0, Number(calcLandArea.value) || 0)
  const floors = Math.max(1, Number(calcFloors.value) || 1)
  const buildingSqm = base * floors
  const foundationSqm = base * ((Number(calcFoundation.value) || 0) / 100)
  const roofSqm = base * ((Number(calcRoof.value) || 0) / 100)
  const yardSqm = base * ((Number(calcYard.value) || 0) / 100)
  const basementSqm = (Number(calcBasementCount.value) || 0) > 0
    ? (Number(calcBasementArea.value) || 0) * (Number(calcBasementCount.value) || 0)
    : 0
  const heightSqm = base * ((Number(calcHeightExtraPercent.value) || 0) / 100)

  return Math.round((buildingSqm + foundationSqm + roofSqm + yardSqm + basementSqm + heightSqm) * 10) / 10
})

const totalEstimatedCost = computed(() => {
  return Math.round(totalConvertedArea.value * (Number(calcSelectedPrice.value) || 0))
})

function handleCtaClick() {
  const selectedPkgName = props.packageList?.find((p: any) => p.price === calcSelectedPrice.value)?.name || 'Sang trọng'
  emit('request-quote', {
    landArea: calcLandArea.value,
    floors: calcFloors.value,
    selectedPackageName: selectedPkgName,
    selectedPrice: calcSelectedPrice.value,
    convertedArea: totalConvertedArea.value,
    totalCost: totalEstimatedCost.value,
  })
}
</script>

<style scoped>
.quote-section {
  margin-top: 36px;
  padding: clamp(28px, 4vw, 48px);
  border: 1px solid #2b2e35;
  background: #141518;
  border-radius: 8px;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 28px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: 26px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(22px, 2.2vw, 28px);
  font-weight: 600;
  margin: 0;
}

.quote-intro-eyebrow {
  margin: -12px 0 8px 42px;
  color: #d6b36a;
  font-size: 11px;
  letter-spacing: .12em;
  text-transform: uppercase;
}

.quote-intro-description {
  max-width: 760px;
  margin: -12px 0 26px 42px;
  color: #b7bac2;
  line-height: 1.65;
}

.quote-calc-panel {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.95fr);
  gap: clamp(24px, 3.5vw, 48px);
  background: #101114;
  border: 1px solid #262930;
  border-radius: 8px;
  padding: clamp(24px, 3vw, 40px);
}

.quote-calc-controls {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px 16px;
}

.quote-calc-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.quote-calc-field--full {
  grid-column: 1 / -1;
}

.quote-calc-field label {
  color: #cfd2d8;
  font-size: 14px;
  font-weight: 500;
}

.quote-calc-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.quote-calc-input-wrap input,
.quote-calc-field select {
  width: 100%;
  height: 48px;
  background: #18191d;
  color: #ffffff;
  border: 1px solid #32363f;
  border-radius: 4px;
  padding: 0 14px;
  font-size: 15px;
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.quote-calc-input-wrap input {
  padding-right: 44px;
}

.quote-calc-input-wrap > span {
  position: absolute;
  right: 14px;
  color: #8c909a;
  font-size: 14px;
  pointer-events: none;
}

.quote-calc-field select {
  appearance: none;
  background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%238c909a%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8z%22%2F%3E%3C%2Fsvg%3E");
  background-repeat: no-repeat;
  background-position: right 14px center;
  background-size: 10px;
  padding-right: 36px;
  cursor: pointer;
}

.quote-calc-input-wrap input:focus,
.quote-calc-field select:focus {
  border-color: #d6b36a;
  box-shadow: 0 0 0 2px rgba(214, 179, 106, 0.25);
}

.quote-package-options {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.quote-package-btn {
  flex: 1 1 auto;
  min-height: 44px;
  background: #18191d;
  color: #adb1b8;
  border: 1px solid #32363f;
  border-radius: 4px;
  padding: 8px 18px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.quote-package-btn:hover {
  color: #ffffff;
  border-color: #555b66;
}

.quote-package-btn.is-active {
  background: #18191d;
  color: #d6b36a;
  border-color: #d6b36a;
  box-shadow: 0 0 0 1px #d6b36a;
}

.quote-calc-summary {
  background: #1b1c20;
  border: 1px solid #2a2e36;
  border-radius: 6px;
  padding: 32px 28px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.summary-label {
  color: #adb1b8;
  font-size: 14px;
  font-weight: 500;
  margin-bottom: 8px;
}

.summary-price-wrap {
  display: flex;
  align-items: baseline;
  gap: 8px;
  flex-wrap: wrap;
}

.summary-price {
  color: #d6b36a;
  font-size: clamp(28px, 2.8vw, 36px);
  font-weight: 700;
  letter-spacing: -0.5px;
}

.summary-currency {
  color: #d6b36a;
  font-size: 18px;
  font-weight: 500;
}

.summary-divider {
  border: 0;
  height: 1px;
  background: #2a2e36;
  margin: 24px 0;
}

.summary-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin: 0 0 28px 0;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 14px;
}

.summary-row dt {
  color: #8c909a;
  font-weight: 400;
}

.summary-row dd {
  color: #ffffff;
  font-weight: 600;
  margin: 0;
}

.quote-calc-cta {
  width: 100%;
  min-height: 50px;
  background: #d6b36a;
  color: #101114;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: background 0.2s, transform 0.1s;
}

.quote-calc-cta:hover {
  background: #e2c179;
}

.quote-section-note {
  color: #8c909a;
  font-size: 12px;
  font-style: italic;
  line-height: 1.6;
  margin-top: 14px;
}

@media (max-width: 900px) {
  .quote-calc-panel {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .quote-calc-controls {
    grid-template-columns: 1fr;
  }
}
</style>

