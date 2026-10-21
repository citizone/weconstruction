<template>
  <section class="about-values" aria-labelledby="about-values-title">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> {{ t('about_page.values_eyebrow') }}</p>
        <h2 id="about-values-title">
          {{ t('about_page.values_title') }}<br>
          <em>{{ t('about_page.values_title_accent') }}</em>
        </h2>
      </div>
      <p class="section-intro">{{ t('about_page.values_intro') }}</p>
    </div>
    <ol class="about-value-list">
      <li v-for="value in values" :key="value.number">
        <span>{{ value.number }}</span>
        <h3>{{ value.title }}</h3>
        <p>{{ value.description }}</p>
      </li>
    </ol>
  </section>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import type { CompanyValue } from '~/types/content'

defineProps<{
  values: CompanyValue[]
}>()

const { t } = useI18n()
</script>

<style scoped>
.about-values {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: 70px 0 120px;
}

.section-heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 40px;
  margin-bottom: 48px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: var(--color-gold);
}

.section-heading h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
  text-wrap: balance;
}

.section-heading h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.section-intro {
  max-width: 410px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.9;
}

.about-value-list {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  list-style: none;
  padding: 0;
  margin: 0;
  border-top: 1px solid var(--color-border);
}

.about-value-list li {
  min-height: 210px;
  padding: 22px 25px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.about-value-list li + li {
  padding-left: 25px;
  border-left: 1px solid var(--color-border);
}

.about-value-list li > span {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 25px;
}

.about-value-list h3 {
  margin-top: 29px;
  color: var(--color-text);
  font-size: 16px;
  font-weight: 500;
}

.about-value-list p {
  max-width: 330px;
  margin-top: 10px;
  color: var(--color-muted);
  font-size: 11px;
  line-height: 1.8;
}

@media (max-width: 760px) {
  .section-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 600px) {
  .about-value-list {
    grid-template-columns: 1fr;
  }

  .about-value-list li,
  .about-value-list li + li {
    min-height: 0;
    padding: 18px 0;
    border-left: 0;
  }

  .about-value-list h3 {
    margin-top: 13px;
  }
}
</style>
