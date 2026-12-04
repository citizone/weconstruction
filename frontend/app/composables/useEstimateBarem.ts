import { useContent } from './useContent'
import { applyEstimateBarem } from '../data/estimateBarem'

/**
 * Loads the estimate barem managed in admin (Quản trị Website → Báo giá →
 * Cấu hình & SEO → Barem dự toán, stored in the pricing page settings) and
 * applies it over the static defaults in ~/data/estimateBarem.
 *
 * Call and AWAIT this at the very top of an estimate component's setup,
 * before anything reads the barem constants, so the first render already
 * uses the admin values. Falls back silently to the static defaults when
 * the CMS is unreachable or has no barem yet.
 */
export const useEstimateBarem = async () => {
  const { getPage } = useContent()

  const { data } = await useAsyncData(
    'estimate-barem-cms',
    async () => {
      const response = await getPage('pricing')
      if (!response?.success) {
        return null
      }
      return (response.data?.settings?.estimate_barem ?? null) as Record<string, unknown> | null
    },
    { default: () => null },
  )

  if (data.value) {
    applyEstimateBarem(data.value)
  }

  return data
}
