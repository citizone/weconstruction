/**
 * Formatters and helpers for UI presentation
 */

export const formatDate = (dateStr?: string, locale = 'vi-VN'): string => {
  if (!dateStr) return ''
  try {
    const d = new Date(dateStr)
    return isNaN(d.getTime()) ? dateStr : d.toLocaleDateString(locale)
  } catch {
    return dateStr
  }
}

export const formatCurrency = (amount?: number | string, currency = 'VND'): string => {
  if (amount === undefined || amount === null || amount === '') return ''
  const num = typeof amount === 'string' ? parseFloat(amount) : amount
  if (isNaN(num)) return String(amount)
  return new Intl.NumberFormat('vi-VN', { style: 'currency', currency }).format(num)
}

export const truncateText = (text?: string, maxLength = 120): string => {
  if (!text) return ''
  if (text.length <= maxLength) return text
  return text.substring(0, maxLength).trim() + '...'
}

const DEFAULT_FALLBACK_IMAGE = 'https://admin.wecons.vn/storage/baiviet/492536886-1291188203016092-6311466195178556235-n.jpg'

export const getImageUrl = (imagePath?: string, fallback = DEFAULT_FALLBACK_IMAGE): string => {
  if (!imagePath || !imagePath.trim()) return fallback
  const trimmed = imagePath.trim()

  // Replace internal docker hostnames or localhost
  if (/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/storage\/(.*)/i.test(trimmed)) {
    return `https://admin.wecons.vn/storage/${trimmed.replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/storage\//i, '')}`
  }
  if (/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\/(.*)/i.test(trimmed)) {
    return `https://admin.wecons.vn/storage/${trimmed.replace(/(?:https?:)?\/\/(?:backend(?::\d+)?|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)\//i, '')}`
  }

  if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) return trimmed
  const path = trimmed.replace(/^\/+/, '').replace(/^storage\//, '')
  return `https://admin.wecons.vn/storage/${path}`
}

