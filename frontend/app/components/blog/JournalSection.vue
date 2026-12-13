<template>
  <section :id="sectionId" :class="['journal-section', sectionClass]" :aria-labelledby="headingId">
    <div :class="contentClass">
      <SectionHeading
        :eyebrow="eyebrow"
        :title="title"
        :heading-id="headingId"
        :link-href="linkHref"
        :link-text="linkText"
        :link-text-mobile="linkTextMobile"
      />

      <div
        v-if="showCategoryNavigation"
        class="journal-category-nav-wrap"
        :class="{
          'can-scroll-left': canScrollLeft,
          'can-scroll-right': canScrollRight,
        }"
      >
        <nav
          ref="categoryNav"
          class="journal-category-nav"
          :aria-label="t('blog_page.filter_categories')"
          @scroll.passive="updateCategoryNav"
        >
          <NuxtLink to="/tin-tuc">
            {{ t('blog_page.all_articles') }}
          </NuxtLink>
          <NuxtLink
            v-for="category in categories"
            :key="category.id"
            :to="category.slug ? `/tin-tuc/danh-muc/${category.slug}` : '/tin-tuc'"
          >
            {{ category.name }}
          </NuxtLink>
        </nav>
        <span v-if="canScrollLeft" class="journal-category-scroll-hint journal-category-scroll-hint-left" aria-hidden="true">
          <i class="fa-solid fa-angles-left"></i>
        </span>
        <span v-if="canScrollRight" class="journal-category-scroll-hint journal-category-scroll-hint-right" aria-hidden="true">
          <i class="fa-solid fa-angles-right"></i>
        </span>
      </div>

      <div v-if="articles.length" class="journal-grid">
        <article v-for="article in articles" :key="article.id" class="journal-card">
          <NuxtLink class="journal-image" :to="getArticleHref(article.slug)" :aria-label="article.title">
            <img
              v-if="article.image || !cmsOnly"
              :src="getOptimizedImageUrl(article.image, 600, 80, cmsOnly ? '' : '/images/pg.webp')"
              :srcset="getImageSrcset(article.image, [360, 600, 900])"
              sizes="(max-width: 768px) 100vw, 400px"
              alt=""
              loading="lazy"
              width="900"
              height="620"
              @error="onImageError($event)"
            >
            <span aria-hidden="true">↗</span>
          </NuxtLink>
          <div class="journal-meta">
            <span v-if="article.date" class="journal-date">
              <svg class="journal-date-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
              {{ formatJournalDate(article.date) }}
            </span>
            <span class="journal-category">{{ article.category }}</span>
          </div>
          <h3>
            <NuxtLink :to="getArticleHref(article.slug)">
              {{ article.title }}
            </NuxtLink>
          </h3>
          <p v-if="article.excerpt" class="journal-excerpt">{{ article.excerpt }}</p>
          <NuxtLink
            class="read-link"
            :to="getArticleHref(article.slug)"
            :aria-label="`${articleLinkLabel || t('home.journal.read_article')}: ${article.title}`"
          >
            {{ articleLinkLabel || (cmsOnly ? '' : t('home.journal.read_article')) }} <span aria-hidden="true">›</span>
          </NuxtLink>
        </article>
      </div>
      <p v-else-if="emptyText" class="journal-empty">{{ emptyText }}</p>
    </div>
  </section>
</template>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'
import SectionHeading from '~/components/common/SectionHeading.vue'
import { useI18n } from '~/composables/useI18n'
import { usePostCategories } from '~/composables/usePostCategories'
import { getImageSrcset, getOptimizedImageUrl, getThumbnailVariantUrl } from '~/utils/imageHelper'

const props = withDefaults(defineProps<{
  articles: ArticleSummary[]
  title: string
  headingId: string
  eyebrow?: string
  linkHref?: string
  linkText?: string
  linkTextMobile?: string
  sectionId?: string
  sectionClass?: string
  contentClass?: string
  emptyText?: string
  showCategoryNavigation?: boolean
  articleLinkBase?: string
  articleFallbackHref?: string
  articleLinkLabel?: string
  cmsOnly?: boolean
}>(), {
  sectionId: undefined,
  linkHref: '/tin-tuc',
  sectionClass: 'section',
  contentClass: undefined,
  emptyText: undefined,
  showCategoryNavigation: true,
  articleLinkBase: '/tin-tuc',
  articleFallbackHref: '/tin-tuc',
  articleLinkLabel: undefined,
  cmsOnly: false,
})

const { t, locale } = useI18n()
const { categories, error: categoriesError } = await usePostCategories()
const categoryNav = ref<HTMLElement | null>(null)
const canScrollLeft = ref(false)
const canScrollRight = ref(false)
let categoryNavResizeObserver: ResizeObserver | undefined
let categoryNavMutationObserver: MutationObserver | undefined

function getArticleHref(slug: string): string {
  const basePath = props.articleLinkBase.replace(/\/$/, '')
  return slug ? `${basePath}/${slug}` : props.articleFallbackHref
}

function updateCategoryNav(): void {
  const nav = categoryNav.value
  if (!nav) {
    canScrollLeft.value = false
    canScrollRight.value = false
    return
  }

  const hasOverflow = nav.scrollWidth > nav.clientWidth + 1
  canScrollLeft.value = hasOverflow && nav.scrollLeft > 1
  canScrollRight.value = hasOverflow && nav.scrollLeft + nav.clientWidth < nav.scrollWidth - 1
}

function refreshCategoryNav(): void {
  const nav = categoryNav.value
  if (!nav) return

  categoryNavResizeObserver?.observe(nav)
  nav.querySelectorAll('a').forEach((link) => categoryNavResizeObserver?.observe(link))
  updateCategoryNav()
}

watch([categories, locale], async () => {
  await nextTick()
  refreshCategoryNav()
})

onMounted(() => {
  document.querySelectorAll<HTMLImageElement>('.journal-image img').forEach((img) => {
    if (img.complete && img.naturalWidth === 0) onImageError({ target: img } as unknown as Event)
  })
  categoryNavResizeObserver = new ResizeObserver(updateCategoryNav)
  categoryNavMutationObserver = new MutationObserver(refreshCategoryNav)

  if (categoryNav.value) {
    categoryNavMutationObserver.observe(categoryNav.value, { childList: true, subtree: true })
  }

  window.addEventListener('resize', updateCategoryNav, { passive: true })
  refreshCategoryNav()
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', updateCategoryNav)
  categoryNavResizeObserver?.disconnect()
  categoryNavMutationObserver?.disconnect()
})

watch(categoriesError, (error) => {
  if (error) console.error('[Journal section] Failed to load post categories:', error)
}, { immediate: true })

function formatJournalDate(value: string): string {
  if (/^\d{2}\/\d{2}\/\d{4}$/.test(value)) return value
  const date = new Date(value)
  if (!value || Number.isNaN(date.getTime())) return ''
  return new Intl.DateTimeFormat('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date)
}

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (!image) return
  // Drop the srcset first: its width variants point at the same missing file.
  image.srcset = ''
  // Never hide a failed image. Retry with the surviving 150x150 thumbnail
  // of the same upload, then the standard placeholder.
  if (!image.dataset.thumbTried) {
    image.dataset.thumbTried = 'true'
    const thumb = getThumbnailVariantUrl(image.src)
    if (thumb && thumb !== image.src) {
      image.src = thumb
      return
    }
  }
  if (!image.dataset.fallbackApplied) {
    image.dataset.fallbackApplied = 'true'
    image.hidden = false
    image.src = '/images/pg.webp'
  }
}
</script>

<style scoped>
.journal-category-nav-wrap {
  position: relative;
  max-width: 1515px;
  margin: -22px auto 24px;
}

.journal-category-nav {
  display: flex;
  flex-wrap: nowrap;
  gap: 0;
  overflow-x: auto;
  padding-block: 8px;
  scrollbar-width: none;
}

.journal-category-scroll-hint {
  position: absolute;
  z-index: 1;
  top: 50%;
  display: grid;
  width: 36px;
  height: 36px;
  place-items: center;
  color: var(--color-gold);
  font-size: 18px;
  pointer-events: none;
}

.journal-category-scroll-hint-left {
  left: 0;
  animation: journal-scroll-hint-left 1s ease-in-out infinite;
}

.journal-category-scroll-hint-right {
  right: 0;
  animation: journal-scroll-hint-right 1s ease-in-out infinite;
}

.journal-category-nav-wrap.can-scroll-right::after,
.journal-category-nav-wrap.can-scroll-left::before {
  position: absolute;
  top: 0;
  bottom: 0;
  width: 38px;
  content: "";
  pointer-events: none;
}

.journal-category-nav-wrap.can-scroll-right::after {
  right: 0;
  background: linear-gradient(90deg, transparent, rgba(20, 20, 20, .8));
}

.journal-category-nav-wrap.can-scroll-left::before {
  left: 0;
  background: linear-gradient(270deg, transparent, rgba(20, 20, 20, .8));
}

@keyframes journal-scroll-hint-right {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(4px, -50%); }
}

@keyframes journal-scroll-hint-left {
  0%, 100% { opacity: .55; transform: translate(0, -50%); }
  50% { opacity: 1; transform: translate(-4px, -50%); }
}

.journal-category-nav::-webkit-scrollbar {
  display: none;
}

.journal-category-nav a {
  position: relative;
  display: inline-flex;
  align-items: center;
  min-height: 28px;
  margin: 0 14px 0px 0;
  padding: 10px 14px;
  border: 1px solid rgba(245, 242, 235, 0.22);
  color: rgba(245, 242, 235, 0.72);
  font-size: 15px;
  line-height: 1.4;
  text-decoration: none;
  transition: color 0.2s ease;
  flex: 0 0 auto;
  white-space: nowrap;
}

.journal-category-nav a::after {
  position: absolute;
  right: 100%;
  bottom: 0;
  left: 0;
  height: 1px;
  background: var(--color-gold);
  content: "";
  transition: right 0.2s ease;
}

.journal-category-nav a:hover,
.journal-category-nav a:focus-visible {
  background: rgba(214, 179, 106, .06);
  color: var(--color-gold);
}

.journal-category-nav a:hover::after,
.journal-category-nav a:focus-visible::after {
  right: 0px;
}

.journal-section .journal-category-nav a {
  transition:
    color 0.2s ease,
    transform 0.28s cubic-bezier(.22, 1, .36, 1),
    box-shadow 0.28s ease,
    background-color 0.2s ease,
    border-color 0.2s ease;
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
  .journal-section .journal-category-nav a:hover,
  .journal-section .journal-category-nav a:focus-visible {
    z-index: 1;
    border-color: rgba(214, 179, 106, .65);
    box-shadow: -1px 6px 11px rgba(0, 0, 0, .34), 0 3px 8px rgba(214, 179, 106, .12);
    transform: perspective(600px) translate3d(2px, -5px, 8px) rotateX(2deg) rotateY(-4deg);
  }
}

.journal-section :deep(.journal-card > p) {
  display: -webkit-box;
  box-sizing: border-box;
  height: 3em;
  max-height: 3em;
  min-height: 0;
  overflow: hidden;
  padding: 0;
  margin-top: 6px;
  font-size: 14px;
  line-height: 1.5;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.journal-empty {
  max-width: 1515px;
  margin: 0 auto;
  color: var(--color-muted);
  font-size: 13px;
}

.journal-section :deep(.section-heading) {
  max-width: 1515px;
  margin-right: auto;
  margin-left: auto;
}

.journal-section :deep(.journal-grid) {
  max-width: 1515px;
  margin-right: auto;
  margin-left: auto;
}

.journal-section > .section-shell {
  width: min(1515px, calc(100% - var(--page-gutter, 40px) * 2));
  margin: 0 auto;
}

@media (max-width: 600px) {
  .journal-section :deep(.journal-card > .journal-excerpt) {
    display: none;
  }

  .journal-section.knowledge-section {
    width: 100%;
  }

  .journal-section.services-articles-mobile .journal-category-nav {
    margin-top: 0;
  }

  .journal-section.services-articles-mobile .journal-category-nav-wrap {
    margin-top: 0;
  }

  .journal-category-nav-wrap {
    margin-top: -12px;
    margin-left: calc(var(--page-gutter, 20px) * -1);
    margin-right: calc(var(--page-gutter, 20px) * -1);
  }

  .journal-category-nav {
    margin: 0;
    padding: 8px var(--page-gutter, 20px);
  }

  .journal-category-nav-wrap.can-scroll-right::after {
    position: absolute;
    top: 0;
    right: 0;
    /* bottom: 6px; */
    width: 94px;
    background: linear-gradient(90deg, transparent, #292929 35%);
    content: "";
    pointer-events: none;
  }

  .journal-category-nav-wrap.can-scroll-left::before {
    top: 0;
    bottom: 6px;
    width: 38px;
    background: linear-gradient(270deg, transparent, #292929 35%);
  }

  .journal-category-scroll-hint {
    top: 50%;
  }

  .journal-category-nav a {
    margin-bottom: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .journal-category-scroll-hint {
    animation: none;
  }
}
</style>
