<template>
  <main class="project-detail-page">
    <nav class="project-breadcrumb" aria-label="Breadcrumb">
      <NuxtLink to="/">Trang chủ</NuxtLink><span aria-hidden="true">/</span><NuxtLink to="/projects">Dự án</NuxtLink><span aria-hidden="true">/</span><span aria-current="page">{{ project?.name || 'Công trình' }}</span>
    </nav>

    <p v-if="loading" class="project-state" role="status">Đang tải thông tin công trình…</p>
    <section v-else-if="notFound" class="project-state project-not-found" role="alert">
      <p class="eyebrow"><span></span> PROJECT NOT FOUND</p>
      <h1>Không tìm thấy công trình</h1>
      <p>Công trình có thể đã được gỡ hoặc đường dẫn không chính xác.</p>
      <NuxtLink class="text-link" to="/projects">QUAY LẠI DỰ ÁN <span aria-hidden="true">↗</span></NuxtLink>
    </section>
    <section v-else-if="errorMessage" class="project-state" role="alert">
      <p>{{ errorMessage }}</p>
      <button type="button" @click="loadProject">THỬ LẠI</button>
    </section>
    <article v-else-if="project" class="project-content">
      <header class="project-header">
        <p class="eyebrow"><span></span>{{ project.category || 'WE CONSTRUCTION · DỰ ÁN' }}</p>
        <h1>{{ project.name }}</h1>
        <p v-if="project.location" class="project-location">{{ project.location }}</p>
        <div class="project-facts">
          <span v-if="project.type">{{ project.type }}</span>
          <span v-if="project.area">{{ project.area }}</span>
        </div>
      </header>

      <figure v-if="project.image" class="project-cover">
        <img :src="project.image" :alt="project.name" fetchpriority="high" width="1600" height="1000">
      </figure>

      <section v-if="contentBlocks.length" class="project-description" aria-label="Thông tin công trình">
        <template v-for="(block, index) in contentBlocks" :key="`${block.kind}-${index}`">
          <h2 v-if="block.kind === 'heading'">{{ block.text }}</h2>
          <blockquote v-else-if="block.kind === 'quote'">{{ block.text }}</blockquote>
          <p v-else>{{ block.text }}</p>
        </template>
      </section>

      <aside class="project-cta">
        <p class="eyebrow"><span></span> YOUR NEXT PROJECT</p>
        <h2>Bắt đầu từ câu chuyện<br><em>của riêng bạn</em></h2>
        <NuxtLink class="text-link" to="/consultation#consultation-form">TRAO ĐỔI VỚI CHÚNG TÔI <span aria-hidden="true">↗</span></NuxtLink>
      </aside>
    </article>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useRealEstate } from '~/composables/useRealEstate'
import { useNavigation } from '~/composables/useNavigation'
import { articleContentToBlocks } from '~/utils/articleContent'
import { getImageUrl, truncateText } from '~/utils/formatters'

definePageMeta({ alias: ['/projects/:slug'] })

interface ProjectDetail {
  id: number | string
  slug: string
  name: string
  image: string
  location: string
  area: string
  type: string
  category: string
  description: string
}

const route = useRoute()
const { getProject } = useRealEstate()
const { siteUrl } = useNavigation()
const project = ref<ProjectDetail | null>(null)
const loading = ref(true)
const notFound = ref(false)
const errorMessage = ref('')
const slug = computed(() => String(route.params.slug || ''))
const contentBlocks = computed(() => articleContentToBlocks(project.value?.description))
const pageTitle = computed(() => project.value ? `${project.value.name} | WE Construction` : 'Dự án | WE Construction')
const description = computed(() => project.value?.description
  ? truncateText(project.value.description.replace(/<[^>]*>/g, ' '), 160)
  : 'Thông tin công trình được công bố bởi WE Construction.')
const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/projects/${encodeURIComponent(slug.value)}`)

function normalizeProject(item: Record<string, any>): ProjectDetail {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const categories = Array.isArray(item.categories) ? item.categories : []
  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || slug.value,
    name: item.name || item.title || 'Công trình',
    image: typeof imageValue === 'string'
      ? getImageUrl(imageValue, '')
      : getImageUrl(imageValue?.url || imageValue?.thumb, ''),
    location: item.location || item.city?.name || '',
    area: String(item.area || item.square || ''),
    type: item.project_type || item.type || '',
    category: categories.map((category: { name?: string }) => category.name).filter(Boolean).join(' · '),
    description: item.description || item.content || '',
  }
}

async function loadProject(): Promise<void> {
  if (!slug.value) {
    notFound.value = true
    loading.value = false
    return
  }

  loading.value = true
  notFound.value = false
  errorMessage.value = ''
  project.value = null

  try {
    const response = await getProject(slug.value)
    if (!response.success || !response.data) {
      if (/not found|404/i.test(response.message || '')) notFound.value = true
      else errorMessage.value = response.message || 'Không thể tải thông tin công trình lúc này.'
      return
    }
    project.value = normalizeProject(response.data)
  } catch (error) {
    console.error('[Project detail] Failed to load project:', error)
    errorMessage.value = 'Không thể tải thông tin công trình lúc này.'
  } finally {
    loading.value = false
  }
}

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: description },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: description },
    { property: 'og:type', content: 'article' },
    { property: 'og:url', content: canonicalUrl },
    { property: 'og:image', content: computed(() => project.value?.image || '') },
    { name: 'robots', content: computed(() => notFound.value ? 'noindex, nofollow' : 'index, follow') },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
})

onMounted(loadProject)
watch(slug, loadProject)
</script>

<style scoped>
.project-detail-page { --page-gutter: clamp(22px,5.4vw,78px); min-height: 70vh; overflow: clip; padding-bottom: clamp(76px,9vw,120px); background: var(--color-bg); color: var(--color-text); }
.project-breadcrumb { display: flex; flex-wrap: wrap; gap: 10px; width: min(1280px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding: 27px 0; color: var(--color-subtle); font-size: 10px; }
.project-breadcrumb a { color: var(--color-muted); text-decoration: none; }
.project-breadcrumb a:hover, .project-breadcrumb a:focus-visible { color: var(--color-champagne); }
.project-content { width: min(1280px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; }
.project-header { max-width: 850px; padding: clamp(38px,6vw,78px) 0 34px; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.project-header h1 { margin-top: 18px; color: var(--color-text); font-size: clamp(42px,6.4vw,78px); font-weight: 500; letter-spacing: -2px; line-height: 1.08; }
.project-location { margin-top: 18px; color: var(--color-muted); font-size: 12px; }
.project-facts { display: flex; flex-wrap: wrap; gap: 9px 22px; margin-top: 17px; color: var(--color-subtle); font-size: 10px; }
.project-cover { aspect-ratio: 1.6; overflow: hidden; background: var(--color-surface); }
.project-cover img { width: 100%; height: 100%; object-fit: cover; }
.project-description { max-width: 760px; margin: clamp(42px,7vw,88px) auto 0; color: #d6d2ca; font-size: 14px; line-height: 2; }
.project-description h2 { margin: 30px 0 12px; color: var(--color-text); font-size: 24px; font-weight: 500; line-height: 1.3; }
.project-description blockquote { margin: 28px 0; padding-left: 20px; border-left: 1px solid var(--color-gold); color: var(--color-champagne); font-family: var(--font-serif); font-size: 20px; }
.project-cta { margin-top: clamp(65px,9vw,115px); padding: 34px 0; border-top: 1px solid var(--color-border); }
.project-cta h2 { margin-top: 17px; font-size: clamp(32px,4.5vw,52px); font-weight: 500; line-height: 1.18; }
.project-cta h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.text-link { display: inline-flex; align-items: center; gap: 15px; margin-top: 23px; color: var(--color-champagne); font-size: 9px; font-weight: 600; letter-spacing: 1.2px; text-decoration: none; }
.text-link:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 5px; }
.project-state { width: min(1280px,calc(100% - var(--page-gutter)*2)); min-height: 340px; margin: 0 auto; padding: 70px 0; color: var(--color-muted); font-size: 13px; line-height: 1.8; }
.project-state h1 { margin-top: 17px; color: var(--color-text); font-size: clamp(36px,5vw,58px); font-weight: 500; }
.project-state > p:not(.eyebrow) { margin-top: 12px; }
.project-state button { margin-top: 18px; padding: 11px 16px; border: 1px solid var(--color-gold); background: transparent; color: var(--color-champagne); font-size: 9px; letter-spacing: 1px; cursor: pointer; }
@media(max-width:600px) { .project-header h1 { letter-spacing: -1.3px; } .project-cover { aspect-ratio: 1.1; } .project-description { font-size: 13px; } }
</style>
