<template>
  <section id="benefits" class="section benefits-section" aria-labelledby="benefits-title">
    <div class="benefits-heading">
      <p class="eyebrow"><span></span> {{ t('home.benefits.eyebrow') }}</p>
      <h2 id="benefits-title">{{ t('home.benefits.title') }}</h2>
    </div>
    <div class="benefit-grid">
      <article v-for="(benefit, index) in benefits" :key="benefit.title" class="benefit-item">
        <span class="benefit-icon" aria-hidden="true">{{ icons[index] }}</span>
        <!-- <h3>{{ benefit.title }}</h3> -->
        <p>{{ benefit.body }}</p>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import homeData from '~/data/homeContent.json'
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()
const benefits = homeData.benefits
const icons = ['⌕', '✎', '₫', '▤', '◇', '♡']
</script>
