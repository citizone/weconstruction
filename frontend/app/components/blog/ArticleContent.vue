<template>
  <div class="article-body">
    <p v-if="lead" class="article-lead">{{ lead }}</p>
    <template v-for="(block, index) in blocks" :key="`${block.kind}-${index}`">
      <h2 v-if="block.kind === 'heading'">{{ block.text }}</h2>
      <blockquote v-else-if="block.kind === 'quote'">{{ block.text }}</blockquote>
      <p v-else>{{ block.text }}</p>
    </template>
    <NuxtLink class="text-link article-consult-cta" to="/consultation#consultation-form">
      {{ t('article_detail.consult_cta') }} <span aria-hidden="true">↗</span>
    </NuxtLink>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import type { ContentBlock } from '~/utils/articleContent'

defineProps<{
  lead?: string
  blocks: ContentBlock[]
}>()

const { t } = useI18n()
</script>

<style scoped>
.article-body {
  display: flex;
  flex-direction: column;
  gap: 22px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.95;
}

.article-lead {
  color: var(--color-text);
  font-size: 16px;
  font-weight: 400;
  line-height: 1.8;
  padding-bottom: 8px;
}

.article-body h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(20px, 2.5vw, 26px);
  font-weight: 500;
  line-height: 1.35;
}

.article-body blockquote {
  margin: 10px 0;
  padding: 18px 24px;
  border-left: 2px solid var(--color-gold);
  background: var(--color-surface);
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-style: italic;
  font-size: 15px;
  line-height: 1.8;
}

.article-body p {
  margin: 0;
}

.article-consult-cta {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 25px;
  padding: 14px 22px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  color: var(--color-champagne);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
  width: fit-content;
  transition: border-color 0.25s ease, background-color 0.25s ease, color 0.25s ease;
}

.article-consult-cta:hover {
  border-color: var(--color-gold);
  background: #141414;
  color: var(--color-gold);
}
</style>
