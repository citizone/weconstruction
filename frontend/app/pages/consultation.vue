<template>
  <main class="consultation-page">
    <section class="consultation-hero" aria-labelledby="consultation-hero-title">
      <picture>
        <source media="(max-width: 768px)" srcset="/images/pg-mobile.webp" type="image/webp">
        <source media="(min-width: 769px)" srcset="/images/pg.webp" type="image/webp">
        <img
          class="consultation-hero-image"
          src="/images/pg.webp"
          alt="Không gian kiến trúc đương đại với ánh sáng tự nhiên"
          fetchpriority="high"
          width="1920"
          height="1080"
          decoding="async"
        >
      </picture>
      <div class="consultation-hero-shade" aria-hidden="true"></div>
      <div class="consultation-hero-content">
        <p class="consultation-eyebrow"><span></span> LET'S BUILD YOUR FUTURE</p>
        <h1 id="consultation-hero-title">
          <span>Bắt đầu hành trình</span>
          <em>kiến tạo ngôi nhà của bạn</em>
        </h1>
        <p class="consultation-hero-description">
          Chia sẻ ý tưởng, nhu cầu và ngân sách dự kiến để WE Construction có thể cùng bạn định hình giải pháp thiết kế và thi công phù hợp.
        </p>
        <div class="consultation-hero-actions">
          <a class="button-gold" href="#consultation-form">
            ĐĂNG KÝ TƯ VẤN
            <span aria-hidden="true">↗</span>
          </a>
          <a class="button-line" href="#consultation-steps">
            KHÁM PHÁ QUY TRÌNH
            <span aria-hidden="true">↗</span>
          </a>
        </div>
      </div>
      <p class="consultation-hero-caption"><span>WE CONSTRUCTION</span><span>01 — TƯ VẤN CÔNG TRÌNH</span></p>
    </section>

    <section class="consultation-values" aria-labelledby="consultation-values-title">
      <div class="consultation-section-heading">
        <p class="consultation-eyebrow"><span></span> YOUR VISION, OUR EXPERTISE</p>
        <h2 id="consultation-values-title">Một khởi đầu rõ ràng<br><em>cho công trình của bạn</em></h2>
      </div>
      <div class="consultation-values-layout">
        <p class="consultation-values-intro">
          Buổi trao đổi giúp bạn hệ thống hóa mong muốn và xác định những thông tin cần thiết trước khi lựa chọn phương án thiết kế, thi công.
        </p>
        <ol class="consultation-topics">
          <li>
            <span>01</span>
            <div>
              <h3>Định hướng thiết kế</h3>
              <p>Trao đổi về kiến trúc, công năng và cách không gian đáp ứng nhu cầu sinh hoạt.</p>
            </div>
          </li>
          <li>
            <span>02</span>
            <div>
              <h3>Nhu cầu công trình</h3>
              <p>Làm rõ dự định xây mới, cải tạo hoặc hoàn thiện công trình.</p>
            </div>
          </li>
          <li>
            <span>03</span>
            <div>
              <h3>Ngân sách & phạm vi</h3>
              <p>Chia sẻ mức dự kiến và những hạng mục bạn muốn tìm hiểu.</p>
            </div>
          </li>
          <li>
            <span>04</span>
            <div>
              <h3>Quy trình tiếp theo</h3>
              <p>Thảo luận thông tin cần bổ sung và hướng triển khai phù hợp.</p>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <section id="consultation" class="consultation-form-section" aria-labelledby="consultation-form-title">
      <div class="consultation-form-layout">
        <div class="consultation-form-intro">
          <p class="consultation-eyebrow"><span></span> START YOUR PROJECT</p>
          <h2 id="consultation-form-title">Hãy chia sẻ về<br><em>ngôi nhà bạn mong muốn</em></h2>
          <p>
            Một vài thông tin ban đầu sẽ giúp chúng tôi hiểu rõ hơn về nhu cầu và định hướng công trình của bạn.
          </p>
          <a class="consultation-form-backlink" href="#consultation-steps">
            Tìm hiểu quy trình tư vấn <span aria-hidden="true">↗</span>
          </a>
        </div>
        <ConsultationLeadForm />
      </div>
    </section>

    <section id="consultation-steps" class="consultation-process" aria-labelledby="consultation-process-title">
      <div class="consultation-section-heading">
        <p class="consultation-eyebrow"><span></span> HOW WE WORK</p>
        <h2 id="consultation-process-title">Từ ý tưởng đến<br><em>phương án phù hợp</em></h2>
      </div>
      <ol class="consultation-steps">
        <li>
          <span>01</span>
          <h3>Tiếp nhận nhu cầu</h3>
          <p>Tìm hiểu loại công trình, mục tiêu sử dụng và định hướng ban đầu.</p>
        </li>
        <li>
          <span>02</span>
          <h3>Trao đổi và định hướng giải pháp</h3>
          <p>Làm rõ những yêu cầu cần thiết để xác định phương án phù hợp.</p>
        </li>
        <li>
          <span>03</span>
          <h3>Thống nhất bước tiếp theo</h3>
          <p>Trao đổi về phạm vi công việc, thông tin cần bổ sung và cách tiếp tục triển khai.</p>
        </li>
      </ol>
    </section>

    <section class="consultation-closing" aria-labelledby="consultation-closing-title">
      <div>
        <p class="consultation-eyebrow"><span></span> WE CONSTRUCTION</p>
        <h2 id="consultation-closing-title">Mỗi công trình bắt đầu<br><em>từ một ý tưởng</em></h2>
        <p>Hãy chia sẻ dự định của bạn để bắt đầu tìm kiếm giải pháp phù hợp.</p>
      </div>
      <a class="button-gold" href="#consultation-form">
        BẮT ĐẦU TƯ VẤN
        <span aria-hidden="true">↗</span>
      </a>
    </section>
  </main>
</template>

<script setup lang="ts">
import ConsultationLeadForm from '~/components/consultation/ConsultationLeadForm.vue'
import { useNavigation } from '~/composables/useNavigation'

const { siteUrl } = useNavigation()
const title = 'Đăng ký tư vấn xây dựng | WE Construction'
const description = 'Chia sẻ ý tưởng và nhu cầu công trình để WE Construction cùng bạn định hướng giải pháp thiết kế, thi công phù hợp.'
const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/consultation`

useHead({
  title,
  meta: [
    { name: 'description', content: description },
    { property: 'og:title', content: title },
    { property: 'og:description', content: description },
    { property: 'og:type', content: 'website' },
    { property: 'og:url', content: canonicalUrl },
  ],
  link: [
    { rel: 'canonical', href: canonicalUrl },
  ],
})
</script>

<style scoped>
.consultation-page {
  --consultation-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.consultation-hero {
  position: relative;
  display: flex;
  min-height: clamp(620px, 82svh, 880px);
  align-items: flex-end;
  overflow: hidden;
  isolation: isolate;
  background: #090909;
}

.consultation-hero-image,
.consultation-hero-shade {
  position: absolute;
  z-index: -1;
  inset: 0;
  width: 100%;
  height: 100%;
}

.consultation-hero-image {
  object-fit: cover;
  object-position: center 52%;
}

.consultation-hero-shade {
  background:
    linear-gradient(90deg, rgba(7, 7, 7, 0.83), rgba(7, 7, 7, 0.34) 62%, rgba(7, 7, 7, 0.08)),
    linear-gradient(0deg, rgba(7, 7, 7, 0.9), transparent 78%);
}

.consultation-hero-content {
  width: min(1320px, 100%);
  margin: 0 auto;
  padding: 120px var(--consultation-gutter) 94px;
  animation: consultation-content-enter 750ms cubic-bezier(.22,1,.36,1) both;
}

.consultation-eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
  line-height: 1.5;
}

.consultation-eyebrow > span {
  width: 30px;
  height: 1px;
  flex: 0 0 30px;
  background: var(--color-gold);
}

.consultation-hero h1 {
  max-width: 930px;
  margin-top: 22px;
  color: var(--color-text);
  font-size: clamp(48px, 6.4vw, 84px);
  font-weight: 600;
  letter-spacing: -2.8px;
  line-height: 1.04;
  text-wrap: balance;
}

.consultation-hero h1 > span,
.consultation-hero h1 em {
  display: block;
}

.consultation-hero h1 em,
.consultation-section-heading h2 em,
.consultation-form-intro h2 em,
.consultation-closing h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.consultation-hero-description {
  max-width: 570px;
  margin-top: 23px;
  color: rgba(245, 242, 235, 0.82);
  font-size: 14px;
  line-height: 1.9;
}

.consultation-hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 30px;
}

.consultation-hero-actions .button-gold span,
.consultation-hero-actions .button-line span,
.consultation-closing .button-gold span {
  font-size: 15px;
  transition: transform 250ms cubic-bezier(.22,1,.36,1);
}

.consultation-hero-actions a:hover span,
.consultation-closing a:hover span {
  transform: translate(2px, -2px);
}

.consultation-hero-caption {
  position: absolute;
  right: var(--consultation-gutter);
  bottom: 28px;
  left: var(--consultation-gutter);
  display: flex;
  justify-content: space-between;
  gap: 18px;
  color: rgba(245, 242, 235, 0.65);
  font-size: 8px;
  letter-spacing: 1.4px;
}

.consultation-values,
.consultation-process {
  width: min(1280px, calc(100% - var(--consultation-gutter) * 2));
  margin: 0 auto;
  padding: clamp(86px, 10vw, 142px) 0;
}

.consultation-section-heading h2,
.consultation-form-intro h2,
.consultation-closing h2 {
  margin-top: 17px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 60px);
  font-weight: 500;
  letter-spacing: -1.9px;
  line-height: 1.13;
  text-wrap: balance;
}

.consultation-values-layout {
  display: grid;
  grid-template-columns: minmax(240px, 0.72fr) minmax(0, 1fr);
  gap: clamp(40px, 9vw, 132px);
  margin-top: 55px;
}

.consultation-values-intro {
  max-width: 380px;
  color: var(--color-muted);
  font-size: 14px;
  line-height: 1.9;
}

.consultation-topics,
.consultation-steps {
  list-style: none;
}

.consultation-topics li {
  display: grid;
  grid-template-columns: 46px minmax(0, 1fr);
  gap: 15px;
  padding: 18px 0;
  border-top: 1px solid var(--color-border);
}

.consultation-topics li:last-child {
  border-bottom: 1px solid var(--color-border);
}

.consultation-topics li > span,
.consultation-steps li > span {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 21px;
}

.consultation-topics h3,
.consultation-steps h3 {
  color: var(--color-text);
  font-size: 14px;
  font-weight: 500;
}

.consultation-topics p,
.consultation-steps p {
  max-width: 470px;
  margin-top: 7px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.8;
}

.consultation-form-section {
  padding: clamp(75px, 9vw, 120px) var(--consultation-gutter);
  background: #141414;
  scroll-margin-top: 92px;
}

.consultation-form-layout {
  display: grid;
  grid-template-columns: minmax(260px, 0.72fr) minmax(0, 1fr);
  gap: clamp(40px, 8vw, 116px);
  align-items: start;
  max-width: 1280px;
  margin: 0 auto;
}

.consultation-form-intro {
  position: sticky;
  top: 120px;
}

.consultation-form-intro > p:not(.consultation-eyebrow) {
  max-width: 420px;
  margin-top: 22px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.9;
}

.consultation-form-backlink {
  display: inline-flex;
  align-items: center;
  gap: 11px;
  margin-top: 28px;
  padding-bottom: 8px;
  border-bottom: 1px solid rgba(214, 179, 106, 0.55);
  color: var(--color-champagne);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.1px;
  text-decoration: none;
  transition: gap 250ms cubic-bezier(.22,1,.36,1), color 250ms ease;
}

.consultation-form-backlink:hover {
  gap: 16px;
  color: var(--color-gold-hover);
}

.consultation-steps {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 26px;
  margin-top: 55px;
}

.consultation-steps li {
  min-height: 190px;
  padding: 20px 20px 0 0;
  border-top: 1px solid var(--color-border);
}

.consultation-steps h3 {
  max-width: 250px;
  margin-top: 27px;
  font-size: 16px;
  line-height: 1.5;
}

.consultation-closing {
  display: flex;
  justify-content: space-between;
  align-items: end;
  gap: 36px;
  padding: clamp(58px, 8vw, 100px) max(var(--consultation-gutter), calc((100vw - 1280px) / 2));
  border-top: 1px solid var(--color-border);
  background: #111;
}

.consultation-closing h2 {
  font-size: clamp(34px, 4vw, 54px);
}

.consultation-closing > div > p:last-child {
  max-width: 430px;
  margin-top: 17px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.consultation-closing > .button-gold {
  flex: 0 0 auto;
}

@keyframes consultation-content-enter {
  from { opacity: 0; transform: translateY(14px); }
  to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 820px) {
  .consultation-hero {
    min-height: clamp(610px, 78svh, 760px);
  }

  .consultation-hero-content {
    padding-bottom: 88px;
  }

  .consultation-values-layout,
  .consultation-form-layout {
    grid-template-columns: 1fr;
    gap: 34px;
  }

  .consultation-values-layout {
    margin-top: 38px;
  }

  .consultation-form-intro {
    position: static;
  }

  .consultation-steps {
    gap: 18px;
  }
}

@media (max-width: 600px) {
  .consultation-hero {
    min-height: min(760px, 88svh);
    align-items: center;
  }

  .consultation-hero-image {
    object-position: 59% center;
  }

  .consultation-hero-shade {
    background:
      linear-gradient(90deg, rgba(7, 7, 7, 0.82), rgba(7, 7, 7, 0.36)),
      linear-gradient(0deg, rgba(7, 7, 7, 0.9), transparent 82%);
  }

  .consultation-hero-content {
    padding: 88px var(--consultation-gutter) 90px;
  }

  .consultation-hero h1 {
    margin-top: 18px;
    font-size: clamp(40px, 10.5vw, 58px);
    letter-spacing: -2px;
  }

  .consultation-hero-description {
    margin-top: 18px;
    font-size: 12px;
  }

  .consultation-hero-actions {
    align-items: stretch;
    flex-direction: column;
    max-width: 290px;
    margin-top: 23px;
  }

  .consultation-hero-actions > a {
    justify-content: space-between;
  }

  .consultation-hero-caption {
    bottom: 20px;
    font-size: 7px;
  }

  .consultation-values,
  .consultation-process {
    padding: 78px 0;
  }

  .consultation-section-heading h2,
  .consultation-form-intro h2 {
    font-size: clamp(32px, 8.8vw, 43px);
    letter-spacing: -1.3px;
  }

  .consultation-values-layout {
    gap: 28px;
  }

  .consultation-topics li {
    grid-template-columns: 38px minmax(0, 1fr);
    gap: 10px;
    padding: 16px 0;
  }

  .consultation-form-section {
    padding: 74px var(--consultation-gutter);
  }

  .consultation-steps {
    grid-template-columns: 1fr;
    gap: 18px;
    margin-top: 36px;
  }

  .consultation-steps li {
    min-height: 0;
    padding: 17px 0 20px;
  }

  .consultation-steps h3 {
    margin-top: 13px;
  }

  .consultation-closing {
    align-items: flex-start;
    flex-direction: column;
    padding-top: 70px;
    padding-bottom: 70px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .consultation-hero-content { animation: none; }
  .consultation-hero-actions span, .consultation-form-backlink { transition: none; }
}
</style>
