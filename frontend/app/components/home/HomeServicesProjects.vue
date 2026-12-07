<template>
  <HomeServiceCards
    v-if="section"
    :eyebrow="section.eyebrow || ''"
    :title="section.title || ''"
    :description="section.intro || ''"
    :explore-label="section.button_text || ''"
    :link-to-category="false"
    :services="services"
    cms-only
  />
  <HomeCompletedProjects
    v-if="completedProjectSection"
    :projects="completedProjects"
    :title="completedProjectSection.title || ''"
    :view-all-url="completedProjectSection.slug || ''"
    :button-text="completedProjectSection.button_text || ''"
    cms-only
  />
  <FeaturedProjectsSlider
    v-if="projectsSection"
    :projects="featuredProjects"
    :title="projectsSection.title || ''"
    :view-all-url="projectsSection.slug || ''"
    :button-text="projectsSection.button_text || ''"
    cms-only
  />
  <HomeBenefitsPricingProcess v-if="benefitsSection" :section="benefitsSection" cms-only />
</template>

<script setup lang="ts">
import { computed } from "vue";
import type { HomeImageItem } from "~/types/content";
import { normalizeImageUrl } from "~/utils/imageHelper";
import { useRealEstate } from "~/composables/useRealEstate";
import { getImage } from "~/utils/catalogHelper";
import HomeServiceCards from "~/components/home/HomeServiceCards.vue";
import HomeCompletedProjects from "~/components/home/HomeCompletedProjects.vue";
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import FeaturedProjectsSlider from "~/components/project/FeaturedProjectsSlider.vue";

interface ServicesSection {
  eyebrow?: string
  title?: string
  intro?: string
  button_text?: string
  items?: Array<{
    title?: string
    category?: string
    image?: string
    alt?: string
    description?: string
    slug?: string
  }>
}

interface BenefitsSection {
  eyebrow?: string
  title?: string
  items?: Array<{
    title?: string
    description?: string
    icon?: string
    image?: string | { url?: string; thumb?: string } | null
    alt?: string
  }>
}

interface CompletedProjectsSection {
  title?: string
  slug?: string
  button_text?: string
  items?: Array<{
    title?: string
    detail?: string
    image?: string
    video_url?: string
    slug?: string
    project_id?: number | string
  }>
}

interface FeaturedProjectsSection {
  title?: string
  slug?: string
  button_text?: string
  items?: Array<{
    slug?: string
    image?: string
    title?: string
    detail?: string
  }>
}

const props = defineProps<{
  section?: ServicesSection
  benefitsSection?: BenefitsSection
  completedProjectSection?: CompletedProjectsSection
  projectsSection?: FeaturedProjectsSection
}>()

interface ProjectApiResponse {
  success?: boolean
  data?: Record<string, any> | null
}

const { getProject, getProjectPage, getProjects } = useRealEstate()

function cleanProjectSlug(value?: string): string {
  return (value || "")
    .trim()
    .replace(/^\/?du-an\/+/, "")
    .replace(/^\/+|\/+$/g, "")
}

function extractProject(response: ProjectApiResponse | null | undefined): Record<string, any> | null {
  if (!response?.success || !response.data) return null
  const projectData = response.data.data || response.data
  if (!projectData || Array.isArray(projectData)) return null
  const project = projectData.project || projectData
  return project && !Array.isArray(project) ? project : null
}

function firstGalleryImage(project: Record<string, any> | null): string {
  if (!project) return ""
  // Project galleries arrive either as an array or as a 1-based object
  // ({"1": path, "2": path, ...}) depending on the endpoint - accept both.
  const gallery = Array.isArray(project.images)
    ? project.images
    : (project.images && typeof project.images === "object" ? Object.values(project.images) : [])
  return gallery.map(getImage).find(Boolean) || ""
}

async function resolveFeaturedProjectCover(slug: string): Promise<string> {
  try {
    const pageCover = firstGalleryImage(extractProject(await getProjectPage(slug) as ProjectApiResponse))
    if (pageCover) return pageCover
  } catch {
    // Fall through to the plain project endpoint below.
  }
  try {
    return firstGalleryImage(extractProject(await getProject(slug) as ProjectApiResponse))
  } catch {
    return ""
  }
}

const featuredProjectSlugs = computed(() =>
  [...new Set((props.projectsSection?.items || []).map((item) => cleanProjectSlug(item.slug)).filter(Boolean))],
)

// Featured project covers come from each project's own gallery (looked up by
// the slug configured in the CMS section), not from the section's manually
// entered image field - that field is only kept as a fallback below.
const { data: featuredProjectCovers } = await useAsyncData<Record<string, string>>(
  `home-featured-project-covers-${featuredProjectSlugs.value.join("|") || "none"}`,
  async () => {
    const entries = await Promise.all(
      featuredProjectSlugs.value.map(async (slug) => [slug, await resolveFeaturedProjectCover(slug)] as const),
    )
    return Object.fromEntries(entries.filter(([, cover]) => cover))
  },
  { default: () => ({}), watch: [featuredProjectSlugs] },
)

// Completed-project CMS items can be linked to a RealEstate project via
// project_id (picked in the admin section editor). Index the projects list
// by id and by exact name so each item resolves its project's slug (for
// the /du-an/<slug> detail links) and its first gallery image (used when
// the item has no image of its own). Items without a project_id fall back
// to the exact title match, as before; an explicit slug on the CMS item,
// when present, still wins.
interface CompletedProjectRef {
  slug: string
  image: string
}

const { data: completedProjectIndex } = await useAsyncData<{ byId: Record<string, CompletedProjectRef>, byTitle: Record<string, CompletedProjectRef> }>(
  'home-completed-project-index',
  async () => {
    const byId: Record<string, CompletedProjectRef> = {}
    const byTitle: Record<string, CompletedProjectRef> = {}
    try {
      const response = await getProjects({ per_page: 60 }) as { data?: any }
      const payload = response?.data
      const list: Array<Record<string, any>> = Array.isArray(payload)
        ? payload
        : (Array.isArray(payload?.data) ? payload.data : [])
      for (const project of list) {
        const slug = cleanProjectSlug(project?.slug || project?.slugable?.key || '')
        const image = firstGalleryImage(project) || (project?.image ? getImage(project.image) : '')
        if (!slug && !image) continue
        const ref: CompletedProjectRef = { slug, image }
        const id = project?.id
        if ((typeof id === 'number' || (typeof id === 'string' && id !== '')) && !byId[String(id)]) {
          byId[String(id)] = ref
        }
        const name = (project?.name || project?.title || '').trim()
        if (name && !byTitle[name]) byTitle[name] = ref
      }
    } catch {
      // Keep the empty indexes; items then render unresolved.
    }
    return { byId, byTitle }
  },
  { default: () => ({ byId: {}, byTitle: {} }) },
)

interface HomeProjectItem extends HomeImageItem {
  idProject: string;
  projectImage?: string;
  videoUrl?: string;
}

const services = computed<HomeImageItem[]>(() => {
  return (props.section?.items || []).map((item) => {
    return {
      title: item.title?.trim() || '',
      category: item.category?.trim() || '',
      image: normalizeImageUrl(item.image?.trim() || ''),
      alt: item.alt?.trim() || '',
      detail: item.description?.trim() || '',
      slug: item.slug?.trim() || '',
    }
  })
})

const completedProjects = computed<HomeProjectItem[]>(() => {
  return (props.completedProjectSection?.items || []).map((item, index) => {
    const title = item.title?.trim() || ''
    const indexData = completedProjectIndex.value
    const linked = item.project_id !== undefined && item.project_id !== null && item.project_id !== ''
      ? indexData?.byId[String(item.project_id)]
      : undefined
    const resolved = linked || (title ? indexData?.byTitle[title] : undefined)
    return {
      idProject: `api-completed-project-${index}-${title}`,
      title,
      category: '',
      image: normalizeImageUrl(item.image?.trim() || ''),
      projectImage: normalizeImageUrl(resolved?.image || ''),
      alt: title,
      detail: item.detail?.trim() || '',
      slug: cleanProjectSlug(item.slug) || resolved?.slug || '',
      videoUrl: item.video_url?.trim() || '',
    }
  })
})

const featuredProjects = computed<HomeImageItem[]>(() => {
  return (props.projectsSection?.items || []).map((item) => {
    const projectName = item.title?.trim() || ''
    const galleryCover = featuredProjectCovers.value?.[cleanProjectSlug(item.slug)] || ''
    return {
      title: projectName,
      category: '',
      image: normalizeImageUrl(galleryCover || item.image?.trim() || ''),
      alt: projectName,
      detail: item.detail?.trim() || '',
      slug: item.slug?.trim() || '',
    }
  })
})
</script>
