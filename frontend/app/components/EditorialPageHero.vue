<template>
  <section class="editorial-hero" :aria-labelledby="titleId">
    <img
      class="editorial-hero-image"
      :src="getOptimizedImageUrl(image, 1600)"
      :srcset="getImageSrcset(image, [640, 1024, 1600])"
      sizes="100vw"
      :alt="imageAlt"
      fetchpriority="high"
      width="1600"
      height="900"
    >
    <div class="editorial-hero-shade" aria-hidden="true"></div>
    <div class="editorial-hero-copy">
      <p class="editorial-eyebrow"><span></span>{{ eyebrow }}</p>
      <h1 :id="titleId">{{ title }}<em v-if="titleAccent">{{ titleAccent }}</em></h1>
      <p class="editorial-hero-description">{{ description }}</p>
      <NuxtLink v-if="ctaLabel" class="editorial-hero-cta" :to="ctaTo">
        {{ ctaLabel }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>
    <p v-if="caption" class="editorial-hero-caption">{{ caption }}</p>
  </section>
</template>

<script setup lang="ts">
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'
withDefaults(defineProps<{
  eyebrow: string
  title: string
  titleAccent?: string
  description: string
  image: string
  imageAlt: string
  ctaLabel?: string
  ctaTo?: string
  caption?: string
  titleId: string
}>(), {
  titleAccent: '',
  ctaLabel: '',
  ctaTo: '/consultation',
  caption: '',
})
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

.editorial-hero-image { object-fit: cover; object-position: center 52%; }
.editorial-hero-shade {
  background: linear-gradient(90deg, rgba(7,7,7,.78), rgba(7,7,7,.24) 75%), linear-gradient(0deg, rgba(7,7,7,.88), transparent 78%);
}

.editorial-hero-copy {
  width: min(1320px, 100%);
  margin: 0 auto;
  padding: 118px clamp(22px, 5.4vw, 78px) 78px;
}

.editorial-eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.editorial-eyebrow > span { width: 30px; height: 1px; background: currentColor; }

.editorial-hero h1 {
  max-width: 900px;
  margin-top: 22px;
  color: var(--color-text);
  font-size: clamp(46px, 6.6vw, 82px);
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
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 1.2px;
  text-decoration: none;
  transition: background-color 200ms ease, gap 200ms ease;
}

.editorial-hero-cta:hover { gap: 21px; background: var(--color-gold-hover); }
.editorial-hero-cta:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 4px; }
.editorial-hero-caption { position: absolute; right: clamp(22px,5.4vw,78px); bottom: 22px; color: rgba(245,242,235,.65); font-size: 8px; letter-spacing: 1.3px; }

@media (max-width: 600px) {
  .editorial-hero { min-height: min(650px, 78svh); }
  .editorial-hero-copy { padding-bottom: 70px; }
  .editorial-hero h1 { font-size: clamp(40px, 10vw, 58px); letter-spacing: -1.8px; }
  .editorial-hero-description { font-size: 12px; }
}

@media (prefers-reduced-motion: reduce) {
  .editorial-hero-cta { transition: none; }
}
</style>
