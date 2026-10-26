<template>
  <section id="journal" class="section journal-section" aria-labelledby="journal-title">
    <SectionHeading
      :eyebrow="t('home.journal.eyebrow')"
      :title="t('home.journal.title')"
      heading-id="journal-title"
      link-href="/tin-tuc"
      :link-text="t('home.journal.view_all')"
    />
    <div class="journal-grid">
      <article v-for="article in articles" :key="article.title" class="journal-card">
        <NuxtLink class="journal-image" to="/tin-tuc">
          <img
            :src="getOptimizedImageUrl(article.image, 600)"
            :srcset="getImageSrcset(article.image, [360, 600, 900])"
            sizes="(max-width: 768px) 100vw, 400px"
            :alt="article.alt"
            loading="lazy"
            width="900"
            height="620"
          >
          <span aria-hidden="true">↗</span>
        </NuxtLink>
        <div class="journal-meta"><span>{{ article.category }}</span><span>WECONS JOURNAL</span></div>
        <h3><NuxtLink to="/tin-tuc">{{ article.title }}</NuxtLink></h3>
        <p>{{ article.detail }}</p>
        <NuxtLink class="read-link" to="/tin-tuc">{{ t('home.journal.read_article') }} <span aria-hidden="true">→</span></NuxtLink>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import homeData from '~/data/homeContent.json'
import type { HomeImageItem } from '~/types/content'
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'
import { useI18n } from '~/composables/useI18n'
import SectionHeading from '~/components/common/SectionHeading.vue'

const { t } = useI18n()
const articles = homeData.articles as HomeImageItem[]
</script>
