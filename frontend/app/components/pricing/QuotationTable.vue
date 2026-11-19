<template>
  <section class="quote-section quotation-section" aria-labelledby="detail-items-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">03</span>
      <h2 id="detail-items-title">Bảng báo giá dự toán</h2>
    </div>

    <div class="interior-note-banner">
      <i class="fa-solid fa-circle-info" aria-hidden="true" />
      <span>
        <strong>Lưu ý:</strong> Bảng báo giá dự toán dưới đây dành cho hạng mục <strong>Thiết kế & Dự trù Hoàn thiện Nội - Ngoại thất (Tùy chọn)</strong>. Quý khách có thể lựa chọn các hạng mục cần thiết. Nếu không chọn hạng mục nào thì chi phí phần này là 0 đ và không tính vào dự toán.
      </span>
    </div>

    <div
      v-if="items.length"
      ref="estimateTable"
      class="table-scroll"
      tabindex="0"
      aria-label="Bảng chi tiết hạng mục báo giá"
      @scroll="updateEstimateScrollIndicators"
    >
      <table class="estimate-table">
        <thead>
          <tr>
            <th scope="col">Hạng mục</th>
            <th scope="col">Diện tích (m²)</th>
            <th scope="col">Đơn giá (VND/m²)</th>
            <th scope="col" class="text-end">Thành tiền (VND)</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="group in groupedItems" :key="group.key">
            <tr class="group-row">
              <th colspan="4" scope="rowgroup">{{ group.label }}</th>
            </tr>
            <tr
              v-for="item in group.items"
              :key="item.key"
              :ref="element => setItemRowRef(item.key, element)"
              class="estimate-item-row"
              :class="{ 'is-checked': selectedItems.includes(item.key) }"
              data-estimate-item="true"
              :data-checked="selectedItems.includes(item.key) ? 'true' : 'false'"
            >
              <td class="estimate-item-row__heading">
                <label class="item-label">
                  <input v-model="selectedItems" type="checkbox" :value="item.key">
                  <span>
                    <strong>{{ item.name }}</strong>
                    <small v-if="item.description" class="estimate-item-row__description--desktop">{{ item.description }}</small>
                  </span>
                  <small class="estimate-item-row__mobile-unit-price">{{ formatNumber(item.unit_price) }} đ/m²</small>
                </label>
              </td>
              <td class="estimate-item-row__desktop-cell">
                <input
                  :value="areas[item.key]"
                  class="area-input"
                  type="number"
                  min="0"
                  max="50000"
                  step="0.1"
                  inputmode="numeric"
                  :aria-label="`Diện tích tính cho ${item.name}`"
                  @input="updateArea(item.key, $event)"
                >
              </td>
              <td class="estimate-item-row__desktop-cell unit-price-cell">{{ formatNumber(item.unit_price) }}</td>
              <td class="estimate-item-row__desktop-cell money-cell text-end">{{ formatNumber(itemAmount(item)) }} đ</td>
              <td colspan="3" class="estimate-item-row__mobile-cell">
                <div
                  class="estimate-item-row__panel"
                  :class="{ 'is-checked': selectedItems.includes(item.key) }"
                  :data-checked="selectedItems.includes(item.key) ? 'true' : 'false'"
                  :aria-hidden="!selectedItems.includes(item.key)"
                >
                  <div class="estimate-item-row__panel-inner">
                    <small v-if="item.description" class="estimate-item-row__description--mobile">{{ item.description }}</small>
                    <div class="estimate-item-row__details">
                      <label class="estimate-item-row__area-field">
                        <span>Diện tích (m²)</span>
                        <input
                          :value="areas[item.key]"
                          class="area-input"
                          type="number"
                          min="0"
                          max="50000"
                          step="0.1"
                          inputmode="numeric"
                          :aria-label="`Diện tích tính cho ${item.name}`"
                          @input="updateArea(item.key, $event)"
                        >
                      </label>
                      <div class="estimate-item-row__total">
                        <span>Thành tiền</span>
                        <strong>{{ formatNumber(itemAmount(item)) }} đ</strong>
                      </div>
                      <p class="estimate-item-row__unit-price">Đơn giá: {{ formatNumber(item.unit_price) }} đ/m²</p>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <p v-else class="empty-items">Chưa có hạng mục báo giá được cấu hình từ hệ thống.</p>

    <div v-if="items.length" class="quotation-total">
      <div>
        <strong>TỔNG GIÁ TRỊ BÁO GIÁ DỰ TOÁN:</strong>
        <small>
          (Thiết kế: {{ formatNumber(groupTotal('design')) }} đ + Thi công: {{ formatNumber(groupTotal('construction')) }} đ<template v-if="groupTotal('other') > 0"> + Khác: {{ formatNumber(groupTotal('other')) }} đ</template>)
        </small>
      </div>
      <strong class="quotation-total-value">{{ formatNumber(interiorQuotationTotal) }} đ</strong>
    </div>
  </section>

  <section v-if="items.length || constructionCost > 0" class="quote-section quotation-summary" aria-labelledby="quotation-summary-title">
    <div class="section-title section-title--split">
      <div class="section-title-left">
        <span class="section-number" aria-hidden="true">04</span>
        <h2 id="quotation-summary-title">Tổng hợp khái toán chi tiết</h2>
      </div>
      <p class="summary-area">Tổng diện tích: {{ formatArea(buildingFloorArea) }}</p>
    </div>
    <div
      ref="summaryTable"
      class="table-scroll"
      tabindex="0"
      aria-label="Tổng hợp chi phí theo nhóm hạng mục"
      @scroll="updateSummaryScrollIndicators"
    >
      <table class="summary-table">
        <thead>
          <tr>
            <th scope="col">Hạng mục</th>
            <th scope="col" class="text-end">Thành tiền (VND)</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="constructionCost > 0" class="summary-highlight-row">
            <td>
              <strong>Chi phí thi công xây dựng (Mục 01)</strong>
            </td>
            <td class="text-end fw-bold">{{ formatNumber(constructionCost) }} đ</td>
          </tr>
          <tr>
            <td>I. CHI PHÍ THIẾT KẾ</td>
            <td class="text-end">{{ formatNumber(groupTotal('design')) }} đ</td>
          </tr>
          <tr>
            <td>II. CHI PHÍ DỰ TRÙ THI CÔNG</td>
            <td class="text-end">{{ formatNumber(groupTotal('construction')) }} đ</td>
          </tr>
          <tr v-if="groupTotal('other') > 0">
            <td>III. HẠNG MỤC KHÁC</td>
            <td class="text-end">{{ formatNumber(groupTotal('other')) }} đ</td>
          </tr>
          <tr v-if="constructionCost > 0 || isVatEnabled" class="subtotal-row">
            <td>Tạm tính chi phí cơ bản (Chưa VAT)</td>
            <td class="text-end">{{ formatNumber(subtotalCost) }} đ</td>
          </tr>
          <tr v-if="isVatEnabled" class="vat-row">
            <td>
              <span class="vat-tag">Thuế VAT ({{ effectiveVatPercent }}%)</span>
              <small v-if="vatNote" class="vat-note-line">{{ vatNote }}</small>
            </td>
            <td class="text-end text-warning fw-bold">+ {{ formatNumber(vatAmount) }} đ</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- VAT toggle selection for customer -->
    <div class="vat-selector-card">
      <label class="vat-checkbox-label">
        <input v-model="isVatEnabled" type="checkbox" class="vat-checkbox">
        <span class="vat-checkbox-text">
          <strong>Yêu cầu tính thuế VAT ({{ effectiveVatPercent }}%)</strong>
          <small class="d-block text-muted">{{ vatNote || 'Tính bổ sung thuế giá trị gia tăng vào dự toán' }}</small>
        </span>
      </label>
      <div class="vat-status-badge" :class="{ 'is-active': isVatEnabled }">
        {{ isVatEnabled ? `Đã bao gồm VAT (${effectiveVatPercent}%)` : 'Chưa bao gồm VAT' }}
      </div>
    </div>

    <div class="quotation-total summary-total">
      <div>
        <strong>CHI PHÍ ĐẦU TƯ XÂY DỰNG VÀ HOÀN THIỆN CƠ BẢN:</strong>
        <small class="d-block text-muted">
          {{ isVatEnabled ? `(Đã bao gồm VAT ${effectiveVatPercent}%)` : '(Chưa bao gồm VAT)' }}
        </small>
      </div>
      <strong class="quotation-total-value">{{ formatNumber(grandTotal) }} đ</strong>
    </div>
  </section>

  <Teleport to="body">
    <span
      v-if="estimatePosition.visible && estimateScroll.left"
      class="table-scroll-indicator table-scroll-indicator--left"
      :style="{ left: estimatePosition.left, top: estimatePosition.top }"
      aria-hidden="true"
    ><i class="fa-solid fa-angle-left" /></span>
    <span
      v-if="estimatePosition.visible && estimateScroll.right"
      class="table-scroll-indicator table-scroll-indicator--right"
      :style="{ right: estimatePosition.right, top: estimatePosition.top }"
      aria-hidden="true"
    ><i class="fa-solid fa-angle-right" /></span>
    <span
      v-if="summaryPosition.visible && summaryScroll.left"
      class="table-scroll-indicator table-scroll-indicator--left"
      :style="{ left: summaryPosition.left, top: summaryPosition.top }"
      aria-hidden="true"
    ><i class="fa-solid fa-angle-left" /></span>
    <span
      v-if="summaryPosition.visible && summaryScroll.right"
      class="table-scroll-indicator table-scroll-indicator--right"
      :style="{ right: summaryPosition.right, top: summaryPosition.top }"
      aria-hidden="true"
    ><i class="fa-solid fa-angle-right" /></span>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { formatArea, formatNumber } from '~/utils/formatters'

interface QuotationItem {
  id?: string | number
  name: string
  description?: string
  group?: string
  unit_price: number
  unit?: string
  default_checked?: boolean
}

interface QuotationRow extends QuotationItem {
  key: string
}

export interface QuotationSummaryData {
  total: number
  vatEnabled: boolean
}

const props = withDefaults(
  defineProps<{
    items?: QuotationItem[]
    landArea?: number
    buildingFloorArea?: number
    constructionCost?: number
    vatPercent?: number
    vatEnabledDefault?: boolean
    vatNote?: string
  }>(),
  {
    items: () => [],
    landArea: 80,
    buildingFloorArea: 80,
    constructionCost: 0,
    vatPercent: 10,
    vatEnabledDefault: false,
    vatNote: 'Thuế giá trị gia tăng (VAT 10%)',
  },
)

const emit = defineEmits<{
  (event: 'update:quoteDetails', details: string): void
  (event: 'update:summary', summary: QuotationSummaryData): void
}>()

const selectedItems = ref<string[]>([])
const areas = reactive<Record<string, number>>({})
const editedAreas = ref(new Set<string>())
const estimateTable = ref<HTMLElement | null>(null)
const summaryTable = ref<HTMLElement | null>(null)
const itemRowElements = new Map<string, HTMLElement>()
const estimateScroll = reactive({ left: false, right: false })
const summaryScroll = reactive({ left: false, right: false })
const estimatePosition = reactive({ visible: false, left: '0px', right: '0px', top: '0px' })
const summaryPosition = reactive({ visible: false, left: '0px', right: '0px', top: '0px' })

const effectiveVatPercent = computed(() => {
  const percent = Number(props.vatPercent)
  return Number.isFinite(percent) ? Math.max(0, percent) : 10
})

const isVatEnabled = ref(props.vatEnabledDefault)
watch(
  () => props.vatEnabledDefault,
  val => {
    isVatEnabled.value = Boolean(val)
  },
)

const groupedItems = computed(() => {
  const groups = new Map<string, QuotationRow[]>()

  ;(props.items || []).forEach((item, index) => {
    const groupKey = normalizeGroupKey(item.group)
    const rows = groups.get(groupKey) || []
    rows.push({ ...item, group: groupKey, key: `${groupKey}:${item.id ?? item.name ?? index}` })
    groups.set(groupKey, rows)
  })

  return [...groups.entries()].map(([key, rows], index) => ({
    key,
    label: groupLabel(key, index),
    items: rows,
  }))
})

const groupTotals = computed(() =>
  groupedItems.value.map(group => ({
    key: group.key,
    label: group.label,
    total: group.items.reduce(
      (total, item) => total + (selectedItems.value.includes(item.key) ? itemAmount(item) : 0),
      0,
    ),
  })),
)

const groupTotal = (key: string) => {
  const normalizedKey = normalizeGroupKey(key)
  return groupTotals.value.find(group => group.key === normalizedKey)?.total || 0
}

const interiorQuotationTotal = computed(() =>
  groupTotals.value.reduce((total, group) => total + group.total, 0),
)

const subtotalCost = computed(() =>
  (Number(props.constructionCost) || 0) + interiorQuotationTotal.value,
)

const vatAmount = computed(() =>
  isVatEnabled.value ? Math.round(subtotalCost.value * (effectiveVatPercent.value / 100)) : 0,
)

const grandTotal = computed(() =>
  subtotalCost.value + vatAmount.value,
)

const quoteDetails = computed(() => {
  const lines: string[] = []

  if (props.constructionCost > 0) {
    lines.push(
      '[DỰ TOÁN THI CÔNG XÂY DỰNG (MỤC 01)]',
      `- Chi phí thi công xây dựng: ${formatNumber(props.constructionCost)} đ`,
      '',
    )
  }

  const selected = groupedItems.value.flatMap(group =>
    group.items
      .filter(item => selectedItems.value.includes(item.key))
      .map(item => `- ${item.name}: ${formatArea(areas[item.key] || 0)} ${item.unit || 'm²'} × ${formatNumber(item.unit_price)} = ${formatNumber(itemAmount(item))} đ`),
  )

  if (selected.length > 0) {
    lines.push(
      '[HẠNG MỤC THIẾT KẾ & DỰ TRÙ NỘI - NGOẠI THẤT]',
      ...selected,
      `- Tổng chi phí nội - ngoại thất: ${formatNumber(interiorQuotationTotal.value)} đ`,
      '',
    )
  } else {
    lines.push(
      '[HẠNG MỤC THIẾT KẾ & DỰ TRÙ NỘI - NGOẠI THẤT]',
      '- Không chọn hạng mục nào (0 đ)',
      '',
    )
  }

  lines.push(
    `[TỔNG HỢP KHÁI TOÁN ĐẦU TƯ]`,
    `- Tạm tính chưa VAT: ${formatNumber(subtotalCost.value)} đ`,
    `- Thuế VAT (${effectiveVatPercent.value}%): ${isVatEnabled.value ? `+${formatNumber(vatAmount.value)} đ (Đã tính)` : 'Chưa bao gồm (Khách không yêu cầu tính)'}`,
    `- TỔNG CHI PHÍ ĐẦU TƯ CƠ BẢN: ${formatNumber(grandTotal.value)} đ (${isVatEnabled.value ? 'ĐÃ BAO GỒM VAT' : 'CHƯA BAO GỒM VAT'})`,
  )

  return lines.join('\n')
})

const initialized = ref(false)

watch(
  () => [props.items, props.landArea, props.buildingFloorArea] as const,
  ([items, landArea = 80, buildingFloorArea = 80]) => {
    const validKeys = new Set<string>()
    const defaultKeys: string[] = []

    ;(items || []).forEach(item => {
      const groupKey = normalizeGroupKey(item.group)
      const key = `${groupKey}:${item.id ?? item.name}`
      validKeys.add(key)
      if (!editedAreas.value.has(key)) {
        areas[key] = groupKey === 'design' ? (landArea || 80) : (buildingFloorArea || 80)
      }
      if (item.default_checked) {
        defaultKeys.push(key)
      }
    })

    if (!initialized.value && (items || []).length > 0) {
      selectedItems.value = defaultKeys
      initialized.value = true
    } else {
      selectedItems.value = selectedItems.value.filter(key => validKeys.has(key))
    }

    Object.keys(areas).forEach(key => {
      if (!validKeys.has(key)) {
        delete areas[key]
        editedAreas.value.delete(key)
      }
    })
  },
  { immediate: true, deep: true },
)

watch(quoteDetails, details => emit('update:quoteDetails', details), { immediate: true })
watch(
  [grandTotal, isVatEnabled],
  ([total, vatEnabled]) => emit('update:summary', { total, vatEnabled }),
)

watch(
  selectedItems,
  (selected, previous) => {
    if (!import.meta.client) {
      return
    }

    const openedKey = selected.find(key => !previous.includes(key))
    if (!openedKey || !window.matchMedia('(max-width: 639px)').matches) {
      return
    }

    const row = itemRowElements.get(openedKey)
    if (!row || row.getBoundingClientRect().bottom < window.innerHeight - 80) {
      return
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    row.scrollIntoView({
      block: 'nearest',
      behavior: prefersReducedMotion ? 'auto' : 'smooth',
    })
  },
  { flush: 'post' },
)

function updateScrollIndicators(
  element: HTMLElement | null,
  indicators: { left: boolean; right: boolean },
  position: { visible: boolean; left: string; right: string; top: string },
) {
  if (!element) {
    indicators.left = false
    indicators.right = false
    position.visible = false
    return
  }

  if (typeof window === 'undefined') {
    position.visible = false
    return
  }

  const maxScroll = element.scrollWidth - element.clientWidth
  indicators.left = maxScroll > 1 && element.scrollLeft > 1
  indicators.right = maxScroll > 1 && element.scrollLeft < maxScroll - 1

  const rect = element.getBoundingClientRect()
  const visibleTop = Math.max(0, rect.top)
  const visibleBottom = Math.min(window.innerHeight, rect.bottom)
  const visibleHeight = visibleBottom - visibleTop
  position.visible = rect.bottom > 0
    && rect.top < window.innerHeight
    && rect.right > 0
    && rect.left < window.innerWidth
    && visibleHeight >= 24
    && maxScroll > 1
  position.left = `${Math.max(0, rect.left + 8)}px`
  position.right = `${Math.max(0, window.innerWidth - rect.right + 8)}px`
  position.top = `${visibleTop + visibleHeight / 2}px`
}

function updateEstimateScrollIndicators() {
  updateScrollIndicators(estimateTable.value, estimateScroll, estimatePosition)
}

function updateSummaryScrollIndicators() {
  updateScrollIndicators(summaryTable.value, summaryScroll, summaryPosition)
}

function updateAllScrollIndicators() {
  updateEstimateScrollIndicators()
  updateSummaryScrollIndicators()
}

watch(() => props.items, updateAllScrollIndicators, { deep: true, flush: 'post' })

onMounted(() => {
  emit('update:summary', { total: grandTotal.value, vatEnabled: isVatEnabled.value })
  updateAllScrollIndicators()
  window.addEventListener('scroll', updateAllScrollIndicators, { passive: true })
  window.addEventListener('resize', updateAllScrollIndicators)
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateAllScrollIndicators)
  window.removeEventListener('resize', updateAllScrollIndicators)
})

function itemAmount(item: QuotationRow) {
  const area = Number(areas[item.key])
  return Math.round((Number.isFinite(area) ? Math.max(0, area) : 0) * item.unit_price)
}

function updateArea(key: string, event: Event) {
  const input = event.currentTarget as HTMLInputElement
  const area = Number(input.value)
  areas[key] = Number.isFinite(area) ? Math.max(0, area) : 0
  editedAreas.value.add(key)
}

function setItemRowRef(key: string, element: unknown) {
  if (element instanceof HTMLElement) {
    itemRowElements.set(key, element)
  } else {
    itemRowElements.delete(key)
  }
}

function groupLabel(group: string, index: number) {
  const normalized = normalizeGroupKey(group)
  if (normalized === 'design') {
    return 'I. CHI PHÍ THIẾT KẾ'
  }
  if (normalized === 'construction') {
    return 'II. CHI PHÍ DỰ TRÙ THI CÔNG'
  }
  if (normalized === 'other') {
    return 'III. HẠNG MỤC KHÁC'
  }
  return `${index + 1}. ${normalized.replace(/[-_]/g, ' ').toLocaleUpperCase()}`
}

function normalizeGroupKey(group?: string) {
  const normalized = (group || 'other')
    .trim()
    .toLocaleLowerCase()
    .replace(/[\s-]+/g, '_')

  if (normalized === 'design' || normalized.startsWith('design_') || normalized.includes('thiết_kế')) {
    return 'design'
  }
  if (normalized === 'construction' || normalized.startsWith('construction_') || normalized.includes('thi_công')) {
    return 'construction'
  }

  return normalized || 'other'
}
</script>

<style scoped>
.quote-section.quotation-section, .quote-section.quotation-summary {
  display: none;
}
.quote-section {
  margin-top: 16px;
  padding: clamp(22px, 3vw, 32px);
  border: 1px solid rgba(214, 179, 106, 0.4);
  background: #121212;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 14px;
}

.section-title--split {
  justify-content: space-between;
}

.section-title-left {
  display: flex;
  align-items: baseline;
  gap: 16px;
}

.section-number {
  padding-right: 16px;
  border-right: 1px solid #5b4b28;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: var(--font-size-large);
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  margin: 0;
  color: #fff;
  font-size: var(--font-size-large);
  font-weight: 600;
}

.table-scroll {
  overflow-x: auto;
  border: 1px solid #3b321e;
}

.table-scroll-indicator {
  display: none;
  position: fixed;
  z-index: 1000;
  width: 20px;
  height: 20px;
  color: #d6b36a;
  pointer-events: none;
  transform: translateY(-50%);
}

.table-scroll-indicator--left {
  text-align: left;
}

.table-scroll-indicator--right {
  text-align: right;
}

.table-scroll-indicator i {
  display: inline-block;
  font-size: var(--font-size-medium);
  line-height: 20px;
}

.table-scroll-indicator--left i {
  animation: table-scroll-indicator-left 1s ease-in-out infinite;
}

.table-scroll-indicator--right i {
  animation: table-scroll-indicator-right 1s ease-in-out infinite;
}

@keyframes table-scroll-indicator-left {
  0%, 100% {
    opacity: 1;
    transform: translateX(0);
  }

  50% {
    opacity: 0.25;
    transform: translateX(-5px);
  }
}

@keyframes table-scroll-indicator-right {
  0%, 100% {
    opacity: 1;
    transform: translateX(0);
  }

  50% {
    opacity: 0.25;
    transform: translateX(5px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .table-scroll-indicator i {
    animation: none;
  }
}

.estimate-table,
.summary-table {
  width: 100%;
  border-collapse: collapse;
  font-size: var(--font-size-small);
}

.estimate-table th,
.estimate-table td,
.summary-table th,
.summary-table td {
  padding: 12px 20px;
  border-bottom: 1px solid #302d27;
  text-align: left;
}

.estimate-table thead th,
.summary-table thead th {
  background: #201d17;
  color: #f1eee8;
  font-size: var(--font-size-small);
  font-weight: 600;
  text-transform: uppercase;
}

.estimate-table thead th:nth-child(1) {
  width: 48%;
}

.estimate-table thead th:nth-child(2) {
  width: 19%;
  text-align: center;
}

.estimate-table thead th:nth-child(3) {
  width: 16%;
  text-align: center;
}

.estimate-table thead th:nth-child(4) {
  width: 17%;
  text-align: right;
}

.estimate-table td,
.summary-table td {
  background: #141414;
  color: #f5f2eb;
}

.estimate-table .group-row th {
  background: #211f1b;
  color: #f5f2eb;
  font-size: var(--font-size-small);
  text-align: left;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.item-label {
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.item-label input {
  appearance: none;
  flex: 0 0 auto;
  width: 17px;
  height: 17px;
  margin: 1px 0 0;
  border: 1px solid #626262;
  background: #141414;
  cursor: pointer;
}

.item-label input:checked {
  border-color: #d5a91f;
  background: #d5a91f;
  box-shadow: inset 0 0 0 3px #141414;
}

.item-label input::after {
  content: "";
  display: block;
  width: 5px;
  height: 9px;
  border: solid #d5a91f;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg) scale(0);
}

.item-label input:checked::after {
  transform: rotate(45deg) scale(1);
}

.item-label input:focus-visible {
  outline: 2px solid #d5a91f;
  outline-offset: 2px;
}

.item-label span {
  display: grid;
  gap: 3px;
}

.item-label strong {
  font-weight: 600;
}

.item-label small {
  color: #8c8c8c;
  font-size: var(--font-size-small);
  line-height: 1.4;
}

.estimate-item-row__mobile-unit-price,
.estimate-item-row__mobile-cell {
  display: none;
}

.area-input {
  display: block;
  width: 112px;
  max-width: 100%;
  height: 35px;
  margin: 0 auto;
  border: 1px solid #444;
  background: #141414;
  color: #f5f2eb;
  padding: 4px 6px;
  font: inherit;
}

.area-input:focus {
  border-color: #d5a91f;
  outline: none;
}

.unit-price-cell {
  text-align: center !important;
  white-space: nowrap;
}

.money-cell {
  font-weight: 600;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.text-end {
  text-align: right !important;
}

.quotation-total {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  margin-top: 14px;
  padding: 16px;
  border: 1px solid #3b321e;
  color: #f5f2eb;
  font-size: var(--font-size-small);
}

.quotation-total > div {
  display: grid;
  gap: 4px;
}

.quotation-total small {
  color: #898989;
  font-size: var(--font-size-small);
}

.quotation-total-value {
  color: #f5f2eb;
  font-size: var(--font-size-large);
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.summary-area {
  margin: 0;
  color: #c9c9c9;
  font-size: var(--font-size-small);
  text-align: right;
  white-space: nowrap;
}

.summary-total {
  min-height: 58px;
  margin-top: 14px;
}

.empty-items {
  margin: 0;
  padding: 18px;
  border: 1px solid #353535;
  color: #b7bac2;
  font-size: var(--font-size-small);
}

.interior-note-banner {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 14px;
  padding: 12px 16px;
  border: 1px solid rgba(214, 179, 106, 0.3);
  background: rgba(214, 179, 106, 0.05);
  color: #dfdbd2;
  font-size: var(--font-size-small);
  line-height: 1.5;
}

.interior-note-banner i {
  color: #d6b36a;
  font-size: var(--font-size-medium);
  margin-top: 2px;
  flex-shrink: 0;
}

.summary-highlight-row td {
  background: rgba(214, 179, 106, 0.08);
  color: #f5f2eb;
}

.subtotal-row td {
  border-top: 1px dashed #5b4b28 !important;
  color: #a0a0a0;
  font-size: var(--font-size-small);
}

.vat-row td {
  background: rgba(234, 179, 8, 0.05);
}

.vat-tag {
  color: #d6b36a;
  font-weight: 600;
}

.vat-note-line {
  display: block;
  color: #898989;
  font-size: var(--font-size-small);
}

.vat-selector-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
  margin-top: 14px;
  padding: 14px 16px;
  border: 1px solid #3b321e;
  background: #181818;
}

.vat-checkbox-label {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  user-select: none;
}

.vat-checkbox {
  width: 18px;
  height: 18px;
  accent-color: #d6b36a;
  cursor: pointer;
}

.vat-checkbox-text strong {
  color: #f5f2eb;
  font-size: var(--font-size-small);
}

.vat-status-badge {
  padding: 4px 10px;
  border: 1px solid #5b4b28;
  border-radius: 4px;
  color: #a0a0a0;
  font-size: var(--font-size-small);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.vat-status-badge.is-active {
  border-color: #d6b36a;
  background: rgba(214, 179, 106, 0.15);
  color: #d6b36a;
  font-weight: 600;
}

@media (max-width: 639.98px) {
  .quotation-section {
    padding: 16px;
  }

  .quotation-section .table-scroll {
    overflow: visible;
    border: 0;
  }

  .quote-section.quotation-summary > .section-title {
    gap: 8px;
    flex-direction: column;
  }

  .quote-section.quotation-summary .quotation-total.summary-total {
    flex-direction: column;
  }

  .estimate-table {
    display: block;
    width: 100%;
    min-width: 0;
  }

  .estimate-table thead,
  .estimate-table tbody tr[data-estimate-item] > td:nth-child(2),
  .estimate-table tbody tr[data-estimate-item] > td:nth-child(3),
  .estimate-table tbody tr[data-estimate-item] > td:nth-child(4) {
    display: none;
  }

  .estimate-table tbody {
    display: block;
    width: 100%;
  }

  .estimate-table .group-row {
    /* position: sticky; */
    top: 92px;
    z-index: 2;
    display: block;
    width: 100%;
    margin-bottom: 12px;
  }

  .estimate-table .group-row th {
    display: block;
    padding: 12px 16px;
  }

  .estimate-table tbody tr[data-estimate-item] {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    width: 100%;
    margin-bottom: 12px;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    background: #141414;
  }

  .estimate-table tbody tr[data-estimate-item][data-checked="true"] {
    border-color: #d6b36a;
  }

  .estimate-table tbody tr[data-estimate-item] > td {
    display: block;
    width: 100%;
    min-width: 0;
    padding: 0;
    border: 0;
    background: transparent;
  }

  .estimate-table tbody tr[data-estimate-item] > td:first-child .item-label {
    min-height: 56px;
    align-items: center;
    gap: 12px;
    padding: 16px;
    cursor: pointer;
  }

  .item-label input {
    display: grid;
    width: 24px;
    height: 24px;
    flex-basis: 24px;
    place-items: center;
    margin: 0;
    border: 1px solid #d6b36a;
    border-radius: 4px;
    background: #141414;
  }

  .item-label input:checked {
    border-color: #d6b36a;
    background: #141414;
    box-shadow: none;
  }

  .item-label input::after {
    width: 7px;
    height: 12px;
    border-color: #d6b36a;
  }

  .item-label span {
    min-width: 0;
    flex: 1;
  }

  .item-label strong {
    color: #f5f2eb;
    font-size: var(--font-size-medium);
  }

  .estimate-table tbody tr[data-estimate-item] .item-label span > small {
    display: none;
  }

  .estimate-item-row__mobile-unit-price {
    display: block;
    flex: 0 0 auto;
    color: #c9c9c9;
    font-size: var(--font-size-small);
    white-space: nowrap;
  }

  .estimate-item-row__mobile-cell {
    display: block;
    padding: 0 16px !important;
  }

  .estimate-item-row__panel {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows 250ms ease;
  }

  .estimate-table tbody tr[data-estimate-item][data-checked="true"] .estimate-item-row__panel {
    grid-template-rows: 1fr;
  }

  .estimate-item-row__panel-inner {
    min-height: 0;
    overflow: hidden;
    visibility: hidden;
    opacity: 0;
    transition: opacity 250ms ease, visibility 0s;
  }

  .estimate-table tbody tr[data-estimate-item][data-checked="true"] .estimate-item-row__panel-inner {
    visibility: visible;
    opacity: 1;
  }

  .estimate-item-row__description--mobile {
    display: block;
    margin: 0 0 12px;
    color: #c9c9c9;
    font-size: var(--font-size-small);
    line-height: 1.5;
  }

  .estimate-item-row__panel-inner > small {
    display: block;
    margin: 0 0 12px;
    color: #c9c9c9;
    font-size: var(--font-size-small);
    line-height: 1.5;
  }

  .estimate-item-row__details {
    display: grid;
    grid-template-columns: minmax(0, 1fr) max-content;
    align-items: end;
    gap: 12px;
    padding-bottom: 16px;
  }

  .estimate-item-row__area-field {
    display: grid;
    justify-items: start;
    gap: 6px;
    color: #f5f2eb;
    font-size: var(--font-size-small);
  }

  .estimate-item-row__area-field .area-input {
    width: 96px;
    height: 44px;
    max-width: 100%;
    margin: 0;
    padding: 8px;
    border-color: #626262;
    border-radius: 4px;
    font-size: var(--font-size-medium);
  }

  .estimate-item-row__area-field .area-input:focus {
    border-color: #d6b36a;
    outline: 2px solid #d6b36a;
    outline-offset: 1px;
  }

  .estimate-item-row__total {
    display: grid;
    justify-items: end;
    gap: 4px;
    color: #c9c9c9;
    font-size: var(--font-size-small);
    text-align: right;
  }

  .estimate-item-row__total strong {
    color: #d6b36a;
    font-size: var(--font-size-medium);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }

  .estimate-item-row__unit-price {
    display: none;
    grid-column: 1 / -1;
    margin: 0;
    color: #c9c9c9;
    font-size: var(--font-size-small);
    font-variant-numeric: tabular-nums;
  }

  .quotation-section .quotation-total {
    align-items: flex-start;
    gap: 12px;
    padding: 14px;
  }

}

@media (max-width: 640px) {
  .summary-table {
    min-width: 0;
  }

  .summary-table th,
  .summary-table td {
    padding: 10px 8px;
  }

  .summary-table td:last-child {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
  }

  .table-scroll-indicator {
    display: grid;
    place-items: center;
  }
}
</style>
