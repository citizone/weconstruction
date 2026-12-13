<template>
  <section class="product-hero">
    <div class="content-shell">
      <AppBreadcrumb :items="breadcrumbItems" class="hero-breadcrumb-mobile" />
      <div class="hero-grid">
        <div class="hero-copy">
          <AppBreadcrumb :items="breadcrumbItems" class="hero-breadcrumb-desktop" />
          <h1>{{ model.title }}</h1>
          <div v-if="heroFacts.length" class="hero-facts">
            <div v-for="fact in heroFacts" :key="fact.label" class="hero-fact">
              <span>{{ fact.label }}</span>
              <strong>{{ fact.value }}</strong>
            </div>
          </div>
          <dl v-if="infoRows && infoRows.length" class="hero-info-table">
            <div v-for="row in infoRows" :key="row.label" class="hero-info-row">
              <dt>{{ row.label }}</dt>
              <dd>{{ row.value }}</dd>
            </div>
          </dl>
          <NuxtLink class="text-link" :to="consultationLink">
            {{ t('product_detail.cta_consult_estimate') }} <span aria-hidden="true">›</span>
          </NuxtLink>
        </div>
        <figure class="model-hero-visual">
          <img v-if="model.image || props.cmsOnly !== true" :src="getOptimizedImageUrl(model.image, 1366)" :srcset="getImageSrcset(model.image, [768, 1024, 1366, 1600, 1920])" sizes="(max-width: 1199px) 100vw, 1200px" :alt="model.imageAlt" width="1200" height="820" fetchpriority="high" decoding="async"
            @error="onResponsiveImageError($event, model.image)">
        </figure>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import AppBreadcrumb from '~/components/common/AppBreadcrumb.vue'
import { getImageSrcset, getOptimizedImageUrl, getThumbnailVariantUrl, onResponsiveImageError } from '~/utils/imageHelper'
import type { DetailModel } from '~/utils/catalogHelper'
import { useI18n } from '~/composables/useI18n'

const props = withDefaults(defineProps<{
  model: DetailModel
  breadcrumbItems: Array<{ label: string; to?: string }>
  heroFacts: Array<{ label: string; value: string }>
  infoRows?: Array<{ label: string; value: string }>
  consultationLink: { path: string; hash?: string; query?: Record<string, string> }
  cmsOnly?: boolean
}>(), {
  cmsOnly: false,
})

const { t } = useI18n()

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (!image) return
  // Never hide a failed image (the old cms-only guard did, leaving empty
  // frames). Retry with the surviving 150x150 thumbnail of the same
  // upload, then the standard placeholder.
  if (!image.dataset.thumbTried) {
    image.dataset.thumbTried = 'true'
    const thumb = getThumbnailVariantUrl(image.src)
    if (thumb && thumb !== image.src) {
      image.src = thumb
      return
    }
  }
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.hidden = false
  image.src = '/images/pg.webp'
}
</script>

<style scoped>
.product-hero {
  padding: clamp(112px, 8vw, 140px) 0 clamp(56px, 7vw, 92px);
}

.content-shell {
  width: min(1515px, calc(100% - var(--page-gutter, 24px) * 2));
  margin: 0 auto;
}

/* breadcrumb mobile: hiện trước grid (trên ảnh) */
.hero-breadcrumb-mobile {
  display: none;
}

.hero-breadcrumb-desktop {
  display: block;
}

.product-hero :deep(.app-breadcrumb) {
  margin-bottom: clamp(20px, 3vw, 36px);
}

.product-hero :deep(.app-breadcrumb .breadcrumb-list) {
  font-size: 18px;
  text-transform: none;
}

/* desktop: image trái, copy phải */
.hero-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr);
  align-items: center;
  gap: clamp(34px, 6vw, 78px);
}

.hero-copy h1 {
  font-family: var(--font-serif);
  font-size: clamp(36px, 3.4vw, 56px);
  font-weight: 400;
  line-height: 1.14;
}

.hero-facts {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin: 28px 0 24px;
}

.hero-fact {
  min-width: 0;
  min-height: 88px;
  padding: 14px 12px;
  border: 1px solid rgba(245, 242, 235, .16);
  background: rgba(255, 255, 255, .025);
}

.hero-fact span {
  display: block;
  font-size: 12px;
  letter-spacing: 1.4px;
  text-transform: uppercase;
  color: var(--color-gold);
  margin-bottom: 6px;
}

.hero-fact strong {
  font-size: 15px;
  font-weight: 500;
  color: #fff;
  word-break: break-word;
}

.hero-info-table {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0;
  margin: 20px 0 28px;
  padding: 0;
}

.hero-info-row {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 8px;
  padding: 9px 0;
  border-bottom: 1px solid rgba(245, 242, 235, .08);
}

.hero-info-row dt {
  color: var(--color-gold);
  font-size: 12px;
  letter-spacing: .5px;
  flex-shrink: 0;
  min-width: 100px;
}

.hero-info-row dd {
  margin: 0;
  font-size: 13px;
  font-weight: 500;
  text-align: right;
  color: rgba(245, 242, 235, .9);
}

.text-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-gold);
  text-decoration: none;
  font-size: 16px;
  transition: opacity .2s;
}

.text-link:hover {
  opacity: .8;
}

/* figure: overflow hidden để tránh vỡ góc */
.model-hero-visual {
  position: relative;
  overflow: hidden;
  border-radius: 4px;
  margin: 0;
}

.model-hero-visual img {
  display: block;
  width: 100%;
  height: auto;
  object-fit: contain;
  object-position: center;
  vertical-align: top;
}

@media (max-width: 900px) {

  /* mobile: image lên trước, copy xuống dưới */
  .hero-grid {
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .model-hero-visual {
    order: -1;
    width: 100%;
  }

  .hero-breadcrumb-mobile {
    display: block;
  }

  .hero-breadcrumb-desktop {
    display: none;
  }

  .hero-facts {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .hero-info-row {
    padding: 8px 0;
  }
}

@media (max-width: 480px) {
  .hero-facts {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
