<template>
  <section id="services" class="section services-section">
    <SectionHeading
      :eyebrow="t('home.services.eyebrow')"
      :title="t('home.services.title')"
      />
      <!-- :intro="t('home.services.intro')" -->

    <div class="service-grid">
      <article
        v-for="(service, index) in services"
        :key="service.title"
        class="service-card"
      >
        <NuxtLink
          class="service-image"
          to="/danh-muc-dich-vu"
          :aria-label="`${t('home.services.explore')} - ${service.title}`"
        >
          <img
            :src="getOptimizedImageUrl(service.image, 768)"
            :srcset="getImageSrcset(service.image, [480, 768, 1100])"
            sizes="(max-width: 768px) 100vw, 550px"
            :alt="service.alt"
            loading="lazy"
            width="1100"
            height="740"
          />
          <span class="service-number">0{{ index + 1 }}</span>
          <div class="service-copy">
            <p class="card-kicker">{{ service.category }}</p>
            <h3>{{ service.title }}</h3>
            <p class="service-detail">{{ service.detail }}</p>
            <span class="text-link">
              {{ t("home.services.explore") }} <span aria-hidden="true">↗</span>
            </span>
          </div>
        </NuxtLink>
      </article>
    </div>
  </section>

  <section
    class="completed-project-section"
    aria-labelledby="completed-project-title"
  >
    <div class="completed-project-list">
      <h2 id="completed-project-title">
        {{ t("home.projects.completed_title_1") }} {{t("home.projects.completed_title_2")}}
      </h2>
      <div class="completed-project-items" :aria-label="t('home.projects.title')">
        <button
          v-for="project in projects"
          :key="project.idProject"
          class="completed-project-item"
          :class="{ 'is-active': isActive(project.idProject) }"
          type="button"
          :aria-pressed="isActive(project.idProject)"
          @click="selectProject(project.idProject)"
        >
          <img
            :src="project.image"
            :alt="project.alt"
            loading="lazy"
            width="64"
            height="38"
          />
          <span class="completed-project-item-copy">
            <span class="completed-project-item-title">{{
              project.title
            }}</span>
            <span class="completed-project-item-detail">{{
              project.detail
            }}</span>
          </span>
        </button>
      </div>
      <NuxtLink class="completed-project-all-link" to="/du-an">
        {{ t("common.view_all") }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>

    <div class="completed-project-preview">
      <img
        v-if="showProjectImage"
        class="completed-project-poster"
        :src="getOptimizedImageUrl(selectedProject.image, 1000)"
        :srcset="getImageSrcset(selectedProject.image, [640, 960, 1200])"
        sizes="(max-width: 768px) 100vw, 900px"
        :alt="selectedProject.alt"
        width="1200"
        height="675"
        loading="lazy"
      />
      <video
        ref="projectVideo"
        class="completed-project-video"
        v-show="!showProjectImage"
        :src="heroVideoUrl"
        :poster="getOptimizedImageUrl(selectedProject.image, 900)"
        muted
        loop
        playsinline
        preload="none"
        :aria-label="t('home.projects.video_project_aria', { title: selectedProject.title })"
        @play="videoIsPlaying = true"
        @pause="videoIsPlaying = false"
      ></video>
      <button
        class="completed-project-play"
        type="button"
        :aria-label="
          videoIsPlaying ? t('home.projects.pause_video') : t('home.projects.play_video')
        "
        @click="toggleVideoPlayback"
      >
        <svg v-if="videoIsPlaying" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M8 5h3v14H8zm5 0h3v14h-3z" />
        </svg>
        <svg v-else viewBox="0 0 24 24" aria-hidden="true">
          <path d="M8 5v14l11-7z" />
        </svg>
      </button>
    </div>
    <p class="completed-project-note">
      {{ t("home.projects.completed_note") }}
    </p>
  </section>
  <FeaturedProjectsSlider :projects="projects" />
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import homeData from "~/data/homeContent.json";
import type { HomeImageItem } from "~/types/content";
import { getOptimizedImageUrl, getImageSrcset } from "~/utils/imageHelper";
import { useI18n } from "~/composables/useI18n";
import { useSiteSettings } from "~/composables/useSiteSettings";
import SectionHeading from "~/components/common/SectionHeading.vue";
import FeaturedProjectsSlider from "~/components/project/FeaturedProjectsSlider.vue";

const { t } = useI18n();
const { heroVideoUrl } = useSiteSettings();

interface HomeProjectItem extends HomeImageItem {
  idProject: string;
}

const projects = homeData.projects as HomeProjectItem[];
const services = homeData.services as HomeImageItem[];

const projectVideo = ref<HTMLVideoElement | null>(null);
const initialProject: HomeProjectItem = projects[0] || {
  idProject: '',
  title: '',
  category: '',
  image: '',
  alt: '',
  detail: '',
};
const selectedProject = ref<HomeProjectItem>(initialProject);
const videoIsPlaying = ref(false);
const showProjectImage = ref(false);
const isActive = computed(
  () => (idProject: string) => selectedProject.value?.idProject === idProject,
);

const selectProject = async (idProject: string) => {
  const project = projects.find((item) => item.idProject === idProject);
  if (!project) {
    console.error("[HomeServicesProjects] Unknown project id:", idProject);
    return;
  }

  selectedProject.value = project;
  showProjectImage.value = false;
  await nextTick();

  const video = projectVideo.value;
  if (!video) return;

  video.currentTime = 0;
  video.play().catch((error: unknown) => {
    showProjectImage.value = true;
    console.error(
      "[HomeServicesProjects] Unable to play project video:",
      error,
    );
  });
};

const toggleVideoPlayback = () => {
  const video = projectVideo.value;
  if (!video) return;

  if (video.paused) {
    showProjectImage.value = false;
    void video.play().catch((error: unknown) => {
      showProjectImage.value = true;
      console.error(
        "[HomeServicesProjects] Unable to play project video:",
        error,
      );
    });
  } else {
    video.pause();
    showProjectImage.value = true;
  }
};

let videoObserver: IntersectionObserver | null = null;

onMounted(async () => {
  await nextTick();

  if (
    typeof window !== "undefined" &&
    "IntersectionObserver" in window &&
    projectVideo.value
  ) {
    videoObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting && projectVideo.value) {
            projectVideo.value.play().catch(() => {});
          } else if (projectVideo.value && !projectVideo.value.paused) {
            projectVideo.value.pause();
          }
        });
      },
      { threshold: 0.25 },
    );
    videoObserver.observe(projectVideo.value);
  }
});

onBeforeUnmount(() => {
  videoObserver?.disconnect();
});
</script>
