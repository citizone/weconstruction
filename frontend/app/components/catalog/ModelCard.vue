<template>
  <article class="model-card">
    <div class="model-image">
      <img :src="model.image" :alt="model.alt" loading="lazy" width="900" height="1100">
      <span>{{ formattedIndex }}</span>
    </div>
    <div class="model-copy">
      <p>{{ model.category }}</p>
      <h3>{{ model.title }}</h3>
      <span>{{ model.detail }}</span>
      <NuxtLink
        :to="{ path: '/consultation', hash: '#consultation-form', query: { model: model.title } }"
        :aria-label="t('house_models_page.aria_discuss', { name: model.title })"
      >
        {{ t('house_models_page.cta_discuss') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { HomeImageItem } from '~/types/content'
import { useI18n } from '~/composables/useI18n'

const props = defineProps<{
  model: HomeImageItem
  index: number
}>()

const { t } = useI18n()

const formattedIndex = computed(() => {
  const num = props.index + 1
  return num < 10 ? `0${num}` : `${num}`
})
</script>

<style scoped>
.model-card {
  display: flex;
  flex-direction: column;
}
.model-image {
  position: relative;
  aspect-ratio: 0.82;
  overflow: hidden;
  background: var(--color-surface);
}
.model-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}
.model-card:hover .model-image img {
  transform: scale(1.03);
}
.model-image span {
  position: absolute;
  top: 14px;
  left: 14px;
  padding: 6px 9px;
  background: rgba(9, 9, 9, 0.78);
  color: var(--color-champagne);
  font-size: 8px;
  letter-spacing: 1px;
}
.model-copy {
  display: flex;
  flex: 1;
  flex-direction: column;
  padding: 20px 2px 0;
}
.model-copy > p {
  color: var(--color-gold);
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1.4px;
}
.model-copy h3 {
  margin-top: 9px;
  color: var(--color-text);
  font-size: 20px;
  font-weight: 500;
}
.model-copy > span {
  flex: 1;
  margin-top: 10px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.8;
}
.model-copy a {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  margin-top: 20px;
  color: var(--color-champagne);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
}
.model-copy a:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 4px;
}
@media (max-width: 650px) {
  .model-image {
    aspect-ratio: 1.1;
  }
}
@media (prefers-reduced-motion: reduce) {
  .model-image img {
    transition: none;
  }
}
</style>
