import { ref, computed } from 'vue'
import { useRealEstate } from './useRealEstate'
import {
  ESTIMATE_BUILDING_TYPES,
  ESTIMATE_CONSTRUCTION_OPTIONS,
  ESTIMATE_PACKAGES,
  ESTIMATE_BASEMENT_DEPTHS,
  ESTIMATE_MAX_FLOORS,
  ESTIMATE_MAX_BASEMENTS,
  ESTIMATE_MEZZANINE_PERCENT,
  getAppliedUnitPrice,
  getFloorSurchargePercent,
} from '../data/estimateBarem'

export interface BreakdownRow {
  name: string
  real_area: number
  factor: number
  converted_area: number
}

const round1 = (value: number) => Math.round(value * 10) / 10

/**
 * Công thức dự toán WECONS (nguồn barem: ~/data/estimateBarem.ts):
 *  DTXD quy đổi = sàn × số tầng + sàn × số hầm × hệ số độ sâu + gác lửng (50% sàn)
 *  Đơn giá = tổng barem các option thi công đã chọn (trọn gói = độc quyền)
 *  Tạm tính = DTXD × đơn giá; Cuối cùng = Tạm tính + phụ phí tầng (nếu có)
 */
export const useEstimateCalculator = () => {
  const landArea = ref(80)
  const buildingType = ref('nha_pho')
  const packageType = ref('co_ban')
  const selectedOptions = ref<string[]>(['tong_thau'])
  const floorCount = ref(3)
  const basementCount = ref(0)
  const basementDepth = ref(ESTIMATE_BASEMENT_DEPTHS[0]?.value || 'sau_1_1_3')
  const hasMezzanine = ref(false)

  const { getCostEstimation, getQuotationSettings } = useRealEstate()

  const { data: costEstimationRes } = useAsyncData(
    'home-cost-estimation-settings',
    () => getCostEstimation(),
    { default: () => null },
  )

  const { data: quotationRes } = useAsyncData(
    'home-quotation-fallback-settings',
    () => getQuotationSettings(),
    { default: () => null },
  )

  const dynamicConfig = computed(() => {
    const res = costEstimationRes?.value as any
    if (res?.success && res.data) return res.data
    if (res?.data && typeof res.data === 'object') return res.data
    return null
  })

  const quotationConfig = computed(() => {
    const res = quotationRes?.value as any
    if (res?.success && res.data) return res.data
    if (res?.data && typeof res.data === 'object') return res.data
    return null
  })

  const buildingTypeOptions = ESTIMATE_BUILDING_TYPES
  const constructionOptions = ESTIMATE_CONSTRUCTION_OPTIONS
  const packages = ESTIMATE_PACKAGES
  const basementDepthOptions = ESTIMATE_BASEMENT_DEPTHS
  const floorOptions = Array.from({ length: ESTIMATE_MAX_FLOORS }, (_, index) => index + 1)
  const basementOptions = Array.from({ length: ESTIMATE_MAX_BASEMENTS + 1 }, (_, index) => index)

  const selectedBuildingType = computed(() =>
    buildingTypeOptions.find(type => type.value === buildingType.value) || buildingTypeOptions[0],
  )
  const selectedPackage = computed(() =>
    packages.find(pkg => pkg.value === packageType.value) || packages[0],
  )
  const selectedDepth = computed(() =>
    basementDepthOptions.find(depth => depth.value === basementDepth.value) || basementDepthOptions[0],
  )

  /** Chọn/bỏ chọn option thi công — option trọn gói là độc quyền. */
  const toggleOption = (value: string, checked: boolean) => {
    const option = constructionOptions.find(item => item.value === value)
    if (checked) {
      selectedOptions.value = option?.exclusive
        ? [value]
        : [...selectedOptions.value.filter(item =>
            item !== value
            && !constructionOptions.find(entry => entry.value === item)?.exclusive,
          ), value]
    } else {
      selectedOptions.value = selectedOptions.value.filter(item => item !== value)
    }
  }

  const validatedArea = computed(() => Math.max(0, Number(landArea.value) || 0))
  const clampedFloors = computed(() =>
    Math.max(1, Math.min(ESTIMATE_MAX_FLOORS, Number(floorCount.value) || 1)),
  )
  const clampedBasements = computed(() =>
    Math.max(0, Math.min(ESTIMATE_MAX_BASEMENTS, Number(basementCount.value) || 0)),
  )

  // Diện tích sàn các tầng nổi
  const floorArea = computed(() => round1(validatedArea.value * clampedFloors.value))
  // Diện tích quy đổi tầng hầm (theo hệ số độ sâu)
  const basementArea = computed(() =>
    clampedBasements.value > 0
      ? round1(validatedArea.value * clampedBasements.value * ((selectedDepth.value?.percent || 150) / 100))
      : 0,
  )
  // Diện tích quy đổi gác lửng
  const mezzanineArea = computed(() =>
    hasMezzanine.value ? round1(validatedArea.value * (ESTIMATE_MEZZANINE_PERCENT / 100)) : 0,
  )

  const breakdownRows = computed<BreakdownRow[]>(() => {
    const base = validatedArea.value
    const rows: BreakdownRow[] = [{
      name: `Diện tích sàn các tầng (${clampedFloors.value} tầng)`,
      real_area: floorArea.value,
      factor: 100,
      converted_area: floorArea.value,
    }]
    if (clampedBasements.value > 0) {
      rows.push({
        name: `Tầng hầm (${clampedBasements.value} hầm · ${selectedDepth.value?.label || ''})`,
        real_area: round1(base * clampedBasements.value),
        factor: selectedDepth.value?.percent || 150,
        converted_area: basementArea.value,
      })
    }
    if (hasMezzanine.value) {
      rows.push({
        name: 'Gác lửng',
        real_area: base,
        factor: ESTIMATE_MEZZANINE_PERCENT,
        converted_area: mezzanineArea.value,
      })
    }
    return rows
  })

  const totalConvertedArea = computed(() =>
    round1(floorArea.value + basementArea.value + mezzanineArea.value),
  )
  const equivalentArea = computed(() => totalConvertedArea.value)

  const effectiveUnitPrice = computed(() =>
    getAppliedUnitPrice(buildingType.value, selectedOptions.value, packageType.value),
  )

  const subtotal = computed(() => Math.round(totalConvertedArea.value * effectiveUnitPrice.value))

  const surchargePercent = computed(() =>
    getFloorSurchargePercent(buildingType.value, clampedFloors.value),
  )
  const surchargeAmount = computed(() => Math.round(subtotal.value * (surchargePercent.value / 100)))

  const estimatedTotal = computed(() => subtotal.value + surchargeAmount.value)

  const formatNumber = (val: number): string => {
    const num = isNaN(val) ? 0 : Number(val)
    return new Intl.NumberFormat('vi-VN').format(num)
  }

  const formatArea = (val: number): string => {
    const num = isNaN(val) ? 0 : Number(val)
    return `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 }).format(num)} m²`
  }

  const ctaText = computed(() => dynamicConfig.value?.cta_text || quotationConfig.value?.cta_text || '')
  const ctaLink = computed(() => dynamicConfig.value?.cta_link || quotationConfig.value?.cta_link || '/lien-he#consultation-form')

  return {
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
    selectedBuildingType,
    selectedPackage,
    selectedDepth,
    breakdownRows,
    floorArea,
    basementArea,
    mezzanineArea,
    totalConvertedArea,
    equivalentArea,
    effectiveUnitPrice,
    subtotal,
    surchargePercent,
    surchargeAmount,
    estimatedTotal,
    formatNumber,
    formatArea,
    ctaText,
    ctaLink,
    dynamicConfig,
    quotationConfig,
  }
}
