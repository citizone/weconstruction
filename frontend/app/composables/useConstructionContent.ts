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
 * Construction landing content (page "Xây nhà trọn gói") is managed in admin
 * as the "construction_content" section of the service-xay-nha-tron-goi CMS
 * page (Frontend Pages), falling back to the pre-migration
 * service-thi-cong-xay-dung slug. Seeded by migration from the former
 * constructionServiceContent.ts data file.
 */
export const useConstructionContent = () => {
  const { getPage } = useContent()

  const { data: constructionContent } = useAsyncData<ConstructionContent>(
    'construction-service-content',
    async () => {
      for (const slug of ['service-xay-nha-tron-goi', 'service-thi-cong-xay-dung']) {
        const response = await getPage(slug)
        if (!response?.success) continue
        const section = (response.data?.sections || []).find(
          (item: { key?: string }) => item.key === 'construction_content',
        )
        if (section?.content) return section.content as ConstructionContent
      }
      return {}
    },
    { default: () => ({}) },
  )

  return { constructionContent }
}
