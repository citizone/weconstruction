<template>
  <section v-if="!cmsOnly || projects.length" class="completed-project-section" aria-labelledby="completed-project-title">
    <div class="completed-project-list">
      <h2 id="completed-project-title">
        {{ title || (cmsOnly ? '' : `${t('home.projects.completed_title_1')} ${t('home.projects.completed_title_2')}`) }}
      </h2>
      <div class="completed-project-items" :aria-label="t('home.projects.title')">
        <button
          v-for="project in projects"
          :key="project.idProject"
          class="completed-project-item"
          :class="{ 'is-active': isActive(project.idProject) }"
          type="button"
          :aria-pressed="isActive(project.idProject)"
          :aria-label="project.title"
          @click="selectProject(project.idProject)"
        >
          <img
            v-if="displayImage(project) || !cmsOnly"
            :src="getOptimizedImageUrl(displayImage(project), 120, 80, cmsOnly ? '' : '/images/pg.webp')"
            :alt="project.alt"
            loading="lazy"
            width="64"
            height="38"
            @error="onThumbnailError"
          >
          <span class="completed-project-item-copy">
            <NuxtLink
              v-if="detailUrlForSlug(project.slug)"
              class="completed-project-item-title"
              :to="detailUrlForSlug(project.slug)"
              @click.stop
            >{{ project.title }}</NuxtLink>
            <span v-else class="completed-project-item-title">{{ project.title }}</span>
            <span class="completed-project-item-detail">{{ project.detail }}</span>
          </span>
        </button>
      </div>
      <NuxtLink
        v-if="!cmsOnly || (viewAllUrl && buttonText)"
        class="completed-project-all-link"
        :to="viewAllUrl || '/du-an'"
      >
        {{ buttonText || t('common.view_all') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>

    <div class="completed-project-preview">
      <img
        v-if="showProjectImage && (displayImage(selectedProject) || !cmsOnly)"
        class="completed-project-poster"
        :src="getOptimizedImageUrl(displayImage(selectedProject), 1000, 80, cmsOnly ? '' : '/images/pg.webp')"
        :srcset="getImageSrcset(displayImage(selectedProject), [640, 960, 1200])"
        sizes="(max-width: 768px) 100vw, 900px"
        :alt="selectedProject.alt"
        width="1200"
        height="675"
        loading="lazy"
      >
      <video
        ref="projectVideo"
        class="completed-project-video"
        v-show="!showProjectImage && (selectedProject.videoUrl || (!cmsOnly && heroVideoUrl))"
        :src="selectedProject.videoUrl || (cmsOnly ? '' : heroVideoUrl)"
        :poster="getOptimizedImageUrl(displayImage(selectedProject), 900, 80, cmsOnly ? '' : '/images/pg.webp')"
        muted
        loop
        playsinline
        preload="none"
        width="1200"
        height="675"
        :aria-label="t('home.projects.video_project_aria', { title: selectedProject.title })"
        @play="videoIsPlaying = true"
        @pause="videoIsPlaying = false"
      ></video>
      <NuxtLink
        v-if="selectedProjectDetailUrl"
        class="completed-project-detail-link"
        :to="selectedProjectDetailUrl"
        :aria-label="selectedProject.title"
      />
      <button
        class="completed-project-play"
        type="button"
        :aria-label="videoIsPlaying ? t('home.projects.pause_video') : t('home.projects.play_video')"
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
    <h3 class="completed-project-selected-title" aria-live="polite">
      {{ selectedProject.title }}
    </h3>
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import type { HomeImageItem } from '~/types/content'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { getImageSrcset, getOptimizedImageUrl } from '~/utils/imageHelper'

interface HomeCompletedProject extends HomeImageItem {
  idProject: string
  projectImage?: string
  videoUrl?: string
}

const props = defineProps<{
  projects: HomeCompletedProject[]
  title?: string
  viewAllUrl?: string
  buttonText?: string
  cmsOnly?: boolean
}>()

const { t } = useI18n()
const { heroVideoUrl } = useSiteSettings()
const projectVideo = ref<HTMLVideoElement | null>(null)
const initialProject: HomeCompletedProject = props.projects[0] || {
  idProject: '',
  title: '',
  category: '',
  image: '',
  alt: '',
  detail: '',
}
const selectedProject = ref<HomeCompletedProject>(initialProject)
function detailUrlForSlug(slug?: string): string {
  const cleaned = (slug || '')
    .trim()
    .replace(/^\/?du-an\/+/, '')
    .replace(/^\/+|\/+$/g, '')
  return cleaned ? `/du-an/${cleaned}` : ''
}

// The item's own image wins; the resolved project's gallery cover is the
// default when the admin left the item image empty.
function displayImage(project: HomeCompletedProject): string {
  return project.image || project.projectImage || ''
}

const selectedProjectDetailUrl = computed(() => detailUrlForSlug(selectedProject.value.slug))
const videoIsPlaying = ref(false)
const showProjectImage = ref(!!props.cmsOnly && !initialProject.videoUrl)
const isMobileLayout = ref(false)
const isActive = computed(() => (idProject: string) => selectedProject.value.idProject === idProject)

watch(() => props.projects, (projects) => {
  if (projects.length && !projects.some(project => project.idProject === selectedProject.value.idProject)) {
    selectedProject.value = projects[0]
  }
}, { immediate: true })

async function selectProject(idProject: string): Promise<void> {
  const project = props.projects.find(item => item.idProject === idProject)
  if (!project) {
    console.error('[HomeCompletedProjects] Unknown project id:', idProject)
    return
  }

  selectedProject.value = project
  showProjectImage.value = props.cmsOnly ? !project.videoUrl : isMobileLayout.value
  if (isMobileLayout.value) return

  await nextTick()

  const video = projectVideo.value
  if (!video) return

  video.currentTime = 0
  video.load()
  video.play().catch((error: unknown) => {
    showProjectImage.value = true
    console.error('[HomeCompletedProjects] Unable to play project video:', error)
  })
}

function onThumbnailError(e: Event) {
  const target = e.target as HTMLImageElement;
  if (!target) return;
  if (target.src.includes('-150x150.webp')) {
    target.src = target.src.replace('-150x150.webp', '.webp');
  } else if (!props.cmsOnly && !target.dataset.fallbackApplied) {
    target.dataset.fallbackApplied = 'true';
    target.src = '/images/pg.webp';
  } else {
    target.hidden = true
  }
}

function toggleVideoPlayback(): void {
  const video = projectVideo.value
  if (!video) return

  if (video.paused) {
    showProjectImage.value = false
    void video.play().catch((error: unknown) => {
      showProjectImage.value = true
      console.error('[HomeCompletedProjects] Unable to play project video:', error)
    })
  } else {
    video.pause()
    showProjectImage.value = true
  }
}

let videoObserver: IntersectionObserver | null = null
let updateMobileLayout: (() => void) | undefined

onMounted(async () => {
  updateMobileLayout = () => {
    const isMobile = window.matchMedia('(max-width: 600px)').matches
    if (isMobile === isMobileLayout.value) return

    isMobileLayout.value = isMobile
    const video = projectVideo.value
    if (isMobile) {
      video?.pause()
      showProjectImage.value = true
    } else {
      showProjectImage.value = false
    }
  }

  updateMobileLayout()
  window.addEventListener('resize', updateMobileLayout, { passive: true })
  await nextTick()
  if (!('IntersectionObserver' in window) || !projectVideo.value) return

  videoObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      const video = projectVideo.value
      if (entry.isIntersecting && video) {
        if (isMobileLayout.value) return
        video.play().catch(() => {})
      } else if (video && !video.paused) {
        video.pause()
      }
    })
  }, { threshold: 0.25 })

  videoObserver.observe(projectVideo.value)
})

onBeforeUnmount(() => {
  if (updateMobileLayout) window.removeEventListener('resize', updateMobileLayout)
  videoObserver?.disconnect()
})
</script>

<style scoped>
.completed-project-item-title {
  color: inherit;
  text-decoration: none;
}
</style>
