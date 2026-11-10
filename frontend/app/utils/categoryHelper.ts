export const CATEGORY_CANONICAL_MAP: Record<string, string> = {
  'van-phong': 'van-phong-va-tham-my-vien',
  'tham-my-vien-nhieu-tang': 'cai-tao-tham-my-vien-nhieu-tang-tphcm-chi-phi-quy-trinh-we-construction',
  'quan-ly-thi-cong-anh-gia-nha-thau': 'quan-ly-thi-cong-danh-gia-nha-thau',
  '5': 'kinh-nghiem-xay-dung',
}

export function getCanonicalCategorySlug(rawSlug?: string | number | null): string {
  if (!rawSlug) return ''
  const str = String(rawSlug).trim()
  if (str === 'tin-tuc') return ''
  return CATEGORY_CANONICAL_MAP[str] || str
}

export function getCategoryPath(rawSlug?: string | number | null): string {
  const canonical = getCanonicalCategorySlug(rawSlug)
  if (!canonical) return '/tin-tuc'
  return `/tin-tuc/danh-muc/${encodeURIComponent(canonical)}`
}

