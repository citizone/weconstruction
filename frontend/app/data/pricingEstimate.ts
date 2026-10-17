export type BuildingType = 'townhouse' | 'villa' | 'garden-house' | 'renovation'
export type ConstructionPackage = 'structural' | 'standard' | 'premium'

export const pricingEstimateNotice = 'DỮ LIỆU DEMO — Các mức dưới đây chỉ phục vụ kiểm thử giao diện, chưa phải đơn giá hoặc báo giá của WE Construction.'

export const buildingTypes: Array<{ value: BuildingType; label: string }> = [
  { value: 'townhouse', label: 'Nhà phố' },
  { value: 'villa', label: 'Biệt thự' },
  { value: 'garden-house', label: 'Nhà vườn' },
  { value: 'renovation', label: 'Cải tạo / hoàn thiện' },
]

export const constructionPackages: Array<{ value: ConstructionPackage; label: string; description: string; ratePerSqm: number }> = [
  { value: 'structural', label: 'Thi công phần thô', description: 'Mức demo trên mỗi m² diện tích sàn.', ratePerSqm: 3_800_000 },
  { value: 'standard', label: 'Xây nhà trọn gói · tiêu chuẩn', description: 'Mức demo trên mỗi m² diện tích sàn.', ratePerSqm: 7_500_000 },
  { value: 'premium', label: 'Xây nhà trọn gói · nâng cao', description: 'Mức demo trên mỗi m² diện tích sàn.', ratePerSqm: 9_400_000 },
]

export const designServiceRate = 250_000

export const optionalServices: Array<{ id: string; label: string; ratePerSqm: number }> = [
  { id: 'interior', label: 'Định hướng thiết kế nội thất', ratePerSqm: 180_000 },
  { id: 'landscape', label: 'Định hướng cảnh quan', ratePerSqm: 90_000 },
]

export const floorCountOptions = [1, 2, 3, 4, 5]

