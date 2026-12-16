<template>
  <section id="cong-trinh-ii" class="construction-section projects-section">
    <div class="projects-shell">
      <header class="projects-heading construction-reveal-target">
        <div>
          <p class="section-kicker">{{ section.label }}</p>
          <h2>{{ section.title }}</h2>
        </div>
        <NuxtLink class="view-all-link" :to="viewAllHref">
          {{ viewAllLabel }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </header>

      <div class="project-filters" role="group" :aria-label="section.title">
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
        <BlogCard
          v-for="card in projectCards"
          :key="card.post.id"
          class="construction-project-card construction-reveal-target"
          :post="card.post"
          show-category
          show-excerpt
          image-loading-effect
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import { getSectionContent } from '~/utils/cmsHelper'
import { slugify, toSafeText } from '~/utils/formatters'

interface ConstructionProject {
  number?: string | number
  header?: string
  detail?: string
  image?: string
  category?: string
  cta?: {
    label?: string
    url?: string
  }
}

interface ProjectsContent extends Record<string, unknown> {
  filters?: unknown[]
  items?: unknown[]
  section?: {
    label?: string
    title?: string
    cta?: {
      label?: string
      url?: string
    }
  }
}

interface CmsSection {
  key: string
  content: Record<string, unknown>
}

const props = defineProps<{
  section?: CmsSection
}>()
const content = computed(() =>
  getSectionContent<ProjectsContent>(props.section ? [props.section] : undefined, 'cong_trinh_ii') || {},
)
const section = computed(() => content.value.section || {})
const filterKinds = computed(() => (Array.isArray(content.value.filters) ? content.value.filters : [])
  .filter((kind): kind is string => typeof kind === 'string' && !!kind.trim()))
const activeFilter = ref<string | null>(null)
const projects = computed(() => (Array.isArray(content.value.items) ? content.value.items : [])
  .filter(isConstructionProject))
const visibleProjects = computed(() => activeFilter.value
  ? projects.value.filter(project => project.category === activeFilter.value)
  : projects.value)
const viewAllLabel = computed(() => toSafeText(section.value.cta?.label, 'Xem tất cả công trình'))
const viewAllHref = computed(() => resolveProjectHref(section.value.cta?.url))
const projectCards = computed(() => visibleProjects.value.map((project, index) => {
  const title = toSafeText(project.header)
  const actionLabel = toSafeText(project.cta?.label, 'Xem công trình')
  const projectNumber = toSafeText(project.number, String(index + 1).padStart(2, '0'))

  return {
    post: {
      id: `${projectNumber}-${slugify(title)}`,
      slug: '',
      title,
      excerpt: toSafeText(project.detail),
      image: toSafeText(project.image),
      imageAlt: title,
      imageIndex: projectNumber,
      imageLinkLabel: `${actionLabel}: ${title}`,
      href: resolveProjectHref(project.cta?.url),
      actionLabel,
      actionIcon: '↗',
      category: toSafeText(project.category),
      date: '',
    },
  }
}))

function resolveProjectHref(value?: string): string {
  const href = toSafeText(value)
  if (/^https?:\/\//i.test(href) || (href.startsWith('/') && !href.startsWith('//'))) {
    return href
  }
  return '/du-an'
}

function isConstructionProject(value: unknown): value is ConstructionProject {
  return typeof value === 'object'
    && value !== null
    && !Array.isArray(value)
    && 'header' in value
    && typeof value.header === 'string'
    && !!value.header.trim()
}

function toggleFilter(kind: string): void {
  activeFilter.value = activeFilter.value === kind ? null : kind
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
  margin-bottom: 40px;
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

.project-grid :deep(.article-card) {
  height: 100%;
}

.project-grid :deep(.article-image) {
  aspect-ratio: 4 / 3;
  flex: 0 0 auto;
  background: var(--surface-2);
}

.project-grid :deep(.article-card-copy) {
  padding-top: 16px;
}

.project-grid :deep(.article-meta) {
  flex-wrap: wrap;
  min-height: 23px;
  align-items: center;
  color: var(--muted);
  font-size: 15px;
}

.project-grid :deep(.article-category) {
  flex: 0 0 auto;
  margin-left: 0;
  padding: 4px 8px;
  border: 1px solid rgba(212, 175, 106, .55);
  color: var(--gold-light);
  font-size: 15px;
  font-weight: 600;
  letter-spacing: .12em;
}

.project-grid :deep(.article-meta-item) {
  overflow: hidden;
  max-width: 60%;
  color: var(--muted);
  font-size: 15px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.project-grid :deep(.article-card h3) {
  margin-top: 13px;
  font-family: var(--font-editorial);
  font-size: clamp(21px, 2vw, 28px);
  font-weight: 500;
  line-height: 1.18;
}

.project-grid :deep(.article-card h3 a) {
  display: block;
  overflow: hidden;
  color: var(--text);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.project-grid :deep(.article-card-excerpt) {
  -webkit-line-clamp: 1;
  line-clamp: 1;
}

.project-grid :deep(.article-card .text-link) {
  min-height: 44px;
  gap: 9px;
  margin-top: 6px;
  padding-bottom: 0;
  border-bottom: 0;
  color: var(--gold-light);
  font-family: var(--font-sans);
  font-size: 15px;
}

.project-grid :deep(.article-card .text-link:hover) {
  gap: 15px;
  color: var(--text);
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

  .project-grid :deep(.article-card-copy) {
    padding-top: 12px;
  }

  .project-grid :deep(.article-meta) {
    align-items: flex-start;
  }

  .project-grid :deep(.article-meta-item) {
    max-width: 60%;
    white-space: normal;
    text-align: right;
  }

  .project-grid :deep(.article-card h3) {
    font-size: 28px;
  }
}

@media (max-width: 600px) {
  .project-grid :deep(.article-card) {
    align-items: stretch;
    flex-direction: column;
  }

  .project-grid :deep(.article-image) {
    width: 100%;
    height: auto;
    flex: 0 0 auto;
    aspect-ratio: 4 / 3;
  }

  .project-grid :deep(.article-image > img) {
    width: 100%;
    height: 100%;
  }

  .project-grid :deep(.article-card-copy) {
    width: 100%;
    padding-left: 0;
  }

  .project-grid :deep(.article-card .text-link) {
    display: inline-flex;
  }
}

@media (prefers-reduced-motion: reduce) {
  .view-all-link,
  .project-filters button {
    transition: none;
  }
}
</style>
