<template>
  <section class="service-section gallery-section">
    <div class="section-shell">
      <header class="section-heading">
        <div>
          <p v-if="gallery.eyebrow" class="section-kicker">{{ gallery.eyebrow }}</p>
          <h2>{{ gallery.title }}</h2>
        </div>
        <p v-if="gallery.description" class="section-lead">{{ gallery.description }}</p>
      </header>

      <!-- Desktop Gallery -->
      <div class="featured-gallery">
        <NuxtLink class="gallery-featured" :to="projectLink(projects[0])">
          <img
            :src="getOptimizedImageUrl(projects[0]?.image, 1366)"
            :srcset="getImageSrcset(projects[0]?.image, [768, 1024, 1366, 1600])"
            sizes="(max-width: 1199px) 100vw, 900px"
            decoding="async"
            @error="onResponsiveImageError($event, projects[0]?.image)"
            :alt="projects[0]?.alt || 'Dự án nổi bật của WECONS'"
            loading="lazy"
            width="1200"
            height="900"
          >
          <span class="gallery-overlay">
            <span class="gallery-label">{{ projects[0]?.category || gallery.fallbackCategory }}</span>
            <strong>{{ projects[0]?.title || gallery.fallbackTitle }}</strong>
          </span>
        </NuxtLink>
        <div class="gallery-small-grid">
          <NuxtLink
            v-for="project in projects.slice(1, 5)"
            :key="project.idProject || project.title"
            class="gallery-tile"
            :to="projectLink(project)"
          >
            <img
              :src="getOptimizedImageUrl(project.image, 768)"
              :srcset="getImageSrcset(project.image, [480, 768, 1024])"
              sizes="(max-width: 767px) 100vw, 480px"
              decoding="async"
              @error="onResponsiveImageError($event, project.image)"
              :alt="project.alt"
              loading="lazy"
              width="720"
              height="520"
            >
            <span>{{ project.title }}</span>
          </NuxtLink>
        </div>
      </div>

      <!-- Mobile Gallery -->
      <div class="featured-gallery-mobile">
        <NuxtLink
          v-if="projects[0]"
          class="gallery-mobile-feature"
          :to="projectLink(projects[0])"
        >
          <img
            :src="getOptimizedImageUrl(projects[0].image, 1366)"
            :srcset="getImageSrcset(projects[0].image, [768, 1024, 1366, 1600])"
            sizes="(max-width: 1199px) 100vw, 900px"
            decoding="async"
            @error="onResponsiveImageError($event, projects[0].image)"
            :alt="projects[0].alt"
            loading="lazy"
            width="1200"
            height="900"
          >
        </NuxtLink>
        <div class="gallery-mobile-grid">
          <NuxtLink
            v-for="(project, index) in projects.slice(1, 5)"
            :key="project.idProject || project.title"
            class="gallery-mobile-tile"
            :class="{ 'is-all-projects': index === 3 }"
            :to="index === 3 ? '/du-an' : projectLink(project)"
          >
            <img
              :src="getOptimizedImageUrl(project.image, 768)"
              :srcset="getImageSrcset(project.image, [480, 768, 1024])"
              sizes="(max-width: 767px) 100vw, 480px"
              decoding="async"
              @error="onResponsiveImageError($event, project.image)"
              :alt="project.alt"
              loading="lazy"
              width="720"
              height="520"
            >
            <span v-if="index === 3" class="gallery-mobile-all-link">
              {{ t('common.view_all') }} <span aria-hidden="true">↗</span>
            </span>
          </NuxtLink>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { HomeImageItem } from '~/types/content'
import { useI18n } from '~/composables/useI18n'
import { getImageSrcset, getOptimizedImageUrl, onResponsiveImageError } from '~/utils/imageHelper'

const props = withDefaults(defineProps<{
  projects: Array<HomeImageItem & { idProject?: string }>
  gallery: {
    eyebrow?: string
    title?: string
    description?: string
    fallbackCategory?: string
    fallbackTitle?: string
  }
}>(), {
  projects: () => [],
})

const { t } = useI18n()

function projectLink(project?: HomeImageItem): string {
  return project?.slug ? `/du-an/${project.slug}` : '/du-an'
}

</script>

<style scoped>
.service-section {
  padding: clamp(60px, 8vw, 120px) 0;
}

.gallery-section {
  background: #292929;
}

.section-shell {
  width: min(1515px, calc(100% - clamp(20px, 4vw, 64px) * 2));
  margin: 0 auto;
}

.section-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 30px;
  margin-bottom: 30px;
}

.section-heading h2 {
  font-family: var(--font-heading);
  font-size: var(--type-h2);
  font-weight: 600;
  line-height: 1.2;
}

.section-kicker {
  color: var(--color-gold);
  font-size: 13px;
  letter-spacing: 1.5px;
  text-transform: uppercase;
}

.section-lead {
  max-width: 430px;
  margin: 0;
  color: var(--color-muted);
  font-size: var(--type-service-lead);
  line-height: 1.6;
}

.featured-gallery {
  display: flex;
  gap: 8px;
  min-height: 400px;
}

.featured-gallery-mobile {
  display: none;
}

.gallery-featured,
.gallery-tile {
  position: relative;
  display: block;
  min-width: 0;
  overflow: hidden;
  color: #fff;
  text-decoration: none;
}

.gallery-featured {
  flex: 1 1 50%;
}

.gallery-featured img,
.gallery-tile img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .5s ease;
}

.gallery-featured:hover img,
.gallery-tile:hover img {
  transform: scale(1.04);
}

.gallery-overlay {
  position: absolute;
  inset: auto 0 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 48px 24px 24px;
  background: linear-gradient(transparent, rgba(0, 0, 0, .8));
}

.gallery-label {
  color: var(--color-gold);
  font-size: 12px;
  letter-spacing: 1px;
}

.gallery-overlay strong {
  font-family: var(--font-serif);
  font-size: 24px;
  font-weight: 400;
}

.gallery-small-grid {
  display: flex;
  flex: 1 1 50%;
  flex-wrap: wrap;
  gap: 8px;
}

.gallery-tile {
  flex: 1 1 calc(50% - 8px);
  height: calc(50% - 4px);
}

.gallery-tile > span {
  position: absolute;
  right: 12px;
  bottom: 12px;
  left: 12px;
  font-family: var(--font-serif);
  font-size: 16px;
  text-shadow: 0 1px 5px #000;
}

@media (max-width: 600px) {
  .gallery-section {
    background: #292929;
  }

  .gallery-section .section-kicker {
    display: none;
  }

  .gallery-section .section-heading {
    gap: 10px;
    margin-bottom: 20px;
  }

  .gallery-section .section-heading .section-lead {
    max-width: none;
    margin: 0;
  }

  .featured-gallery {
    display: none;
  }

  .featured-gallery-mobile {
    display: grid;
    gap: 4px;
  }

  .gallery-mobile-feature,
  .gallery-mobile-tile {
    position: relative;
    display: block;
    overflow: hidden;
    background: #161616;
  }

  .gallery-mobile-feature {
    aspect-ratio: 1.4;
  }

  .gallery-mobile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 4px;
  }

  .gallery-mobile-tile {
    aspect-ratio: 1.2;
  }

  .gallery-mobile-feature img,
  .gallery-mobile-tile img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .gallery-mobile-tile.is-all-projects::after {
    position: absolute;
    inset: 0;
    background: rgba(9, 9, 9, .56);
    content: '';
  }

  .gallery-mobile-all-link {
    position: absolute;
    z-index: 1;
    top: 50%;
    left: 50%;
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
    border: 1px solid var(--color-gold);
    color: var(--color-gold);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0;
    text-decoration: none;
    transform: translate(-50%, -50%);
    white-space: nowrap;
  }
}
</style>

