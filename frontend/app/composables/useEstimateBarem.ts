import { useApi } from './useApi'
import { applyEstimateBarem } from '../data/estimateBarem'

const isRecord = (value: unknown): value is Record<string, unknown> =>
  !!value && typeof value === 'object' && !Array.isArray(value)

/**
 * Loads the estimate barem managed in admin (Quản trị Website → Báo giá →
 * Cấu hình & SEO → Barem dự toán) through its dedicated public API and applies
 * it over the static defaults in ~/data/estimateBarem.
 *
 * Call and AWAIT this at the very top of an estimate component's setup,
 * before anything reads the barem constants, so the first render already
 * uses the admin values. The static defaults remain available if the API
 * request fails or the Admin barem has not been configured.
 */
export const useEstimateBarem = async () => {
  const { fetchApi } = useApi()

  const { data } = await useAsyncData(
    'estimate-barem-settings',
    async () => {
      const response = await fetchApi('settings/estimate-barem')
      if (!response?.success || !isRecord(response.data)) {
        console.error(
          '[Estimate barem] Failed to load the Admin configuration:',
          response?.message || 'The API returned an invalid response.',
        )
        return null
      }
      return response.data
    },
    { default: () => null },
  )

  if (data.value) {
    applyEstimateBarem(data.value)
  }

  return data
}
