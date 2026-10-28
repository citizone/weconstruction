export const useRealEstate = () => {
  const { fetchApi } = useApi()

  const getProperties = async (params: Record<string, any> = {}) => {
    const query = new URLSearchParams(params).toString()
    return await fetchApi(`properties${query ? `?${query}` : ''}`)
  }

  const getProperty = async (idOrSlug: string | number) => {
    return await fetchApi(`properties/${idOrSlug}`)
  }

  const getProjects = async (params: Record<string, any> = {}) => {
    const query = new URLSearchParams(params).toString()
    return await fetchApi(`projects${query ? `?${query}` : ''}`)
  }

  const getProject = async (idOrSlug: string | number) => {
    return await fetchApi(`projects/${idOrSlug}`)
  }

  const getCategories = async () => {
    return await fetchApi('categories')
  }

  const getFeatures = async () => {
    return await fetchApi('features')
  }

  const submitConsult = async (data: { name: string; email?: string | null; phone: string; content?: string; property_id?: number; project_id?: number }) => {
    return await fetchApi('consult', {
      method: 'POST',
      body: data,
    })
  }

  const getCostEstimation = async () => {
    return await fetchApi('settings/cost-estimation')
  }

  const calculateCostEstimation = async (data: Record<string, any>) => {
    return await fetchApi('settings/cost-estimation/calculate', {
      method: 'POST',
      body: data,
    })
  }

  return {
    getProperties,
    getProperty,
    getProjects,
    getProject,
    getCategories,
    getFeatures,
    submitConsult,
    getCostEstimation,
    calculateCostEstimation,
  }
}
