<template>
  <section class="editorial-hero" :class="{ 'editorial-hero--compact': compact }" :aria-labelledby="titleId">
    <img
      v-if="currentImageSrc || currentImageMobile"
      class="editorial-hero-backdrop"
      :src="backdropSrc"
      alt=""
      aria-hidden="true"
      loading="lazy"
      decoding="async"
    >
    <picture v-if="currentImageSrc || currentImageMobile" class="editorial-hero-picture">
      <source
        v-if="currentImageMobile"
        media="(max-width: 768px), (orientation: landscape) and (max-height: 520px)"
        :srcset="mobileSrcset"
        sizes="100vw"
      >
      <img
        class="editorial-hero-image"
        :src="currentImageSrc || currentImageMobile"
        :srcset="currentImageSrcset"
        sizes="100vw"
        :alt="imageAlt"
        fetchpriority="high"
        width="1600"
        height="900"
        @error="onImgError"
      >
    </picture>
    <div class="editorial-hero-shade" aria-hidden="true"></div>
    <div class="editorial-hero-copy">
      <nav v-if="compact && breadcrumbLabel" class="editorial-breadcrumb" :aria-label="t('common.breadcrumb_label', 'Điều hướng trang')">
        <NuxtLink to="/">
          <i class="fa-solid fa-house" aria-hidden="true"></i>
          {{ resolvedBreadcrumbHome }}
        </NuxtLink>
        <template v-if="breadcrumbParent">
          <span aria-hidden="true">·</span>
          <NuxtLink :to="breadcrumbParent.to">{{ breadcrumbParent.label }}</NuxtLink>
        </template>
        <span aria-hidden="true">·</span>
        <span aria-current="page">{{ breadcrumbLabel }}</span>
      </nav>
      <p v-if="!compact || showDetailsInCompact" class="editorial-eyebrow"><span></span>{{ eyebrow }}</p>
      <h1 :id="titleId">
        <!-- One heading text in the DOM at a time: rendering the desktop and
             mobile copies together made extracted H1 text duplicate and glue
             the accent line onto the title ("kiến trúccho..."). The mobile
             title swaps in client-side at the same 600px breakpoint the CSS
             used, and a real space node separates title and accent. -->
        <template v-if="showMobileTitle">{{ mobileTitle }}</template>
        <template v-else>{{ title }}<template v-if="titleAccent">{{ ' ' }}<em>{{ titleAccent }}</em></template></template>
      </h1>
      <p v-if="!compact || showDetailsInCompact" class="editorial-hero-description">{{ description }}</p>
      <NuxtLink v-if="ctaLabel && (!compact || showDetailsInCompact)" class="editorial-hero-cta" :to="ctaTo">
        {{ ctaLabel }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>
    <p v-if="caption && (!compact || showDetailsInCompact)" class="editorial-hero-caption">{{ caption }}</p>
  </section>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { getOptimizedImageUrl, getImageSrcset, normalizeImageUrl } from '~/utils/imageHelper'
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()

const props = withDefaults(defineProps<{
  eyebrow: string
  title: string
  mobileTitle?: string
  titleAccent?: string
  description: string
  image: string
  imageMobile?: string
  imageAlt: string
  compact?: boolean
  showDetailsInCompact?: boolean
  cmsOnly?: boolean
  breadcrumbHome?: string
  breadcrumbParent?: { label: string; to: string }
  breadcrumbLabel?: string
  ctaLabel?: string
  ctaTo?: string
  caption?: string
  titleId: string
}>(), {
  titleAccent: '',
  ctaLabel: '',
  ctaTo: '/lien-he',
  caption: '',
  compact: false,
  showDetailsInCompact: false,
  cmsOnly: false,
  breadcrumbHome: '',
  breadcrumbParent: undefined,
  breadcrumbLabel: '',
})

const hasImageError = ref(false)

// SSR renders the desktop title; on narrow screens the CMS mobile title
// replaces it after mount so the H1 never contains both copies.
const isNarrowViewport = ref(false)
let narrowViewportQuery: MediaQueryList | undefined
const showMobileTitle = computed(() => Boolean(props.mobileTitle) && isNarrowViewport.value)

function syncNarrowViewport() {
  isNarrowViewport.value = Boolean(narrowViewportQuery?.matches)
}

onMounted(() => {
  narrowViewportQuery = window.matchMedia('(max-width: 600px)')
  syncNarrowViewport()
  narrowViewportQuery.addEventListener('change', syncNarrowViewport)
})

onBeforeUnmount(() => {
  narrowViewportQuery?.removeEventListener('change', syncNarrowViewport)
})

const resolvedImage = computed(() =>
  normalizeImageUrl(props.image) || (props.cmsOnly ? '' : '/images/pg.webp'),
)
const resolvedImageMobile = computed(() => {
  const norm = props.imageMobile ? normalizeImageUrl(props.imageMobile) : ''
  return norm || (props.cmsOnly ? '' : '/images/pg-mobile.webp')
})

const currentImageMobile = computed(() => {
  if (hasImageError.value) return props.cmsOnly ? '' : '/images/pg-mobile.webp'
  return resolvedImageMobile.value
})

const currentImageSrc = computed(() => {
  if (hasImageError.value) return props.cmsOnly ? '' : '/images/pg.webp'
  return getOptimizedImageUrl(
    resolvedImage.value,
    1600,
    80,
    props.cmsOnly ? '' : '/images/pg.webp',
  )
})

const currentImageSrcset = computed(() => {
  if (hasImageError.value) {
    return props.cmsOnly ? undefined : '/images/pg-mobile.webp 800w, /images/pg.webp 1920w'
  }
  return getImageSrcset(resolvedImage.value, [768, 1024, 1366, 1600, 1920, 2560])
})

const backdropSrc = computed(() =>
  getOptimizedImageUrl(currentImageMobile.value || resolvedImage.value, 480),
)
const mobileSrcset = computed(() =>
  currentImageMobile.value
    ? getImageSrcset(currentImageMobile.value, [480, 768, 1024]) || currentImageMobile.value
    : undefined,
)

// Preload exactly the LCP candidate set this hero will render.
useHead(() => {
  if (!currentImageSrcset.value) return {}
  const link = mobileSrcset.value
    ? [
        {
          rel: 'preload',
          as: 'image',
          media: '(max-width: 768px)',
          imagesrcset: mobileSrcset.value,
          imagesizes: '100vw',
          fetchpriority: 'high',
          tagPriority: 'critical',
        },
        {
          rel: 'preload',
          as: 'image',
          media: '(min-width: 769px)',
          imagesrcset: currentImageSrcset.value,
          imagesizes: '100vw',
          fetchpriority: 'high',
          tagPriority: 'critical',
        },
      ]
    : [{
        rel: 'preload',
        as: 'image',
        imagesrcset: currentImageSrcset.value,
        imagesizes: '100vw',
        fetchpriority: 'high',
        tagPriority: 'critical',
      }]
  return { link }
})

const resolvedBreadcrumbHome = computed(() => props.breadcrumbHome || t('nav.home', 'Trang chủ'))

function onImgError() {
  if (hasImageError.value) return
  hasImageError.value = true
}
</script>

<style scoped>
.editorial-hero {
  position: relative;
  display: flex;
  min-height: clamp(480px, 65vw, 700px);
  align-items: flex-end;
  overflow: hidden;
  isolation: isolate;
  background: #090909;
}

.editorial-hero-image,
.editorial-hero-shade {
  position: absolute;
  z-index: -1;
  inset: 0;
  width: 100%;
  height: 100%;
}

.editorial-hero-picture { position: absolute; z-index: -1; inset: 0; display: block; overflow: hidden; }
/* Mobile frame fill (Cách 1): blurred copy of the hero image behind the
   full, uncropped image. Only visible where the mobile source applies. */
.editorial-hero-backdrop {
  position: absolute;
  z-index: -1;
  inset: 0;
  display: none;
  width: 100%;
  height: 100%;
  object-fit: cover;
  filter: blur(22px) brightness(0.5);
  transform: scale(1.2);
}
.editorial-hero-picture .editorial-hero-image { position: absolute; }
.editorial-hero-image { object-fit: cover; object-position: center 52%; overflow: hidden; color: transparent; font-size: 0; }
.editorial-hero-shade {
  background: linear-gradient(90deg, rgba(7,7,7,.78), rgba(7,7,7,.24) 75%), linear-gradient(0deg, rgba(7,7,7,.88), transparent 78%);
}

.editorial-hero-copy {
  /* width: min(1320px, 100%);
  margin: 0 auto; */
  padding: 118px clamp(22px, 5.4vw, 78px) 78px;
}

.editorial-eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.editorial-eyebrow > span { width: 30px; height: 1px; background: currentColor; }

.editorial-hero h1 {
  max-width: 900px;
  margin-top: 22px;
  color: var(--color-text);
  font-size: clamp(34px, 5vw, 52px);
  font-weight: 500;
  letter-spacing: -2.4px;
  line-height: 1.07;
  text-wrap: balance;
}

.editorial-hero h1 em {
  display: block;
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.editorial-hero-description {
  max-width: 560px;
  margin-top: 20px;
  color: rgba(245,242,235,.82);
  font-size: 13px;
  line-height: 1.9;
}

.editorial-hero-cta {
  display: inline-flex;
  align-items: center;
  gap: 16px;
  min-height: 48px;
  margin-top: 26px;
  padding: 0 18px;
  background: var(--color-gold);
  color: #100f0d;
  font-size: var(--type-cta);
  font-weight: 600;
  letter-spacing: 0;
  text-decoration: none;
  transition: background-color 200ms ease, gap 200ms ease;
}

.editorial-hero-cta:hover { gap: 21px; background: var(--color-gold-hover); }
.editorial-hero-cta:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 4px; }
.editorial-hero-caption { position: absolute; right: clamp(22px,5.4vw,78px); bottom: 22px; color: rgba(245,242,235,.65); font-size: var(--type-caption); font-weight: 400; letter-spacing: 0; }

.editorial-hero--compact {
  min-height: clamp(440px, 42vw, 640px);
}

.editorial-hero--compact .editorial-hero-image { object-position: center 54%; }

.editorial-hero--compact .editorial-hero-shade {
  background:
    linear-gradient(90deg, rgba(7, 7, 7, .3), rgba(7, 7, 7, .12) 75%),
    linear-gradient(0deg, rgba(7, 7, 7, .7), transparent 58%);
}

.editorial-hero--compact .editorial-hero-copy {
  padding: 110px clamp(22px, 8.5vw, 120px) 62px;
}

.editorial-breadcrumb {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
  color: rgba(255, 255, 255, .86);
  font-size: 12px;
  line-height: 1.5;
}

.editorial-breadcrumb a {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: inherit;
  text-decoration: none;
}

.editorial-breadcrumb a .fa-house {
  font-size: 12px;
}

.editorial-breadcrumb a:hover,
.editorial-breadcrumb a:focus-visible {
  color: var(--color-gold);
}

.editorial-breadcrumb [aria-current="page"] { color: #fff; }

.editorial-hero--compact h1 {
  max-width: 1000px;
  margin-top: 0;
  font-family: var(--font-serif);
  font-size: clamp(48px, 6vw, 82px);
  font-weight: 400;
  letter-spacing: -2.2px;
  line-height: 1.08;
}

@media (max-width: 600px) {
  .editorial-hero { min-height: min(650px, 78svh); }
  .editorial-hero-copy { padding-bottom: 70px; }
  .editorial-hero h1 { font-size: clamp(40px, 10vw, 58px); letter-spacing: -1.8px; }
  .editorial-hero-description { font-size: 12px; }

  .editorial-hero--compact {
    min-height: clamp(380px, 62svh, 520px);
  }

  .editorial-hero--compact .editorial-hero-copy {
    padding: 105px 24px 48px;
  }

  .editorial-hero--compact h1 {
    font-size: clamp(40px, 10vw, 58px);
    letter-spacing: -1.5px;
    text-wrap: balance;
  }

  .editorial-breadcrumb { margin-bottom: 10px; font-size: 12px; }

}

/* Same condition as the mobile <source>: full image (contain) over the
   blurred fill instead of a cropped cover on small screens. */
@media (max-width: 768px), (orientation: landscape) and (max-height: 520px) {
  .editorial-hero-backdrop { display: block; }
  .editorial-hero-image { object-fit: contain; }
}

@media (prefers-reduced-motion: reduce) {
  .editorial-hero-cta { transition: none; }
}
</style>

