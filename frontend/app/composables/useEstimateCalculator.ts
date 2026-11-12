import { ref, computed, watch } from 'vue'
import pricingData from '~/data/pricingEstimate.json'
import { useRealEstate } from '~/composables/useRealEstate'
import type {
  ConstructionPackage,
  FoundationOption,
  RoofOption,
  YardOption,
  ConstructionPackageOption
} from '~/types/content'

export const useEstimateCalculator = () => {
  const landArea = ref(200)
  const floorCount = ref(3)
  const basementCount = ref(0)
  const basementArea = ref(20)
  const groundFloorHeight = ref(3.6)
  const foundation = ref('tape')
  const roof = ref('reinforced')
  const yard = ref('none')
  const packageType = ref<ConstructionPackage>('luxury')

  const { getCostEstimation } = useRealEstate()

  const { data: costEstimationRes } = useAsyncData(
    'home-cost-estimation-settings',
    () => getCostEstimation(),
    { default: () => null }
  )

  const dynamicConfig = computed(() => {
    return costEstimationRes.value?.success ? costEstimationRes.value.data : null
  })

  const packages = computed<ConstructionPackageOption[]>(() => {
    if (dynamicConfig.value?.packages?.length) {
      return dynamicConfig.value.packages.map((pkg: any) => ({
        value: String(pkg.id || pkg.name) as ConstructionPackage,
        label: pkg.name,
        description: pkg.description || '',
        ratePerSqm: Number(pkg.price) || 0,
      }))
    }
    return pricingData.constructionPackages as ConstructionPackageOption[]
  })

  const materialPackages = computed<ConstructionPackageOption[]>(() => {
    return packages.value.filter(option => option.value !== 'structural')
  })

  const foundationOptions = computed<FoundationOption[]>(() => {
    if (dynamicConfig.value?.foundations?.length) {
      return dynamicConfig.value.foundations.map((f: any) => ({
        value: String(f.id || f.name),
        label: f.name,
        ratio: (Number(f.percent) || 0) / 100,
      }))
    }
    return pricingData.foundationOptions as FoundationOption[]
  })

  const roofOptions = computed<RoofOption[]>(() => {
    if (dynamicConfig.value?.roofs?.length) {
      return dynamicConfig.value.roofs.map((r: any) => ({
        value: String(r.id || r.name),
        label: r.name,
        ratio: (Number(r.percent) || 0) / 100,
      }))
    }
    return pricingData.roofOptions as RoofOption[]
  })

  const yardOptions = computed<YardOption[]>(() => {
    if (dynamicConfig.value?.yards?.length) {
      return dynamicConfig.value.yards.map((y: any) => ({
        value: String(y.id || y.name),
        label: y.name,
        ratio: (Number(y.percent) || 0) / 100,
      }))
    }
    return pricingData.yardOptions as YardOption[]
  })

  const floorOptions = computed<number[]>(() => {
    if (dynamicConfig.value?.floors?.length) {
      return dynamicConfig.value.floors.map((fl: any) => Number(fl.value) || 1)
    }
    return pricingData.floorCountOptions as number[]
  })

  const basementOptions = [0, 1, 2, 3]
  const groundFloorHeightOptions = [3.3, 3.6, 4, 4.5]

  // Auto-sync selection with dynamic options
  watch(foundationOptions, (options) => {
    if (options.length && !options.some(opt => opt.value === foundation.value)) {
      foundation.value = options[0].value
    }
  }, { immediate: true })

  watch(roofOptions, (options) => {
    if (options.length && !options.some(opt => opt.value === roof.value)) {
      roof.value = options[0].value
    }
  }, { immediate: true })

  watch(yardOptions, (options) => {
    if (options.length && !options.some(opt => opt.value === yard.value)) {
      yard.value = options[0].value
    }
  }, { immediate: true })

  watch(materialPackages, (pkgs) => {
    if (pkgs.length && !pkgs.some(pkg => pkg.value === packageType.value)) {
      packageType.value = pkgs[0].value as ConstructionPackage
    }
  }, { immediate: true })

  watch(floorOptions, (floors) => {
    if (floors.length && !floors.includes(floorCount.value)) {
      floorCount.value = floors[0]
    }
  }, { immediate: true })

  const validatedLandArea = computed(() => Math.max(0, Number(landArea.value) || 0))

  const floorArea = computed(() => {
    return Math.round(validatedLandArea.value * (Number(floorCount.value) || 1) * 10) / 10
  })

  const selectedFoundation = computed(() => {
    return foundationOptions.value.find(opt => opt.value === foundation.value) || foundationOptions.value[0]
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

  const equivalentArea = computed(() => {
    const base = validatedLandArea.value
    const fRatio = selectedFoundation.value?.ratio ?? 0.5
    const rRatio = selectedRoof.value?.ratio ?? 0.5
    const yRatio = selectedYard.value?.ratio ?? 0.5
    const floors = Number(floorCount.value) || 1

    const foundationSqm = base * fRatio
    const floorsSqm = base * floors
    const basementSqm = Math.max(0, Number(basementArea.value) || 0) * (Number(basementCount.value) || 0)
    const roofSqm = base * rRatio
    const yardSqm = base * yRatio
    const heightAdjustmentSqm = base * Math.max(0, Number(groundFloorHeight.value) - 3.3) * 0.05

    return Math.round((foundationSqm + floorsSqm + basementSqm + roofSqm + yardSqm + heightAdjustmentSqm) * 10) / 10
  })

  const estimatedTotal = computed(() => {
    const ratePerSqm = selectedPackage.value?.ratePerSqm ?? 6800000
    return Math.round(equivalentArea.value * ratePerSqm)
  })

  const formatNumber = (val: number): string => {
    return new Intl.NumberFormat('vi-VN').format(val)
  }

  const formatArea = (val: number): string => {
    return `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 }).format(val)} m²`
  }

  return {
    landArea,
    floorCount,
    basementCount,
    basementArea,
    groundFloorHeight,
    foundation,
    roof,
    yard,
    packageType,
    packages,
    materialPackages,
    foundationOptions,
    roofOptions,
    yardOptions,
    floorOptions,
    basementOptions,
    groundFloorHeightOptions,
    floorArea,
    equivalentArea,
    selectedPackage,
    estimatedTotal,
    formatNumber,
    formatArea
  }
}
