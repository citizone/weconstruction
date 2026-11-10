import { computed } from 'vue'
import { useBlog } from '~/composables/useBlog'
import { getCanonicalCategorySlug } from '~/utils/categoryHelper'

function slugifyCategory(value: string): string {
  return value
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[đĐ]/g, 'd')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

export async function usePostCategories() {
  const { getCategories } = useBlog()
  const { data: response, error } = await useAsyncData('blog-post-categories', async () => {
    const result = await getCategories()
    if (!result.success || !Array.isArray(result.data)) {
      throw new Error(result.message || 'The post categories API returned an invalid response.')
    }

    return result.data
  }, {
    default: () => [],
  })

  const allCategories = computed(() => (response.value || [])
    .filter(category => typeof category.name === 'string' && category.name.trim())
    .map((category) => {
      const fallbackSlug = slugifyCategory(category.name!) || String(category.id)
      const rawSlug = (category.slugable?.key?.trim()) || fallbackSlug
      const slug = getCanonicalCategorySlug(rawSlug) || fallbackSlug
      return {
        id: category.id,
        name: category.name!.trim(),
        slug,
        parentId: Number(category.parent_id) || 0,
        description: category.description?.trim() || '',
        postsCount: Number(category.posts_count) || 0,
      }
    }),
  )

  const rootCategories = computed(() => allCategories.value.filter(c => c.parentId === 0))

  return {
    categories: allCategories,
    rootCategories,
    error,
  }
}
