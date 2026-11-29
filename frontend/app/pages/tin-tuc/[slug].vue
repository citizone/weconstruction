<template>
  <main class="article-page">
    <AppBreadcrumb :items="breadcrumbItems" />

    <BlogLoadingState v-if="loading" :label="t('article_detail.loading')" />
    <section v-else-if="notFound" class="article-state article-not-found" role="alert">
      <p class="eyebrow"><span></span> {{ t('article_detail.not_found_eyebrow') }}</p>
      <h1>{{ t('article_detail.not_found_title') }}</h1>
      <p>{{ t('article_detail.not_found_desc') }}</p>
      <NuxtLink class="text-link" to="/tin-tuc">
        {{ t('article_detail.back_to_blog') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </section>
    <section v-else-if="errorMessage" class="article-state" role="alert">
      <p>{{ errorMessage }}</p>
      <button type="button" @click="loadArticle">
        {{ t('article_detail.retry') }}
      </button>
    </section>
    <article v-else-if="post" class="article-content">
      <div class="article-layout" :class="{ 'is-toc-collapsed': isTocCollapsed }">
        <aside
          class="article-toc article-toc-desktop"
          :class="{ 'is-collapsed': isTocCollapsed }"
          :aria-label="t('article_detail.toc_title')"
        >
          <div
            class="article-toc-heading"
            :class="{ 'is-hint-dismissed': isTocHintDismissed }"
            @mouseenter="onTocHintMouseEnter"
            @mouseleave="onTocHintMouseLeave"
            @focusin="onTocHintFocusIn"
            @focusout="onTocHintFocusOut"
          >
            <button
              class="article-toc-toggle sidebar-heading"
              type="button"
              aria-controls="article-toc-desktop-list"
              aria-describedby="article-toc-toggle-tooltip"
              :aria-expanded="!isTocCollapsed"
              :aria-label="isTocCollapsed ? t('article_detail.toc_title') : undefined"
              @click="toggleTocCollapsed"
            >
              <span>{{ t('article_detail.toc_title') }}</span>
              <i class="article-toc-chevron fa-solid fa-chevron-down" :class="{ 'is-collapsed': isTocCollapsed }" aria-hidden="true"></i>
            </button>
            <!-- <div id="article-toc-toggle-tooltip" class="article-toc-toggle-popover" role="tooltip">
              {{ t(isTocCollapsed ? 'article_detail.toc_expand_hint' : 'article_detail.toc_collapse_hint') }}
            </div> -->
          </div>
          <div id="article-toc-desktop-list" v-show="!isTocCollapsed">
            <nav v-if="tableOfContents.length" :aria-label="t('article_detail.toc_title')">
              <div
                v-for="item in visibleTableOfContents"
                :key="item.id"
                class="article-toc-item"
                :class="{ 'is-nested': item.level > 2, 'is-deep': item.level > 3 }"
                @mouseenter="onTocItemMouseEnter"
                @mouseleave="onTocItemMouseLeave"
                @focusin="onTocItemFocusIn"
                @focusout="onTocItemFocusOut"
              >
                <a
                  :href="`#${item.id}`"
                  :class="{ 'is-active': activeTocId === item.id, 'is-nested': item.level > 2 }"
                  @click.prevent="scrollToHeading(item.id)"
                >
                  {{ item.title }}
                </a>
                <div class="article-toc-popover" role="tooltip">
                  {{ item.title }}
                </div>
                <button
                  v-if="item.hasChildren"
                  class="article-toc-item-toggle"
                  type="button"
                  :aria-expanded="expandedTocIds.includes(item.id)"
                  :aria-label="t(expandedTocIds.includes(item.id) ? 'article_detail.toc_collapse_item' : 'article_detail.toc_expand_item', { title: item.title })"
                  @click="toggleTocItem(item.id)"
                >
                  <i class="fa-solid fa-chevron-down" :class="{ 'is-collapsed': !expandedTocIds.includes(item.id) }" aria-hidden="true"></i>
                </button>
              </div>
            </nav>
            <p v-else class="sidebar-empty">{{ t('article_detail.toc_empty') }}</p>
          </div>
        </aside>

        <div class="article-main">
          <header class="article-header">
            <p class="eyebrow"><span></span>{{ post.category || t('article_detail.default_category') }}</p>
            <h1>{{ post.title }}</h1>
            <div class="article-byline">
              <time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time>
              <span v-if="post.isFeatured" class="article-featured-label">{{ t('blog_page.featured_label') }}</span>
              <span v-if="post.authorName" class="author">{{ t('article_detail.author_label') }} {{ post.authorName }}</span>
            </div>
            <!-- <section v-if="post.authorName || post.authorExpertise || post.authorAvatar" class="article-author" :aria-label="t('article_detail.author_profile')">
              <img
                v-if="post.authorAvatar"
                :src="post.authorAvatar"
                :alt="post.authorName"
                class="article-author-avatar"
                width="56"
                height="56"
                loading="lazy"
              >
              <div>
                <p v-if="post.authorName" class="article-author-name">{{ post.authorName }}</p>
                <p v-if="post.authorExpertise" class="article-author-expertise">{{ post.authorExpertise }}</p>
              </div>
            </section> -->
          </header>

          <aside class="article-toc article-toc-mobile" :aria-label="t('article_detail.toc_title')">
            <button
              class="article-toc-toggle"
              type="button"
              aria-controls="article-toc-list"
              :aria-expanded="!isTocCollapsed"
              @click="isTocCollapsed = !isTocCollapsed"
            >
              <span>{{ t('article_detail.toc_title') }}</span>
              <i class="article-toc-chevron fa-solid fa-chevron-down" :class="{ 'is-collapsed': isTocCollapsed }" aria-hidden="true"></i>
            </button>
            <div id="article-toc-list" v-show="!isTocCollapsed" class="article-toc-content">
              <nav v-if="tableOfContents.length" :aria-label="t('article_detail.toc_title')">
                <div
                  v-for="item in visibleTableOfContents"
                  :key="item.id"
                  class="article-toc-item"
                  :class="{ 'is-nested': item.level > 2, 'is-deep': item.level > 3 }"
                >
                  <a
                    :href="`#${item.id}`"
                    :class="{ 'is-active': activeTocId === item.id, 'is-nested': item.level > 2 }"
                    @click.prevent="scrollToHeading(item.id)"
                  >
                    {{ item.title }}
                  </a>
                  <button
                    v-if="item.hasChildren"
                    class="article-toc-item-toggle"
                    type="button"
                    :aria-expanded="expandedTocIds.includes(item.id)"
                    :aria-label="t(expandedTocIds.includes(item.id) ? 'article_detail.toc_collapse_item' : 'article_detail.toc_expand_item', { title: item.title })"
                    @click="toggleTocItem(item.id)"
                  >
                    <i class="fa-solid fa-chevron-down" :class="{ 'is-collapsed': !expandedTocIds.includes(item.id) }" aria-hidden="true"></i>
                  </button>
                </div>
              </nav>
              <p v-else class="sidebar-empty">{{ t('article_detail.toc_empty') }}</p>
            </div>
          </aside>

          <figure v-if="post.image" class="article-cover">
            <img
              :src="post.image"
              :alt="post.title"
              fetchpriority="high"
              width="1440"
              height="900"
              @error="onCoverError"
            >
          </figure>

          <ArticleContent
            :lead="post.excerpt"
            :blocks="contentBlocks"
            :heading-ids="headingIds"
          />
        </div>

        <ArticleRelated
          :posts="relatedPosts"
          :categories="postCategories"
        />
      </div>
    </article>
  </main>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { setResponseStatus } from 'h3'
import { useRoute } from 'vue-router'
import AppBreadcrumb from '~/components/common/AppBreadcrumb.vue'
import ArticleContent from '~/components/blog/ArticleContent.vue'
import ArticleRelated from '~/components/blog/ArticleRelated.vue'
import BlogLoadingState from '~/components/blog/BlogLoadingState.vue'
import type { RelatedArticle } from '~/components/blog/ArticleRelated.vue'
import { useBlog, getDefaultPostImage, type BlogPost } from '~/composables/useBlog'
import { usePostCategories } from '~/composables/usePostCategories'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { articleContentToBlocks } from '~/utils/articleContent'
import { formatDate, getImageUrl, truncateText } from '~/utils/formatters'
import { getCanonicalCategorySlug } from '~/utils/categoryHelper'

import seoArticlesData from '~/data/seoArticles.json'

definePageMeta({
  alias: [
    '/blog/:slug'
  ]
})

const LEGACY_ARTICLE_REDIRECTS: Record<string, string> = {
  '8-nguyen-tac-thiet-ke-kien-truc-nha-o-dung-tieu-chuan': 'thiet-ke-nha-pho-tphcm',
  'ky-thuat-to-tuong-chuan-trong-xay-dung-giup-tuong-ben-khong-nut': 'don-gia-xay-dung-phan-tho-tphcm',
  'hieu-dich-vu-thi-cong-noi-that-la-gi-qua-goc-nhin-tong-thau-wecons': 'thi-cong-toa-nha-van-phong-5-20-tang-tong-thau-boq',
  'phong-cach-hien-dai-trong-thiet-ke-noi-that-can-ho': 'cai-tao-tham-my-vien-nhieu-tang-tphcm-khao-sat-thi-cong',
  'kinh-nghiem-chuan-bi-ngan-sach-xay-nha': 'chi-phi-xay-nha-tron-goi-tphcm',
  'cac-yeu-to-anh-huong-den-chi-phi-thi-cong': 'xay-nha-tron-goi-tphcm',
  'cach-lua-chon-phong-cach-kien-truc': 'xay-biet-thu-tron-goi-tphcm-thiet-ke-vat-tu-ngan-sach',
  'nhung-luu-y-khi-chon-vat-lieu-hoan-thien': 'bang-vat-tu-hoan-thien-nha-tho',
}

interface Article {
  id: number | string
  slug: string
  title: string
  description?: string
  excerpt: string
  content: string
  image: string
  schemaImage: string
  category: string
  date: string
  modifiedDate?: string
  authorName: string
  authorExpertise: string
  authorAvatar: string
  authorIsPerson: boolean
  authorIsOrganization: boolean
  isFeatured: boolean
  categories: Array<{ id?: number | string; name: string; slug: string }>
}

const route = useRoute()
const { t } = useI18n()
const { getPost, getPosts } = useBlog()
const { siteUrl } = useNavigation()

const slug = computed(() => String(route.params.slug || ''))
const cleanSlug = computed(() => slug.value.replace(/^\/|\/$/g, ''))
const legacyTarget = LEGACY_ARTICLE_REDIRECTS[cleanSlug.value]
if (legacyTarget) {
  await navigateTo(`/tin-tuc/${encodeURIComponent(legacyTarget)}`, { redirectCode: 301, replace: true })
}
const activeTocId = ref('')
const isTocCollapsed = ref(false)
const isTocHintDismissed = ref(false)
const isTocHintHovered = ref(false)
const isTocHintFocused = ref(false)
const expandedTocIds = ref<string[]>([])
let tocObserver: IntersectionObserver | undefined
let activeTocPopoverItem: HTMLElement | null = null
const errorMessage = ref('')

function normalizeArticle(item: BlogPost): Article {
  const imageValue = item.image || item.thumbnail || item.feature_image
  const categories = item.categories
  const author = item.author
  const imagePath = typeof imageValue === 'string'
    ? imageValue
    : imageValue?.url || imageValue?.thumb || ''
  const resolvedImage = getImageUrl(imagePath, '')
  const seed = item.id || item.slugable?.key || item.slug || slug.value || ''
  const authorName = typeof author === 'string'
    ? author
    : author?.name || [author?.first_name, author?.last_name].filter(Boolean).join(' ')
  const normalizedCategories = Array.isArray(categories)
    ? categories.flatMap((category) => {
      const name = category?.name || ''
      const rawCategorySlug = category?.slugable?.key || category?.slug || (name ? slugifyHeading(name) : '')
      const categorySlug = getCanonicalCategorySlug(rawCategorySlug) || rawCategorySlug
      return name && categorySlug && categorySlug !== 'tin-tuc'
        ? [{ id: category.id, name, slug: categorySlug }]
        : []
    })
    : []

  return {
    id: item.id,
    slug: item.slugable?.key || item.slug || slug.value,
    title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
    description: item.description || item.excerpt || '',
    excerpt: truncateText(item.description || item.excerpt || '', 220),
    content: item.content || item.body || '',
    image: resolvedImage || getDefaultPostImage(seed),
    schemaImage: resolvedImage,
    category: Array.isArray(categories) ? categories[0]?.name || '' : '',
    categories: normalizedCategories,
    date: item.published_at || item.created_at || '',
    modifiedDate: item.updated_at,
    authorName,
    authorExpertise: typeof author === 'object' && author ? author.expertise || '' : '',
    authorAvatar: typeof author === 'object' && author ? getImageUrl(author.avatar_url || '', '') : '',
    authorIsPerson: Boolean(authorName.trim())
      && authorName.trim().toLowerCase() !== 'we construction',
    authorIsOrganization: authorName.trim().toLowerCase() === 'we construction',
    isFeatured: item.is_featured === true || item.is_featured === 1 || item.is_featured === '1',
  }
}

function slugifyHeading(value: string): string {
  return value
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[đĐ]/g, 'd')
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

function updateTocObserver(): void {
  tocObserver?.disconnect()
  tocObserver = undefined
  if (!import.meta.client || !tableOfContents.value.length) return

  tocObserver = new IntersectionObserver((entries) => {
    const visible = entries
      .filter(entry => entry.isIntersecting)
      .sort((first, second) => first.boundingClientRect.top - second.boundingClientRect.top)
    if (visible[0]?.target.id) activeTocId.value = visible[0].target.id
  }, { rootMargin: '-18% 0px -68% 0px', threshold: 0 })

  tableOfContents.value.forEach((item) => {
    const heading = document.getElementById(item.id)
    if (heading) tocObserver?.observe(heading)
  })
  if (!activeTocId.value && tableOfContents.value[0]) activeTocId.value = tableOfContents.value[0].id
}

function scrollToHeading(id: string): void {
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  activeTocId.value = id
}

function updateTocPopoverPosition(item: HTMLElement): void {
  const aside = item.closest('.article-toc-desktop')
  const popover = item.querySelector<HTMLElement>('.article-toc-popover')
  if (!aside || !popover) return

  const itemRect = item.getBoundingClientRect()
  const asideRect = aside.getBoundingClientRect()
  const viewportWidth = window.innerWidth
  const width = Math.min(itemRect.width, Math.max(0, viewportWidth - 48))
  const fixedToAside = getComputedStyle(aside).transform !== 'none'

  popover.style.width = `${width}px`
  const popoverHeight = popover.getBoundingClientRect().height
  const belowTop = itemRect.bottom + 6
  const top = belowTop + popoverHeight > window.innerHeight - 16
    ? itemRect.top - popoverHeight - 6
    : belowTop
  const left = Math.min(
    Math.max(itemRect.left, 24),
    Math.max(24, viewportWidth - width - 24),
  )

  popover.style.top = `${top - (fixedToAside ? asideRect.top : 0)}px`
  popover.style.left = `${left - (fixedToAside ? asideRect.left : 0)}px`
}

function updateActiveTocPopoverPosition(): void {
  if (activeTocPopoverItem) updateTocPopoverPosition(activeTocPopoverItem)
}

function onTocItemMouseEnter(event: MouseEvent): void {
  activeTocPopoverItem = event.currentTarget as HTMLElement
  updateActiveTocPopoverPosition()
}

function onTocItemMouseLeave(event: MouseEvent): void {
  const item = event.currentTarget as HTMLElement
  if (item.querySelector(':focus-visible')) return
  if (activeTocPopoverItem === item) activeTocPopoverItem = null
}

function onTocItemFocusIn(event: FocusEvent): void {
  if (!(event.target instanceof HTMLElement) || !event.target.matches(':focus-visible')) return
  activeTocPopoverItem = event.currentTarget as HTMLElement
  updateActiveTocPopoverPosition()
}

function onTocItemFocusOut(event: FocusEvent): void {
  const item = event.currentTarget as HTMLElement
  if (event.relatedTarget instanceof Node && item.contains(event.relatedTarget)) return
  if (item.matches(':hover')) return
  if (activeTocPopoverItem === item) activeTocPopoverItem = null
}

const { data: asyncArticle, pending: loading, refresh: reloadArticle } = await useAsyncData(
  `article-${slug.value}`,
  async () => {
    if (!slug.value) return null
    try {
      const response = await getPost(slug.value)
      if (response && response.success && response.data && !Array.isArray(response.data)) {
        return normalizeArticle(response.data)
      }
    } catch {
      // fallback
    }

    const current = slug.value.replace(/^\/|\/$/g, '')
    const matched = seoArticlesData.find(item => item.clean_slug === current || item.slug.replace(/^\/|\/$/g, '') === current)
    if (matched) {
      return {
        id: matched.source_code,
        slug: matched.clean_slug,
        title: matched.meta_title.split('|')[0].trim(),
        excerpt: matched.meta_description,
        content: `<h2>${matched.focus_keyword}</h2><p>${matched.meta_description}</p>`,
        image: getDefaultPostImage(matched.source_code),
        schemaImage: '',
        category: matched.market || 'Kiến Thức Xây Dựng',
        categories: [{ name: matched.market || 'Kiến Thức Xây Dựng', slug: 'kinh-nghiem-xay-dung' }],
        date: '',
        authorName: 'WE Construction',
        authorExpertise: '',
        authorAvatar: '',
        authorIsPerson: false,
        authorIsOrganization: false,
        isFeatured: false,
      }
    }
    return null
  },
  { watch: [slug] },
)

const post = computed(() => asyncArticle.value)
const isCategoryRedirect = ref(false)
const { categories: blogCategories } = await usePostCategories()
if (!post.value) {
  const matchedCategory = (blogCategories.value || []).find(
    c => c.slug === cleanSlug.value || String(c.id) === cleanSlug.value,
  )
  if (matchedCategory) {
    isCategoryRedirect.value = true
    const targetSlug = matchedCategory.slug || cleanSlug.value
    await navigateTo(`/tin-tuc/danh-muc/${encodeURIComponent(targetSlug)}`, { redirectCode: 301, replace: true })
  }
}
const notFound = computed(() => !loading.value && !post.value && !isCategoryRedirect.value)
if (import.meta.server && notFound.value) {
  const event = useRequestEvent()
  if (event) setResponseStatus(event, 404)
}

const { data: relatedData } = await useAsyncData(
  `article-related-${slug.value}`,
  async () => {
    try {
      const relatedResponse = await getPosts({ per_page: 24 })
      if (relatedResponse && relatedResponse.success && Array.isArray(relatedResponse.data)) {
        return relatedResponse.data
      }
    } catch {
      // ignore
    }
    return []
  },
  { default: () => [] },
)

const breadcrumbItems = computed(() => [
  { label: t('article_detail.breadcrumb_home'), to: '/' },
  { label: t('article_detail.breadcrumb_blog'), to: '/tin-tuc' },
  { label: post.value?.title || t('article_detail.breadcrumb_fallback') },
])

const contentBlocks = computed(() => articleContentToBlocks(post.value?.content))

const headingIds = computed(() => {
  const counts = new Map<string, number>()
  return contentBlocks.value.map((block, index) => {
    if (block.kind !== 'heading') return ''
    const base = slugifyHeading(block.text) || `section-${index + 1}`
    const count = counts.get(base) || 0
    counts.set(base, count + 1)
    return count ? `${base}-${count + 1}` : base
  })
})

const tableOfContents = computed(() => contentBlocks.value.flatMap((block, index) => {
  if (block.kind !== 'heading') return []
  return [{ id: headingIds.value[index], title: block.text, level: block.level || 2 }]
}))

const tocItems = computed(() => {
  const items: Array<{
    id: string
    title: string
    level: number
    parentId: string | null
    hasChildren: boolean
  }> = []
  const parentStack: typeof items = []

  tableOfContents.value.forEach((heading) => {
    while (parentStack.length && parentStack[parentStack.length - 1].level >= heading.level) {
      parentStack.pop()
    }

    const parent = parentStack[parentStack.length - 1]
    const item = { ...heading, parentId: parent?.id ?? null, hasChildren: false }
    if (parent) parent.hasChildren = true
    items.push(item)
    parentStack.push(item)
  })

  return items
})

const visibleTableOfContents = computed(() => {
  const expandedIds = new Set(expandedTocIds.value)
  const itemsById = new Map(tocItems.value.map(item => [item.id, item]))

  return tocItems.value.filter((item) => {
    let parentId = item.parentId
    while (parentId) {
      if (!expandedIds.has(parentId)) return false
      parentId = itemsById.get(parentId)?.parentId ?? null
    }
    return true
  })
})

function toggleTocItem(id: string): void {
  const index = expandedTocIds.value.indexOf(id)
  if (index === -1) expandedTocIds.value.push(id)
  else expandedTocIds.value.splice(index, 1)
}

const matchedSeo = computed(() => {
  const current = slug.value.replace(/^\/|\/$/g, '')
  return seoArticlesData.find(item => item.clean_slug === current || item.slug.replace(/^\/|\/$/g, '') === current)
})

const pageTitle = computed(() => {
  const base = (matchedSeo.value?.meta_title || post.value?.title || t('article_detail.breadcrumb_fallback')).trim()
  if (base.length > 55) {
    return base.slice(0, 55).replace(/[,\s|–-]+[^\s]*$/, '')
  }
  return base
})

const canonicalUrl = computed(() => `${siteUrl.replace(/\/$/, '')}/tin-tuc/${encodeURIComponent(slug.value)}`)

const description = computed(() => {
  const raw = matchedSeo.value?.meta_description || post.value?.excerpt || post.value?.description || t('article_detail.meta_desc_default')
  let clean = String(raw).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  if (clean.length < 120) {
    clean = `${clean} - WECONS cam kết chất lượng, tiến độ và minh bạch vật tư xây dựng.`
  }
  if (clean.length > 155) {
    clean = clean.slice(0, 152).replace(/[,\s]+[^\s]*$/, '') + '...'
  }
  return clean
})

const keywords = computed(() => {
  if (matchedSeo.value) {
    return [matchedSeo.value.focus_keyword, ...(matchedSeo.value.secondary_keywords || [])].filter(Boolean).join(', ')
  }
  return ''
})

const robots = computed(() => notFound.value
  ? 'noindex, nofollow'
  : matchedSeo.value?.robots || 'index,follow')

const relatedPosts = computed<RelatedArticle[]>(() => {
  const dynamicCandidates = (relatedData.value || [])
    .filter((item: any) => String(item.id) !== String(post.value?.id))
    .map((item: any) => {
      const imageValue = item.image || item.thumbnail || item.feature_image
      const imagePath = typeof imageValue === 'string'
        ? imageValue
        : imageValue?.url || imageValue?.thumb || ''
      return {
        id: item.id,
        slug: item.slugable?.key || item.slug || String(item.id),
        title: item.name || item.title || t('article_detail.breadcrumb_fallback'),
        image: getImageUrl(imagePath, '') || getDefaultPostImage(item.id || item.slug || ''),
        date: item.created_at || item.published_at || '',
      }
    })

  const currentSlug = slug.value.replace(/^\/|\/$/g, '')
  const seoCandidates = (seoArticlesData || [])
    .filter((item: any) => item.clean_slug !== currentSlug)
    .map((item: any) => ({
      id: item.source_code,
      slug: item.clean_slug,
      title: item.meta_title.split('|')[0].replace(/- WE Construction/i, '').trim(),
      image: getDefaultPostImage(item.source_code),
      date: '',
    }))

  return [...dynamicCandidates, ...seoCandidates].slice(0, 8)
})

const postCategories = computed<Array<{ id?: number | string; name: string; slug: string }>>(() => {
  const categoryMap = new Map<string, { id?: number | string; name: string; slug: string }>()
  for (const item of (relatedData.value || [])) {
    for (const category of item.categories || []) {
      const name = category?.name || ''
      const rawSlug = category?.slug || category?.slugable?.key || (name ? slugifyHeading(name) : '')
      const categorySlug = getCanonicalCategorySlug(rawSlug) || rawSlug
      const key = String(category?.id ?? categorySlug)
      if (name && categorySlug && categorySlug !== 'tin-tuc') {
        categoryMap.set(key, { id: category.id, name, slug: categorySlug })
      }
    }
  }
  for (const category of post.value?.categories || []) {
    const rawSlug = category.slug || ''
    const canonicalSlug = getCanonicalCategorySlug(rawSlug) || rawSlug
    if (canonicalSlug && canonicalSlug !== 'tin-tuc') {
      categoryMap.set(String(category.id ?? canonicalSlug), { ...category, slug: canonicalSlug })
    }
  }
  return [...categoryMap.values()]
})

function onCoverError(e: Event) {
  const target = e.target as HTMLImageElement
  if (target && !target.dataset.fallbackApplied) {
    target.dataset.fallbackApplied = 'true'
    target.src = getDefaultPostImage(post.value?.id || post.value?.slug || slug.value)
  }
}

const seoImage = computed(() => {
  const img = post.value?.image
  if (!img) return `${siteUrl.replace(/\/$/, '')}/images/logo.png`
  if (img.startsWith('http://') || img.startsWith('https://')) return img
  return `${siteUrl.replace(/\/$/, '')}${img.startsWith('/') ? '' : '/'}${img}`
})

const articleSchemaDescription = computed(() => {
  const raw = matchedSeo.value?.meta_description || post.value?.excerpt || post.value?.description
  return String(raw || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
})

const articleSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'Article',
  headline: post.value?.title || pageTitle.value,
  ...(articleSchemaDescription.value ? { description: articleSchemaDescription.value } : {}),
  ...(post.value?.schemaImage ? { image: [post.value.schemaImage] } : {}),
  ...(post.value?.date ? { datePublished: post.value.date } : {}),
  ...(post.value?.modifiedDate ? { dateModified: post.value.modifiedDate } : {}),
  ...(post.value?.authorIsPerson
    ? { author: {
        '@type': 'Person',
        name: post.value?.authorName || '',
        ...(post.value.authorExpertise ? { jobTitle: post.value.authorExpertise } : {}),
        ...(post.value.authorAvatar ? { image: post.value.authorAvatar } : {}),
      } }
    : post.value?.authorIsOrganization
      ? { author: { '@id': 'https://wecons.vn/#organization' } }
      : {}),
  publisher: {
    '@id': 'https://wecons.vn/#organization',
  },
  mainEntityOfPage: {
    '@type': 'WebPage',
    '@id': canonicalUrl.value,
  },
}))

const breadcrumbSchema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: t('article_detail.breadcrumb_home'),
      item: `${siteUrl.replace(/\/$/, '')}/`,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: t('article_detail.breadcrumb_blog'),
      item: `${siteUrl.replace(/\/$/, '')}/tin-tuc`,
    },
    {
      '@type': 'ListItem',
      position: 3,
      name: post.value?.title || pageTitle.value,
      item: canonicalUrl.value,
    },
  ],
}))

useSeoMeta({
  title: pageTitle,
  description,
  keywords,
  robots,
  ogType: 'article',
  ogTitle: pageTitle,
  ogDescription: description,
  ogUrl: canonicalUrl,
  ogImage: seoImage,
  twitterCard: 'summary_large_image',
  twitterTitle: pageTitle,
  twitterDescription: description,
  twitterImage: seoImage,
})

useHead(() => ({
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: post.value ? [
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(articleSchema.value),
    },
    {
      type: 'application/ld+json',
      textContent: () => JSON.stringify(breadcrumbSchema.value),
    },
  ] : [],
}))

watch(contentBlocks, () => {
  void nextTick(updateTocObserver)
}, { flush: 'post' })

onMounted(() => {
  void nextTick(updateTocObserver)
  window.addEventListener('scroll', updateActiveTocPopoverPosition, true)
  window.addEventListener('resize', updateActiveTocPopoverPosition)
})

onBeforeUnmount(() => {
  tocObserver?.disconnect()
  window.removeEventListener('scroll', updateActiveTocPopoverPosition, true)
  window.removeEventListener('resize', updateActiveTocPopoverPosition)
})

function loadArticle(): void {
  reloadArticle()
}

function toggleTocCollapsed(): void {
  isTocHintDismissed.value = true
  isTocCollapsed.value = !isTocCollapsed.value
  activeTocPopoverItem = null
}

function onTocHintMouseEnter(): void {
  isTocHintHovered.value = true
  isTocHintDismissed.value = false
}

function onTocHintMouseLeave(): void {
  isTocHintHovered.value = false
  if (!isTocHintFocused.value) isTocHintDismissed.value = false
}

function onTocHintFocusIn(): void {
  isTocHintFocused.value = true
  isTocHintDismissed.value = false
}

function onTocHintFocusOut(): void {
  isTocHintFocused.value = false
  if (!isTocHintHovered.value) isTocHintDismissed.value = false
}

</script>

<style scoped>
.article-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow-x: clip;
  background: #292929;
  color: var(--color-text);
  padding: 110px 0 100px;
}

.article-page :deep(.app-breadcrumb) {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto 34px;
}

.article-content {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
}

.article-layout {
  display: grid;
  grid-template-columns: minmax(150px, .72fr) minmax(0, 2.35fr) minmax(220px, 1fr);
  gap: clamp(24px, 3vw, 54px);
  align-items: start;
}

.article-layout.is-toc-collapsed {
  grid-template-columns: 38px minmax(0, 1fr) minmax(220px, 23%);
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: currentColor;
}

.article-header h1 {
  margin-top: 16px;
  font-family: var(--font-heading);
  font-size: var(--type-article-title);
  font-weight: 650;
  line-height: 1.15;
  letter-spacing: -.7px;
  overflow-wrap: anywhere;
}

.article-byline {
  margin-top: 17px;
  display: flex;
  flex-wrap: wrap;
  gap: 10px 18px;
  color: var(--color-subtle);
  font-size: 11px;
  align-items: center;
}

.article-byline time {
  color: var(--color-gold);
}

.article-byline > .author {
  font-size: 16px;
}

.article-featured-label {
  color: var(--color-gold);
  font-weight: 600;
  letter-spacing: 0.6px;
  text-transform: uppercase;
}

.article-author {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-top: 20px;
  padding: 14px 16px;
  border: 1px solid rgba(245, 242, 235, .12);
  background: rgba(255, 255, 255, .025);
}

.article-author-avatar {
  width: 52px;
  height: 52px;
  flex: 0 0 52px;
  border-radius: 50%;
  object-fit: cover;
}

.article-author-name {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.article-author-expertise {
  margin-top: 4px;
  color: var(--color-muted);
  font-size: 11px;
  line-height: 1.6;
}

.article-main {
  min-width: 0;
}

.article-toc-mobile {
  display: none;
}

.article-cover {
  margin: 28px 0 32px;
  background: var(--color-surface);
  aspect-ratio: 1.78;
  overflow: hidden;
}

.article-cover img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.article-toc {
  position: sticky;
  top: 105px;
  min-width: 0;
  overflow: visible;
  padding-left: 16px;
  border-left: 1px solid rgba(245, 242, 235, .2);
}

.article-toc-desktop {
  z-index: 3;
}

.article-toc-desktop > #article-toc-desktop-list {
  max-height: calc(100vh - 170px);
  overflow-y: auto;
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.article-toc-desktop > #article-toc-desktop-list::-webkit-scrollbar {
  display: none;
}

.article-toc-heading {
  position: relative;
}

.article-toc-heading:hover,
.article-toc-heading:focus-within {
  z-index: 3;
}

.article-toc-toggle-popover {
  position: absolute;
  z-index: 4;
  top: calc(100% + 6px);
  left: 0;
  visibility: hidden;
  width: max-content;
  max-width: min(260px, calc(100vw - 48px));
  box-sizing: border-box;
  padding: 9px 12px;
  border: 1px solid rgba(245, 242, 235, .18);
  border-radius: 6px;
  background: #1b1b1b;
  box-shadow: 0 8px 24px rgba(0, 0, 0, .35);
  color: var(--color-text);
  font-size: 11px;
  font-weight: 400;
  letter-spacing: normal;
  line-height: 1.5;
  text-transform: none;
  opacity: 0;
  pointer-events: none;
  transition: opacity .15s ease, visibility .15s ease;
}

.article-toc-heading:hover .article-toc-toggle-popover,
.article-toc-heading:focus-within .article-toc-toggle-popover {
  visibility: visible;
  opacity: 1;
}

.article-toc-heading.is-hint-dismissed .article-toc-toggle-popover {
  visibility: hidden;
  opacity: 0;
}

.article-toc-desktop .article-toc-toggle {
  display: flex;
  width: 100%;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 0;
  border: 0;
  background: transparent;
  text-align: left;
  text-transform: uppercase;
  cursor: pointer;
}

.article-toc-desktop.is-collapsed {
  padding-left: 0;
}

.article-toc-desktop.is-collapsed .article-toc-toggle {
  justify-content: center;
  margin-bottom: 0;
}

.article-toc-desktop.is-collapsed .article-toc-toggle span {
  display: none;
}

.article-toc-chevron {
  flex: 0 0 auto;
  font-size: 10px;
  line-height: 1;
  transition: transform .2s ease;
}

.article-toc-chevron.is-collapsed {
  transform: rotate(-90deg);
}

.sidebar-heading {
  margin-bottom: 16px;
  color: var(--color-gold);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 1px;
  line-height: 1.5;
  text-transform: uppercase;
}

.article-toc nav {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.article-toc-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 6px;
}

.article-toc-desktop .article-toc-item:hover,
.article-toc-desktop .article-toc-item:focus-within {
  z-index: 1;
}

.article-toc-popover {
  position: fixed;
  z-index: 2;
  top: 0;
  left: 0;
  visibility: hidden;
  width: 100%;
  box-sizing: border-box;
  padding: 10px 12px;
  border: 1px solid rgba(245, 242, 235, .18);
  border-radius: 6px;
  background: #1b1b1b;
  box-shadow: 0 8px 24px rgba(0, 0, 0, .35);
  color: var(--color-text);
  font-size: 12px;
  line-height: 1.5;
  overflow-wrap: anywhere;
  opacity: 0;
  pointer-events: none;
  transition: opacity .15s ease, visibility .15s ease;
}

.article-toc-desktop .article-toc-item:hover .article-toc-popover,
.article-toc-desktop .article-toc-item:has(:focus-visible) .article-toc-popover {
  visibility: visible;
  opacity: 1;
}

.article-toc-item.is-nested {
  margin-left: 10px;
}

.article-toc-item.is-deep {
  margin-left: 20px;
}

.article-toc-item-toggle {
  display: grid;
  width: 14px;
  height: 19px;
  flex: 0 0 14px;
  place-items: center;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--color-gold);
  font-size: 12px;
  cursor: pointer;
}

.article-toc-item-toggle i {
  transition: transform .2s ease;
}

.article-toc-item-toggle i.is-collapsed {
  transform: rotate(-90deg);
}

.article-toc a {
  position: relative;
  flex: 1;
  color: var(--color-muted);
  font-size: 14px;
  line-height: 1.55;
  text-decoration: none;
  transition: color .2s ease;
}

.article-toc-desktop .article-toc-item > a {
  display: block;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.article-toc a::before {
  position: absolute;
  top: 0;
  bottom: 0;
  left: -17px;
  width: 2px;
  background: transparent;
  content: "";
}

.article-toc a.is-nested {
  padding-left: 10px;
  font-size: 11px;
}

.article-toc a:hover,
.article-toc a.is-active {
  color: var(--color-gold);
}

.article-toc a.is-active::before {
  background: var(--color-gold);
}

.article-toc-item-toggle:focus-visible {
  outline: 2px solid var(--color-gold);
  outline-offset: 2px;
}

.sidebar-empty {
  color: var(--color-subtle);
  font-size: 12px;
}

.article-state {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 60px auto;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.article-not-found h1 {
  margin: 18px 0 10px;
  color: var(--color-text);
  font-size: 28px;
}

.article-not-found .text-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 24px;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
}

.article-state button {
  margin-top: 16px;
  padding: 10px 18px;
  border: 1px solid var(--color-border);
  background: transparent;
  color: var(--color-champagne);
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1.2px;
  cursor: pointer;
}

.article-state button:hover {
  border-color: var(--color-gold);
  color: var(--color-gold);
}

@media (max-width: 900px) {
  .article-layout {
    grid-template-columns: minmax(160px, .75fr) minmax(0, 2fr);
    gap: 28px;
  }

  .article-layout.is-toc-collapsed {
    grid-template-columns: 38px minmax(0, 1fr);
  }

  .article-layout.is-toc-collapsed > .article-sidebar {
    width: 71%;
  }

  .article-sidebar {
    grid-column: 2;
    padding-top: 26px;
    border-top: 1px solid var(--color-border);
  }
}

@media (max-width: 650px) {
  .article-page {
    padding-top: 90px;
  }

  .article-layout {
    display: flex;
    flex-direction: column;
    gap: 34px;
  }

  .article-main {
    order: 0;
    width: 100%;
  }

  .article-toc {
    width: 100%;
  }

  .article-toc-desktop {
    display: none;
  }

  .article-toc-mobile {
    display: block;
    position: static;
    order: 1;
    width: 100%;
    max-height: none;
    overflow: visible;
    margin: 22px 0 0;
    padding: 0;
    border: 1px solid rgba(245, 242, 235, .16);
    background: #1b1b1b;
  }

  .article-toc-toggle {
    display: flex;
    width: 100%;
    min-height: 48px;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 0 14px;
    border: 0;
    background: transparent;
    color: var(--color-gold);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-align: left;
    text-transform: uppercase;
    cursor: pointer;
  }

  .article-toc-toggle:focus-visible {
    outline: 2px solid var(--color-gold);
    outline-offset: -3px;
  }

  .article-toc-chevron {
    font-size: 12px;
    line-height: 1;
    transition: transform .2s ease;
  }

  .article-toc-chevron.is-collapsed {
    transform: rotate(-90deg);
  }

  .article-toc-content {
    padding: 0 14px 12px;
  }

  .article-toc-mobile nav {
    gap: 0;
  }

  .article-toc-mobile nav a {
    display: flex;
    min-height: 44px;
    align-items: center;
    padding-top: 6px;
    padding-bottom: 6px;
    border-top: 1px solid rgba(245, 242, 235, .1);
  }

  .article-toc-mobile nav a::before {
    left: -14px;
  }

  .article-sidebar {
    order: 2;
    width: 100%;
    padding-top: 26px;
    border-top: 1px solid var(--color-border);
  }

  .article-layout.is-toc-collapsed > .article-sidebar {
    width: 100%;
  }

  .article-header h1 {
    font-size: var(--type-article-title);
  }

  .article-cover {
    aspect-ratio: 1.35;
  }
}
</style>
