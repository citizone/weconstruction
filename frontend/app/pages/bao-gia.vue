<template>
  <main class="quote-page">
    <EditorialPageHero
      title-id="quote-page-title"
      compact
      breadcrumb-home="Trang chủ"
      breadcrumb-label="Báo giá xây dựng"
      eyebrow="DỰ TOÁN THAM KHẢO"
      title="Báo giá xây dựng"
      description="Tùy chỉnh thông tin dự án để xem bảng dự toán minh họa."
      image="/images/pg.webp"
      image-mobile="/images/pg-mobile.webp"
      image-alt="Công trình xây dựng WE Construction"
    />

    <div class="quote-content">
      <!-- <p class="quote-intro">
        Nhập thông tin dự án và lựa chọn hạng mục để xem chi phí dự kiến được cập nhật trực tiếp.
        Các đơn giá trên trang chỉ phục vụ minh họa, không phải báo giá chính thức.
      </p> -->

      <section class="quote-section" aria-labelledby="project-section-title">
        <div class="section-title">
          <span class="section-number" aria-hidden="true">01</span>
          <h2 id="project-section-title">Thông tin dự án</h2>
        </div>

        <div class="project-grid">
          <div class="project-column">
            <div class="quote-field">
              <label for="land-area">Diện tích đất (m²)</label>
              <input
                id="land-area"
                v-model.number="project.landArea"
                type="number"
                min="0.1"
                max="100000"
                step="0.1"
                inputmode="decimal"
                placeholder="Nhập diện tích đất"
                :aria-invalid="Boolean(landAreaError)"
                :aria-describedby="landAreaError ? 'land-area-error' : undefined"
              >
              <p v-if="landAreaError" id="land-area-error" class="field-error" role="alert">{{ landAreaError }}</p>
            </div>
            <div class="quote-field">
              <label for="building-type">Loại công trình</label>
              <CustomSelect
                id="building-type"
                v-model="project.buildingType"
                :options="projectOptions.buildingTypes"
              />
            </div>
            <div class="quote-field">
              <label for="land-location">Vị trí khu đất</label>
              <CustomSelect
                id="land-location"
                v-model="project.landLocation"
                :options="projectOptions.landLocations"
              />
            </div>
            <div class="quote-field">
              <label for="electrical-package">Gói vật tư điện nước</label>
              <CustomSelect
                id="electrical-package"
                v-model="project.electricalPackage"
                :options="projectOptions.materialPackages"
              />
            </div>
          </div>

          <div class="project-column">
            <div class="quote-field">
              <label for="construction-area">Diện tích xây dựng (m²)</label>
              <input
                id="construction-area"
                v-model.number="project.constructionArea"
                type="number"
                min="0.1"
                max="100000"
                step="0.1"
                inputmode="decimal"
                placeholder="Nhập diện tích xây dựng"
                :aria-invalid="Boolean(constructionAreaError)"
                :aria-describedby="constructionAreaError ? 'construction-area-error' : undefined"
              >
              <p v-if="constructionAreaError" id="construction-area-error" class="field-error" role="alert">
                {{ constructionAreaError }}
              </p>
            </div>
            <div class="quote-field">
              <label for="design-style">Phong cách thiết kế</label>
              <CustomSelect
                id="design-style"
                v-model="project.designStyle"
                :options="projectOptions.designStyles"
              />
            </div>
            <div class="quote-field">
              <label for="site-access">Cách thức tiếp cận khu đất</label>
              <CustomSelect
                id="site-access"
                v-model="project.siteAccess"
                :options="projectOptions.siteAccess"
              />
            </div>
            <div class="quote-field">
              <label for="door-package">Gói vật tư hệ thống cửa và công trình</label>
              <CustomSelect
                id="door-package"
                v-model="project.doorPackage"
                :options="projectOptions.materialPackages"
              />
            </div>
          </div>

          <fieldset class="quote-field floor-field">
            <legend>Chọn số tầng</legend>
            <div class="floor-options">
              <label v-for="floor in projectOptions.floors" :key="floor.value" class="check-option">
                <input v-model="selectedFloors" type="checkbox" :value="floor.value">
                <span>{{ floor.label }}</span>
              </label>
            </div>
          </fieldset>
        </div>
      </section>

      <section class="quote-section" aria-labelledby="structure-section-title">
        <div class="section-title">
          <span class="section-number" aria-hidden="true">02</span>
          <h2 id="structure-section-title">Kết cấu</h2>
        </div>

        <div class="structure-grid">
          <div class="quote-field">
            <label for="foundation">Móng</label>
            <CustomSelect
              id="foundation"
              v-model="project.foundation"
              :options="projectOptions.foundations"
            />
          </div>
          <div class="quote-field">
            <label for="ground-floor-structure">Tầng 1 (Trệt)</label>
            <CustomSelect
              id="ground-floor-structure"
              v-model="project.groundFloorStructure"
              :options="projectOptions.groundFloorStructures"
            />
          </div>
          <div class="quote-field">
            <label for="roof">Mái</label>
            <CustomSelect
              id="roof"
              v-model="project.roof"
              :options="projectOptions.roofs"
            />
          </div>
        </div>
      </section>

      <section class="quote-section" aria-labelledby="estimate-section-title">
        <div class="section-title">
          <span class="section-number" aria-hidden="true">03</span>
          <h2 id="estimate-section-title">Bảng báo giá dự toán</h2>
        </div>

        <div class="table-scroll" tabindex="0" aria-label="Bảng báo giá dự toán, cuộn ngang để xem thêm">
          <table class="estimate-table">
            <caption class="visually-hidden">Các hạng mục và chi phí dự toán tham khảo</caption>
            <colgroup>
              <col class="item-column">
              <col class="area-column">
              <col class="unit-column">
              <col class="amount-column">
            </colgroup>
            <thead>
              <tr>
                <th scope="col">Hạng mục</th>
                <th scope="col">Diện tích (m²)</th>
                <th scope="col">Đơn giá (VNĐ/m²)</th>
                <th scope="col">Thành tiền (VNĐ)</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="group in quoteGroups" :key="group.id">
                <tr class="group-row">
                  <th colspan="4" scope="colgroup">{{ group.label }}</th>
                </tr>
                <tr v-for="item in rowsForGroup(group.id)" :key="item.id">
                  <th scope="row" class="item-cell">
                    <label class="item-choice">
                      <input v-model="selectedQuoteItems" type="checkbox" :value="item.id">
                      <span>
                        <strong>{{ item.name }}</strong>
                        <span class="item-description">{{ item.description }}</span>
                      </span>
                    </label>
                  </th>
                  <td>
                    <input
                      v-model.number="quoteItemAreas[item.id]"
                      class="area-input"
                      type="number"
                      min="0"
                      max="100000"
                      step="0.1"
                      inputmode="decimal"
                      :aria-label="`Diện tích tính giá cho ${item.name}`"
                    >
                  </td>
                  <td>{{ formatCurrency(item.unitPrice) }}</td>
                  <td class="money-cell">
                    {{ isQuoteItemSelected(item.id) ? formatCurrency(item.amount) : '—' }}
                  </td>
                </tr>
              </template>
            </tbody>
            <tfoot>
              <tr class="grand-total-row">
                <th scope="row" colspan="3">
                  <span>
                    <p>Tổng giá trị báo giá dự toán</p>
                    <span class="item-description">(Thiết kế: 0 đ + Thi công: 0 đ)</span>
                  </span>
                </th>
                <td class="money-cell">{{ formatCurrency(quoteTotal) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

      <section class="quote-section" aria-labelledby="summary-section-title">
        <div class="section-title">
          <span class="section-number" aria-hidden="true">04</span>
          <h2 id="summary-section-title">Tổng hợp khái toán chi tiết</h2>
        </div>

        <div class="estimate-area-banner">
          <span>Tổng diện tích:</span>
          <strong>{{ formatArea(validConstructionArea) }}</strong>
        </div>
        <div class="table-scroll" tabindex="0" aria-label="Bảng tổng hợp khái toán, cuộn ngang để xem thêm">
          <table class="summary-table">
            <caption class="visually-hidden">Tổng hợp khái toán xây dựng và hoàn thiện</caption>
            <thead>
              <tr>
                <th scope="col">Hạng mục</th>
                <th scope="col">Hồ sơ hoàn thiện</th>
                <th scope="col">Hồ sơ vị trí xây dựng</th>
                <th scope="col">Thành tiền (VNĐ)</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <th scope="row">Phần thô và nhân công hoàn thiện</th>
                <td>Phần thô + nhân công</td>
                <td>{{ locationDescription }}</td>
                <td class="money-cell">{{ formatCurrency(constructionTotal) }}</td>
              </tr>
              <tr>
                <th scope="row">Phần vật tư hoàn thiện</th>
                <td>{{ selectedPackageLabel }}</td>
                <td>{{ locationDescription }}</td>
                <td class="money-cell">{{ formatCurrency(finishingMaterialsTotal) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="summary-total">
          <span>Chi phí đầu tư xây dựng và hoàn thiện cơ bản</span>
          <strong>{{ formatCurrency(constructionAndFinishingTotal) }}</strong>
        </div>
      </section>

      <section class="quote-section investor-section" aria-labelledby="investor-section-title">
        <div class="section-title">
          <span class="section-number" aria-hidden="true">05</span>
          <h2 id="investor-section-title">Thông tin chủ đầu tư</h2>
        </div>

        <form class="investor-form" novalidate @submit.prevent="submitInvestorForm">
          <div class="investor-fields">
            <div class="quote-field">
              <label for="investor-name">Họ và tên</label>
              <input
                id="investor-name"
                v-model="investor.name"
                type="text"
                autocomplete="name"
                placeholder="Nhập họ và tên"
                :aria-invalid="Boolean(visibleFormErrors.name)"
                :aria-describedby="visibleFormErrors.name ? 'investor-name-error' : undefined"
              >
              <p v-if="visibleFormErrors.name" id="investor-name-error" class="field-error" role="alert">
                {{ visibleFormErrors.name }}
              </p>
            </div>
            <div class="quote-field">
              <label for="investor-phone">Số điện thoại</label>
              <input
                id="investor-phone"
                v-model="investor.phone"
                type="tel"
                inputmode="tel"
                autocomplete="tel"
                placeholder="Nhập số điện thoại"
                :aria-invalid="Boolean(visibleFormErrors.phone)"
                :aria-describedby="visibleFormErrors.phone ? 'investor-phone-error' : undefined"
              >
              <p v-if="visibleFormErrors.phone" id="investor-phone-error" class="field-error" role="alert">
                {{ visibleFormErrors.phone }}
              </p>
            </div>
            <div class="quote-field">
              <label for="investor-email">Email</label>
              <input
                id="investor-email"
                v-model="investor.email"
                type="email"
                autocomplete="email"
                placeholder="Nhập email"
                :aria-invalid="Boolean(visibleFormErrors.email)"
                :aria-describedby="visibleFormErrors.email ? 'investor-email-error' : undefined"
              >
              <p v-if="visibleFormErrors.email" id="investor-email-error" class="field-error" role="alert">
                {{ visibleFormErrors.email }}
              </p>
            </div>
          </div>

          <button class="button-gold investor-submit" type="submit" :disabled="isSubmitting">
            {{ isSubmitting ? 'Đang xử lý yêu cầu…' : 'Liên hệ tư vấn & Nhận khái toán' }}
          </button>
          <p v-if="formStatus" class="form-status" role="status">{{ formStatus }}</p>
        </form>
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import CustomSelect from '~/components/common/CustomSelect.vue'
import { defaultSelectedFloors, defaultSelectedQuoteItems, projectOptions } from '~/data/quoteEstimate'
import type { QuoteItem } from '~/data/quoteEstimate'

const project = ref({
  landArea: 100,
  constructionArea: 200,
  buildingType: 'townhouse',
  designStyle: 'modern',
  landLocation: 'main-road',
  siteAccess: 'large-truck',
  electricalPackage: 'standard',
  doorPackage: 'standard',
  foundation: 'piles',
  groundFloorStructure: 'reinforced-concrete',
  roof: 'concrete'
})

const selectedFloors = ref([...defaultSelectedFloors])
const selectedQuoteItems = ref([...defaultSelectedQuoteItems])
const quoteGroups = [
  { id: 'design', label: 'I. CHI PHÍ THIẾT KẾ' },
  { id: 'construction', label: 'II. CHI PHÍ PHỤ TRỢ THI CÔNG' }
] as const

const validLandArea = computed(() => validPositiveArea(project.value.landArea))
const validConstructionArea = computed(() => validPositiveArea(project.value.constructionArea))
const landAreaError = computed(() => validateArea(project.value.landArea, 'diện tích đất'))
const constructionAreaError = computed(() => validateArea(project.value.constructionArea, 'diện tích xây dựng'))

const estimatedArea = computed(() => {
  const floorCoefficient = projectOptions.floors
    .filter(floor => selectedFloors.value.includes(floor.value))
    .reduce((sum, floor) => sum + floor.coefficient, 0)
  return roundArea(validConstructionArea.value * floorCoefficient)
})

const quoteItemAreas = ref<Record<string, number>>({})

watch(
  [estimatedArea, validLandArea],
  ([constructionArea, landArea]) => {
    for (const item of projectOptions.items) {
      if (item.areaSource === 'manual') {
        quoteItemAreas.value[item.id] ??= item.initialArea ?? 0
      } else {
        quoteItemAreas.value[item.id] = item.areaSource === 'land' ? landArea : constructionArea
      }
    }
  },
  { immediate: true }
)

const selectedLocation = computed(() =>
  projectOptions.landLocations.find(option => option.value === project.value.landLocation) || projectOptions.landLocations[0]
)
const selectedBuildingType = computed(() =>
  projectOptions.buildingTypes.find(option => option.value === project.value.buildingType) || projectOptions.buildingTypes[0]
)
const selectedAccess = computed(() =>
  projectOptions.siteAccess.find(option => option.value === project.value.siteAccess) || projectOptions.siteAccess[0]
)
const selectedFoundation = computed(() =>
  projectOptions.foundations.find(option => option.value === project.value.foundation) || projectOptions.foundations[0]
)
const selectedGroundFloorStructure = computed(() =>
  projectOptions.groundFloorStructures.find(option => option.value === project.value.groundFloorStructure) || projectOptions.groundFloorStructures[0]
)
const selectedRoof = computed(() =>
  projectOptions.roofs.find(option => option.value === project.value.roof) || projectOptions.roofs[0]
)
const selectedPackage = computed(() =>
  projectOptions.materialPackages.find(option => option.value === project.value.electricalPackage) || projectOptions.materialPackages[0]
)

const siteFactor = computed(() => selectedLocation.value.factor * selectedAccess.value.factor)
const constructionFactor = computed(() =>
  siteFactor.value
  * selectedBuildingType.value.factor
  * selectedFoundation.value.factor
  * selectedGroundFloorStructure.value.factor
  * selectedRoof.value.factor
)

const quoteRows = computed(() => projectOptions.items.map((item: QuoteItem) => {
  const area = validQuoteItemArea(quoteItemAreas.value[item.id])
  const unitPrice = Math.round(item.unitPrice * (item.group === 'construction' ? constructionFactor.value : 1))
  return {
    ...item,
    area,
    unitPrice,
    amount: Math.round(area * unitPrice)
  }
}))

const designTotal = computed(() => selectedGroupTotal('design'))
const constructionTotal = computed(() => selectedGroupTotal('construction'))
const quoteTotal = computed(() => designTotal.value + constructionTotal.value)

const selectedFinishPackage = computed(() =>
  projectOptions.materialPackages.find(option => option.value === project.value.doorPackage) || projectOptions.materialPackages[0]
)
const selectedPackageLabel = computed(() => `${selectedFinishPackage.value.label} — ${selectedPackage.value.label}`)
const finishingMaterialsTotal = computed(() =>
  Math.round(
    validConstructionArea.value
    * (selectedFinishPackage.value.finishRate + selectedPackage.value.electricalRate)
    * siteFactor.value
  )
)
const constructionAndFinishingTotal = computed(() => constructionTotal.value + finishingMaterialsTotal.value)
const locationDescription = computed(() => `${selectedLocation.value.label} · ${selectedAccess.value.label}`)

const investor = ref({ name: '', phone: '', email: '' })
const submissionAttempted = ref(false)
const isSubmitting = ref(false)
const formStatus = ref('')
const formErrors = computed(() => {
  const normalizedPhone = investor.value.phone.replace(/[\s().-]/g, '')
  return {
    name: investor.value.name.trim() ? '' : 'Vui lòng nhập họ và tên.',
    phone: /^(?:\+?84|0)\d{8,10}$/.test(normalizedPhone)
      ? ''
      : 'Vui lòng nhập số điện thoại hợp lệ.',
    email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(investor.value.email.trim())
      ? ''
      : 'Vui lòng nhập địa chỉ email hợp lệ.'
  }
})
const visibleFormErrors = computed(() => submissionAttempted.value
  ? formErrors.value
  : { name: '', phone: '', email: '' }
)

function validPositiveArea(value: number): number {
  const area = Number(value)
  return Number.isFinite(area) && area > 0 && area <= 100_000 ? area : 0
}

function validateArea(value: number, label: string): string {
  const area = Number(value)
  if (!Number.isFinite(area) || area <= 0) return `Vui lòng nhập ${label} lớn hơn 0.`
  if (area > 100_000) return `${label} không được vượt quá 100.000 m².`
  return ''
}

function roundArea(value: number): number {
  return Math.round(value * 10) / 10
}

function validQuoteItemArea(value: number | undefined): number {
  const area = Number(value)
  return Number.isFinite(area) && area >= 0 && area <= 100_000 ? area : 0
}

function isQuoteItemSelected(id: string): boolean {
  return selectedQuoteItems.value.includes(id)
}

function rowsForGroup(group: QuoteItem['group']) {
  return quoteRows.value.filter(item => item.group === group)
}

function selectedGroupTotal(group: QuoteItem['group']): number {
  return quoteRows.value
    .filter(item => item.group === group && isQuoteItemSelected(item.id))
    .reduce((total, item) => total + item.amount, 0)
}

function formatCurrency(amount: number): string {
  return `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(amount)} ₫`
}

function formatArea(area: number): string {
  if (!area) return '—'
  return `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 }).format(area)} m²`
}

async function submitInvestorForm(): Promise<void> {
  submissionAttempted.value = true
  formStatus.value = ''

  if (Object.values(formErrors.value).some(Boolean)) return

  isSubmitting.value = true
  await new Promise<void>(resolve => setTimeout(resolve, 650))
  isSubmitting.value = false
  formStatus.value = 'Yêu cầu tư vấn đã được ghi nhận trong bản demo. Thông tin chưa được gửi hoặc lưu lên hệ thống.'
}

useHead({
  title: 'Báo giá xây dựng tham khảo',
  meta: [
    {
      name: 'description',
      content: 'Công cụ dự toán chi phí xây dựng tham khảo của WE Construction. Đơn giá trên trang chỉ phục vụ minh họa.'
    }
  ],
  link: [{ rel: 'canonical', href: 'https://wecons.vn/bao-gia' }]
})
</script>

<style scoped>
.quote-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
  font-size: 18px;
}

.quote-page :deep(.editorial-hero--compact) {
  min-height: clamp(320px, 36vw, 480px);
}

.quote-page :deep(.editorial-breadcrumb) {
  flex-wrap: wrap;
  font-size: 18px;
}

.quote-page :deep(.editorial-breadcrumb a .fa-house) {
  font-size: 18px;
}

.quote-content {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(52px, 7vw, 88px) 0;
}

.quote-intro {
  max-width: 900px;
  margin-bottom: 36px;
  color: var(--color-muted);
  font-size: 18px;
  line-height: 1.7;
}

.quote-section {
  margin-top: 30px;
  padding: clamp(24px, 4vw, 42px);
  border: 1px solid var(--color-border);
  background: var(--color-bg-soft);
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 30px;
}

.section-number {
  flex: 0 0 auto;
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 24px;
  font-style: italic;
}

.section-title h2 {
  color: var(--color-text);
  font-size: clamp(24px, 2.4vw, 30px);
  font-weight: 500;
  line-height: 1.3;
}

.project-grid {
  display: flex;
  align-items: stretch;
  gap: 26px 0;
}

.project-column {
  display: flex;
  flex: 1 1 0;
  flex-direction: column;
  gap: 24px;
  min-width: 0;
  padding: 0 28px;
  border-right: 1px solid rgba(214, 179, 106, 0.2);
}

.project-column:first-child {
  padding-left: 0;
}

.project-column:nth-child(2) {
  flex-grow: 1.05;
}

.structure-grid,
.investor-fields {
  display: flex;
  flex-wrap: wrap;
  gap: 26px 24px;
}

.structure-grid > .quote-field,
.investor-fields > .quote-field {
  flex: 1 1 calc((100% - 48px) / 3);
}

.quote-field {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}

.quote-field > label,
.quote-field > legend {
  color: var(--color-text);
  font-size: 18px;
  font-weight: 500;
  line-height: 1.5;
}

.quote-field input,
.quote-field :deep(.custom-select-control) {
  width: 100%;
  min-height: 54px;
  padding: 12px 14px;
  border: 1px solid rgba(245, 242, 235, 0.25);
  border-radius: 0;
  outline: none;
  background: #10100f;
  color: var(--color-text);
  font-size: 18px;
  line-height: 1.4;
}

.quote-field input::placeholder {
  color: #aaa7a0;
  opacity: 1;
}

.quote-field input:focus-visible,
.quote-field :deep(.custom-select-control:focus-visible) {
  border-color: var(--color-gold);
  outline: 2px solid rgba(214, 179, 106, 0.45);
  outline-offset: 2px;
}

.field-help,
.section-note,
.form-note {
  color: var(--color-muted);
  font-size: 18px;
  line-height: 1.6;
}

.floor-field {
  flex: 0.9 1 0;
  min-width: 0;
  margin: 0;
  padding-left: 28px;
  border: 0;
  border-left: 1px solid rgba(214, 179, 106, 0.2);
}

.floor-field legend {
  margin-bottom: 16px;
}

.floor-options {
  display: flex;
  flex-wrap: wrap;
  gap: 12px 16px;
}

.floor-options > .check-option {
  flex: 1 1 calc((100% - 16px) / 2);
}

.check-option,
.item-choice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  min-width: 0;
  color: #e4e0d8;
  font-size: 18px;
  line-height: 1.5;
  cursor: pointer;
}

.check-option {
  /* min-height: 46px; */
  align-items: center;
  /* padding: 8px 10px;
  border: 1px solid rgba(245, 242, 235, 0.14); */
}

.check-option input,
.item-choice input {
  width: 22px;
  height: 22px;
  min-height: 32px;
  flex: 0 0 22px;
  margin-top: 2px;
  accent-color: var(--color-gold);
}

.check-option input:focus-visible,
.item-choice input:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.table-scroll {
  max-width: 100%;
  overflow-x: auto;
  overscroll-behavior-inline: contain;
  border: 1px solid rgba(214, 179, 106, 0.22);
}

.table-scroll:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 4px;
}

.estimate-table,
.summary-table {
  width: 100%;
  min-width: 1000px;
  border-collapse: collapse;
  text-align: left;
}

.estimate-table .item-column {
  width: 48%;
}

.estimate-table .area-column {
  width: 15%;
}

.estimate-table .unit-column {
  width: 18%;
}

.estimate-table .amount-column {
  width: 19%;
}

.estimate-table th,
.estimate-table td,
.summary-table th,
.summary-table td {
  padding: 16px 18px;
  border-bottom: 1px solid rgba(214, 179, 106, 0.18);
  color: #e4e0d8;
  font-size: 18px;
  line-height: 1.5;
  vertical-align: middle;
}

.estimate-table thead th,
.summary-table thead th {
  background: #D9A62E0D;
  color: var(--color-text);
  font-weight: 600;
}

.estimate-table .group-row th {
  padding-top: 18px;
  padding-bottom: 18px;
  background: #191918;
  color: var(--color-gold);
  font-size: 18px;
  font-weight: 600;
  letter-spacing: 0.04em;
}

.item-cell {
  font-weight: 400;
}

.item-choice {
  align-items: flex-start;
}

.item-choice > span {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.item-choice strong {
  color: var(--color-text);
  font-size: 18px;
  font-weight: 500;
}

.item-description {
  color: var(--color-muted);
  font-size: 18px;
  font-weight: 400;
}

.money-cell {
  color: var(--color-text) !important;
  font-weight: 600;
  text-align: right;
  white-space: nowrap;
}

.estimate-table td:nth-child(2),
.estimate-table td:nth-child(3) {
  white-space: nowrap;
}

.estimate-table .area-input {
  width: 120px;
  min-height: 46px;
  padding: 8px 10px;
  border: 1px solid rgba(245, 242, 235, 0.25);
  border-radius: 0;
  outline: none;
  background: #10100f;
  color: var(--color-text);
  font-size: 18px;
}

.estimate-table .area-input:focus-visible {
  border-color: var(--color-gold);
  outline: 2px solid rgba(214, 179, 106, 0.45);
  outline-offset: 2px;
}

.estimate-table tfoot th,
.estimate-table tfoot td {
  border-bottom: 0;
}

.estimate-table tfoot th {
  text-align: right;
}

.estimate-table tfoot .grand-total-row th,
.estimate-table tfoot .grand-total-row td {
  border-top: 1px solid var(--color-gold);
  color: var(--color-champagne) !important;
  font-size: 24px;
}

.section-note {
  margin-top: 18px;
}

.estimate-area-banner {
  display: flex;
  justify-content: flex-end;
  align-items: baseline;
  gap: 5px;
  margin-bottom: 16px;
  color: var(--color-muted);
  font-size: 18px;
  text-align: start;
}

.estimate-area-banner strong {
  color: var(--color-text);
  font-size: 18px;
  font-weight: 600;
  white-space: nowrap;
}

.summary-table {
  min-width: 900px;
}

.summary-table th:first-child {
  width: 36%;
}

.summary-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 24px;
  margin-top: 22px;
  padding: 22px;
  border: 1px solid rgba(214, 179, 106, 0.35);
}

.summary-total span {
  color: var(--color-text);
  font-size: 18px;
  line-height: 1.5;
}

.summary-total strong {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: clamp(26px, 3vw, 34px);
  font-weight: 500;
  text-align: right;
  white-space: nowrap;
}

.investor-form {
  display: flex;
  flex-direction: column;
  gap: 26px;
}

.investor-fields {
  align-items: start;
}

.field-error {
  color: #ffb4a9;
  font-size: 18px;
  line-height: 1.5;
}

.quote-field input[aria-invalid="true"] {
  border-color: #ff8a7a;
}

.investor-submit {
  align-self: center;
  min-height: 58px;
  padding: 12px 24px;
  font-size: 18px;
  letter-spacing: 0.02em;
  text-align: center;
}

.investor-submit:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 4px;
}

.investor-submit:disabled {
  cursor: wait;
  opacity: 0.7;
}

.form-status {
  padding: 16px;
  border: 1px solid rgba(141, 207, 165, 0.6);
  background: rgba(36, 90, 57, 0.2);
  color: #c8f0d4;
  font-size: 18px;
  line-height: 1.6;
  text-align: center;
}

.form-note {
  text-align: center;
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  clip-path: inset(50%);
}

@media (max-width: 900px) {
  .project-grid {
    flex-wrap: wrap;
  }

  .project-column {
    flex-basis: calc(50% - 14px);
    padding: 0 18px 0 0;
    border-right: 1px solid rgba(214, 179, 106, 0.2);
  }

  .project-column:nth-child(2) {
    padding: 0 0 0 18px;
    border-right: 0;
  }

  .floor-field {
    flex: 1 1 100%;
    padding-left: 0;
    border-left: 0;
  }

  .floor-options {
    gap: 12px 16px;
  }

  .floor-options > .check-option {
    flex-basis: calc((100% - 64px) / 5);
  }

  .structure-grid > .quote-field,
  .investor-fields > .quote-field {
    flex-basis: calc((100% - 24px) / 2);
  }

  .investor-fields {
    gap: 26px 24px;
  }
}

@media (max-width: 600px) {
  .quote-content {
    padding-top: 42px;
    padding-bottom: 56px;
  }

  .quote-section {
    margin-top: 22px;
    padding: 22px 16px;
  }

  .section-title {
    gap: 12px;
    margin-bottom: 24px;
  }

  .project-grid,
  .project-column,
  .structure-grid,
  .investor-fields {
    flex-direction: column;
    gap: 20px;
  }

  .project-column,
  .project-column:nth-child(2) {
    flex-basis: auto;
    padding: 0;
    border-right: 0;
  }

  .structure-grid > .quote-field,
  .investor-fields > .quote-field {
    flex-basis: auto;
  }

  .floor-options {
    flex-direction: row;
    gap: 10px;
  }

  .floor-options > .check-option {
    flex-basis: calc((100% - 10px) / 2);
  }

  .check-option {
    padding: 8px;
  }

  .estimate-area-banner,
  .summary-total {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
    padding: 18px 14px;
  }

  .summary-total strong {
    text-align: left;
    white-space: normal;
  }

  .investor-submit {
    width: 100%;
  }
}
</style>
