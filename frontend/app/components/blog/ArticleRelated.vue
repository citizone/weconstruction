<template>
  <aside v-if="posts.length" class="related-articles">
    <p class="eyebrow"><span></span> {{ t('article_detail.related_eyebrow') }}</p>
    <article v-for="related in posts" :key="related.id">
      <NuxtLink :to="`/bai-viet/${related.slug}`">
        {{ related.title }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </article>
    <NuxtLink class="back-to-blog" to="/bai-viet">
      {{ t('article_detail.all_articles') }}
    </NuxtLink>
  </aside>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'

export interface RelatedArticle {
  id: number | string
  slug: string
  title: string
}

defineProps<{
  posts: RelatedArticle[]
}>()

const { t } = useI18n()
</script>

<style scoped>
.related-articles {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding-left: clamp(20px, 3.5vw, 40px);
  border-left: 1px solid var(--color-border);
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1.5px;
}

.eyebrow > span {
  width: 24px;
  height: 1px;
  background: currentColor;
}

.related-articles article {
  padding-bottom: 14px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.related-articles article:last-of-type {
  border-bottom: none;
}

.related-articles a {
  display: inline-flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  color: var(--color-text);
  font-size: 13px;
  line-height: 1.6;
  text-decoration: none;
  transition: color 0.25s ease;
}

.related-articles a:hover {
  color: var(--color-gold);
}

.related-articles a > span {
  color: var(--color-gold);
  font-size: 12px;
  margin-left: 8px;
  flex-shrink: 0;
}

.back-to-blog {
  display: inline-block;
  margin-top: 10px;
  color: var(--color-champagne);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.2px;
  text-decoration: none;
  transition: color 0.25s ease, transform 0.25s ease;
}

.back-to-blog:hover {
  color: var(--color-gold);
  transform: translateX(-3px);
}

@media (max-width: 900px) {
  .related-articles {
    padding-left: 0;
    border-left: none;
    border-top: 1px solid var(--color-border);
    padding-top: 30px;
    margin-top: 20px;
  }
}
</style>
