<template>
  <section id="services" class="section services-section">
    <SectionHeading
      :eyebrow="t('home.services.eyebrow')"
      :title="t('home.services.title')"
      :intro="t('home.services.intro')"
    />

    <div class="service-grid">
      <article
        v-for="(service, index) in services"
        :key="service.title"
        class="service-card"
      >
        <NuxtLink
          class="service-image"
          to="/danh-muc-dich-vu"
          :aria-label="`Khám phá dịch vụ ${service.title}`"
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
        {{ t("home.projects.completed_title_1") }}<br />{{
          t("home.projects.completed_title_2")
        }}
      </h2>
      <div class="completed-project-items" aria-label="Danh sách dự án">
        <button
          v-for="project in projects"
          :key="project.title"
          class="completed-project-item"
          :class="{ 'is-active': selectedProject === project }"
          type="button"
          :aria-pressed="selectedProject === project"
          @click="selectProject(project)"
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
        src="https://demo.awaikenthemes.com/assets/videos/livora-intro-video.mp4"
        :poster="getOptimizedImageUrl(selectedProject.image, 900)"
        muted
        loop
        playsinline
        preload="none"
        :aria-label="`Video giới thiệu dự án ${selectedProject.title}`"
        @play="videoIsPlaying = true"
        @pause="videoIsPlaying = false"
      ></video>
      <button
        class="completed-project-play"
        type="button"
        :aria-label="
          videoIsPlaying ? 'Tạm dừng video dự án' : 'Phát video dự án'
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

  <section
    id="projects"
    class="projects-section"
    aria-labelledby="featured-projects-title"
  >
    <h2 id="featured-projects-title">{{ t("home.projects.title") }}</h2>

    <div
      ref="projectSlider"
      class="project-slider"
      role="region"
      aria-label="Các công trình tiêu biểu"
    >
      <button
        class="project-slider-button project-slider-button-prev"
        type="button"
        aria-label="Xem dự án trước"
        @click="navigateProjects(-1)"
      >
        <span aria-hidden="true">‹</span>
      </button>
      <div
        ref="projectTrack"
        class="project-slider-track"
        tabindex="0"
        aria-label="Trượt để xem các công trình"
        @keydown.left.prevent="navigateProjects(-1)"
        @keydown.right.prevent="navigateProjects(1)"
        @scroll.passive="onProjectScroll"
      >
        <article
          v-for="(project, index) in loopedProjects"
          :key="`${project.title}-${index}`"
          class="project-card"
          :class="{ 'is-active': index === activeProjectCard }"
          :aria-hidden="Math.abs(index - activeProjectCard) > 1"
        >
          <NuxtLink
            class="project-image"
            to="/du-an"
            :tabindex="Math.abs(index - activeProjectCard) <= 1 ? 0 : -1"
            :aria-label="`Xem dự án ${project.title}`"
          >
            <img
              :src="getOptimizedImageUrl(project.image, 900)"
              :srcset="getImageSrcset(project.image, [480, 800, 1100])"
              sizes="(max-width: 767px) 78vw, (max-width: 1023px) min(40.6vw, 350px), min(48.52vw, 786px)"
              :alt="project.alt"
              :loading="index === projects.length ? 'eager' : 'lazy'"
              :fetchpriority="index === projects.length ? 'high' : 'auto'"
              width="1200"
              height="900"
            />
            <div class="project-copy">
              <p class="card-kicker">{{ project.category }}</p>
              <h3>{{ project.title }}</h3>
            </div>
          </NuxtLink>
        </article>
      </div>
      <button
        class="project-slider-button project-slider-button-next"
        type="button"
        aria-label="Xem dự án tiếp"
        @click="navigateProjects(1)"
      >
        <span aria-hidden="true">›</span>
      </button>
    </div>

    <NuxtLink class="projects-cta" to="/du-an">
      {{ t("common.view_all") }} <span aria-hidden="true">↗</span>
    </NuxtLink>
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import homeData from "~/data/homeContent.json";
import type { HomeImageItem } from "~/types/content";
import { getOptimizedImageUrl, getImageSrcset } from "~/utils/imageHelper";
import { useI18n } from "~/composables/useI18n";
import SectionHeading from "~/components/common/SectionHeading.vue";

const { t } = useI18n();

const projects = homeData.projects as HomeImageItem[];
const services = homeData.services as HomeImageItem[];

const projectSlider = ref<HTMLElement | null>(null);
const projectTrack = ref<HTMLElement | null>(null);
const projectVideo = ref<HTMLVideoElement | null>(null);
const selectedProject = ref<HomeImageItem>(projects[0]);
const videoIsPlaying = ref(false);
const showProjectImage = ref(false);
const loopedProjects = computed(() => [...projects, ...projects, ...projects]);
const activeProjectCard = ref(projects.length);
const AUTO_SLIDE_DELAY = 5000;
let autoSlideTimer: ReturnType<typeof setTimeout> | undefined;
let scrollSettleTimer: ReturnType<typeof setTimeout> | undefined;
let navigationRevision = 0;
let isProgrammaticNavigation = false;
let isProjectSliderVisible = false;
let prefersReducedMotion = false;
let motionPreference: MediaQueryList | undefined;
let projectSliderObserver: IntersectionObserver | undefined;

const clearAutoSlideTimer = () => {
  if (autoSlideTimer) clearTimeout(autoSlideTimer);
  autoSlideTimer = undefined;
};

const scheduleAutoSlide = () => {
  clearAutoSlideTimer();
  if (!isProjectSliderVisible || prefersReducedMotion || document.hidden) return;

  autoSlideTimer = setTimeout(() => {
    autoSlideTimer = undefined;
    void navigateProjects(1);
  }, AUTO_SLIDE_DELAY);
};

const selectProject = async (project: HomeImageItem) => {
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

const getProjectScrollPosition = (
  track: HTMLElement,
  card: HTMLElement,
) => {
  const cardCenter = card.getBoundingClientRect().left + card.getBoundingClientRect().width / 2;
  const trackCenter = track.getBoundingClientRect().left + track.clientWidth / 2;

  return track.scrollLeft + cardCenter - trackCenter;
};

const navigateProjects = async (direction: number) => {
  const track = projectTrack.value;
  if (!track || projects.length === 0) return;

  clearAutoSlideTimer();
  isProgrammaticNavigation = true;

  let targetIndex = activeProjectCard.value + direction;
  const totalCards = loopedProjects.value.length;
  if (targetIndex < 0 || targetIndex >= totalCards) {
    targetIndex = projects.length + ((targetIndex % projects.length) + projects.length) % projects.length;
  }

  activeProjectCard.value = targetIndex;
  const revision = ++navigationRevision;
  await nextTick();

  if (revision !== navigationRevision || projectTrack.value !== track) return;

  const card = track.querySelectorAll<HTMLElement>(".project-card")[targetIndex];
  if (!card) return;

  track.scrollTo({
    left: getProjectScrollPosition(track, card),
    behavior: prefersReducedMotion ? "auto" : "smooth",
  });

  if (scrollSettleTimer) clearTimeout(scrollSettleTimer);
  scrollSettleTimer = setTimeout(finishProjectScroll, 700);
};

const updateActiveProject = (track: HTMLElement) => {
  const cards = track.querySelectorAll<HTMLElement>(".project-card");
  const trackCenter =
    track.getBoundingClientRect().left + track.clientWidth / 2;
  let closestIndex = activeProjectCard.value;
  let closestDistance = Number.POSITIVE_INFINITY;

  cards.forEach((card, index) => {
    const cardCenter =
      card.getBoundingClientRect().left +
      card.getBoundingClientRect().width / 2;
    const distance = Math.abs(trackCenter - cardCenter);
    if (distance < closestDistance) {
      closestDistance = distance;
      closestIndex = index;
    }
  });

  activeProjectCard.value = closestIndex;
  return closestIndex;
};

const finishProjectScroll = async () => {
  scrollSettleTimer = undefined;
  const track = projectTrack.value;
  if (!track) return;

  const currentIndex = updateActiveProject(track);
  const normalizedIndex = currentIndex < projects.length
    ? currentIndex + projects.length
    : currentIndex >= projects.length * 2
      ? currentIndex - projects.length
      : currentIndex;

  if (normalizedIndex !== currentIndex) {
    activeProjectCard.value = normalizedIndex;
    await nextTick();

    const card = track.querySelectorAll<HTMLElement>(".project-card")[normalizedIndex];
    if (card) track.scrollLeft = getProjectScrollPosition(track, card);
  }

  isProgrammaticNavigation = false;
  scheduleAutoSlide();
};

const getProjectSetWidth = (track: HTMLElement) => {
  const cards = track.querySelectorAll<HTMLElement>(".project-card");
  const firstCard = cards[0];
  const nextSetFirstCard = cards[projects.length];
  if (!firstCard || !nextSetFirstCard) return 0;

  return (
    nextSetFirstCard.getBoundingClientRect().left -
    firstCard.getBoundingClientRect().left
  );
};

const onProjectScroll = () => {
  const track = projectTrack.value;
  if (!track) return;

  clearAutoSlideTimer();
  if (!isProgrammaticNavigation) updateActiveProject(track);
  if (scrollSettleTimer) clearTimeout(scrollSettleTimer);
  scrollSettleTimer = setTimeout(finishProjectScroll, 160);
};

let videoObserver: IntersectionObserver | null = null;
const onMotionPreferenceChange = (event: MediaQueryListEvent) => {
  prefersReducedMotion = event.matches;
  if (prefersReducedMotion) clearAutoSlideTimer();
  else scheduleAutoSlide();
};
const onDocumentVisibilityChange = () => scheduleAutoSlide();

onMounted(async () => {
  await nextTick();
  const track = projectTrack.value;
  if (track) {
    track.scrollLeft = getProjectSetWidth(track);
    updateActiveProject(track);
  }

  motionPreference = window.matchMedia("(prefers-reduced-motion: reduce)");
  prefersReducedMotion = motionPreference.matches;
  motionPreference.addEventListener("change", onMotionPreferenceChange);
  document.addEventListener("visibilitychange", onDocumentVisibilityChange);

  if (projectSlider.value && "IntersectionObserver" in window) {
    projectSliderObserver = new IntersectionObserver(([entry]) => {
      isProjectSliderVisible = entry.isIntersecting;
      if (isProjectSliderVisible) scheduleAutoSlide();
      else clearAutoSlideTimer();
    }, { threshold: 0.1 });
    projectSliderObserver.observe(projectSlider.value);
  } else {
    isProjectSliderVisible = true;
    scheduleAutoSlide();
  }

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
  projectSliderObserver?.disconnect();
  motionPreference?.removeEventListener("change", onMotionPreferenceChange);
  document.removeEventListener("visibilitychange", onDocumentVisibilityChange);
  clearAutoSlideTimer();
  if (scrollSettleTimer) clearTimeout(scrollSettleTimer);
});
</script>

<style scoped>
#projects > h2 {
  display: flex;
  justify-content: center;
  align-items: flex-end;
  gap: 28px;
  margin-bottom: clamp(36px, 5vw, 64px);
}
</style>
