export type QuoteOption = {
  value: string
  label: string
}

export type FloorOption = QuoteOption & {
  coefficient: number
}

export type QuoteItem = {
  id: string
  group: 'design' | 'construction'
  name: string
  description: string
  areaSource: 'construction' | 'land' | 'manual'
  unitPrice: number
  initialArea?: number
}

export const projectOptions = {
  buildingTypes: [
    { value: 'townhouse', label: 'Nhà phố', factor: 1 },
    { value: 'villa', label: 'Biệt thự', factor: 1.08 },
    { value: 'single-storey', label: 'Nhà cấp 4', factor: 0.92 }
  ],
  designStyles: [
    { value: 'minimal', label: 'Tối giản' },
    { value: 'modern', label: 'Hiện đại' },
    { value: 'neoclassical', label: 'Tân cổ điển' },
    { value: 'classical', label: 'Cổ điển' }
  ],
  landLocations: [
    { value: 'main-road', label: 'Mặt tiền đường chính', factor: 1 },
    { value: 'internal-road', label: 'Đường nội bộ', factor: 1.03 },
    { value: 'alley', label: 'Hẻm', factor: 1.06 }
  ],
  siteAccess: [
    { value: 'large-truck', label: 'Đường xe tải lớn (> 5 tấn)', factor: 1 },
    { value: 'small-truck', label: 'Đường xe tải nhỏ', factor: 1.04 },
    { value: 'narrow-alley', label: 'Đường hẻm nhỏ', factor: 1.08 }
  ],
  materialPackages: [
    { value: 'standard', label: 'Tiêu chuẩn', finishRate: 800_000, electricalRate: 100_000 },
    { value: 'premium', label: 'Cao cấp', finishRate: 1_100_000, electricalRate: 180_000 }
  ],
  floors: [
    { value: 'foundation', label: 'Móng', coefficient: 0.35 },
    { value: 'basement', label: 'Tầng hầm', coefficient: 1.5 },
    { value: 'ground', label: 'Tầng 1 (Trệt)', coefficient: 1 },
    { value: 'mezzanine', label: 'Tầng lửng', coefficient: 0.7 },
    { value: 'floor-2', label: 'Tầng 2', coefficient: 1 },
    { value: 'floor-3', label: 'Tầng 3', coefficient: 1 },
    { value: 'floor-4', label: 'Tầng 4', coefficient: 1 },
    { value: 'floor-5', label: 'Tầng 5', coefficient: 1 },
    { value: 'rooftop', label: 'Tầng thượng', coefficient: 0.5 },
    { value: 'roof', label: 'Mái', coefficient: 0.5 }
  ] satisfies FloorOption[],
  foundations: [
    { value: 'piles', label: 'Móng cọc', factor: 1.08 },
    { value: 'strip', label: 'Móng băng', factor: 1 },
    { value: 'isolated', label: 'Móng đơn', factor: 0.94 }
  ],
  groundFloorStructures: [
    { value: 'reinforced-concrete', label: 'Có đổ BTCT nền trệt', factor: 1 },
    { value: 'alternative', label: 'Phương án kết cấu khác', factor: 0.97 }
  ],
  roofs: [
    { value: 'tiled-concrete', label: 'Mái BTCT dán ngói', factor: 1.08 },
    { value: 'metal', label: 'Mái tôn', factor: 0.92 },
    { value: 'concrete', label: 'Mái BTCT', factor: 1 }
  ],
  items: [
    {
      id: 'architecture',
      group: 'design',
      name: 'Thiết kế kiến trúc',
      description: 'Bản vẽ phương án thiết kế cơ sở mặt bằng.',
      areaSource: 'construction',
      unitPrice: 180_000
    },
    {
      id: 'mep',
      group: 'design',
      name: 'Thiết kế hệ thống điện, nước',
      description: 'Hồ sơ bố trí hệ thống điện và cấp thoát nước.',
      areaSource: 'construction',
      unitPrice: 70_000
    },
    {
      id: 'interior-3d',
      group: 'design',
      name: 'Thiết kế 3D nội thất',
      description: 'Phối cảnh 3D các không gian nội thất.',
      areaSource: 'construction',
      unitPrice: 180_000
    },
    {
      id: 'technical-2d',
      group: 'design',
      name: 'Triển khai 2D chi tiết kỹ thuật thi công',
      description: 'Bản vẽ chi tiết phục vụ triển khai thi công.',
      areaSource: 'construction',
      unitPrice: 90_000
    },
    {
      id: 'landscape',
      group: 'design',
      name: 'Thiết kế cảnh quan sân vườn',
      description: 'Phương án thiết kế cảnh quan khuôn viên.',
      areaSource: 'land',
      unitPrice: 60_000
    },
    {
      id: 'pool',
      group: 'design',
      name: 'Thiết kế hồ bơi',
      description: 'Hồ sơ thiết kế hồ bơi, nếu có.',
      areaSource: 'land',
      unitPrice: 100_000
    },
    {
      id: 'rough-construction',
      group: 'construction',
      name: 'Dự trù chi phí thi công phần thô',
      description: 'Bao gồm chi phí xây thô các tầng và chi phí điện nước âm.',
      areaSource: 'manual',
      initialArea: 10,
      unitPrice: 1_000_000
    },
    {
      id: 'finishing-labor',
      group: 'construction',
      name: 'Dự trù chi phí công nhân hoàn thiện',
      description: 'Trát ngoài, ốp lát, sơn bả và lắp đặt thiết bị.',
      areaSource: 'manual',
      initialArea: 10,
      unitPrice: 1_000_000
    }
  ] satisfies QuoteItem[]
} as const

export const defaultSelectedFloors = ['foundation', 'ground', 'floor-2', 'roof']
export const defaultSelectedQuoteItems = [
  'architecture',
  'mep',
  'rough-construction',
  'finishing-labor'
]
