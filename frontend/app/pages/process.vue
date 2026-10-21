<template>
  <main class="process-page">
    <EditorialPageHero
      title-id="process-title"
      eyebrow="HOW WE WORK"
      title="Từ ý tưởng"
      title-accent="đến không gian sống"
      description="Các giai đoạn được trao đổi theo nhu cầu và phạm vi công việc thực tế của từng công trình."
      image="https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=1800&q=85"
      image-alt="Công trình nhà ở trong quá trình thi công"
      cta-label="BẮT ĐẦU TỪ NHU CẦU CỦA BẠN"
      cta-to="/consultation#consultation-form"
      caption="OUR APPROACH · WE CONSTRUCTION"
    />

    <section class="process-content">
      <div class="process-heading">
        <p class="eyebrow"><span></span> PROJECT JOURNEY</p>
        <h2>Mỗi bước đi<br><em>đều có định hướng</em></h2>
        <p>Trình tự triển khai có thể được điều chỉnh theo loại công trình, phạm vi dịch vụ và hồ sơ thực tế.</p>
      </div>
      <ol class="process-timeline">
        <li v-for="(step, index) in processDetails" :key="step.title">
          <span class="process-number">0{{ index + 1 }}</span>
          <div>
            <h3>{{ step.title }}</h3>
            <p>{{ step.description }}</p>
          </div>
        </li>
      </ol>
    </section>

    <section class="process-end">
      <p>Đang cân nhắc một công trình?</p>
      <NuxtLink class="text-link" to="/consultation#consultation-form">TRAO ĐỔI VỚI WE CONSTRUCTION <span aria-hidden="true">↗</span></NuxtLink>
    </section>
  </main>
</template>

<script setup lang="ts">
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import pageData from '~/data/pageContent.json'
import type { ProcessDetail } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'

const processDetails = pageData.processDetails as ProcessDetail[]

const { siteUrl } = useNavigation()
const title = 'Quy trình thiết kế và thi công | WE Construction'
const description = 'Tìm hiểu các giai đoạn trao đổi, thiết kế và thi công công trình cùng WE Construction.'
useHead({
  title,
  meta: [{ name: 'description', content: description }, { property: 'og:title', content: title }, { property: 'og:description', content: description }],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/process` }],
})
</script>

<style scoped>
.process-page { --page-gutter: clamp(22px,5.4vw,78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.process-content { display: grid; grid-template-columns: minmax(240px,.72fr) minmax(0,1.28fr); gap: clamp(45px,9vw,125px); width: min(1280px,calc(100% - var(--page-gutter)*2)); margin: 0 auto; padding: clamp(85px,10vw,140px) 0; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.process-heading h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(36px,4.4vw,58px); font-weight: 500; letter-spacing: -1.8px; line-height: 1.13; }
.process-heading h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.process-heading > p:last-child { max-width: 390px; margin-top: 19px; color: var(--color-muted); font-size: 12px; line-height: 1.9; }
.process-timeline { list-style: none; border-top: 1px solid var(--color-border); }
.process-timeline li { display: grid; grid-template-columns: 62px minmax(0,1fr); gap: 20px; padding: 24px 0; border-bottom: 1px solid var(--color-border); }
.process-number { color: var(--color-gold); font-family: var(--font-serif); font-size: 27px; }
.process-timeline h3 { color: var(--color-text); font-size: 16px; font-weight: 500; }
.process-timeline p { max-width: 560px; margin-top: 9px; color: var(--color-muted); font-size: 12px; line-height: 1.8; }
.process-end { display: flex; justify-content: space-between; align-items: center; gap: 24px; padding: 35px max(var(--page-gutter),calc((100vw - 1280px)/2)); border-top: 1px solid var(--color-border); background: #141414; }
.process-end > p { color: var(--color-text); font-size: 16px; }
@media(max-width:760px) { .process-content { grid-template-columns: 1fr; gap: 35px; } }
@media(max-width:600px) { .process-timeline li { grid-template-columns: 45px minmax(0,1fr); gap: 12px; padding: 19px 0; } .process-end { align-items: flex-start; flex-direction: column; } }
</style>
