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

// Completed-project CMS items carry no slug of their own, so resolve each
// item's project slug by matching its title against the projects list - the
// completed-projects preview image links to /du-an/<slug> of the project it
// shows (an explicit slug on the CMS item, when present, wins).
const { data: completedProjectSlugs } = await useAsyncData<Record<string, string>>(
  'home-completed-project-slugs',
  async () => {
    try {
      const response = await getProjects({ per_page: 60 }) as { data?: any }
      const payload = response?.data
      const list: Array<Record<string, any>> = Array.isArray(payload)
        ? payload
        : (Array.isArray(payload?.data) ? payload.data : [])
      const slugsByTitle: Record<string, string> = {}
      for (const project of list) {
        const name = (project?.name || project?.title || '').trim()
        const slug = cleanProjectSlug(project?.slug || project?.slugable?.key || '')
        if (name && slug && !slugsByTitle[name]) slugsByTitle[name] = slug
      }
      return slugsByTitle
    } catch {
      return {}
    }
  },
  { default: () => ({}) },
)

interface HomeProjectItem extends HomeImageItem {
  idProject: string;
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
    return {
      idProject: `api-completed-project-${index}-${title}`,
      title,
      category: '',
      image: normalizeImageUrl(item.image?.trim() || ''),
      alt: title,
      detail: item.detail?.trim() || '',
      slug: cleanProjectSlug(item.slug) || completedProjectSlugs.value?.[title] || '',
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
