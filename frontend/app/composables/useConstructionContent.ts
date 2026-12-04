import { useContent } from '~/composables/useContent'

export interface ConstructionContent {
  title?: string
  scope?: Record<string, unknown>
  pricing?: Record<string, unknown>
  standards?: Record<string, unknown>
  credentials?: unknown[]
  editorialProjects?: unknown[]
  projects?: Record<string, unknown>
  guide?: Record<string, unknown>
  faq?: Record<string, unknown>
  knowledge?: Record<string, unknown>
  [key: string]: unknown
}

/**
 * Construction landing content (page "Thi công xây dựng") is managed in admin
 * as the "construction_content" section of the service-thi-cong-xay-dung CMS
 * page (Frontend Pages). Seeded by migration from the former
 * constructionServiceContent.ts data file.
 */
export const useConstructionContent = () => {
  const { getPage } = useContent()

  const { data: constructionContent } = useAsyncData<ConstructionContent>(
    'construction-service-content',
    async () => {
      const response = await getPage('service-thi-cong-xay-dung')
      if (!response?.success) return {}
      const section = (response.data?.sections || []).find(
        (item: { key?: string }) => item.key === 'construction_content',
      )
      return (section?.content || {}) as ConstructionContent
    },
    { default: () => ({}) },
  )

  return { constructionContent }
}
