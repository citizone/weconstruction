<template>
  <article class="service-item">
    <div class="service-item-image">
      <img :src="service.image" :alt="service.alt" loading="lazy" width="1100" height="740">
      <span>{{ service.category }}</span>
    </div>
    <div class="service-item-copy">
      <h3>{{ service.title }}</h3>
      <p>{{ service.description }}</p>
      <ul v-if="deliverables && deliverables.length">
        <li v-for="deliverable in deliverables" :key="deliverable">{{ deliverable }}</li>
      </ul>
      <NuxtLink
        class="text-link"
        :to="{ path: '/consultation', hash: '#consultation-form', query: { service: service.title } }"
      >
        {{ t('services_page.cta_discuss') }} <span aria-hidden="true">↗</span>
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
  grid-template-columns: minmax(0, 0.95fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(40px, 8vw, 110px);
  padding: clamp(55px, 7vw, 95px) 0;
  border-top: 1px solid var(--color-border);
}

.service-item-image {
  position: relative;
  aspect-ratio: 1.45;
  overflow: hidden;
  background: var(--color-surface);
}

.service-item-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}

.service-item:hover .service-item-image img {
  transform: scale(1.025);
}

.service-item-image > span {
  position: absolute;
  right: 0;
  bottom: 0;
  padding: 13px 18px;
  background: #141414;
  color: var(--color-champagne);
  font-size: 8px;
  letter-spacing: 1.2px;
}

.service-item-copy h3 {
  color: var(--color-text);
  font-size: clamp(26px, 3.2vw, 42px);
  font-weight: 500;
  letter-spacing: -1px;
}

.service-item-copy > p {
  max-width: 480px;
  margin-top: 16px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.9;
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
    gap: 30px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .service-item-image img {
    transition: none;
  }
}
</style>
