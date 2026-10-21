<template>
  <main class="services-page">
    <EditorialPageHero
      title-id="services-title"
      eyebrow="DESIGN & BUILD"
      title="Giải pháp kiến trúc"
      title-accent="cho hành trình xây nhà"
      description="Từ định hướng thiết kế đến thi công và hoàn thiện, các dịch vụ được kết nối theo nhu cầu và phạm vi công trình của bạn."
      image="https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1800&q=85"
      image-alt="Không gian nhà ở hiện đại với ánh sáng tự nhiên"
      cta-label="TRAO ĐỔI VỀ NHU CẦU"
      cta-to="/consultation#consultation-form"
      caption="ARCHITECTURE · CONSTRUCTION · LIVING"
    />

    <section class="services-overview" aria-labelledby="services-overview-title">
      <div class="services-intro">
        <p class="eyebrow"><span></span> OUR SERVICES</p>
        <h2 id="services-overview-title">Một hành trình.<br><em>Những bước đi rõ ràng.</em></h2>
        <p>Cùng tìm hiểu hạng mục phù hợp với công trình, mục tiêu sử dụng và định hướng đầu tư của bạn.</p>
      </div>
      <div class="service-list">
        <article v-for="service in serviceHighlights" :key="service.title" class="service-item">
          <div class="service-item-image">
            <img :src="service.image" :alt="service.alt" loading="lazy" width="1100" height="740">
            <span>{{ service.category }}</span>
          </div>
          <div class="service-item-copy">
            <h3>{{ service.title }}</h3>
            <p>{{ service.description }}</p>
            <ul>
              <li v-for="deliverable in serviceDeliverables[service.title]" :key="deliverable">{{ deliverable }}</li>
            </ul>
            <NuxtLink class="text-link" :to="{ path: '/consultation', hash: '#consultation-form', query: { service: service.title } }">
              TRAO ĐỔI VỀ DỊCH VỤ <span aria-hidden="true">↗</span>
            </NuxtLink>
          </div>
        </article>
      </div>
    </section>

    <section class="services-note">
      <p>Phạm vi công việc và hồ sơ bàn giao sẽ được trao đổi, xác định theo nhu cầu cụ thể của từng công trình.</p>
      <NuxtLink class="button-gold" to="/consultation#consultation-form">ĐĂNG KÝ TƯ VẤN <span aria-hidden="true">↗</span></NuxtLink>
    </section>
  </main>
</template>

<script setup lang="ts">
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import pageData from '~/data/pageContent.json'
import type { ServiceHighlight } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'

definePageMeta({ alias: ['/services'] })

const serviceHighlights = pageData.serviceHighlights as ServiceHighlight[]

const serviceDeliverables: Record<string, string[]> = {
  'Thiết kế kiến trúc': ['Định hướng ý tưởng và phong cách', 'Bố trí mặt bằng công năng', 'Phối cảnh kiến trúc theo phạm vi thống nhất'],
  'Thi công phần thô': ['Trao đổi phạm vi hạng mục kết cấu', 'Tổ chức thi công theo hồ sơ được duyệt', 'Theo dõi tiến độ và các mốc nghiệm thu'],
  'Xây nhà trọn gói': ['Kết nối thiết kế và thi công', 'Thống nhất phạm vi vật liệu, hoàn thiện', 'Theo dõi công việc đến giai đoạn bàn giao'],
}

const { siteUrl } = useNavigation()
const title = 'Dịch vụ thiết kế và thi công | WE Construction'
const description = 'Khám phá dịch vụ thiết kế kiến trúc, thi công phần thô và xây nhà trọn gói của WE Construction.'
useHead({
  title,
  meta: [{ name: 'description', content: description }, { property: 'og:title', content: title }, { property: 'og:description', content: description }],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/services` }],
})
</script>

<style scoped>
.services-page { --page-gutter: clamp(22px, 5.4vw, 78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.services-overview { display: grid; grid-template-columns: minmax(240px, .72fr) minmax(0, 1.28fr); gap: clamp(45px, 8vw, 110px); width: min(1280px, calc(100% - var(--page-gutter) * 2)); margin: 0 auto; padding: clamp(82px, 9vw, 125px) 0; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: currentColor; }
.services-intro h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(34px, 4vw, 52px); font-weight: 500; letter-spacing: -1.7px; line-height: 1.14; }
.services-intro h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.services-intro > p:last-child { max-width: 390px; margin-top: 19px; color: var(--color-muted); font-size: 13px; line-height: 1.9; }
.service-list { display: grid; gap: 44px; }
.service-item { display: grid; grid-template-columns: minmax(180px, .82fr) minmax(0, 1fr); gap: 26px; padding-bottom: 34px; border-bottom: 1px solid var(--color-border); }
.service-item-image { position: relative; min-height: 260px; overflow: hidden; background: var(--color-surface); }
.service-item-image img { width: 100%; height: 100%; position: absolute; inset: 0; object-fit: cover; transition: transform .5s cubic-bezier(.22,1,.36,1); }
.service-item:hover .service-item-image img { transform: scale(1.025); }
.service-item-image > span { position: absolute; bottom: 12px; left: 12px; padding: 7px 9px; background: rgba(9,9,9,.78); color: var(--color-champagne); font-size: 7px; letter-spacing: 1.1px; }
.service-item-copy { align-self: center; }
.service-item-copy h3 { color: var(--color-text); font-size: 21px; font-weight: 500; }
.service-item-copy > p { margin-top: 10px; color: var(--color-muted); font-size: 12px; line-height: 1.8; }
.service-item-copy ul { display: grid; gap: 8px; margin: 18px 0 20px; padding: 0; list-style: none; }
.service-item-copy li { position: relative; padding-left: 15px; color: #cbc7be; font-size: 10px; line-height: 1.6; }
.service-item-copy li::before { position: absolute; top: 7px; left: 0; width: 5px; height: 1px; background: var(--color-gold); content: ''; }
.service-item-copy .text-link { font-size: 8px; }
.services-note { display: flex; justify-content: space-between; align-items: center; gap: 30px; padding: 55px max(var(--page-gutter), calc((100vw - 1280px) / 2)); border-top: 1px solid var(--color-border); background: #141414; }
.services-note p { max-width: 620px; color: var(--color-muted); font-size: 13px; line-height: 1.8; }
.services-note .button-gold { display: inline-flex; min-height: 48px; align-items: center; gap: 18px; padding: 0 20px; color: #100f0d; font-size: 9px; font-weight: 600; letter-spacing: 1.2px; text-decoration: none; white-space: nowrap; }
@media (max-width: 900px) { .services-overview { grid-template-columns: 1fr; gap: 36px; } .services-intro > p:last-child { max-width: 550px; } }
@media (max-width: 600px) { .service-item { grid-template-columns: 1fr; gap: 20px; } .service-item-image { min-height: 0; aspect-ratio: 1.25; } .service-item-copy h3 { font-size: 19px; } .services-note { align-items: flex-start; flex-direction: column; } }
@media (prefers-reduced-motion: reduce) { .service-item-image img { transition: none; } }
</style>
