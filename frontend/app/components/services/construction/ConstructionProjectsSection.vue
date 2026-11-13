<template>
  <section id="cong-trinh-ii" class="construction-section projects-section">
    <div class="projects-shell">
      <header class="projects-heading construction-reveal-target">
        <div>
          <p class="section-kicker">{{ content.eyebrow }}</p>
          <h2>{{ content.title }}</h2>
        </div>
        <NuxtLink class="view-all-link" to="/du-an">
          {{ content.viewAll }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </header>

      <div class="project-filters" role="group" :aria-label="content.title">
        <button
          v-for="kind in filterKinds"
          :key="kind"
          type="button"
          :aria-pressed="activeFilter === kind"
          @click="toggleFilter(kind)"
        >
          {{ kind }}
        </button>
      </div>

      <div class="project-grid">
        <article
          v-for="(project, index) in visibleProjects"
          :key="project.idProject"
          class="construction-project-card construction-reveal-target"
          :style="{ '--card-index': index }"
        >
          <NuxtLink
            class="project-card-image"
            :to="`/du-an/${project.slug}`"
            :aria-label="`${content.viewProject}: ${project.title}`"
          >
            <img
              :src="project.image"
              :alt="project.alt"
              width="720"
              height="540"
              loading="lazy"
              :class="{ 'is-loaded': loadedImages.has(project.idProject), 'has-failed': failedImages.has(project.idProject) }"
              @load="markImageLoaded(project.idProject)"
              @error="markImageFailed(project.idProject)"
            >
            <span class="project-image-skeleton" aria-hidden="true"></span>
            <span class="project-image-index" aria-hidden="true">{{ String(index + 1).padStart(2, '0') }}</span>
          </NuxtLink>
          <div class="project-card-copy">
            <div class="project-card-meta">
              <span class="project-kind">{{ project.kind }}</span>
              <span class="project-location">{{ project.address }}</span>
            </div>
            <h3>
              <NuxtLink :to="`/du-an/${project.slug}`">{{ project.title }}</NuxtLink>
            </h3>
            <NuxtLink class="project-view-link" :to="`/du-an/${project.slug}`">
              {{ content.viewProject }} <span aria-hidden="true">↗</span>
            </NuxtLink>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { constructionServiceContent } from '~/data/constructionServiceContent'

const content = constructionServiceContent.projects
const filterKinds = ['HOUSE', 'LAND'] as const
type ProjectKind = typeof filterKinds[number]
const activeFilter = ref<ProjectKind | null>(null)
const loadedImages = ref(new Set<string>())
const failedImages = ref(new Set<string>())
const visibleProjects = computed(() => activeFilter.value
  ? content.items.filter(project => project.kind === activeFilter.value)
  : content.items)

function toggleFilter(kind: ProjectKind): void {
  activeFilter.value = activeFilter.value === kind ? null : kind
}

function markImageLoaded(id: string): void {
  loadedImages.value = new Set(loadedImages.value).add(id)
}

function markImageFailed(id: string): void {
  failedImages.value = new Set(failedImages.value).add(id)
}
</script>

<style scoped>
.construction-section {
  position: relative;
  padding: clamp(86px, 9vw, 136px) 0;
  scroll-margin-top: 90px;
}

.projects-section {
  background:
    radial-gradient(ellipse at 92% 10%, rgba(212, 175, 106, .075), transparent 34%),
    var(--bg);
}

.projects-shell {
  width: min(1440px, calc(100% - clamp(28px, 7vw, 112px) * 2));
  margin: 0 auto;
}

.projects-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 30px;
  margin-bottom: 30px;
}

.section-kicker {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
  color: var(--gold);
  font-size: 15px;
  font-weight: 600;
  letter-spacing: .2em;
}

.section-kicker::after {
  width: 52px;
  height: 1px;
  background: var(--gold);
  content: '';
}

h2,
h3 {
  margin: 0;
}

.projects-heading h2 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(44px, 5vw, 68px);
  font-weight: 500;
  letter-spacing: -.035em;
  line-height: .98;
}

.view-all-link {
  display: inline-flex;
  min-height: 48px;
  align-items: center;
  gap: 14px;
  padding: 0 17px;
  border: 1px solid rgba(212, 175, 106, .7);
  color: var(--gold-light);
  font-size: 15px;
  text-decoration: none;
  transition: background-color 300ms ease, color 300ms ease, gap 300ms ease;
}

.view-all-link:hover,
.view-all-link:focus-visible {
  gap: 20px;
  background: var(--gold);
  color: var(--bg);
}

.project-filters {
  display: flex;
  gap: 8px;
  margin-bottom: 24px;
}

.project-filters button {
  min-width: 76px;
  min-height: 44px;
  padding: 0 15px;
  border: 1px solid var(--line);
  background: transparent;
  color: var(--muted);
  font-size: 15px;
  font-weight: 600;
  letter-spacing: .14em;
  cursor: pointer;
  transition: border-color 250ms ease, background-color 250ms ease, color 250ms ease;
}

.project-filters button:hover,
.project-filters button:focus-visible,
.project-filters button[aria-pressed='true'] {
  border-color: var(--gold);
  background: rgba(212, 175, 106, .12);
  color: var(--gold-light);
}

.project-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: clamp(14px, 2vw, 26px);
}

.construction-project-card {
  min-width: 0;
}

.project-card-image {
  position: relative;
  display: block;
  aspect-ratio: 4 / 3;
  overflow: hidden;
  background: var(--surface-2);
}

.project-card-image img {
  position: absolute;
  z-index: 1;
  inset: 0;
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: 0;
  transition: opacity 450ms ease, transform 700ms cubic-bezier(.2, .8, .2, 1);
}

.project-card-image img.is-loaded {
  opacity: 1;
}

.project-card-image img.has-failed {
  display: none;
}

.project-image-skeleton {
  position: absolute;
  inset: 0;
  background:
    linear-gradient(105deg, transparent 30%, rgba(212, 175, 106, .09) 45%, transparent 60%),
    repeating-linear-gradient(135deg, rgba(212, 175, 106, .035) 0 1px, transparent 1px 9px),
    var(--surface-2);
  background-size: 200% 100%, auto, auto;
  animation: project-skeleton 1.8s linear infinite;
}

.project-card-image img.is-loaded ~ .project-image-skeleton {
  opacity: 0;
  transition: opacity 350ms ease;
}

.project-card-image:hover img,
.project-card-image:focus-visible img {
  transform: scale(1.05);
}

.project-image-index {
  position: absolute;
  z-index: 2;
  top: 12px;
  left: 14px;
  color: rgba(232, 199, 127, .75);
  font-family: var(--font-editorial);
  font-size: 42px;
  line-height: 1;
  text-shadow: 0 1px 12px rgba(0, 0, 0, .35);
}

.project-card-copy {
  padding-top: 16px;
}

.project-card-meta {
  display: flex;
  min-height: 23px;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.project-kind {
  flex: 0 0 auto;
  padding: 4px 8px;
  border: 1px solid rgba(212, 175, 106, .55);
  color: var(--gold-light);
  font-size: 15px;
  font-weight: 600;
  letter-spacing: .12em;
}

.project-location {
  overflow: hidden;
  color: var(--muted);
  font-size: 15px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.project-card-copy h3 {
  margin-top: 13px;
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(21px, 2vw, 28px);
  font-weight: 500;
  line-height: 1.18;
}

.project-card-copy h3 a {
  color: inherit;
  text-decoration: none;
}

.project-view-link {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  gap: 9px;
  margin-top: 6px;
  color: var(--gold-light);
  font-size: 15px;
  text-decoration: none;
  transition: gap 250ms ease, color 250ms ease;
}

.project-view-link:hover,
.project-view-link:focus-visible {
  gap: 15px;
  color: var(--text);
}

@keyframes project-skeleton {
  to { background-position: -200% 0, 0 0, 0 0; }
}

@media (max-width: 1279px) {
  .project-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    row-gap: 32px;
  }
}

@media (max-width: 767px) {
  .construction-section {
    padding: 64px 0;
  }

  .projects-shell {
    width: calc(100% - 40px);
  }

  .projects-heading {
    align-items: flex-start;
    flex-direction: column;
    gap: 18px;
  }

  .projects-heading h2 {
    font-size: clamp(40px, 11vw, 50px);
  }

  .view-all-link {
    min-height: 44px;
  }

  .project-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }

  .project-card-copy {
    padding-top: 12px;
  }

  .project-card-meta {
    align-items: flex-start;
  }

  .project-location {
    max-width: 60%;
    white-space: normal;
    text-align: right;
  }

  .project-card-copy h3 {
    font-size: 28px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .view-all-link,
  .project-filters button,
  .project-card-image img,
  .project-card-image img ~ .project-image-skeleton,
  .project-view-link {
    transition: none;
  }

  .project-image-skeleton {
    animation: none;
  }
}
</style>
