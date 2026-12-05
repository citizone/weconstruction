const billionFormatter = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 })
const millionFormatter = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 })
const fullFormatter = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 })

export function formatCompactVND(value: number | null | undefined): string {
  if (typeof value !== 'number' || !Number.isFinite(value) || value <= 0) return ''

  if (value >= 1_000_000_000) {
    return `${billionFormatter.format(value / 1_000_000_000)} tỷ đồng`
  }

  if (value >= 1_000_000) {
    const roundedMillions = Math.round(value / 100_000) / 10
    if (roundedMillions >= 1_000) return '1 tỷ đồng'
    return `${millionFormatter.format(roundedMillions)} triệu đồng`
  }

  return `${fullFormatter.format(value)} đồng`
}
