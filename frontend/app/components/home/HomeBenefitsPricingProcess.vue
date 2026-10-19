<template>
  <section id="benefits" class="section benefits-section" aria-labelledby="benefits-title">
    <div class="benefits-heading">
      <p class="eyebrow"><span></span> GIÁ TRỊ KHÁC BIỆT</p>
      <h2 id="benefits-title">Vì sao chọn WECONS</h2>
    </div>
    <div class="benefit-grid">
      <article v-for="(benefit, index) in benefits" :key="benefit.title" class="benefit-item">
        <span class="benefit-icon" aria-hidden="true">{{ icons[index] }}</span>
        <h3>{{ benefit.title }}</h3>
        <p>{{ benefit.body }}</p>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { benefits } from '~/data/homeContent'

const icons = ['⌕', '✎', '₫', '▤', '◇', '♡']
</script>
