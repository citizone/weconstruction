<template>
  <div class="service-reasons-wrap">
    <!-- Desktop Reasons -->
    <section class="service-section reasons-section">
      <div class="section-shell">
        <header class="center-heading">
          <p v-if="eyebrow" class="section-kicker">{{ eyebrow }}</p>
          <h2>{{ title }}</h2>
        </header>
        <div class="reasons-list">
          <article v-for="reason in reasons" :key="reason.title" class="reason-card">
            <span class="reason-icon" aria-hidden="true"><i :class="reason.icon"></i></span>
            <div>
              <h3>{{ reason.title }}</h3>
              <p>{{ reason.description }}</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Mobile Reasons -->
    <section class="service-section mobile-reasons-section" aria-labelledby="mobile-reasons-title">
      <header class="center-heading">
        <h2 id="mobile-reasons-title">{{ title }}</h2>
      </header>
      <AboutValues :values="mobileReasons" />
    </section>
  </div>
</template>

<script setup lang="ts">
import AboutValues from '~/components/about/AboutValues.vue'
import type { CompanyValue } from '~/types/content'

defineProps<{
  title?: string
  eyebrow?: string
  reasons: Array<{ icon: string; title: string; description: string }>
  mobileReasons: CompanyValue[]
}>()
</script>

<style scoped>
.service-section {
  padding: clamp(60px, 8vw, 120px) 0;
}

.section-shell {
  width: min(var(--service-content-max, 1440px), calc(100% - var(--service-content-gutter, 20px) - var(--service-content-gutter, 20px)));
  margin: 0 auto;
}

.reasons-section {
  background: #111;
}

.center-heading {
  margin: 0 auto 34px;
  text-align: center;
}

.center-heading .section-kicker {
  margin-bottom: 10px;
  color: var(--color-gold);
  font-size: var(--font-size-small);
  letter-spacing: 1.5px;
  text-transform: uppercase;
}

.center-heading h2 {
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 600;
  line-height: 1.2;
}

.reasons-list {
  display: flex;
  flex-wrap: wrap;
  border-top: 1px solid rgba(197, 160, 89, .32);
  border-left: 1px solid rgba(197, 160, 89, .32);
}

.reason-card {
  display: flex;
  min-height: 170px;
  flex: 1 1 33.333%;
  flex-direction: column;
  gap: 16px;
  padding: 24px;
  border-right: 1px solid rgba(197, 160, 89, .32);
  border-bottom: 1px solid rgba(197, 160, 89, .32);
  background: #151515;
}

.reason-icon {
  display: flex;
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(197, 160, 89, .55);
  border-radius: 50%;
  color: var(--color-gold);
  font-size: var(--font-size-medium);
}

.reason-card h3 {
  margin: 7px 0;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 600;
}

.reason-card p {
  margin: 0;
  color: var(--color-muted);
  font-size: var(--font-size-medium);
  font-weight: 400;
  line-height: 1.7;
}

.mobile-reasons-section {
  display: none;
}

@media (max-width: 600px) {
  .reasons-section {
    display: none;
  }

  .mobile-reasons-section {
    display: block;
    padding: 42px 16px;
    background: #111;
  }

  .mobile-reasons-section .center-heading {
    margin-bottom: 18px;
  }

  .mobile-reasons-section :deep(.about-values) {
    padding: 0;
    background: transparent;
  }

  .mobile-reasons-section :deep(.about-values > .section-heading) {
    display: none;
  }

  .mobile-reasons-section :deep(.about-value-list) {
    width: 100%;
    border-color: rgba(214, 179, 106, .22);
    background: #161616;
  }

  .mobile-reasons-section :deep(.about-value-list li) {
    border-bottom-color: rgba(214, 179, 106, .18);
    background: #161616;
  }
}
</style>

