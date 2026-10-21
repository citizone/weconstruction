<template>
  <section id="services" class="section services-section">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> GIẢI PHÁP KIẾN TẠO KHÔNG GIAN SỐNG</p>
        <h2>Các dịch vụ tại Wecons</h2>
      </div>
      <p class="section-intro">Từ ý tưởng kiến trúc đến ngày bàn giao, mỗi giai đoạn được kết nối trong một hành trình rõ ràng và phù hợp với gia chủ.</p>
    </div>

    <div class="service-grid">
      <article v-for="(service, index) in services" :key="service.title" class="service-card">
        <a class="service-image" href="/danh-muc-dich-vu" :aria-label="`Khám phá dịch vụ ${service.title}`">
          <img
            :src="getOptimizedImageUrl(service.image, 768)"
            :srcset="getImageSrcset(service.image, [480, 768, 1100])"
            sizes="(max-width: 768px) 100vw, 550px"
            :alt="service.alt"
            loading="lazy"
            width="1100"
            height="740"
          >
          <span class="service-number">0{{ index + 1 }}</span>
        </a>
        <div class="service-copy">
          <p class="card-kicker">{{ service.category }}</p>
          <h3>{{ service.title }}</h3>
          <p class="service-detail">{{ service.detail }}</p>
          <a class="text-link" href="/danh-muc-dich-vu">
            KHÁM PHÁ DỊCH VỤ <span aria-hidden="true">↗</span>
          </a>
        </div>
      </article>
    </div>
  </section>

  <section class="completed-project-section" aria-labelledby="completed-project-title">
    <div class="completed-project-list">
      <h2 id="completed-project-title">Dự án thực tế<br>đã triển khai</h2>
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
          <img :src="project.image" :alt="project.alt" loading="lazy" width="64" height="38">
          <span class="completed-project-item-copy">
            <span class="completed-project-item-title">{{ project.title }}</span>
            <span class="completed-project-item-detail">{{ project.detail }}</span>
          </span>
        </button>
      </div>
      <a class="completed-project-all-link" href="/du-an">
        Xem tất cả <span aria-hidden="true">↗</span>
      </a>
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
      >
      <video
        ref="projectVideo"
        class="completed-project-video"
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
        :aria-label="videoIsPlaying ? 'Tạm dừng video dự án' : 'Phát video dự án'"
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
    <p class="completed-project-note">Hình ảnh tham khảo — thông tin công trình cần được xác nhận trước khi công bố.</p>
  </section>

  <section id="projects" class="section projects-section">
    <div class="section-heading projects-heading">
      <div>
        <p class="eyebrow"><span></span> TUYỂN CHỌN CÔNG TRÌNH</p>
        <h2>Các công trình tiêu biểu</h2>
      </div>
      <div class="projects-heading-side">
        <p class="section-intro">Một tuyển chọn hình ảnh kiến trúc truyền cảm hứng. Thông tin địa điểm và diện tích sẽ được cập nhật theo hồ sơ dự án thực tế.</p>
        <a class="text-link" href="/du-an">XEM TẤT CẢ DỰ ÁN <span aria-hidden="true">↗</span></a>
      </div>
    </div>

    <div class="project-slider">
      <button class="project-slider-button project-slider-button-prev" type="button" aria-label="Xem dự án trước" @click="scrollProjects(-1)">
        <span aria-hidden="true">‹</span>
      </button>
      <div ref="projectTrack" class="project-slider-track" @scroll.passive="onProjectScroll">
        <article
          v-for="(project, index) in loopedProjects"
          :key="`${project.title}-${index}`"
          class="project-card"
          :class="`project-card-${index % projects.length + 1}`"
        >
          <a class="project-image" href="/du-an" :aria-label="`Xem dự án ${project.title}`">
            <img
              :src="getOptimizedImageUrl(project.image, 800)"
              :srcset="getImageSrcset(project.image, [480, 800, 1100])"
              sizes="(max-width: 768px) 100vw, 840px"
              :alt="project.alt"
              loading="lazy"
              width="1200"
              height="900"
            >
            <span class="project-view" aria-hidden="true">↗</span>
          </a>
          <div class="project-copy">
            <p class="card-kicker">{{ project.category }}</p>
            <h3>{{ project.title }}</h3>
            <p class="project-detail">{{ project.detail }}</p>
          </div>
        </article>
      </div>
      <button class="project-slider-button project-slider-button-next" type="button" aria-label="Xem dự án tiếp" @click="scrollProjects(1)">
        <span aria-hidden="true">›</span>
      </button>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { projects, services, type HomeImageItem } from '~/data/homeContent'
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'

const projectTrack = ref<HTMLElement | null>(null)
const projectVideo = ref<HTMLVideoElement | null>(null)
const selectedProject = ref<HomeImageItem>(projects[0])
const videoIsPlaying = ref(false)
const showProjectImage = ref(false)
const loopedProjects = computed(() => [...projects, ...projects, ...projects])
let projectScrollEndTimer: ReturnType<typeof setTimeout> | undefined

const selectProject = (project: HomeImageItem) => {
  selectedProject.value = project
  projectVideo.value?.pause()
  showProjectImage.value = true
}

const toggleVideoPlayback = () => {
  const video = projectVideo.value
  if (!video) return

  if (video.paused) {
    showProjectImage.value = false
    void video.play().catch((error: unknown) => {
      showProjectImage.value = true
      console.error('[HomeServicesProjects] Unable to play project video:', error)
    })
  } else {
    video.pause()
    showProjectImage.value = true
  }
}

const scrollProjects = (direction: number) => {
  const track = projectTrack.value
  if (!track) return

  const firstCard = track.querySelector<HTMLElement>('.project-card')
  const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0
  const offset = firstCard ? firstCard.getBoundingClientRect().width + gap : 360

  track.scrollBy({
    left: direction * offset,
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
  })
}

const getProjectSetWidth = (track: HTMLElement) => {
  const cards = track.querySelectorAll<HTMLElement>('.project-card')
  const firstCard = cards[0]
  const nextSetFirstCard = cards[projects.length]
  if (!firstCard || !nextSetFirstCard) return 0

  return nextSetFirstCard.getBoundingClientRect().left - firstCard.getBoundingClientRect().left
}

const recenterProjectTrack = () => {
  const track = projectTrack.value
  if (!track) return

  const setWidth = getProjectSetWidth(track)
  if (!setWidth) return

  if (track.scrollLeft < setWidth / 2) {
    track.scrollLeft += setWidth
  } else if (track.scrollLeft >= setWidth * 1.5) {
    track.scrollLeft -= setWidth
  }
}

const onProjectScroll = () => {
  if (projectScrollEndTimer) clearTimeout(projectScrollEndTimer)
  projectScrollEndTimer = setTimeout(recenterProjectTrack, 120)
}

let videoObserver: IntersectionObserver | null = null

onMounted(async () => {
  await nextTick()
  const track = projectTrack.value
  if (track) track.scrollLeft = getProjectSetWidth(track)

  if (typeof window !== 'undefined' && 'IntersectionObserver' in window && projectVideo.value) {
    videoObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && projectVideo.value) {
          projectVideo.value.play().catch(() => {})
        } else if (projectVideo.value && !projectVideo.value.paused) {
          projectVideo.value.pause()
        }
      })
    }, { threshold: 0.25 })
    videoObserver.observe(projectVideo.value)
  }
})

onBeforeUnmount(() => {
  if (projectScrollEndTimer) clearTimeout(projectScrollEndTimer)
  videoObserver?.disconnect()
})
</script>
