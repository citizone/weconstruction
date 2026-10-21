<template>
  <main class="pricing-page">
    <EditorialPageHero
      title-id="pricing-title"
      eyebrow="PROJECT ESTIMATOR"
      title="Định hình phạm vi"
      title-accent="cho công trình của bạn"
      description="Điều chỉnh các lựa chọn để xem cách cấu hình công trình ảnh hưởng tới một ước tính tham khảo."
      image="/images/pg.webp"
      image-alt="Không gian biệt thự đương đại với ánh sáng kiến trúc"
      cta-label="TRAO ĐỔI VỚI CHÚNG TÔI"
      cta-to="/consultation#consultation-form"
      caption="ESTIMATE TOOL · NOT A QUOTATION"
    />

    <section class="calculator-section" aria-labelledby="calculator-heading">
      <div class="calculator-intro">
        <p class="eyebrow"><span></span> CONFIGURE YOUR PROJECT</p>
        <h2 id="calculator-heading">Một ước tính<br><em>từ lựa chọn ban đầu</em></h2>
        <p>Chọn loại công trình, quy mô và các hạng mục bạn muốn tham khảo. Bạn có thể thay đổi lựa chọn bất cứ lúc nào.</p>
        <div class="estimate-notice" role="note">
          <span aria-hidden="true">!</span>
          <p><strong>{{ pricingEstimateNotice }}</strong> Đơn giá xây dựng thực tế của WE Construction chưa được cung cấp để tính toán. Các con số chỉ minh họa cách calculator hoạt động và không được dùng làm căn cứ dự toán hoặc quyết định xây dựng.</p>
        </div>
      </div>

      <div class="calculator-panel">
        <div class="calculator-controls">
          <fieldset class="calculator-fieldset">
            <legend>01 / LOẠI CÔNG TRÌNH</legend>
            <div class="choice-list choice-list-inline">
              <label v-for="type in buildingTypes" :key="type.value" class="choice-item">
                <input v-model="buildingType" type="radio" name="buildingType" :value="type.value">
                <span>{{ type.label }}</span>
              </label>
            </div>
          </fieldset>

          <div class="calculator-field-row">
            <div class="calculator-field">
              <label for="floor-area">Diện tích mỗi sàn (m²)</label>
              <input id="floor-area" v-model.number="floorArea" type="number" min="20" max="2000" step="1" inputmode="numeric" aria-describedby="area-help">
              <small id="area-help">Nhập từ 20 đến 2.000 m² / sàn</small>
            </div>
            <div class="calculator-field">
              <label for="floor-count">Số tầng</label>
              <select id="floor-count" v-model.number="floorCount">
                <option v-for="floors in floorCountOptions" :key="floors" :value="floors">{{ floors }} tầng</option>
              </select>
            </div>
          </div>
          <p v-if="areaError" class="calculator-error" role="alert">{{ areaError }}</p>

          <fieldset class="calculator-fieldset">
            <legend>02 / GÓI THI CÔNG <span>CHỌN MỘT</span></legend>
            <div class="choice-list">
              <label v-for="option in constructionPackages" :key="option.value" class="package-choice">
                <input v-model="packageType" type="radio" name="constructionPackage" :value="option.value">
                <span>
                  <strong>{{ option.label }}</strong>
                  <small>{{ option.description }}</small>
                </span>
              </label>
            </div>
          </fieldset>

          <fieldset class="calculator-fieldset">
            <legend>03 / HẠNG MỤC TÙY CHỌN <span>CÓ THỂ CHỌN NHIỀU</span></legend>
            <div class="choice-list">
              <label class="choice-item">
                <input v-model="includeDesign" type="checkbox">
                <span>Thiết kế kiến trúc <small>{{ formatCurrency(designServiceRate) }} / m²</small></span>
              </label>
              <label v-for="service in optionalServices" :key="service.id" class="choice-item">
                <input v-model="selectedAddons" type="checkbox" :value="service.id">
                <span>{{ service.label }} <small>{{ formatCurrency(service.ratePerSqm) }} / m²</small></span>
              </label>
            </div>
          </fieldset>
        </div>

        <aside class="estimate-summary" aria-live="polite">
          <p class="estimate-summary-label">LOẠI CÔNG TRÌNH</p>
          <p class="estimate-building-type">{{ selectedBuildingTypeLabel }}</p>
          <div class="estimate-rule"></div>
          <p class="estimate-summary-label">TỔNG DIỆN TÍCH SÀN</p>
          <p class="estimate-area">{{ isValidArea ? formatArea(totalArea) : '—' }}</p>
          <div class="estimate-rule"></div>
          <p class="estimate-summary-label">ƯỚC TÍNH THAM KHẢO</p>
          <p class="estimate-total">{{ isValidArea ? formatCurrency(totalEstimate) : '—' }}</p>
          <ul class="estimate-breakdown">
            <li v-for="line in breakdown" :key="line.label">
              <span>{{ line.label }}</span><strong>{{ formatCurrency(line.amount) }}</strong>
            </li>
          </ul>
          <button class="calculator-reset" type="button" @click="resetCalculator">ĐẶT LẠI LỰA CHỌN <span aria-hidden="true">↺</span></button>
          <NuxtLink class="estimate-cta" to="/consultation#consultation-form">TRAO ĐỔI VỀ CẤU HÌNH <span aria-hidden="true">↗</span></NuxtLink>
          <p class="estimate-disclaimer">Kết quả chỉ là minh họa theo dữ liệu demo, không phải báo giá ràng buộc. Phạm vi và chi phí thực tế cần được WE Construction xác nhận theo hồ sơ công trình.</p>
        </aside>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import { useNavigation } from '~/composables/useNavigation'
import pricingData from '~/data/pricingEstimate.json'
import type { BuildingType, ConstructionPackage, ConstructionPackageOption } from '~/types/content'

const {
  buildingTypes,
  constructionPackages,
  designServiceRate,
  floorCountOptions,
  optionalServices,
  pricingEstimateNotice,
} = pricingData as {
  buildingTypes: Array<{ value: BuildingType; label: string }>
  constructionPackages: ConstructionPackageOption[]
  designServiceRate: number
  floorCountOptions: number[]
  optionalServices: Array<{ id: string; label: string; ratePerSqm: number }>
  pricingEstimateNotice: string
}

definePageMeta({ alias: ['/bao-gia'] })

const buildingType = ref<BuildingType>('townhouse')
const floorArea = ref(100)
const floorCount = ref(2)
const packageType = ref<ConstructionPackage>('standard')
const includeDesign = ref(false)
const selectedAddons = ref<string[]>([])

const areaError = computed(() => {
  if (!Number.isInteger(floorArea.value) || floorArea.value < 20 || floorArea.value > 2000) {
    return 'Diện tích mỗi sàn phải là số nguyên từ 20 đến 2.000 m².'
  }
  return ''
})
const isValidArea = computed(() => !areaError.value)
const totalArea = computed(() => floorArea.value * floorCount.value)
const selectedPackage = computed(() => constructionPackages.find(item => item.value === packageType.value))
const selectedBuildingTypeLabel = computed(() => buildingTypes.find(item => item.value === buildingType.value)?.label || '')
const breakdown = computed(() => {
  if (!isValidArea.value || !selectedPackage.value) return []
  const lines = [
    { label: selectedPackage.value.label, amount: totalArea.value * selectedPackage.value.ratePerSqm },
  ]
  if (includeDesign.value) {
    lines.push({ label: 'Thiết kế kiến trúc', amount: totalArea.value * designServiceRate })
  }
  optionalServices.filter(service => selectedAddons.value.includes(service.id)).forEach((service) => {
    lines.push({ label: service.label, amount: totalArea.value * service.ratePerSqm })
  })
  return lines
})
const totalEstimate = computed(() => breakdown.value.reduce((total, line) => total + line.amount, 0))

function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(amount)
}

function formatArea(area: number): string {
  return `${new Intl.NumberFormat('vi-VN').format(area)} m²`
}

function resetCalculator(): void {
  buildingType.value = 'townhouse'
  floorArea.value = 100
  floorCount.value = 2
  packageType.value = 'standard'
  includeDesign.value = false
  selectedAddons.value = []
}

const { siteUrl } = useNavigation()
const title = 'Công cụ ước tính chi phí xây dựng | WE Construction'
const description = 'Điều chỉnh quy mô và hạng mục để xem ước tính demo cho công trình. Kết quả không phải đơn giá chính thức hoặc báo giá.'
useHead({
  title,
  meta: [{ name: 'description', content: description }, { property: 'og:title', content: title }, { property: 'og:description', content: description }],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/pricing` }],
})

</script>

<style scoped>
.pricing-page { --page-gutter: clamp(22px,5.4vw,78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.calculator-section { width: min(1280px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding: clamp(82px,9vw,125px) 0; }
.calculator-intro { max-width: 720px; margin-bottom: 42px; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.calculator-intro h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(36px,4.4vw,58px); font-weight: 500; letter-spacing: -1.8px; line-height: 1.13; }
.calculator-intro h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.calculator-intro > p:not(.eyebrow) { max-width: 580px; margin-top: 17px; color: var(--color-muted); font-size: 13px; line-height: 1.8; }
.estimate-notice { display: grid; grid-template-columns: 25px minmax(0,1fr); gap: 12px; margin-top: 23px; padding: 16px 0; border-top: 1px solid rgba(214,179,106,.5); border-bottom: 1px solid rgba(214,179,106,.25); }
.estimate-notice > span { display: grid; width: 20px; height: 20px; place-items: center; border: 1px solid var(--color-gold); color: var(--color-gold); font-family: var(--font-serif); font-size: 12px; }
.estimate-notice p { color: var(--color-muted); font-size: 10px; line-height: 1.8; }
.estimate-notice strong { color: var(--color-champagne); font-size: 9px; letter-spacing: .5px; }
.calculator-panel { display: grid; grid-template-columns: minmax(0,1.25fr) minmax(280px,.75fr); border-top: 1px solid var(--color-border); }
.calculator-controls { padding: 30px 42px 30px 0; }
.calculator-fieldset { margin-bottom: 28px; padding: 0; border: 0; }
.calculator-fieldset legend { margin-bottom: 15px; color: var(--color-text); font-size: 9px; font-weight: 600; letter-spacing: 1.2px; }
.calculator-fieldset legend span { margin-left: 8px; color: var(--color-subtle); font-size: 7px; }
.choice-list { display: grid; gap: 10px; }
.choice-list-inline { grid-template-columns: repeat(2,minmax(0,1fr)); }
.choice-item, .package-choice { display: flex; align-items: flex-start; gap: 10px; color: #d6d2ca; font-size: 11px; line-height: 1.6; cursor: pointer; }
.choice-item input, .package-choice input { width: 15px; height: 15px; flex: 0 0 15px; margin-top: 2px; accent-color: var(--color-gold); }
.choice-item input:focus-visible, .package-choice input:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 3px; }
.choice-item small { display: block; margin-top: 3px; color: var(--color-subtle); font-size: 9px; }
.package-choice { padding: 12px 0; border-bottom: 1px solid rgba(245,242,235,.1); }
.package-choice strong, .package-choice small { display: block; }
.package-choice strong { color: var(--color-text); font-size: 11px; font-weight: 500; }
.package-choice small { margin-top: 4px; color: var(--color-subtle); font-size: 9px; }
.calculator-field-row { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 16px; margin-bottom: 14px; }
.calculator-field { display: grid; gap: 8px; }
.calculator-field label { color: var(--color-text); font-size: 11px; }
.calculator-field input, .calculator-field select { width: 100%; min-height: 45px; padding: 10px 12px; border: 1px solid rgba(245,242,235,.18); border-radius: 0; outline: none; background: #10100f; color: var(--color-text); font-size: 13px; }
.calculator-field input:focus-visible, .calculator-field select:focus-visible { border-color: var(--color-gold); }
.calculator-field small { color: var(--color-subtle); font-size: 9px; }
.calculator-error { margin: -5px 0 20px; color: #e3a394; font-size: 11px; }
.estimate-summary { align-self: stretch; padding: 30px 0 28px 30px; border-left: 1px solid var(--color-border); background: #111; }
.estimate-summary-label { color: var(--color-subtle); font-size: 8px; font-weight: 600; letter-spacing: 1.2px; }
.estimate-building-type { margin-top: 7px; color: var(--color-text); font-size: 15px; }
.estimate-area { margin-top: 7px; color: var(--color-text); font-size: 21px; }
.estimate-rule { height: 1px; margin: 24px 0; background: var(--color-border); }
.estimate-total { margin-top: 8px; color: var(--color-champagne); font-family: var(--font-serif); font-size: clamp(27px,3.4vw,42px); line-height: 1.2; overflow-wrap: anywhere; }
.estimate-breakdown { display: grid; gap: 12px; margin-top: 23px; padding: 18px 0; border-top: 1px solid rgba(245,242,235,.1); border-bottom: 1px solid rgba(245,242,235,.1); list-style: none; }
.estimate-breakdown li { display: flex; justify-content: space-between; gap: 12px; color: var(--color-muted); font-size: 9px; line-height: 1.6; }
.estimate-breakdown strong { flex: 0 0 auto; color: #e9e5dc; font-weight: 500; text-align: right; }
.calculator-reset { display: block; margin-top: 20px; padding: 9px 0; border: 0; background: none; color: var(--color-muted); font-size: 8px; font-weight: 600; letter-spacing: 1px; cursor: pointer; }
.calculator-reset:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 3px; }
.estimate-cta { display: flex; min-height: 48px; align-items: center; justify-content: space-between; gap: 14px; margin-top: 13px; padding: 0 15px; background: var(--color-gold); color: #100f0d; font-size: 8px; font-weight: 700; letter-spacing: 1px; text-decoration: none; }
.estimate-cta:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 4px; }
.estimate-disclaimer { margin-top: 14px; color: var(--color-subtle); font-size: 9px; line-height: 1.7; }
@media(max-width:820px) { .calculator-panel { grid-template-columns: 1fr; } .calculator-controls { padding-right: 0; } .estimate-summary { padding: 25px; border-top: 1px solid var(--color-border); border-left: 0; } }
@media(max-width:520px) { .choice-list-inline, .calculator-field-row { grid-template-columns: 1fr; } .calculator-controls { padding-top: 24px; } .estimate-summary { padding: 22px 17px; } }
</style>
