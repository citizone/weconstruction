export const useApi = () => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase || 'http://localhost/api/v1'

  const fetchApi = async <T = any>(endpoint: string, options: any = {}): Promise<{ success: boolean; data: T; message?: string; meta?: any }> => {
    const url = endpoint.startsWith('http')
      ? endpoint
      : `/api-proxy/${endpoint.replace(/^\//, '')}`

    try {
      const response = await $fetch<any>(url, {
        headers: {
          'Accept': 'application/json',
          ...options.headers,
        },
        ...options,
      })
      return {
        ...response,
        success: response.success ?? !response.error,
      }
    } catch (err: any) {
      console.error(`[API Error] ${endpoint}:`, err)
      return {
        success: false,
        data: null as any,
        message: err.data?.message || err.message || 'API request failed',
      }
    }
  }

  return {
    apiBase,
    fetchApi,
  }
}
