<template>
  <main class="author-page">
    <div v-if="author" class="author-shell">
      <header class="author-hero">
        <img v-if="author.avatar_url" :src="author.avatar_url" :alt="author.name" width="220" height="220" fetchpriority="high">
        <div>
          <p class="author-eyebrow">Tác giả WECONS</p>
          <h1>{{ author.name }}</h1>
          <p v-if="author.title" class="author-title">{{ author.title }}</p>
          <p v-if="author.expertise" class="author-expertise">{{ author.expertise }}</p>
          <p v-if="author.bio" class="author-bio">{{ author.bio }}</p>
        </div>
      </header>

      <section v-if="author.credentials?.length" class="author-section">
        <h2>Bằng cấp &amp; chứng chỉ</h2>
        <ul><li v-for="item in author.credentials" :key="item">{{ item }}</li></ul>
      </section>

      <section v-if="author.experience" class="author-section">
        <h2>Kinh nghiệm chuyên môn</h2>
        <p v-for="(paragraph, index) in experienceParagraphs" :key="index">{{ paragraph }}</p>
      </section>

      <section v-if="author.projects?.length" class="author-section">
        <h2>Dự án tiêu biểu</h2>
        <ul><li v-for="item in author.projects" :key="item">{{ item }}</li></ul>
      </section>

      <section class="author-section">
        <h2>Bài viết của {{ author.name }}</h2>
        <div v-if="author.posts?.length" class="author-posts">
          <NuxtLink v-for="post in author.posts" :key="post.id" :to="`/tin-tuc/${post.slug}`" class="author-post">
            <strong>{{ post.name }}</strong>
            <span v-if="post.description">{{ post.description }}</span>
          </NuxtLink>
        </div>
        <p v-else>Chưa có bài viết nào được đăng.</p>
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { setResponseStatus } from 'h3'
import { useRoute } from 'vue-router'

interface AuthorPost { id: number; name: string; slug?: string; description?: string; image?: string; created_at?: string }
interface AuthorProfile {
  name: string; slug: string; title?: string | null; expertise?: string | null
  bio?: string | null; credentials?: string[]; experience?: string | null
  projects?: string[]; avatar_url?: string | null; posts_count?: number
  updated_at?: string | null; posts?: AuthorPost[]
}

const route = useRoute()
const slug = computed(() => String(route.params.slug || ''))
const { data: author } = await useAsyncData<AuthorProfile | null>(`author-${slug.value}`, async () => {
  try {
    const response = await $fetch<{ success?: boolean; data?: AuthorProfile }>(`/blog-api/authors/${encodeURIComponent(slug.value)}`)
    return response.data || null
  } catch {
    return null
  }
}, { default: () => null })

if (!author.value && import.meta.server) {
  const event = useRequestEvent()
  if (event) setResponseStatus(event, 404)
}

const canonicalUrl = computed(() => `https://wecons.vn/tac-gia/${author.value?.slug || slug.value}`)
const pageTitle = computed(() => author.value
  ? `${author.value.name}${author.value.title ? ` — ${author.value.title}` : ''} | Tác giả WECONS`
  : 'Tác giả | WECONS')
const description = computed(() => {
  const raw = author.value?.bio || author.value?.expertise || author.value?.experience || ''
  const text = raw.replace(/\s+/g, ' ').trim()
  return text ? text.slice(0, 160) : `Hồ sơ tác giả ${author.value?.name || ''} tại WECONS: chuyên môn, kinh nghiệm và các bài viết đã đăng.`
})
const experienceParagraphs = computed(() => (author.value?.experience || '').split(/\n+/).map(p => p.trim()).filter(Boolean))
const avatarForSchema = computed(() => author.value?.avatar_url?.startsWith('http') ? author.value.avatar_url : undefined)

const profileSchema = computed(() => author.value ? {
  '@context': 'https://schema.org',
  '@type': 'ProfilePage',
  '@id': canonicalUrl.value,
  url: canonicalUrl.value,
  name: pageTitle.value,
  ...(author.value.updated_at ? { dateModified: author.value.updated_at } : {}),
  mainEntity: {
    '@type': 'Person',
    '@id': `${canonicalUrl.value}#person`,
    name: author.value.name,
    url: canonicalUrl.value,
    ...(author.value.title ? { jobTitle: author.value.title } : {}),
    ...(description.value ? { description: description.value } : {}),
    ...(avatarForSchema.value ? { image: avatarForSchema.value } : {}),
    ...(author.value.expertise ? { knowsAbout: author.value.expertise } : {}),
    ...(author.value.credentials?.length
      ? { hasCredential: author.value.credentials.map(name => ({ '@type': 'EducationalOccupationalCredential', name })) }
      : {}),
    worksFor: { '@id': 'https://wecons.vn/#organization' },
  },
} : null)

useSeoMeta({
  title: pageTitle,
  description,
  robots: computed(() => author.value ? 'index, follow' : 'noindex, follow'),
  ogType: 'profile',
  ogTitle: pageTitle,
  ogDescription: description,
  ogUrl: canonicalUrl,
})
useHead({
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: computed(() => profileSchema.value
    ? [{ type: 'application/ld+json', innerHTML: JSON.stringify(profileSchema.value) }]
    : []),
})
</script>

<style scoped>
.author-page { background: #1d1d1d; color: #f5f2eb; padding: clamp(48px, 7vw, 96px) 22px; }
.author-shell { max-width: 1080px; margin: 0 auto; }
.author-hero { display: grid; grid-template-columns: 220px 1fr; gap: 36px; align-items: start; }
.author-hero img { width: 220px; height: 220px; object-fit: cover; border-radius: 18px; }
.author-eyebrow { color: var(--color-gold, #c9a45c); letter-spacing: .12em; text-transform: uppercase; font-size: 13px; }
.author-hero h1 { font-family: var(--font-heading, serif); font-size: clamp(34px, 4.5vw, 56px); line-height: 1.08; margin: 10px 0; }
.author-title { font-size: 20px; color: var(--color-gold, #c9a45c); }
.author-expertise, .author-bio { margin-top: 14px; line-height: 1.75; color: rgba(245,242,235,.82); }
.author-section { margin-top: 48px; }
.author-section h2 { font-family: var(--font-heading, serif); font-size: clamp(24px, 3vw, 34px); margin-bottom: 16px; }
.author-section p, .author-section li { line-height: 1.75; color: rgba(245,242,235,.82); }
.author-section ul { padding-left: 20px; display: grid; gap: 8px; }
.author-posts { display: grid; gap: 14px; }
.author-post { display: grid; gap: 6px; padding: 18px; border: 1px solid rgba(245,242,235,.16); border-radius: 14px; color: inherit; text-decoration: none; }
.author-post:hover { border-color: var(--color-gold, #c9a45c); }
.author-post span { color: rgba(245,242,235,.7); line-height: 1.6; }
@media (max-width: 700px) {
  .author-hero { grid-template-columns: 1fr; }
  .author-hero img { width: 160px; height: 160px; }
}
</style>
