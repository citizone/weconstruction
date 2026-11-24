<template>
  <HomeServiceCards
    :eyebrow="sectionEyebrow"
    :title="sectionTitle"
    :description="sectionDescription"
    :explore-label="sectionButtonText"
    :link-to-category="true"
    default-service-path="/danh-muc-san-pham"
    :services="services"
  />
  <HomeCompletedProjects
    :projects="completedProjects"
    :title="completedProjectsTitle"
    :view-all-url="completedProjectsUrl"
  />
  <FeaturedProjectsSlider
    :projects="featuredProjects"
    :title="featuredProjectsTitle"
    :view-all-url="featuredProjectsUrl"
  />
  <HomeBenefitsPricingProcess :section="benefitsSection" />
</template>

<script setup lang="ts">
import { computed } from "vue";
import homeData from "~/data/homeContent.json";
import type { HomeImageItem } from "~/types/content";
import { useI18n } from "~/composables/useI18n";
import { useRealEstate } from "~/composables/useRealEstate";
import { useServiceHighlights } from "~/composables/useServiceHighlights";
import { normalizeImageUrl } from "~/utils/imageHelper";
import HomeServiceCards from "~/components/home/HomeServiceCards.vue";
import HomeCompletedProjects from "~/components/home/HomeCompletedProjects.vue";
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import FeaturedProjectsSlider from "~/components/project/FeaturedProjectsSlider.vue";

const { t } = useI18n();
const { getProjects } = useRealEstate();
const sharedServices = useServiceHighlights();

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
  items?: Array<{
    title?: string
    detail?: string
    'image-bg'?: string
    video_url?: string
  }>
}

interface FeaturedProjectsSection {
  title?: string
  slug?: string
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

interface HomeProjectItem extends HomeImageItem {
  idProject: string;
  videoUrl?: string;
}

const defaultProjects = homeData.projects as HomeProjectItem[];
const fallbackProjects = computed<HomeProjectItem[]>(() => {
  if (remoteProjects.value?.length) return remoteProjects.value
  return defaultProjects
})
const sectionEyebrow = computed(() => props.section?.eyebrow?.trim() || t('home.services.eyebrow'))
const sectionTitle = computed(() => props.section?.title?.trim() || t('home.services.title'))
const sectionDescription = computed(() => props.section?.intro?.trim() || undefined)
const sectionButtonText = computed(() => props.section?.button_text?.trim() || t('home.services.explore'))
const completedProjectsTitle = computed(() =>
  props.completedProjectSection?.title?.trim()
  || `${t('home.projects.completed_title_1')} ${t('home.projects.completed_title_2')}`,
)
const completedProjectsUrl = computed(() => props.completedProjectSection?.slug?.trim() || '/du-an')
const featuredProjectsTitle = computed(() =>
  props.projectsSection?.title?.trim() || t('home.projects.title'),
)
const featuredProjectsUrl = computed(() => props.projectsSection?.slug?.trim() || '/du-an')
const services = computed<HomeImageItem[]>(() => {
  const items = props.section?.items
  if (!Array.isArray(items) || items.length === 0) {
    return sharedServices.value.slice(0, 4).map(service => ({
      title: service.title,
      category: service.category,
      image: service.image,
      alt: service.alt,
      detail: service.description,
      slug: service.slug,
    }))
  }

  return items.slice(0, 4).map((item, index) => {
    const fallback = sharedServices.value[index] || sharedServices.value[0]
    const title = item.title?.trim() || fallback?.title || ''
    return {
      title,
      category: item.category?.trim() || fallback?.category || '',
      image: normalizeImageUrl(item.image?.trim() || '') || fallback?.image || '/images/pg.webp',
      alt: item.alt?.trim() || fallback?.alt || title,
      detail: item.description?.trim() || fallback?.description || '',
      slug: item.slug?.trim() || fallback?.slug,
    }
  })
})

const completedProjects = computed<HomeProjectItem[]>(() => {
  const items = props.completedProjectSection?.items
  if (!Array.isArray(items) || items.length === 0) return fallbackProjects.value

  return items.map((item, index) => {
    const fallback = fallbackProjects.value[index] || fallbackProjects.value[0]
    const title = item.title?.trim() || fallback?.title || ''
    const rawImage = item['image-bg']?.trim() || ''

    return {
      idProject: `api-completed-project-${index}-${title}`,
      title,
      category: fallback?.category || '',
      image: normalizeImageUrl(rawImage) || fallback?.image || '/images/pg.webp',
      alt: title || fallback?.alt || '',
      detail: item.detail?.trim() || fallback?.detail || '',
      slug: props.completedProjectSection?.slug?.trim() || fallback?.slug,
      videoUrl: item.video_url?.trim() || fallback?.videoUrl,
    }
  })
})

const { data: remoteProjects } = await useAsyncData<HomeProjectItem[] | null>('home-featured-projects', async () => {
  const completedProjectItems = props.completedProjectSection?.items
  const featuredProjectItems = props.projectsSection?.items
  const hasCompletedProjectItems = Array.isArray(completedProjectItems) && completedProjectItems.length > 0
  const hasFeaturedProjectItems = Array.isArray(featuredProjectItems) && featuredProjectItems.length > 0

  if (hasCompletedProjectItems && hasFeaturedProjectItems) return null

  try {
    const res = await getProjects({ per_page: 8, is_featured: 1 });
    if (res && res.data && Array.isArray(res.data) && res.data.length > 0) {
      return res.data.map((item: any, idx: number) => {
        const fallback = defaultProjects[idx % defaultProjects.length] || { image: '/images/pg.webp' };
        const rawImg = (typeof item.image === 'string' ? item.image : (item.image?.url || item.images?.[0] || '')).trim();
        const isPlaceholder = !rawImg || /600x600|resido\.local/i.test(rawImg);
        const finalImage = isPlaceholder ? fallback.image : normalizeImageUrl(rawImg);

        return {
          idProject: String(item.id || idx),
          title: item.name || fallback.title || '',
          category: item.category?.name || item.category || fallback.category || 'Bi?t th? cao c?p',
          image: finalImage,
          alt: item.name || fallback.title || '',
          detail: item.description || item.location || fallback.detail || '',
          slug: item.slug || fallback.idProject || '',
        };
      });
    }
  } catch (e) {
    console.error('[Home projects] Failed to load fallback projects:', e)
  }
  return null;
});

const projects = computed<HomeProjectItem[]>(() => {
  if (remoteProjects.value && remoteProjects.value.length > 0) {
    return remoteProjects.value;
  }
  return defaultProjects;
});

const featuredProjects = computed<HomeImageItem[]>(() => {
  const items = props.projectsSection?.items
  if (!Array.isArray(items) || items.length === 0) return projects.value

  return items.map((item, index) => {
    const fallback = projects.value[index] || projects.value[0]
    const projectName = item.detail?.trim() || item.title?.trim() || fallback?.title || ''
    const image = normalizeImageUrl(item.image?.trim() || '') || fallback?.image || '/images/pg.webp'

    return {
      title: projectName,
      category: item.title?.trim() || fallback?.category || '',
      image,
      alt: projectName || fallback?.alt || '',
      detail: item.detail?.trim() || fallback?.detail || '',
      slug: item.slug?.trim() || fallback?.slug || '',
    }
  })
})
</script>