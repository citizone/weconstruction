<template>
  <section id="danh-muc-gia" class="construction-section pricing-section">
    <div class="pricing-shell">
      <header class="pricing-header construction-reveal-target">
        <p class="section-kicker">{{ content.eyebrow }}</p>
        <h2>{{ content.title }}</h2>
        <p>{{ content.description }}</p>
      </header>

      <div class="price-grid">
        <article
          v-for="(item, index) in content.items"
          :key="item.title"
          class="price-card construction-reveal-target"
          :class="[`price-card-${index + 1}`, { 'is-quote': index === 3 }]"
          :style="{ '--card-index': index }"
        >
          <div class="price-card-top">
            <span class="price-card-index">{{ String(index + 1).padStart(2, '0') }}</span>
            <svg viewBox="0 0 56 56" fill="none" aria-hidden="true">
              <template v-if="item.icon === 'townhouse'">
                <path d="M8 47V24l12-9 12 9v23M32 47V20l9-7 8 7v27M5 47h46" />
                <path d="M16 47V34h8v13M38 27h6M38 33h6" />
              </template>
              <template v-else-if="item.icon === 'villa'">
                <path d="M6 45V25l22-14 22 14v20M3 45h50M13 25v20M43 25v20M21 45V32h14v13" />
                <path d="m6 25 22-14 22 14" />
              </template>
              <template v-else-if="item.icon === 'building'">
                <path d="M12 49V8h32v41M7 49h42M19 16h6M31 16h6M19 24h6M31 24h6M19 32h6M31 32h6M24 49V39h8v10" />
              </template>
              <template v-else>
                <path d="M9 10h27l11 11v25H9zM36 10v12h11M16 30h24M16 37h24" />
                <path d="M5 15v35h36" />
              </template>
            </svg>
          </div>
          <div class="price-card-copy">
            <h3>{{ item.title }}</h3>
            <p class="price-amount">{{ item.price }}</p>
            <NuxtLink
              v-if="item.title === 'Công trình khác'"
              class="price-link"
              to="/lien-he#consultation-form"
            >
              {{ item.price }} <span aria-hidden="true">↗</span>
            </NuxtLink>
          </div>
          <span class="price-card-corner" aria-hidden="true"></span>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { constructionServiceContent } from '~/data/constructionServiceContent'

const content = constructionServiceContent.pricing
</script>

<style scoped>
.construction-section {
  position: relative;
  padding: clamp(60px, 6.5vw, 96px) 0;
  scroll-margin-top: 90px;
}

.pricing-section {
  overflow: hidden;
  background:
    radial-gradient(ellipse at 100% 80%, rgba(212, 175, 106, .07), transparent 38%),
    var(--bg);
}

.pricing-shell {
  width: min(var(--service-content-max, 1440px), calc(100% - var(--service-content-gutter, 20px) - var(--service-content-gutter, 20px)));
  margin: 0 auto;
}

.pricing-header {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(240px, .68fr);
  align-items: end;
  column-gap: 48px;
  margin-bottom: clamp(28px, 4vw, 40px);
}

.section-kicker {
  display: flex;
  grid-column: 1 / -1;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
  color: var(--gold);
  font-size: var(--font-size-medium);
  font-weight: 600;
  letter-spacing: .2em;
}

.section-kicker::after {
  width: 52px;
  height: 1px;
  background: var(--gold);
  content: '';
}

.pricing-header h2 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  font-weight: 500;
  letter-spacing: -.035em;
  line-height: .98;
}

.pricing-header > p:last-child {
  max-width: 470px;
  justify-self: end;
  color: var(--muted);
  font-size: var(--font-size-medium);
  line-height: 1.75;
}

.price-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.price-card {
  position: relative;
  display: flex;
  min-height: 205px;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
  padding: clamp(18px, 2vw, 28px);
  border: 1px solid rgba(212, 175, 106, .24);
  background:
    linear-gradient(135deg, rgba(212, 175, 106, .055), transparent 52%),
    var(--surface);
  transition: transform 450ms cubic-bezier(.2, .8, .2, 1), border-color 350ms ease, box-shadow 350ms ease;
}

.price-card:nth-child(n + 3) {
  min-height: 190px;
}

.price-card:hover,
.price-card:focus-within {
  transform: translateY(-5px);
  border-color: rgba(232, 199, 127, .75);
  box-shadow: 0 20px 60px rgba(0, 0, 0, .28), 0 0 30px rgba(212, 175, 106, .07);
}

.price-card-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
}

.price-card-index {
  color: rgba(212, 175, 106, .55);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  line-height: .8;
}

.price-card-top svg {
  width: 44px;
  height: 44px;
  stroke: var(--gold);
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.35;
  opacity: .85;
}

.price-card-copy h3 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: var(--font-size-medium);
  font-weight: 500;
  line-height: 1.05;
}

.price-amount {
  margin-top: 8px;
  color: var(--gold-light);
  font-family: var(--font-editorial);
  font-size: var(--font-size-medium);
  font-weight: 500;
  line-height: 1.15;
}

.price-link {
  display: inline-flex;
  min-height: 40px;
  align-items: center;
  gap: 12px;
  margin-top: 12px;
  padding: 0 12px;
  border: 1px solid rgba(212, 175, 106, .66);
  color: var(--gold-light);
  font-size: var(--font-size-medium);
  text-decoration: none;
  transition: background-color 300ms ease, color 300ms ease, gap 300ms ease;
}

.price-link:hover,
.price-link:focus-visible {
  gap: 18px;
  background: var(--gold);
  color: var(--bg);
}

.price-card-corner {
  position: absolute;
  right: -54px;
  bottom: -54px;
  width: 120px;
  height: 120px;
  border: 1px solid rgba(212, 175, 106, .2);
  border-radius: 50%;
}

.price-card-corner::after {
  position: absolute;
  inset: 12px;
  border: 1px solid rgba(212, 175, 106, .12);
  border-radius: 50%;
  content: '';
}

.price-note {
  display: grid;
  grid-template-columns: 26px minmax(0, 1fr);
  gap: 14px;
  align-items: start;
  margin-top: 22px;
  padding: 17px 20px;
  border: 1px solid rgba(212, 175, 106, .16);
  background: rgba(31, 30, 27, .7);
  color: var(--muted);
  font-size: var(--font-size-medium);
  line-height: 1.65;
}

.price-note-icon {
  display: grid;
  width: 22px;
  height: 22px;
  place-items: center;
  border: 1px solid var(--gold-dark);
  border-radius: 50%;
  color: var(--gold-light);
  font-family: var(--font-editorial);
  font-size: var(--font-size-medium);
  font-style: italic;
}

@media (max-width: 1023px) {
  .price-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 767px) {
  .construction-section {
    padding: 48px 0;
  }

  .pricing-header {
    display: block;
    margin-bottom: 24px;
  }

  .pricing-header h2 {
    font-size: var(--font-size-large);
  }

  .pricing-header > p:last-child {
    margin-top: 16px;
  }

  .price-grid {
    grid-template-columns: 1fr;
    gap: 10px;
  }

  .price-card,
  .price-card:nth-child(n + 3) {
    min-height: 156px;
    padding: 18px;
  }

  .price-card-index {
    font-size: var(--font-size-large);
  }

  .price-card-top svg {
    width: 40px;
    height: 40px;
  }

  .price-card-copy {
    display: flex;
    flex-direction: row;
    align-items: center;
  }

  .price-card-copy h3 {
    font-size: var(--font-size-medium);
  }

  .price-amount {
    font-size: var(--font-size-medium);
    padding-left: 10px;
  }

  .price-note {
    margin-top: 16px;
    padding: 13px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .price-card,
  .price-link {
    transition: none;
  }
}
</style>
