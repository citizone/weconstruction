<template>
  <article class="article-card">
    <NuxtLink
      class="article-image"
      :to="`/blog/${post.slug}`"
      :aria-label="t('blog_page.read_article_aria', { title: post.title })"
    >
      <img
        v-if="post.image"
        :src="post.image"
        :alt="post.title"
        loading="lazy"
        width="900"
        height="620"
      >
      <span aria-hidden="true">↗</span>
    </NuxtLink>
    <div class="article-card-copy">
      <p class="article-meta">
        <span>{{ post.category || t('blog_page.default_category') }}</span>
        <time v-if="post.date" :datetime="post.date">{{ formatDate(post.date) }}</time>
      </p>
      <h3>
        <NuxtLink :to="`/blog/${post.slug}`">{{ post.title }}</NuxtLink>
      </h3>
      <p>{{ post.excerpt }}</p>
      <NuxtLink class="text-link" :to="`/blog/${post.slug}`">
        {{ t('blog_page.read_article') }} <span aria-hidden="true">↗</span>
      </NuxtLink>
    </div>
  </article>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import { formatDate } from '~/utils/formatters'
import type { ArticleSummary } from './BlogFeaturedCard.vue'

defineProps<{
  post: ArticleSummary
}>()

const { t } = useI18n()
</script>

<style scoped>
.article-card {
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.article-image {
  position: relative;
  display: block;
  overflow: hidden;
  background: var(--color-surface);
  aspect-ratio: 1.42;
}

.article-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}

.article-image:hover img {
  transform: scale(1.025);
}

.article-image > span {
  position: absolute;
  right: 11px;
  bottom: 11px;
  display: grid;
  width: 32px;
  height: 32px;
  place-items: center;
  background: var(--color-gold);
  color: #090909;
  font-size: 15px;
  transition: background 0.25s ease, transform 0.25s ease;
}

.article-image:hover > span {
  background: var(--color-champagne);
  transform: translateY(-2px);
}

.article-card-copy {
  padding-top: 16px;
  display: flex;
  flex-direction: column;
  flex-grow: 1;
}

.article-card h3 {
  margin-top: 12px;
  font-size: 17px;
  font-weight: 500;
  line-height: 1.5;
}

.article-card h3 a {
  color: var(--color-text);
  text-decoration: none;
  transition: color 0.25s ease;
}

.article-card h3 a:hover {
  color: var(--color-gold);
}

.article-card-copy > p:not(.article-meta) {
  min-height: 48px;
  margin-top: 8px;
  color: var(--color-muted);
  font-size: 10px;
  line-height: 1.8;
}

.article-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 10px 18px;
  color: var(--color-gold);
  font-size: 7px;
  font-weight: 600;
  letter-spacing: 1.15px;
}

.article-meta time {
  color: var(--color-subtle);
}

.article-card .text-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: 16px;
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1px;
  color: var(--color-gold);
  text-decoration: none;
  transition: gap 0.25s ease, color 0.25s ease;
}

.article-card .text-link:hover {
  gap: 8px;
  color: var(--color-champagne);
}

@media (max-width: 600px) {
  .article-image {
    aspect-ratio: 1.4;
  }

  .article-card-copy > p:not(.article-meta) {
    min-height: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .article-image img {
    transition: none;
  }
}
</style>
