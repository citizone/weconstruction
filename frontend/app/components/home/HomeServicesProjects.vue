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
    'image-bg'?: string
    video_url?: string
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
      image: normalizeImageUrl(item['image-bg']?.trim() || ''),
      alt: title,
      detail: item.detail?.trim() || '',
      slug: '',
      videoUrl: item.video_url?.trim() || '',
    }
  })
})

const featuredProjects = computed<HomeImageItem[]>(() => {
  return (props.projectsSection?.items || []).map((item) => {
    const projectName = item.title?.trim() || ''
    return {
      title: projectName,
      category: '',
      image: normalizeImageUrl(item.image?.trim() || ''),
      alt: projectName,
      detail: item.detail?.trim() || '',
      slug: item.slug?.trim() || '',
    }
  })
})
</script>