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
            <tr v-for="item in group.items" :key="item.key">
              <td>
                <label class="item-label">
                  <input v-model="selectedItems" type="checkbox" :value="item.key">
                  <span>
                    <strong>{{ item.name }}</strong>
                    <small v-if="item.description">{{ item.description }}</small>
                  </span>
                </label>
              </td>
              <td>
                <input
                  v-model.number="areas[item.key]"
                  class="area-input"
                  type="number"
                  min="0"
                  max="50000"
                  step="0.1"
                  :aria-label="`Diện tích tính cho ${item.name}`"
                  @input="markAreaAsEdited(item.key)"
                >
              </td>
              <td class="unit-price-cell">{{ formatNumber(item.unit_price) }}</td>
              <td class="money-cell text-end">{{ formatNumber(itemAmount(item)) }} đ</td>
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
              <span class="vat-tag">Thuế VAT ({{ vatPercent }}%)</span>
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
          <strong>Yêu cầu tính thuế VAT ({{ vatPercent }}%)</strong>
          <small class="d-block text-muted">{{ vatNote || 'Tính bổ sung thuế giá trị gia tăng vào dự toán' }}</small>
        </span>
      </label>
      <div class="vat-status-badge" :class="{ 'is-active': isVatEnabled }">
        {{ isVatEnabled ? `Đã bao gồm VAT (${vatPercent}%)` : 'Chưa bao gồm VAT' }}
      </div>
    </div>

    <div class="quotation-total summary-total">
      <div>
        <strong>CHI PHÍ ĐẦU TƯ XÂY DỰNG VÀ HOÀN THIỆN CƠ BẢN:</strong>
        <small class="d-block text-muted">
          {{ isVatEnabled ? `(Đã bao gồm VAT ${vatPercent}%)` : '(Chưa bao gồm VAT)' }}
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
}>()

const selectedItems = ref<string[]>([])
const areas = reactive<Record<string, number>>({})
const editedAreas = ref(new Set<string>())
const estimateTable = ref<HTMLElement | null>(null)
const summaryTable = ref<HTMLElement | null>(null)
const estimateScroll = reactive({ left: false, right: false })
const summaryScroll = reactive({ left: false, right: false })
const estimatePosition = reactive({ visible: false, left: '0px', right: '0px', top: '0px' })
const summaryPosition = reactive({ visible: false, left: '0px', right: '0px', top: '0px' })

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
    const groupKey = item.group || 'other'
    const rows = groups.get(groupKey) || []
    rows.push({ ...item, key: `${groupKey}:${item.id ?? item.name ?? index}` })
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

const groupTotal = (key: string) =>
  groupTotals.value.find(group => group.key === key)?.total || 0

const interiorQuotationTotal = computed(() =>
  groupTotals.value.reduce((total, group) => total + group.total, 0),
)

const subtotalCost = computed(() =>
  (Number(props.constructionCost) || 0) + interiorQuotationTotal.value,
)

const vatAmount = computed(() =>
  isVatEnabled.value ? Math.round(subtotalCost.value * ((props.vatPercent || 10) / 100)) : 0,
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
    `- Thuế VAT (${props.vatPercent}%): ${isVatEnabled.value ? `+${formatNumber(vatAmount.value)} đ (Đã tính)` : 'Chưa bao gồm (Khách không yêu cầu tính)'}`,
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
      const key = `${item.group || 'other'}:${item.id ?? item.name}`
      validKeys.add(key)
      if (!editedAreas.value.has(key)) {
        areas[key] = item.group === 'design' ? (landArea || 80) : (buildingFloorArea || 80)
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
  updateAllScrollIndicators()
  window.addEventListener('scroll', updateAllScrollIndicators, { passive: true })
  window.addEventListener('resize', updateAllScrollIndicators)
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateAllScrollIndicators)
  window.removeEventListener('resize', updateAllScrollIndicators)
})

function itemAmount(item: QuotationRow) {
  return Math.round((Number(areas[item.key]) || 0) * item.unit_price)
}

function markAreaAsEdited(key: string) {
  editedAreas.value.add(key)
}

function groupLabel(group: string, index: number) {
  const normalized = group.toLowerCase()
  if (normalized === 'design') {
    return 'I. CHI PHÍ THIẾT KẾ'
  }
  if (normalized === 'construction') {
    return 'II. CHI PHÍ DỰ TRÙ THI CÔNG'
  }
  if (normalized === 'other') {
    return 'III. HẠNG MỤC KHÁC'
  }
  return `${index + 1}. ${group.replace(/[-_]/g, ' ').toLocaleUpperCase()}`
}
</script>

<style scoped>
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
  font-size: 24px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  margin: 0;
  color: #fff;
  font-size: clamp(20px, 2.2vw, 26px);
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
  font-size: 18px;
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
  font-size: 13px;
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
  font-size: 12px;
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
  font-size: 12px;
  text-align: left;
  text-transform: uppercase;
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
  font-size: 11px;
  line-height: 1.4;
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
  font-size: 12px;
}

.quotation-total > div {
  display: grid;
  gap: 4px;
}

.quotation-total small {
  color: #898989;
  font-size: 11px;
}

.quotation-total-value {
  color: #f5f2eb;
  font-size: clamp(20px, 2.2vw, 26px);
  white-space: nowrap;
}

.summary-area {
  margin: 0;
  color: #c9c9c9;
  font-size: 13px;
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
  font-size: 13px;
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
  font-size: 13px;
  line-height: 1.5;
}

.interior-note-banner i {
  color: #d6b36a;
  font-size: 16px;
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
  font-size: 13px;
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
  font-size: 11px;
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
  font-size: 13px;
}

.vat-status-badge {
  padding: 4px 10px;
  border: 1px solid #5b4b28;
  border-radius: 4px;
  color: #a0a0a0;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.vat-status-badge.is-active {
  border-color: #d6b36a;
  background: rgba(214, 179, 106, 0.15);
  color: #d6b36a;
  font-weight: 600;
}

@media (max-width: 640px) {
  .estimate-table {
    min-width: 700px;
  }

  .summary-table {
    min-width: 420px;
  }

  .table-scroll-indicator {
    display: grid;
    place-items: center;
  }
}
</style>
