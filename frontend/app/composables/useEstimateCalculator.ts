import { ref, computed } from 'vue'
import pricingData from '~/data/pricingEstimate.json'
import type {
  ConstructionPackage,
  FoundationOption,
  RoofOption,
  YardOption,
  ConstructionPackageOption
} from '~/types/content'

export const useEstimateCalculator = () => {
  const landWidth = ref(5)
  const landLength = ref(20)
  const floorCount = ref(3)
  const foundation = ref('tape')
  const roof = ref('reinforced')
  const yard = ref('none')
  const packageType = ref<ConstructionPackage>('standard')

  const packages = pricingData.constructionPackages as ConstructionPackageOption[]
  const foundationOptions = pricingData.foundationOptions as FoundationOption[]
  const roofOptions = pricingData.roofOptions as RoofOption[]
  const yardOptions = pricingData.yardOptions as YardOption[]
  const floorOptions = pricingData.floorCountOptions as number[]

  const landArea = computed(() => {
    const width = Number(landWidth.value) || 0
    const length = Number(landLength.value) || 0
    return Math.round(width * length * 10) / 10
  })

  const floorArea = computed(() => {
    return Math.round(landArea.value * (Number(floorCount.value) || 1) * 10) / 10
  })

  const selectedFoundation = computed(() => {
    return foundationOptions.find(opt => opt.value === foundation.value) || foundationOptions[1]
  })

  const selectedRoof = computed(() => {
    return roofOptions.find(opt => opt.value === roof.value) || roofOptions[1]
  })

  const selectedYard = computed(() => {
    return yardOptions.find(opt => opt.value === yard.value) || yardOptions[0]
  })

  const selectedPackage = computed(() => {
    return packages.find(opt => opt.value === packageType.value) || packages[1]
  })

  const equivalentArea = computed(() => {
    const base = landArea.value
    const fRatio = selectedFoundation.value.ratio
    const rRatio = selectedRoof.value.ratio
    const yRatio = selectedYard.value.ratio
    const floors = Number(floorCount.value) || 1

    const foundationSqm = base * fRatio
    const floorsSqm = base * floors
    const roofSqm = base * rRatio
    const yardSqm = base * yRatio

    return Math.round((foundationSqm + floorsSqm + roofSqm + yardSqm) * 10) / 10
  })

  const estimatedTotal = computed(() => {
    return Math.round(equivalentArea.value * selectedPackage.value.ratePerSqm)
  })

  const formatNumber = (val: number): string => {
    return new Intl.NumberFormat('vi-VN').format(val)
  }

  const formatArea = (val: number): string => {
    return `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 }).format(val)} m²`
  }

  return {
    landWidth,
    landLength,
    floorCount,
    foundation,
    roof,
    yard,
    packageType,
    packages,
    foundationOptions,
    roofOptions,
    yardOptions,
    floorOptions,
    landArea,
    floorArea,
    equivalentArea,
    selectedPackage,
    estimatedTotal,
    formatNumber,
    formatArea
  }
}
