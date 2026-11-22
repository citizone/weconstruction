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
        <BlogCard
          v-for="card in projectCards"
          :key="card.post.id"
          class="construction-project-card construction-reveal-target"
          :post="card.post"
          show-category
          image-loading-effect
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import BlogCard from '~/components/blog/BlogCard.vue'
import { constructionServiceContent } from '~/data/constructionServiceContent'

const content = constructionServiceContent.projects
const filterKinds = ['HOUSE', 'LAND'] as const
type ProjectKind = typeof filterKinds[number]
const activeFilter = ref<ProjectKind | null>(null)
const visibleProjects = computed(() => activeFilter.value
  ? content.items.filter(project => project.kind === activeFilter.value)
  : content.items)
const projectCards = computed(() => visibleProjects.value.map((project, index) => ({
  post: {
    id: project.idProject,
    slug: project.slug,
    title: project.title,
    excerpt: project.address,
    image: project.image,
    imageAlt: project.alt,
    imageIndex: String(index + 1).padStart(2, '0'),
    imageLinkLabel: `${content.viewProject}: ${project.title}`,
    href: `/du-an/${project.slug}`,
    actionLabel: content.viewProject,
    actionIcon: '↗',
    category: project.kind,
    metaItems: [project.address],
    date: '',
  },
})))

function toggleFilter(kind: ProjectKind): void {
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
}

.projects-shell {
  width: min(var(--service-content-max, 1440px), calc(100% - var(--service-content-gutter, 20px) - var(--service-content-gutter, 20px)));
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
  font-size: var(--font-size-medium);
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
  font-size: var(--font-size-large);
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
  font-size: var(--font-size-medium);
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
  font-size: var(--font-size-medium);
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
  font-size: var(--font-size-medium);
}

.project-grid :deep(.article-category) {
  flex: 0 0 auto;
  margin-left: 0;
  padding: 4px 8px;
  border: 1px solid rgba(212, 175, 106, .55);
  color: var(--gold-light);
  font-size: var(--font-size-medium);
  font-weight: 600;
  letter-spacing: .12em;
}

.project-grid :deep(.article-meta-item) {
  overflow: hidden;
  max-width: 60%;
  color: var(--muted);
  font-size: var(--font-size-medium);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.project-grid :deep(.article-card h3) {
  margin-top: 13px;
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  font-weight: 500;
  line-height: 1.18;
}

.project-grid :deep(.article-card h3 a) {
  color: var(--text);
}

.project-grid :deep(.article-card .text-link) {
  min-height: 44px;
  gap: 9px;
  margin-top: 6px;
  padding-bottom: 0;
  border-bottom: 0;
  color: var(--gold-light);
  font-family: var(--font-sans);
  font-size: var(--font-size-medium);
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

  .projects-heading {
    align-items: flex-start;
    flex-direction: column;
    gap: 18px;
  }

  .projects-heading h2 {
    font-size: var(--font-size-large);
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
    font-size: var(--font-size-large);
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
