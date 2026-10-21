<template>
  <section class="consultation-values" aria-labelledby="consultation-values-title">
    <div class="consultation-section-heading">
      <p class="consultation-eyebrow"><span></span> {{ t('consultation_page.values_eyebrow') }}</p>
      <h2 id="consultation-values-title">
        {{ t('consultation_page.values_title_1') }}<br>
        <em>{{ t('consultation_page.values_title_2') }}</em>
      </h2>
    </div>
    <div class="consultation-values-layout">
      <p class="consultation-values-intro">
        {{ t('consultation_page.values_intro') }}
      </p>
      <ol class="consultation-topics">
        <li v-for="topic in topics" :key="topic.number">
          <span>{{ topic.number }}</span>
          <div>
            <h3>{{ topic.title }}</h3>
            <p>{{ topic.desc }}</p>
          </div>
        </li>
      </ol>
    </div>
  </section>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()

const topics = [
  {
    number: '01',
    title: 'Định hướng thiết kế',
    desc: 'Trao đổi về kiến trúc, công năng và cách không gian đáp ứng nhu cầu sinh hoạt.',
  },
  {
    number: '02',
    title: 'Dự toán & ngân sách',
    desc: 'Định hình khoảng đầu tư phù hợp, kiểm soát chi phí từ giai đoạn chuẩn bị.',
  },
  {
    number: '03',
    title: 'Pháp lý & quy hoạch',
    desc: 'Lưu ý về mật độ xây dựng, chiều cao và quy định cấp phép tại địa phương.',
  },
  {
    number: '04',
    title: 'Kế hoạch triển khai',
    desc: 'Dự kiến mốc thời gian thiết kế, xin phép và các giai đoạn thi công.',
  },
  {
    number: '05',
    title: 'Quy trình đồng hành',
    desc: 'Cách WE Construction làm việc cùng gia chủ từ ý tưởng đến khi bàn giao.',
  },
]
</script>

<style scoped>
.consultation-values {
  width: min(1320px, calc(100% - var(--consultation-gutter) * 2));
  margin: 0 auto;
  padding: clamp(75px, 9vw, 125px) 0;
  border-bottom: 1px solid var(--color-border);
}

.consultation-eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.consultation-eyebrow > span {
  width: 32px;
  height: 1px;
  background: currentColor;
}

.consultation-section-heading h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(34px, 4.2vw, 56px);
  font-weight: 400;
  line-height: 1.14;
  letter-spacing: -1.4px;
}

.consultation-section-heading h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-style: italic;
  font-weight: 400;
}

.consultation-values-layout {
  display: grid;
  grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
  gap: clamp(40px, 6vw, 90px);
  margin-top: 48px;
  align-items: start;
}

.consultation-values-intro {
  color: var(--color-muted);
  font-size: clamp(14px, 1.2vw, 16px);
  line-height: 1.85;
}

.consultation-topics {
  display: grid;
  gap: 24px;
  list-style: none;
  padding: 0;
  margin: 0;
}

.consultation-topics li {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr);
  gap: 18px;
  padding-bottom: 22px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.consultation-topics li:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.consultation-topics span {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 20px;
}

.consultation-topics h3 {
  color: var(--color-text);
  font-size: 16px;
  font-weight: 500;
}

.consultation-topics p {
  margin-top: 6px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.7;
}

@media (max-width: 820px) {
  .consultation-values-layout {
    grid-template-columns: 1fr;
    gap: 30px;
  }
}
</style>
