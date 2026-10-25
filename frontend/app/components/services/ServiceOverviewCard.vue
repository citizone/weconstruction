<template>
  <article class="service-item">
    <div class="service-item-heading">
      <span class="service-item-number">{{ service.category }}</span>
      <h3>{{ service.title }}</h3>
    </div>
    <div class="service-item-image">
      <img :src="service.image" :alt="service.alt" loading="lazy" width="1100" height="740">
    </div>
    <div class="service-item-copy">
      <p>{{ service.description }}</p>
      <ul v-if="deliverables && deliverables.length">
        <li v-for="deliverable in deliverables" :key="deliverable">{{ deliverable }}</li>
      </ul>
      <NuxtLink
        class="text-link"
        :to="service.slug ? `/dich-vu/${service.slug}` : { path: '/lien-he', hash: '#consultation-form', query: { service: service.title } }"
      >
        {{ t('services_page.view_details') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>
  </article>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import type { ServiceHighlight } from '~/types/content'

defineProps<{
  service: ServiceHighlight
  deliverables?: string[]
}>()

const { t } = useI18n()
</script>

<style scoped>
.service-item {
  display: grid;
  grid-template-columns: minmax(0, .85fr) minmax(0, 1fr) minmax(0, 1fr);
  align-items: start;
  gap: clamp(24px, 3.2vw, 52px);
  padding: clamp(28px, 4vw, 40px) 0;
  border-top: 1px solid var(--color-border);
}

.service-item:first-child {
  border-top: 0;
}

.service-item-heading {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.service-item-number {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: clamp(30px, 3vw, 42px);
  font-style: italic;
  line-height: 1;
}

.service-item-image {
  position: relative;
  aspect-ratio: 1.5;
  overflow: hidden;
  background: var(--color-surface);
}

.service-item-image img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}

.service-item:hover .service-item-image img {
  transform: scale(1.025);
}

.service-item-heading h3 {
  color: var(--color-text);
  font-size: clamp(20px, 1.5vw, 26px);
  font-weight: 500;
  letter-spacing: -1px;
}

.service-item-copy > p {
  max-width: 520px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.75;
}

.service-item-copy ul {
  max-width: 480px;
  margin: 22px 0 0;
  padding-left: 17px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.85;
}

.service-item-copy li + li {
  margin-top: 6px;
}

.service-item-copy .text-link {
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

.service-item-copy .text-link:hover {
  gap: 9px;
  color: var(--color-champagne);
}

@media (max-width: 760px) {
  .service-item {
    grid-template-columns: 1fr;
    gap: 18px;
  }

  .service-item-heading {
    gap: 10px;
  }

  .service-item-heading h3 {
    font-size: clamp(24px, 6vw, 32px);
  }

  .service-item-image {
    aspect-ratio: 1.55;
  }
}

@media (prefers-reduced-motion: reduce) {
  .service-item-image img {
    transition: none;
  }
}
</style>
