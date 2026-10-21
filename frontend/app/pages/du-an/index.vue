<template>
  <main class="projects-page">
    <EditorialPageHero
      title-id="projects-title"
      eyebrow="SELECTED PROJECTS"
      title="Không gian định hình"
      title-accent="từ nhu cầu thực"
      description="Tuyển chọn công trình được công bố trong danh mục dự án WE Construction."
      image="/images/pg.webp"
      image-alt="Biệt thự đương đại với mặt kính và hình khối kiến trúc"
      cta-label="TRAO ĐỔI VỀ DỰ ÁN CỦA BẠN"
      cta-to="/consultation#consultation-form"
      caption="PROJECTS · WE CONSTRUCTION"
    />

    <section class="projects-content" aria-labelledby="projects-list-title">
      <div class="projects-heading">
        <div>
          <p class="eyebrow"><span></span> OUR WORK</p>
          <h2 id="projects-list-title">Công trình<br><em>được công bố</em></h2>
        </div>
        <p>Thông tin và hình ảnh được hiển thị theo dữ liệu dự án hiện có.</p>
      </div>

      <p v-if="loading" class="projects-state" role="status">Đang tải danh sách công trình…</p>
      <div v-else-if="errorMessage" class="projects-state" role="alert">
        <p>{{ errorMessage }}</p>
        <button type="button" @click="loadProjects">THỬ LẠI <span aria-hidden="true">↻</span></button>
      </div>
      <div v-else-if="projects.length" class="projects-grid">
        <article v-for="(project, index) in projects" :key="project.id" class="project-card">
          <NuxtLink class="project-image" :to="`/projects/${project.slug || project.id}`" :aria-label="`Xem dự án ${project.name}`">
            <img v-if="project.image" :src="getImageUrl(project.image)" :alt="project.name" loading="lazy" width="1200" height="900">
            <span class="project-index">0{{ index + 1 }}</span>
            <span class="project-open" aria-hidden="true">↗</span>
            <div class="project-image-shade"></div>
          </NuxtLink>
          <div class="project-copy">
            <p>{{ project.type || project.category || 'DỰ ÁN WE CONSTRUCTION' }}</p>
            <h3><NuxtLink :to="`/projects/${project.slug || project.id}`">{{ project.name }}</NuxtLink></h3>
            <span v-if="project.location">{{ project.location }}</span>
            <span v-if="project.area">{{ project.area }}</span>
          </div>
        </article>
      </div>
      <div v-else class="projects-state">
        <h3>Danh mục dự án đang được cập nhật</h3>
        <p>Hiện chưa có công trình nào được công bố. Bạn vẫn có thể trao đổi với chúng tôi về dự định của mình.</p>
        <NuxtLink class="text-link" to="/consultation#consultation-form">TRAO ĐỔI VỀ CÔNG TRÌNH <span aria-hidden="true">↗</span></NuxtLink>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import { useRealEstate } from '~/composables/useRealEstate'
import { useNavigation } from '~/composables/useNavigation'
import { getImageUrl } from '~/utils/formatters'

definePageMeta({ alias: ['/projects'] })

interface PublishedProject {
  id: number | string
  name: string
  slug?: string
  image?: string
  location?: string
  area?: string | number
  type?: string
  category?: string
}

interface ApiProject {
  id?: number | string
  name?: string
  title?: string
  slug?: string
  slugable?: { key?: string }
  image?: string | { url?: string; thumb?: string }
  location?: string
  city?: { name?: string }
  area?: string | number
  square?: string | number
  project_type?: string
  type?: string
  categories?: Array<{ name?: string }>
}

const projects = ref<PublishedProject[]>([])
const loading = ref(true)
const errorMessage = ref('')
const { getProjects } = useRealEstate()

async function loadProjects(): Promise<void> {
  loading.value = true
  errorMessage.value = ''
  try {
    const response = await getProjects({ per_page: 24 })
    if (!response.success || !Array.isArray(response.data)) {
      errorMessage.value = response.message || 'Không thể tải danh sách công trình lúc này.'
      return
    }
    projects.value = response.data
      .filter((item: ApiProject): item is ApiProject & { id: number | string } => item?.id !== undefined && Boolean(item.name || item.title))
      .map((item: ApiProject) => ({
        id: item.id,
        name: item.name || item.title || 'Công trình',
        slug: item.slug || item.slugable?.key,
        image: typeof item.image === 'string' ? item.image : item.image?.url || item.image?.thumb,
        location: item.location || item.city?.name || '',
        area: item.area || item.square || '',
        type: item.project_type || item.type || '',
        category: item.categories?.map(category => category.name).filter(Boolean).join(' · ') || '',
      }))
  } catch (error) {
    console.error('[Projects page] Failed to load projects:', error)
    errorMessage.value = 'Không thể tải danh sách công trình lúc này.'
  } finally {
    loading.value = false
  }
}

const { siteUrl } = useNavigation()
const title = 'Dự án kiến trúc và thi công | WE Construction'
const description = 'Khám phá danh mục công trình được công bố bởi WE Construction.'
useHead({
  title,
  meta: [{ name: 'description', content: description }, { property: 'og:title', content: title }, { property: 'og:description', content: description }],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/projects` }],
})

onMounted(loadProjects)
</script>

<style scoped>
.projects-page { --page-gutter: clamp(22px, 5.4vw, 78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.projects-content { width: min(1280px, calc(100% - var(--page-gutter) * 2)); margin: 0 auto; padding: clamp(82px, 9vw, 125px) 0; }
.projects-heading { display: flex; justify-content: space-between; align-items: end; gap: 30px; margin-bottom: 45px; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.projects-heading h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(36px, 4.4vw, 58px); font-weight: 500; letter-spacing: -1.8px; line-height: 1.13; }
.projects-heading h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.projects-heading > p { max-width: 350px; color: var(--color-muted); font-size: 12px; line-height: 1.8; }
.projects-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 38px 22px; }
.project-card { min-width: 0; }
.project-image { position: relative; display: block; aspect-ratio: 1.32; overflow: hidden; background: var(--color-surface); }
.project-image img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s cubic-bezier(.22,1,.36,1); }
.project-card:hover .project-image img { transform: scale(1.025); }
.project-image-shade { position: absolute; inset: 45% 0 0; background: linear-gradient(0deg,rgba(9,9,9,.46),transparent); pointer-events: none; }
.project-index, .project-open { position: absolute; z-index: 1; display: grid; place-items: center; background: rgba(9,9,9,.78); color: var(--color-champagne); }
.project-index { top: 14px; left: 14px; padding: 6px 9px; font-size: 8px; letter-spacing: 1px; }
.project-open { right: 14px; bottom: 14px; width: 34px; height: 34px; border: 1px solid rgba(245,242,235,.45); font-size: 15px; }
.project-image:focus-visible, .project-copy a:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 4px; }
.project-copy { padding: 16px 2px 0; }
.project-copy > p { color: var(--color-gold); font-size: 7px; font-weight: 600; letter-spacing: 1.25px; }
.project-copy h3 { margin-top: 8px; font-size: 19px; font-weight: 500; }
.project-copy h3 a { color: var(--color-text); text-decoration: none; }
.project-copy > span { display: inline-block; margin: 9px 12px 0 0; color: var(--color-muted); font-size: 10px; }
.projects-state { padding: 48px 0; border-top: 1px solid var(--color-border); color: var(--color-muted); font-size: 13px; line-height: 1.8; }
.projects-state h3 { color: var(--color-text); font-size: 20px; font-weight: 500; }
.projects-state p { max-width: 540px; margin-top: 10px; }
.projects-state button { display: block; margin-top: 16px; padding: 10px 0; border: 0; background: none; color: var(--color-champagne); font-size: 9px; letter-spacing: 1px; cursor: pointer; }
.projects-state .text-link { margin-top: 20px; }
@media (max-width: 650px) { .projects-heading { align-items: flex-start; flex-direction: column; } .projects-grid { grid-template-columns: 1fr; gap: 29px; } .project-image { aspect-ratio: 1.17; } }
@media (prefers-reduced-motion: reduce) { .project-image img { transition: none; } }
</style>
