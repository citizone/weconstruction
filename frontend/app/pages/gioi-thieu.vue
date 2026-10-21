<template>
  <main class="editorial-page">
    <EditorialPageHero
      title-id="about-title"
      eyebrow="ABOUT WECONS JSC"
      title="Thiết kế có chiều sâu"
      title-accent="thi công bằng trách nhiệm"
      description="CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561 - thành lập từ năm 2007) đồng hành cùng gia chủ kiến tạo không gian sống đỉnh cao — từ định hướng kiến trúc đến thi công xây dựng trọn gói."
      image="/images/pg.webp"
      image-alt="Biệt thự đương đại với mặt kính rộng và ánh sáng kiến trúc ấm"
      cta-label="BẮT ĐẦU TRAO ĐỔI"
      cta-to="/consultation#consultation-form"
      caption="WECONS JSC · ARCHITECTURE · BUILD · LIVING"
    />

    <section class="about-story" aria-labelledby="about-story-title">
      <div class="about-story-image">
        <img
          :src="getOptimizedImageUrl('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c', 800)"
          :srcset="getImageSrcset('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c', [480, 800, 1100])"
          sizes="(max-width: 768px) 100vw, 600px"
          alt="Không gian nhà ở đương đại kết nối với cảnh quan xanh"
          loading="lazy"
          width="1100"
          height="1200"
        >
        <span>01 <i>/</i> KHÔNG GIAN SỐNG</span>
      </div>
      <div class="about-story-copy">
        <p class="eyebrow"><span></span> OUR APPROACH</p>
        <h2>Kiến trúc bắt đầu<br><em>từ cách bạn sống</em></h2>
        <p>Chúng tôi tin rằng một ngôi nhà phù hợp không bắt đầu từ một hình thức có sẵn, mà từ việc hiểu cách gia chủ muốn sử dụng và cảm nhận không gian.</p>
        <p>Từ trao đổi ban đầu đến phương án thiết kế và thi công, mỗi quyết định cần gắn với nhu cầu thực tế, điều kiện công trình và phạm vi được thống nhất.</p>
        <NuxtLink class="text-link" to="/services">TÌM HIỂU DỊCH VỤ <span aria-hidden="true">↗</span></NuxtLink>
      </div>
    </section>

    <section class="about-values" aria-labelledby="about-values-title">
      <div class="section-heading">
        <div>
          <p class="eyebrow"><span></span> OUR VALUES</p>
          <h2 id="about-values-title">Nguyên tắc trong<br><em>từng lựa chọn</em></h2>
        </div>
        <p class="section-intro">Một cách tiếp cận rõ ràng giúp kết nối ý tưởng, công năng và quá trình triển khai.</p>
      </div>
      <ol class="about-value-list">
        <li v-for="value in companyValues" :key="value.number">
          <span>{{ value.number }}</span>
          <h3>{{ value.title }}</h3>
          <p>{{ value.description }}</p>
        </li>
      </ol>
    </section>

    <section class="about-cta">
      <div>
        <p class="eyebrow"><span></span> YOUR NEXT CHAPTER</p>
        <h2>Mỗi công trình bắt đầu<br><em>từ một cuộc trò chuyện</em></h2>
      </div>
      <NuxtLink class="button-gold" to="/consultation#consultation-form">NHẬN TƯ VẤN <span aria-hidden="true">↗</span></NuxtLink>
    </section>
  </main>
</template>

<script setup lang="ts">
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import pageData from '~/data/pageContent.json'
import type { CompanyValue } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'

const companyValues = pageData.companyValues as CompanyValue[]

definePageMeta({ alias: ['/about'] })

const { siteUrl } = useNavigation()
const title = 'Giới thiệu WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS'
const description = 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561) - Hơn 17 năm kinh nghiệm thiết kế kiến trúc và thi công xây dựng trọn gói uy tín hàng đầu.'

useHead({
  title,
  meta: [
    { name: 'description', content: description },
    { property: 'og:title', content: title },
    { property: 'og:description', content: description },
  ],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/gioi-thieu` }],
})
</script>

<style scoped>
.editorial-page { --page-gutter: clamp(22px, 5.4vw, 78px); overflow: clip; background: var(--color-bg); color: var(--color-text); }
.about-story { display: grid; grid-template-columns: minmax(0, .95fr) minmax(0, 1fr); align-items: center; gap: clamp(50px, 9vw, 130px); width: min(1280px, calc(100% - var(--page-gutter) * 2)); margin: 0 auto; padding: clamp(85px, 10vw, 145px) 0; }
.about-story-image { position: relative; min-height: 540px; overflow: hidden; background: var(--color-surface); }
.about-story-image img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.about-story-image > span { position: absolute; right: 0; bottom: 0; padding: 14px 18px; background: #141414; color: var(--color-champagne); font-size: 8px; letter-spacing: 1.2px; }
.about-story-image i { padding: 0 7px; color: var(--color-subtle); font-style: normal; }
.eyebrow { display: flex; align-items: center; gap: 12px; color: var(--color-gold); font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.eyebrow > span { width: 30px; height: 1px; background: var(--color-gold); }
.about-story-copy h2, .section-heading h2, .about-cta h2 { margin-top: 18px; color: var(--color-text); font-size: clamp(36px, 4.4vw, 58px); font-weight: 500; letter-spacing: -1.8px; line-height: 1.13; text-wrap: balance; }
.about-story-copy h2 em, .section-heading h2 em, .about-cta h2 em { color: var(--color-champagne); font-family: var(--font-serif); font-weight: 400; }
.about-story-copy > p:not(.eyebrow) { max-width: 510px; margin-top: 19px; color: var(--color-muted); font-size: 13px; line-height: 1.9; }
.about-story-copy .text-link { margin-top: 26px; }
.about-values { width: min(1280px, calc(100% - var(--page-gutter) * 2)); margin: 0 auto; padding: 70px 0 120px; }
.section-heading { display: flex; justify-content: space-between; align-items: end; gap: 40px; margin-bottom: 48px; }
.section-intro { max-width: 410px; color: var(--color-muted); font-size: 13px; line-height: 1.9; }
.about-value-list { display: grid; grid-template-columns: repeat(3, 1fr); list-style: none; border-top: 1px solid var(--color-border); }
.about-value-list li { min-height: 210px; padding: 22px 25px 18px 0; border-bottom: 1px solid var(--color-border); }
.about-value-list li + li { padding-left: 25px; border-left: 1px solid var(--color-border); }
.about-value-list li > span { color: var(--color-gold); font-family: var(--font-serif); font-size: 25px; }
.about-value-list h3 { margin-top: 29px; color: var(--color-text); font-size: 16px; font-weight: 500; }
.about-value-list p { max-width: 330px; margin-top: 10px; color: var(--color-muted); font-size: 11px; line-height: 1.8; }
.about-cta { display: flex; justify-content: space-between; align-items: end; gap: 30px; padding: 75px max(var(--page-gutter), calc((100vw - 1280px) / 2)); border-top: 1px solid var(--color-border); background: #141414; }
.about-cta .button-gold { display: inline-flex; min-height: 48px; align-items: center; gap: 20px; padding: 0 20px; color: #100f0d; font-size: 9px; font-weight: 600; letter-spacing: 1.2px; text-decoration: none; }
.about-cta .button-gold span { font-size: 15px; }
@media (max-width: 760px) { .about-story { grid-template-columns: 1fr; gap: 34px; } .about-story-image { min-height: 420px; } .section-heading { align-items: flex-start; flex-direction: column; } }
@media (max-width: 600px) { .about-story-image { min-height: 0; aspect-ratio: .95; } .about-value-list { grid-template-columns: 1fr; } .about-value-list li, .about-value-list li + li { min-height: 0; padding: 18px 0; border-left: 0; } .about-value-list h3 { margin-top: 13px; } .about-cta { align-items: flex-start; flex-direction: column; padding-top: 65px; padding-bottom: 65px; } }
</style>
