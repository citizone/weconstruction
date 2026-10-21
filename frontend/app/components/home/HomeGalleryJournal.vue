<template>
  <section id="journal" class="section journal-section" aria-labelledby="journal-title">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> GÓC CHIA SẺ WECONS</p>
        <h2 id="journal-title">Kiến thức & kinh nghiệm</h2>
      </div>
      <a class="text-link" href="/bai-viet">XEM TẤT CẢ BÀI VIẾT <span aria-hidden="true">↗</span></a>
    </div>
    <div class="journal-grid">
      <article v-for="article in articles" :key="article.title" class="journal-card">
        <a class="journal-image" href="/bai-viet">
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
        </a>
        <div class="journal-meta"><span>{{ article.category }}</span><span>GÓC KIẾN TRÚC</span></div>
        <h3><a href="/bai-viet">{{ article.title }}</a></h3>
        <p>{{ article.detail }}</p>
        <a class="read-link" href="/bai-viet">ĐỌC BÀI VIẾT <span aria-hidden="true">→</span></a>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { articles } from '~/data/homeContent'
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'
</script>
