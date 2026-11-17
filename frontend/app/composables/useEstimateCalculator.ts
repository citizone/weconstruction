import { ref, computed, watch } from 'vue'
import pricingData from '../data/pricingEstimate.json'
import { useRealEstate } from './useRealEstate'
import type {
  ConstructionPackage,
  FoundationOption,
  RoofOption,
  YardOption,
  ConstructionPackageOption,
} from '../types/content'

export interface BuildingTypeOption {
  value: string
  label: string
  unitPrice: number
  description?: string
}

export interface MezzanineOption {
  value: string
  label: string
  ratio: number
  description?: string
}

export interface BreakdownRow {
  name: string
  real_area: number
  factor: number
  converted_area: number
}

const DEFAULT_BUILDING_TYPES: BuildingTypeOption[] = [
  { value: 'nha_pho', label: 'Nhà phố', unitPrice: 5500000, description: 'Áp dụng cho nhà phố liền kề, nhà ống tiêu chuẩn' },
  { value: 'biet_thu', label: 'Biệt thự hiện đại', unitPrice: 6800000, description: 'Áp dụng cho biệt thự hiện đại, không gian mở' },
  { value: 'villa', label: 'Villa cao cấp', unitPrice: 8500000, description: 'Villa kiến trúc đẳng cấp, vật tư cao cấp' },
  { value: 'biet_thu_co_dien', label: 'Biệt thự cổ điển / Tân cổ điển', unitPrice: 9500000, description: 'Biệt thự phào chỉ hoa văn, kết cấu cầu kỳ' },
  { value: 'nha_cao_tang', label: 'Nhà cao tầng / Tòa nhà văn phòng', unitPrice: 6200000, description: 'Công trình thương mại, nhà ở kết hợp văn phòng' },
]

const DEFAULT_MEZZANINES: MezzanineOption[] = [
  { value: 'khong_lung', label: 'Không có gác lửng (0%)', ratio: 0, description: 'Không thi công sàn lửng' },
  { value: 'co_lung_50', label: 'Có gác lửng (50% diện tích)', ratio: 0.5, description: 'Hệ số tính bằng 50% diện tích sàn xây dựng' },
  { value: 'co_lung_65', label: 'Có gác lửng (65% diện tích)', ratio: 0.65, description: 'Hệ số tính bằng 65% diện tích sàn xây dựng' },
]

export const useEstimateCalculator = () => {
  const landArea = ref(80)
  const floorCount = ref(3)
  const basementCount = ref(0)
  const basementArea = ref(20)
  const groundFloorHeight = ref(3.6)
  const buildingType = ref('nha_pho')
  const foundation = ref('mong_coc')
  const mezzanine = ref('khong_lung')
  const roof = ref('mai_btct')
  const yard = ref('khong_san')
  const packageType = ref<ConstructionPackage>('standard')

  const { getCostEstimation, getQuotationSettings } = useRealEstate()

  const { data: costEstimationRes } = useAsyncData(
    'home-cost-estimation-settings',
    () => getCostEstimation(),
    { default: () => null }
  )

  const { data: quotationRes } = useAsyncData(
    'home-quotation-fallback-settings',
    () => getQuotationSettings(),
    { default: () => null }
  )

  const dynamicConfig = computed(() => {
    const res = costEstimationRes?.value as any
    if (res?.success && res.data) {
      return res.data
    }
    if (res?.data && typeof res.data === 'object') {
      return res.data
    }
    return null
  })

  const quotationConfig = computed(() => {
    const res = quotationRes?.value as any
    if (res?.success && res.data) {
      return res.data
    }
    if (res?.data && typeof res.data === 'object') {
      return res.data
    }
    return null
  })

  // 1. Building Types (Loại hình công trình & Đơn giá m²)
  const buildingTypeOptions = computed<BuildingTypeOption[]>(() => {
    const list = dynamicConfig.value?.building_types || quotationConfig.value?.building_types
    if (list?.length) {
      return list.map((bt: any) => ({
        value: String(bt.id || bt.name),
        label: bt.name,
        unitPrice: Number(bt.unit_price) || 5500000,
        description: bt.description || '',
      }))
    }
    return DEFAULT_BUILDING_TYPES
  })

  // 2. Packages (Gói dịch vụ thi công)
  const packages = computed<ConstructionPackageOption[]>(() => {
    const list = dynamicConfig.value?.packages || quotationConfig.value?.packages
    if (list?.length) {
      return list.map((pkg: any) => ({
        value: String(pkg.id || pkg.name) as ConstructionPackage,
        label: pkg.name,
        description: pkg.description || '',
        ratePerSqm: Number(pkg.price) || 0,
      }))
    }
    return pricingData.constructionPackages as ConstructionPackageOption[]
  })

  // Giữ materialPackages cho component trang chủ, không lọc bỏ gói thô
  const materialPackages = computed<ConstructionPackageOption[]>(() => {
    return packages.value
  })

  // 3. Số tầng
  const floorOptions = computed<number[]>(() => {
    const list = dynamicConfig.value?.floors || quotationConfig.value?.floors
    if (list?.length) {
      return list.map((fl: any) => Number(fl.value) || 1)
    }
    return pricingData.floorCountOptions as number[]
  })

  // 4. Gác lửng
  const mezzanineOptions = computed<MezzanineOption[]>(() => {
    const list = dynamicConfig.value?.mezzanines || quotationConfig.value?.mezzanines
    if (list?.length) {
      return list.map((m: any) => ({
        value: String(m.id || m.name),
        label: m.percent > 0 ? `${m.name} (${m.percent}%)` : m.name,
        ratio: (Number(m.percent) || 0) / 100,
        description: m.description || '',
      }))
    }
    return DEFAULT_MEZZANINES
  })

  // 5. Móng nhà
  const foundationOptions = computed<FoundationOption[]>(() => {
    const list = dynamicConfig.value?.foundations || quotationConfig.value?.foundations
    if (list?.length) {
      return list.map((f: any) => ({
        value: String(f.id || f.name),
        label: f.name,
        ratio: (Number(f.percent) || 0) / 100,
      }))
    }
    return pricingData.foundationOptions as FoundationOption[]
  })

  // 6. Mái nhà
  const roofOptions = computed<RoofOption[]>(() => {
    const list = dynamicConfig.value?.roofs || quotationConfig.value?.roofs
    if (list?.length) {
      return list.map((r: any) => ({
        value: String(r.id || r.name),
        label: r.name,
        ratio: (Number(r.percent) || 0) / 100,
      }))
    }
    return pricingData.roofOptions as RoofOption[]
  })

  // 7. Sân trước / sau
  const yardOptions = computed<YardOption[]>(() => {
    const list = dynamicConfig.value?.yards || quotationConfig.value?.yards
    if (list?.length) {
      return list.map((y: any) => ({
        value: String(y.id || y.name),
        label: y.name,
        ratio: (Number(y.percent) || 0) / 100,
      }))
    }
    return pricingData.yardOptions as YardOption[]
  })

  const basementOptions = [0, 1, 2, 3]
  const groundFloorHeightOptions = [3.3, 3.6, 4, 4.5]

  // Auto-sync watchers with intelligent matching
  watch(
    () => buildingTypeOptions.value,
    (list: BuildingTypeOption[] = []) => {
      if (list.length && !list.some((b: BuildingTypeOption) => b.value === buildingType.value)) {
        const match = list.find((b: BuildingTypeOption) => b.value.includes(buildingType.value) || b.value.includes('nha_pho') || b.value.includes('townhouse'))
        buildingType.value = match?.value || list[0]?.value || ''
      }
    },
    { immediate: true },
  )

  watch(
    () => foundationOptions.value,
    (options: FoundationOption[] = []) => {
      if (options.length && !options.some((opt: FoundationOption) => opt.value === foundation.value)) {
        const match = options.find((opt: FoundationOption) => opt.value.includes(foundation.value) || opt.value.includes('coc') || opt.value.includes('bang') || opt.value.includes('tape'))
        foundation.value = match?.value || options[0]?.value || ''
      }
    },
    { immediate: true },
  )

  watch(
    () => mezzanineOptions.value,
    (options: MezzanineOption[] = []) => {
      if (options.length && !options.some((opt: MezzanineOption) => opt.value === mezzanine.value)) {
        const match = options.find((opt: MezzanineOption) => opt.value.includes(mezzanine.value) || opt.ratio === 0)
        mezzanine.value = match?.value || options[0]?.value || ''
      }
    },
    { immediate: true },
  )

  watch(
    () => roofOptions.value,
    (options: RoofOption[] = []) => {
      if (options.length && !options.some((opt: RoofOption) => opt.value === roof.value)) {
        const match = options.find((opt: RoofOption) => opt.value.includes(roof.value) || opt.value.includes('btct') || opt.value.includes('reinforced'))
        roof.value = match?.value || options[0]?.value || ''
      }
    },
    { immediate: true },
  )

  watch(
    () => yardOptions.value,
    (options: YardOption[] = []) => {
      if (options.length && !options.some((opt: YardOption) => opt.value === yard.value)) {
        const match = options.find((opt: YardOption) => opt.value.includes(yard.value) || opt.ratio === 0)
        yard.value = match?.value || options[0]?.value || ''
      }
    },
    { immediate: true },
  )

  watch(
    () => materialPackages.value,
    (pkgs: ConstructionPackageOption[] = []) => {
      if (pkgs.length && !pkgs.some((pkg: ConstructionPackageOption) => pkg.value === packageType.value)) {
        const match = pkgs.find((pkg: ConstructionPackageOption) => pkg.value.includes(packageType.value) || pkg.value.includes('tho') || pkg.value.includes('tieu_chuan') || pkg.value.includes('standard'))
        packageType.value = (match?.value || pkgs[0]?.value || '') as ConstructionPackage
      }
    },
    { immediate: true },
  )

  watch(
    () => floorOptions.value,
    (floors: number[] = []) => {
      if (floors.length && !floors.includes(floorCount.value)) {
        const first = floors[0]
        if (typeof first === 'number') {
          floorCount.value = first
        }
      }
    },
    { immediate: true },
  )

  const validatedLandArea = computed(() => Math.max(0, Number(landArea.value) || 0))

  const floorArea = computed(() => {
    return Math.round(validatedLandArea.value * (Number(floorCount.value) || 1) * 10) / 10
  })

  const selectedBuildingType = computed(() => {
    return buildingTypeOptions.value.find(b => b.value === buildingType.value) || buildingTypeOptions.value[0]
  })

  const selectedFoundation = computed(() => {
    return foundationOptions.value.find(opt => opt.value === foundation.value) || foundationOptions.value[0]
  })

  const selectedMezzanine = computed(() => {
    return mezzanineOptions.value.find(opt => opt.value === mezzanine.value) || mezzanineOptions.value[0]
  })

  const selectedRoof = computed(() => {
    return roofOptions.value.find(opt => opt.value === roof.value) || roofOptions.value[0]
  })

  const selectedYard = computed(() => {
    return yardOptions.value.find(opt => opt.value === yard.value) || yardOptions.value[0]
  })

  const selectedPackage = computed(() => {
    return materialPackages.value.find(pkg => pkg.value === packageType.value) || materialPackages.value[0]
  })

  // 8 BƯỚC TÍNH TOÁN BẢNG DIỆN TÍCH QUY ĐỔI (THEO CHUẨN XHOME)
  const breakdownRows = computed<BreakdownRow[]>(() => {
    const base = validatedLandArea.value
    const rows: BreakdownRow[] = []

    // 1. Móng công trình
    const fRatio = selectedFoundation.value?.ratio ?? 0.5
    const fPercent = Math.round(fRatio * 100)
    rows.push({
      name: `${selectedFoundation.value?.label || 'Móng'} (chưa gồm phần cọc)`,
      real_area: base,
      factor: fPercent,
      converted_area: Math.round(base * fRatio * 10) / 10,
    })

    // 2. Sàn trệt (luôn hệ số 100%)
    rows.push({
      name: 'Sàn trệt',
      real_area: base,
      factor: 100,
      converted_area: base,
    })

    // 3. Các lầu theo số tầng đã chọn (hệ số 100%)
    const floors = Math.max(1, Number(floorCount.value) || 1)
    for (let i = 1; i < floors; i++) {
      rows.push({
        name: `Lầu ${i}`,
        real_area: base,
        factor: 100,
        converted_area: base,
      })
    }

    // 4. Gác lửng (nếu có hệ số > 0)
    const mRatio = selectedMezzanine.value?.ratio ?? 0
    if (mRatio > 0) {
      rows.push({
        name: selectedMezzanine.value?.label || 'Gác lửng',
        real_area: base,
        factor: Math.round(mRatio * 100),
        converted_area: Math.round(base * mRatio * 10) / 10,
      })
    }

    // 5. Tầng hầm (nếu có lựa chọn hầm)
    const bCount = Number(basementCount.value) || 0
    const bArea = Math.max(0, Number(basementArea.value) || 0)
    if (bCount > 0 && bArea > 0) {
      const realBsmArea = bArea * bCount
      rows.push({
        name: `Tầng hầm (${bCount} tầng)`,
        real_area: realBsmArea,
        factor: 150,
        converted_area: Math.round(realBsmArea * 1.5 * 10) / 10,
      })
    }

    // 6. Mái nhà
    const rRatio = selectedRoof.value?.ratio ?? 0.5
    if (rRatio > 0) {
      rows.push({
        name: selectedRoof.value?.label || 'Mái bê tông cốt thép',
        real_area: base,
        factor: Math.round(rRatio * 100),
        converted_area: Math.round(base * rRatio * 10) / 10,
      })
    }

    // 7. Sân trước / sau
    const yRatio = selectedYard.value?.ratio ?? 0
    if (yRatio > 0) {
      rows.push({
        name: selectedYard.value?.label || 'Sân trước và sân sau',
        real_area: base,
        factor: Math.round(yRatio * 100),
        converted_area: Math.round(base * yRatio * 10) / 10,
      })
    }

    return rows
  })

  // Tổng diện tích xây dựng quy đổi = Tổng các diện tích quy đổi
  const totalConvertedArea = computed(() => {
    const sum = breakdownRows.value.reduce((acc, row) => acc + row.converted_area, 0)
    return Math.round(sum * 10) / 10
  })

  // Giữ alias equivalentArea cho component tương thích hoàn toàn
  const equivalentArea = computed(() => totalConvertedArea.value)

  // Đơn giá áp dụng (đ/m²)
  const effectiveUnitPrice = computed(() => {
    const bPrice = Number(selectedBuildingType.value?.unitPrice) || 0
    const pRate = Number(selectedPackage.value?.ratePerSqm) || 0

    // Nếu chọn gói trọn gói hoặc phần thô có đơn giá đầy đủ (>= 3.000.000 đ/m²)
    if (pRate >= 3000000) {
      return pRate
    }
    // Nếu đơn giá gói là phụ phí cộng thêm vào loại hình công trình
    if (bPrice > 0 && pRate > 0) {
      return bPrice + pRate
    }
    return bPrice || pRate || 5500000
  })

  // Tổng dự toán ngân sách thi công = Tổng diện tích quy đổi x Đơn giá áp dụng
  const estimatedTotal = computed(() => {
    return Math.round(totalConvertedArea.value * effectiveUnitPrice.value)
  })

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
    floorCount,
    basementCount,
    basementArea,
    groundFloorHeight,
    buildingType,
    foundation,
    mezzanine,
    roof,
    yard,
    packageType,
    buildingTypeOptions,
    packages,
    materialPackages,
    mezzanineOptions,
    foundationOptions,
    roofOptions,
    yardOptions,
    floorOptions,
    basementOptions,
    groundFloorHeightOptions,
    selectedBuildingType,
    selectedMezzanine,
    selectedFoundation,
    selectedRoof,
    selectedYard,
    selectedPackage,
    breakdownRows,
    totalConvertedArea,
    floorArea,
    equivalentArea,
    effectiveUnitPrice,
    estimatedTotal,
    formatNumber,
    formatArea,
    ctaText,
    ctaLink,
    dynamicConfig,
    quotationConfig,
  }
}
