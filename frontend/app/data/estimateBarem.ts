/**
 * ============================================================================
 * BAREM GIÁ & CÔNG THỨC DỰ TOÁN WECONS
 * ----------------------------------------------------------------------------
 * Đây là NGUỒN DỮ LIỆU DUY NHẤT cho công cụ "Dự toán xây nhà"
 * (DirectEstimateCalculator) — dùng ở trang chủ, trang /bao-gia, trang
 * dịch vụ và các trang chi tiết dịch vụ.
 *
 * >>> GIÁ ĐƯỢC QUẢN LÝ TRONG ADMIN (Quản trị Website → Báo giá → tab
 * Cấu hình & SEO → Barem dự toán). File này chỉ giữ giá trị mặc định dự
 * phòng, dùng khi API/CMS không khả dụng. <<<
 * Đơn giá tính theo đ/m² diện tích xây dựng quy đổi.
 *
 * CÔNG THỨC:
 *  1. Diện tích xây dựng quy đổi (tổng hợp từ số tầng, tầng hầm, gác lửng):
 *       - Phần nổi:        diện tích sàn × số tầng
 *       - Tầng hầm:        diện tích sàn × số hầm × hệ số độ sâu (150–220%)
 *       - Gác lửng (nếu có): diện tích sàn × MEZZANINE_PERCENT (50%)
 *  2. Đơn giá áp dụng = tổng đơn giá của các option thi công đã chọn
 *     theo [loại hình × option × gói]. Riêng "Tổng thầu trọn gói" là
 *     option độc quyền: đã chọn trọn gói thì không cộng thêm option khác.
 *  3. Thành tiền tạm tính = Diện tích quy đổi × Đơn giá áp dụng.
 *  4. Phụ phí theo số tầng: +10% nếu số tầng rơi vào dải quy định cho
 *     loại hình (xem FLOOR_SURCHARGE_RULES).
 *  5. Thành tiền cuối cùng = Tạm tính + Phụ phí.
 * ============================================================================
 */

export interface EstimateBuildingType {
  value: string
  label: string
  description?: string
}

export interface EstimateConstructionOption {
  value: string
  label: string
  description?: string
  /** Option độc quyền: chọn option này thì bỏ chọn mọi option khác. */
  exclusive?: boolean
}

export interface EstimatePackage {
  value: string
  label: string
  description?: string
}

export interface BasementDepthOption {
  value: string
  label: string
  /** Hệ số quy đổi diện tích hầm (%) theo độ sâu. */
  percent: number
}

export interface FloorSurchargeRule {
  buildingTypes: string[]
  minFloors: number
  maxFloors: number
  percent: number
}

/** 4 loại hình công trình */
export const ESTIMATE_BUILDING_TYPES: EstimateBuildingType[] = [
  { value: 'nha_pho', label: 'Nhà phố', description: 'Nhà phố, nhà ống liền kề' },
  { value: 'toa_nha', label: 'Tòa nhà', description: 'Tòa nhà, cao ốc, văn phòng' },
  { value: 'biet_thu', label: 'Biệt thự', description: 'Biệt thự, villa' },
  { value: 'cong_trinh_khac', label: 'Các công trình khác', description: 'Nhà hàng, thẩm mỹ, spa, nha khoa...' },
]

/** 4 option thi công cho khách chọn (được chọn nhiều, trừ Tổng thầu trọn gói) */
export const ESTIMATE_CONSTRUCTION_OPTIONS: EstimateConstructionOption[] = [
  { value: 'thiet_ke', label: 'Thiết kế (2D + 3D)', description: 'Hồ sơ thiết kế 2D và phối cảnh 3D' },
  { value: 'thi_cong_tho', label: 'Thi công thô', description: 'Phần thô: móng, khung, sàn, mái' },
  { value: 'hoan_thien', label: 'Hoàn thiện', description: 'Hoàn thiện nội/ngoại thất' },
  { value: 'tong_thau', label: 'Tổng thầu trọn gói', description: 'Trọn gói từ thiết kế đến hoàn thiện', exclusive: true },
]

/** 3 gói xây dựng */
export const ESTIMATE_PACKAGES: EstimatePackage[] = [
  { value: 'co_ban', label: 'Cơ bản', description: 'Vật tư phổ thông, đáp ứng nhu cầu cơ bản' },
  { value: 'nang_cao', label: 'Nâng cao', description: 'Vật tư khá, hoàn thiện chi tiết hơn' },
  { value: 'cao_cap', label: 'Cao cấp', description: 'Vật tư cao cấp, tiêu chuẩn hoàn thiện cao' },
]

/** Tổng số tầng tối đa */
export let ESTIMATE_MAX_FLOORS = 18
/** Tổng số tầng hầm tối đa */
export let ESTIMATE_MAX_BASEMENTS = 3
/** Gác lửng tính 50% diện tích sàn (sửa tại đây nếu thay đổi chính sách) */
export let ESTIMATE_MEZZANINE_PERCENT = 50

/** Hệ số quy đổi diện tích tầng hầm theo độ sâu */
export const ESTIMATE_BASEMENT_DEPTHS: BasementDepthOption[] = [
  { value: 'sau_1_1_3', label: 'Sâu 1 – 1,3m', percent: 150 },
  { value: 'sau_1_3_1_7', label: 'Sâu 1,3 – 1,7m', percent: 170 },
  { value: 'sau_1_7_2', label: 'Sâu 1,7 – 2m', percent: 190 },
  { value: 'sau_tren_2', label: 'Sâu trên 2m', percent: 220 },
]

/**
 * Phụ phí tự động theo số tầng & loại hình:
 *  - Nhà phố / Biệt thự / Công trình khác: 4–7 tầng → +10%
 *  - Tòa nhà: 13–18 tầng → +10%
 */
export const ESTIMATE_FLOOR_SURCHARGE_RULES: FloorSurchargeRule[] = [
  { buildingTypes: ['nha_pho', 'biet_thu', 'cong_trinh_khac'], minFloors: 4, maxFloors: 7, percent: 10 },
  { buildingTypes: ['toa_nha'], minFloors: 13, maxFloors: 18, percent: 10 },
]

/**
 * ============================================================================
 * BẢNG BAREM ĐƠN GIÁ (đ/m²) — [loại hình][option thi công][gói xây dựng]
 * Đây là giá mẫu để chạy giao diện/công thức — WECONS tự cập nhật giá thật
 * bằng cách sửa trực tiếp các con số trong bảng này.
 * ============================================================================
 */
export const ESTIMATE_PRICE_MATRIX: Record<string, Record<string, Record<string, number>>> = {
  nha_pho: {
    thiet_ke: { co_ban: 250000, nang_cao: 300000, cao_cap: 350000 },
    thi_cong_tho: { co_ban: 3500000, nang_cao: 3800000, cao_cap: 4200000 },
    hoan_thien: { co_ban: 2200000, nang_cao: 2600000, cao_cap: 3200000 },
    tong_thau: { co_ban: 5500000, nang_cao: 6200000, cao_cap: 7000000 },
  },
  toa_nha: {
    thiet_ke: { co_ban: 300000, nang_cao: 350000, cao_cap: 400000 },
    thi_cong_tho: { co_ban: 3800000, nang_cao: 4200000, cao_cap: 4800000 },
    hoan_thien: { co_ban: 2600000, nang_cao: 3000000, cao_cap: 3600000 },
    tong_thau: { co_ban: 6200000, nang_cao: 7000000, cao_cap: 8000000 },
  },
  biet_thu: {
    thiet_ke: { co_ban: 350000, nang_cao: 400000, cao_cap: 500000 },
    thi_cong_tho: { co_ban: 4200000, nang_cao: 4800000, cao_cap: 5500000 },
    hoan_thien: { co_ban: 3000000, nang_cao: 3600000, cao_cap: 4500000 },
    tong_thau: { co_ban: 6800000, nang_cao: 7800000, cao_cap: 9500000 },
  },
  cong_trinh_khac: {
    thiet_ke: { co_ban: 300000, nang_cao: 350000, cao_cap: 450000 },
    thi_cong_tho: { co_ban: 3800000, nang_cao: 4200000, cao_cap: 4800000 },
    hoan_thien: { co_ban: 2800000, nang_cao: 3400000, cao_cap: 4200000 },
    tong_thau: { co_ban: 6500000, nang_cao: 7400000, cao_cap: 8600000 },
  },
}

/** Đơn giá của một option theo loại hình + gói. */
export function getOptionUnitPrice(buildingType: string, option: string, packageValue: string): number {
  return Number(ESTIMATE_PRICE_MATRIX[buildingType]?.[option]?.[packageValue]) || 0
}

/**
 * Đơn giá áp dụng = tổng đơn giá các option đã chọn.
 * Nếu đã chọn option độc quyền (Tổng thầu trọn gói) thì chỉ tính option đó.
 */
export function getAppliedUnitPrice(buildingType: string, options: string[], packageValue: string): number {
  const exclusive = ESTIMATE_CONSTRUCTION_OPTIONS.find(option => option.exclusive)
  if (exclusive && options.includes(exclusive.value)) {
    return getOptionUnitPrice(buildingType, exclusive.value, packageValue)
  }
  return options.reduce((sum, option) => sum + getOptionUnitPrice(buildingType, option, packageValue), 0)
}

/** % phụ phí theo số tầng + loại hình (0 nếu không thuộc dải phụ phí). */
export function getFloorSurchargePercent(buildingType: string, floors: number): number {
  const rule = ESTIMATE_FLOOR_SURCHARGE_RULES.find(item =>
    item.buildingTypes.includes(buildingType) && floors >= item.minFloors && floors <= item.maxFloors,
  )
  return rule?.percent || 0
}

/**
 * ============================================================================
 * BAREM ĐỘNG TỪ ADMIN (CMS)
 * ----------------------------------------------------------------------------
 * Trang Báo giá trong admin lưu toàn bộ barem vào settings.estimate_barem.
 * useEstimateBarem() tải dữ liệu đó và gọi applyEstimateBarem() TRƯỚC khi
 * các component đọc hằng số ở trên, nên mọi tính toán dùng số liệu mới nhất
 * từ admin; phần nào thiếu/không hợp lệ trong dữ liệu CMS sẽ giữ mặc định.
 * ============================================================================
 */
export interface EstimateBaremData {
  building_types: EstimateBuildingType[]
  construction_options: EstimateConstructionOption[]
  packages: EstimatePackage[]
  basement_depths: BasementDepthOption[]
  price_matrix: Record<string, Record<string, Record<string, number>>>
  floor_surcharge_rules: FloorSurchargeRule[]
  max_floors: number
  max_basements: number
  mezzanine_percent: number
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
  !!value && typeof value === 'object' && !Array.isArray(value)

const cleanNamedList = <T,>(input: unknown, map: (item: Record<string, unknown>) => T | null): T[] =>
  Array.isArray(input)
    ? input.map(item => (isRecord(item) ? map(item) : null)).filter((item): item is T => item !== null)
    : []

export function applyEstimateBarem(input: unknown): void {
  if (!isRecord(input)) {
    return
  }

  const types = cleanNamedList(input.building_types, item => {
    const value = String(item.value ?? '').trim()
    return value
      ? { value, label: String(item.label ?? value), description: item.description ? String(item.description) : undefined }
      : null
  })
  if (types.length) {
    ESTIMATE_BUILDING_TYPES.splice(0, ESTIMATE_BUILDING_TYPES.length, ...types)
  }

  const options = cleanNamedList(input.construction_options, item => {
    const value = String(item.value ?? '').trim()
    return value
      ? {
          value,
          label: String(item.label ?? value),
          description: item.description ? String(item.description) : undefined,
          exclusive: item.exclusive === true || item.exclusive === 1 || item.exclusive === '1',
        }
      : null
  })
  if (options.length) {
    ESTIMATE_CONSTRUCTION_OPTIONS.splice(0, ESTIMATE_CONSTRUCTION_OPTIONS.length, ...options)
  }

  const packages = cleanNamedList(input.packages, item => {
    const value = String(item.value ?? '').trim()
    return value
      ? { value, label: String(item.label ?? value), description: item.description ? String(item.description) : undefined }
      : null
  })
  if (packages.length) {
    ESTIMATE_PACKAGES.splice(0, ESTIMATE_PACKAGES.length, ...packages)
  }

  const depths = cleanNamedList(input.basement_depths, item => {
    const value = String(item.value ?? '').trim()
    const percent = Number(item.percent)
    return value && Number.isFinite(percent)
      ? { value, label: String(item.label ?? value), percent }
      : null
  })
  if (depths.length) {
    ESTIMATE_BASEMENT_DEPTHS.splice(0, ESTIMATE_BASEMENT_DEPTHS.length, ...depths)
  }

  if (isRecord(input.price_matrix)) {
    for (const key of Object.keys(ESTIMATE_PRICE_MATRIX)) {
      delete ESTIMATE_PRICE_MATRIX[key]
    }
    for (const [type, byOption] of Object.entries(input.price_matrix)) {
      if (!isRecord(byOption)) continue
      const typePrices: Record<string, Record<string, number>> = {}
      for (const [option, byPackage] of Object.entries(byOption)) {
        if (!isRecord(byPackage)) continue
        const optionPrices: Record<string, number> = {}
        for (const [pkg, price] of Object.entries(byPackage)) {
          const num = Number(price)
          if (Number.isFinite(num) && num >= 0) optionPrices[pkg] = num
        }
        typePrices[option] = optionPrices
      }
      ESTIMATE_PRICE_MATRIX[type] = typePrices
    }
  }

  const rules = cleanNamedList(input.floor_surcharge_rules, item => {
    const rawTypes = item.building_types ?? item.buildingTypes
    const buildingTypes = Array.isArray(rawTypes)
      ? rawTypes.map(entry => String(entry).trim()).filter(Boolean)
      : String(rawTypes ?? '').split(',').map(entry => entry.trim()).filter(Boolean)
    const minFloors = Number(item.min_floors ?? item.minFloors)
    const maxFloors = Number(item.max_floors ?? item.maxFloors)
    const percent = Number(item.percent)
    return buildingTypes.length && Number.isFinite(minFloors) && Number.isFinite(maxFloors) && Number.isFinite(percent)
      ? { buildingTypes, minFloors, maxFloors, percent }
      : null
  })
  if (rules.length) {
    ESTIMATE_FLOOR_SURCHARGE_RULES.splice(0, ESTIMATE_FLOOR_SURCHARGE_RULES.length, ...rules)
  }

  const maxFloors = Number(input.max_floors)
  if (Number.isFinite(maxFloors) && maxFloors >= 1) {
    ESTIMATE_MAX_FLOORS = Math.floor(maxFloors)
  }
  const maxBasements = Number(input.max_basements)
  if (Number.isFinite(maxBasements) && maxBasements >= 0) {
    ESTIMATE_MAX_BASEMENTS = Math.floor(maxBasements)
  }
  const mezzanine = Number(input.mezzanine_percent)
  if (Number.isFinite(mezzanine) && mezzanine >= 0) {
    ESTIMATE_MEZZANINE_PERCENT = mezzanine
  }
}
