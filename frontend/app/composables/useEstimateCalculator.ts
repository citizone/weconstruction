import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRealEstate } from './useRealEstate'

interface NamedOption {
  id: string
  name: string
  description?: string
}

interface PercentageOption extends NamedOption {
  percent: number
}

interface FloorOption extends NamedOption {
  value: number
}

interface PackageOption extends NamedOption {
  price: number
}

interface CostEstimationConfig {
  title: string
  subtitle: string
  note: string
  cta_text: string
  cta_link: string
  foundations: PercentageOption[]
  floors: FloorOption[]
  roofs: PercentageOption[]
  yards: PercentageOption[]
  packages: PackageOption[]
}

interface CostEstimationResult {
  land_area: number
  floors: number
  building_area: number
  foundation_area: number
  roof_area: number
  yard_area: number
  total_converted_area: number
  package_price: number
  total_price: number
  formatted_total_price: string
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
  !!value && typeof value === 'object' && !Array.isArray(value)

const isNamedOption = (value: unknown): value is NamedOption =>
  isRecord(value)
  && typeof value.id === 'string'
  && typeof value.name === 'string'

const isPercentageOption = (value: unknown): value is PercentageOption =>
  isNamedOption(value)
  && isRecord(value)
  && typeof value.percent === 'number'
  && Number.isFinite(value.percent)

const isFloorOption = (value: unknown): value is FloorOption =>
  isNamedOption(value)
  && isRecord(value)
  && typeof value.value === 'number'
  && Number.isFinite(value.value)

const isPackageOption = (value: unknown): value is PackageOption =>
  isNamedOption(value)
  && isRecord(value)
  && typeof value.price === 'number'
  && Number.isFinite(value.price)

const isOptionList = <T>(value: unknown, isOption: (item: unknown) => item is T): value is T[] =>
  Array.isArray(value) && value.every(isOption)

const isCostEstimationConfig = (value: unknown): value is CostEstimationConfig =>
  isRecord(value)
  && typeof value.title === 'string'
  && !!value.title.trim()
  && typeof value.subtitle === 'string'
  && typeof value.note === 'string'
  && typeof value.cta_text === 'string'
  && !!value.cta_text.trim()
  && typeof value.cta_link === 'string'
  && !!value.cta_link.trim()
  && isOptionList(value.foundations, isPercentageOption)
  && isOptionList(value.floors, isFloorOption)
  && isOptionList(value.roofs, isPercentageOption)
  && isOptionList(value.yards, isPercentageOption)
  && isOptionList(value.packages, isPackageOption)

const isCostEstimationResult = (value: unknown): value is CostEstimationResult =>
  isRecord(value)
  && [
    'land_area',
    'floors',
    'building_area',
    'foundation_area',
    'roof_area',
    'yard_area',
    'total_converted_area',
    'package_price',
    'total_price',
  ].every(key => typeof value[key] === 'number' && Number.isFinite(value[key]))
  && typeof value.formatted_total_price === 'string'

const responseMessage = (value: unknown): string | undefined =>
  isRecord(value) && typeof value.message === 'string' ? value.message : undefined

export const useEstimateCalculator = async () => {
  const { getCostEstimation, calculateCostEstimation } = useRealEstate()
  const configRequest = useAsyncData(
    'home-cost-estimation-settings',
    () => getCostEstimation(),
    { default: () => null },
  )

  const config = ref<CostEstimationConfig | null>(null)
  const configurationError = ref('')
  const calculationError = ref('')
  const isCalculating = ref(false)
  const isCalculationApiAvailable = ref(false)
  const result = ref<CostEstimationResult | null>(null)

  const width = ref(5)
  const length = ref(20)
  const foundationId = ref('')
  const floorId = ref('')
  const roofId = ref('')
  const yardId = ref('')
  const packageId = ref('')

  const selectedFoundation = computed(() =>
    config.value?.foundations.find(option => option.id === foundationId.value),
  )
  const selectedFloor = computed(() =>
    config.value?.floors.find(option => option.id === floorId.value),
  )
  const selectedRoof = computed(() =>
    config.value?.roofs.find(option => option.id === roofId.value),
  )
  const selectedYard = computed(() =>
    config.value?.yards.find(option => option.id === yardId.value),
  )
  const selectedPackage = computed(() =>
    config.value?.packages.find(option => option.id === packageId.value),
  )

  const formatNumber = (value: number): string =>
    new Intl.NumberFormat('vi-VN').format(Number.isFinite(value) ? value : 0)

  const formatArea = (value: number): string =>
    `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 }).format(value)} m²`

  const ctaText = computed(() => config.value?.cta_text ?? '')
  const ctaLink = computed(() => config.value?.cta_link ?? '')

  let requestVersion = 0
  let calculationTimer: ReturnType<typeof setTimeout> | undefined
  let isInitialized = false

  const calculate = async (version: number) => {
    const areaWidth = Number(width.value)
    const areaLength = Number(length.value)
    const foundationPercent = selectedFoundation.value?.percent
    const floorCount = selectedFloor.value?.value
    const roofPercent = selectedRoof.value?.percent
    const yardPercent = selectedYard.value?.percent
    const packagePrice = selectedPackage.value?.price

    if (
      !Number.isFinite(areaWidth)
      || areaWidth <= 0
      || !Number.isFinite(areaLength)
      || areaLength <= 0
      || foundationPercent === undefined
      || floorCount === undefined
      || roofPercent === undefined
      || yardPercent === undefined
      || packagePrice === undefined
    ) {
      if (version === requestVersion) {
        result.value = null
        calculationError.value = 'Vui lòng nhập kích thước hợp lệ và chọn đầy đủ thông tin dự toán.'
        isCalculating.value = false
      }
      return
    }

    try {
      const calculationResponse = await calculateCostEstimation({
        width: areaWidth,
        length: areaLength,
        foundation_percent: foundationPercent,
        floors: floorCount,
        roof_percent: roofPercent,
        yard_percent: yardPercent,
        package_price: packagePrice,
      })

      if (version !== requestVersion) return

      if (!calculationResponse?.success || !isCostEstimationResult(calculationResponse.data)) {
        result.value = null
        isCalculationApiAvailable.value = false
        calculationError.value = responseMessage(calculationResponse)
          || 'Không thể tính dự toán. Vui lòng thử lại.'
        return
      }

      result.value = calculationResponse.data
      isCalculationApiAvailable.value = true
      calculationError.value = ''
    } catch (error) {
      if (version === requestVersion) {
        result.value = null
        isCalculationApiAvailable.value = false
        calculationError.value = error instanceof Error
          ? error.message
          : 'Không thể tính dự toán. Vui lòng thử lại.'
      }
    } finally {
      if (version === requestVersion) {
        isCalculating.value = false
      }
    }
  }

  const scheduleCalculation = () => {
    requestVersion += 1
    const version = requestVersion
    if (calculationTimer) clearTimeout(calculationTimer)

    result.value = null
    calculationError.value = ''

    if (!isInitialized || !config.value || configurationError.value) {
      isCalculating.value = false
      return
    }

    isCalculating.value = true
    calculationTimer = setTimeout(() => {
      void calculate(version)
    }, 250)
  }

  watch(
    [width, length, foundationId, floorId, roofId, yardId, packageId],
    scheduleCalculation,
    { flush: 'sync' },
  )

  onBeforeUnmount(() => {
    if (calculationTimer) clearTimeout(calculationTimer)
  })

  const { data: configResponse, error: configFetchError } = await configRequest
  const response = configResponse.value
  if (response?.success && isCostEstimationConfig(response.data)) {
    config.value = response.data
    if (
      !config.value.foundations.length
      || !config.value.floors.length
      || !config.value.roofs.length
      || !config.value.yards.length
      || !config.value.packages.length
    ) {
      configurationError.value = 'Cấu hình dự toán chưa có đủ lựa chọn để tính toán.'
    } else {
      foundationId.value = config.value.foundations[1]?.id ?? config.value.foundations[0]?.id ?? ''
      floorId.value = config.value.floors[2]?.id ?? config.value.floors[0]?.id ?? ''
      roofId.value = config.value.roofs[1]?.id ?? config.value.roofs[0]?.id ?? ''
      yardId.value = config.value.yards[0]?.id ?? ''
      packageId.value = config.value.packages[1]?.id ?? config.value.packages[0]?.id ?? ''
      isInitialized = true
    }
  } else {
    configurationError.value = configFetchError.value?.message
      || responseMessage(response)
      || 'Không thể tải cấu hình dự toán. Vui lòng thử lại sau.'
  }

  if (config.value && !configurationError.value) {
    requestVersion += 1
    isCalculating.value = true
    void calculate(requestVersion)
  }

  return {
    config,
    configurationError,
    calculationError,
    isCalculating,
    isCalculationApiAvailable,
    result,
    width,
    length,
    foundationId,
    floorId,
    roofId,
    yardId,
    packageId,
    selectedFoundation,
    selectedFloor,
    selectedRoof,
    selectedYard,
    selectedPackage,
    formatNumber,
    formatArea,
    ctaText,
    ctaLink,
  }
}
