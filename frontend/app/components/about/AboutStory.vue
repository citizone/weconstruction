<template>
  <section class="about-story" aria-labelledby="about-story-title">
    <div class="about-story-image">
      <img
        :src="getOptimizedImageUrl('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c', 800)"
        :srcset="getImageSrcset('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c', [480, 800, 1100])"
        sizes="(max-width: 768px) 100vw, 600px"
        :alt="t('about_page.story_image_alt')"
        loading="lazy"
        width="1100"
        height="1200"
      >
      <span>{{ t('about_page.story_badge') }}</span>
    </div>
    <div class="about-story-copy">
      <p class="eyebrow"><span></span> {{ t('about_page.story_eyebrow') }}</p>
      <h2 id="about-story-title">
        {{ t('about_page.story_title') }}<br>
        <em>{{ t('about_page.story_title_accent') }}</em>
      </h2>
      <p>{{ t('about_page.story_p1') }}</p>
      <p>{{ t('about_page.story_p2') }}</p>
      <NuxtLink class="text-link" to="/services">
        {{ t('about_page.story_cta') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'

const { t } = useI18n()
</script>

<style scoped>
.about-story {
  display: grid;
  grid-template-columns: minmax(0, 0.95fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(50px, 9vw, 130px);
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(85px, 10vw, 145px) 0;
}

.about-story-image {
  position: relative;
  min-height: 540px;
  overflow: hidden;
  background: var(--color-surface);
}

.about-story-image img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.about-story-image > span {
  position: absolute;
  right: 0;
  bottom: 0;
  padding: 14px 18px;
  background: #141414;
  color: var(--color-champagne);
  font-size: 8px;
  letter-spacing: 1.2px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: var(--color-gold);
}

.about-story-copy h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
  text-wrap: balance;
}

.about-story-copy h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.about-story-copy > p:not(.eyebrow) {
  max-width: 510px;
  margin-top: 19px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.9;
}

.about-story-copy .text-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 26px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
  transition: gap 0.25s ease, color 0.25s ease;
}

.about-story-copy .text-link:hover {
  gap: 9px;
  color: var(--color-champagne);
}

@media (max-width: 760px) {
  .about-story {
    grid-template-columns: 1fr;
    gap: 34px;
  }

  .about-story-image {
    min-height: 420px;
  }
}

@media (max-width: 600px) {
  .about-story-image {
    min-height: 0;
    aspect-ratio: 0.95;
  }
}
</style>
