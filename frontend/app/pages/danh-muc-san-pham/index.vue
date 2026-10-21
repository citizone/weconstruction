<template>
  <main class="house-models-page">
    <EditorialPageHero
      title-id="models-title"
      eyebrow="HOUSE MODELS"
      title="Tìm cảm hứng"
      title-accent="cho không gian sống"
      description="Khám phá một vài hướng kiến trúc và hình dung ban đầu cho ngôi nhà phù hợp với lối sống của bạn."
      image="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1800&q=85"
      image-alt="Nhà ở đương đại với mặt tiền nhiều lớp và cây xanh"
      cta-label="TRAO ĐỔI VỀ NGÔI NHÀ CỦA BẠN"
      cta-to="/consultation#consultation-form"
      caption="GỢI Ý PHONG CÁCH · THAM KHẢO Ý TƯỞNG"
    />

    <section class="models-content" aria-labelledby="models-heading">
      <div class="models-heading">
        <div>
          <p class="eyebrow"><span></span> FIND YOUR DIRECTION</p>
          <h2 id="models-heading">Những phong cách<br><em>để bắt đầu hình dung</em></h2>
        </div>
        <p>Đây là các hướng tham khảo để mở đầu cuộc trao đổi, không phải hồ sơ mẫu nhà có thông số kỹ thuật hoặc đơn giá cố định.</p>
      </div>
      <div class="models-grid">
        <article v-for="(model, index) in collections" :key="model.title" class="model-card">
          <div class="model-image">
            <img :src="model.image" :alt="model.alt" loading="lazy" width="900" height="1100">
            <span>0{{ index + 1 }}</span>
          </div>
          <div class="model-copy">
            <p>{{ model.category }}</p>
            <h3>{{ model.title }}</h3>
            <span>{{ model.detail }}</span>
            <NuxtLink :to="{ path: '/consultation', hash: '#consultation-form', query: { model: model.title } }" :aria-label="`Trao đổi về phong cách ${model.title}`">
              TRAO ĐỔI VỀ PHONG CÁCH <span aria-hidden="true">↗</span>
            </NuxtLink>
          </div>
        </article>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import homeData from '~/data/homeContent.json'
import type { HomeImageItem } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'

definePageMeta({ alias: ['/house-models'] })

const collections = homeData.collections as HomeImageItem[]

const { siteUrl } = useNavigation()
const title = 'Mẫu nhà và cảm hứng kiến trúc | WE Construction'
const description = 'Tham khảo các phong cách nhà ở và định hướng kiến trúc để bắt đầu lên ý tưởng cho công trình.'
useHead({
  title,
  meta: [{ name: 'description', content: description }, { property: 'og:title', content: title }, { property: 'og:description', content: description }],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/house-models` }],
})
</script>

<style scoped>
.house-models-page { --page-gutter: clamp(22px, 5.4vw, 78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.models-content { width: min(1280px, calc(100% - var(--page-gutter) * 2)); margin: 0 auto; padding: clamp(82px, 9vw, 125px) 0; }
.models-heading { display: flex; justify-content: space-between; align-items: end; gap: 40px; margin-bottom: 45px; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.models-heading h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(36px, 4.4vw, 58px); font-weight: 500; letter-spacing: -1.8px; line-height: 1.13; }
.models-heading h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.models-heading > p { max-width: 390px; color: var(--color-muted); font-size: 12px; line-height: 1.9; }
.models-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.model-card { min-width: 0; }
.model-image { position: relative; aspect-ratio: .78; overflow: hidden; background: var(--color-surface); }
.model-image img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s cubic-bezier(.22,1,.36,1); }
.model-card:hover .model-image img { transform: scale(1.025); }
.model-image::after { position: absolute; inset: 35% 0 0; background: linear-gradient(0deg,rgba(7,7,7,.48),transparent); content: ''; }
.model-image > span { position: absolute; z-index: 1; top: 13px; left: 13px; padding: 6px 8px; background: rgba(9,9,9,.75); color: var(--color-champagne); font-size: 8px; letter-spacing: 1px; }
.model-copy { padding: 16px 0 0; }
.model-copy > p { color: var(--color-gold); font-size: 7px; font-weight: 600; letter-spacing: 1.2px; }
.model-copy h3 { margin-top: 8px; color: var(--color-text); font-size: 17px; font-weight: 500; }
.model-copy > span { display: block; margin-top: 7px; color: var(--color-muted); font-size: 10px; }
.model-copy > a { display: inline-flex; align-items: center; gap: 10px; margin-top: 17px; padding-bottom: 6px; border-bottom: 1px solid var(--color-border); color: var(--color-champagne); font-size: 7px; font-weight: 600; letter-spacing: 1px; text-decoration: none; }
.model-copy > a:focus-visible { outline: 2px solid var(--color-champagne); outline-offset: 4px; }
@media (max-width: 900px) { .models-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 30px; } }
@media (max-width: 600px) { .models-heading { align-items: flex-start; flex-direction: column; gap: 18px; } .models-grid { gap: 25px 12px; } .model-image { aspect-ratio: .74; } .model-copy h3 { font-size: 15px; } .model-copy > a { font-size: 6px; } }
@media (prefers-reduced-motion: reduce) { .model-image img { transition: none; } }
</style>
