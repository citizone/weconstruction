<template>
  <HomeServiceCards
    :eyebrow="t('home.services.eyebrow')"
    :title="t('home.services.title')"
    :explore-label="t('home.services.explore')"
    :services="services"
  />
  <HomeCompletedProjects :projects="projects" />
  <FeaturedProjectsSlider :projects="projects" />
</template>

<script setup lang="ts">
import { computed } from "vue";
import homeData from "~/data/homeContent.json";
import type { HomeImageItem } from "~/types/content";
import { useI18n } from "~/composables/useI18n";
import { useRealEstate } from "~/composables/useRealEstate";
import HomeServiceCards from "~/components/home/HomeServiceCards.vue";
import HomeCompletedProjects from "~/components/home/HomeCompletedProjects.vue";
import FeaturedProjectsSlider from "~/components/project/FeaturedProjectsSlider.vue";

const { t } = useI18n();
const { getProjects } = useRealEstate();

interface HomeProjectItem extends HomeImageItem {
  idProject: string;
}

const defaultProjects = homeData.projects as HomeProjectItem[];
const services = homeData.services as HomeImageItem[];

const { data: remoteProjects } = await useAsyncData<HomeProjectItem[] | null>('home-featured-projects', async () => {
  try {
    const res = await getProjects({ per_page: 8, is_featured: 1 });
    if (res && res.data && Array.isArray(res.data) && res.data.length > 0) {
      return res.data.map((item: any, idx: number) => ({
        idProject: String(item.id || idx),
        title: item.name || '',
        category: item.category?.name || 'Biệt thự cao cấp',
        image: item.image || item.images?.[0] || '/images/projects/project-1.webp',
        alt: item.name || '',
        detail: item.description || item.location || '',
        slug: item.slug || '',
      }));
    }
  } catch (e) {
    // Graceful fallback to defaultProjects
  }
  return null;
});

const projects = computed<HomeProjectItem[]>(() => {
  if (remoteProjects.value && remoteProjects.value.length > 0) {
    return remoteProjects.value;
  }
  return defaultProjects;
});

</script>
