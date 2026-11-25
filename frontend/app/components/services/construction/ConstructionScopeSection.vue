<template>
  <section id="pham-vi-dich-vu" class="construction-section scope-section">
    <div class="scope-shell">
      <header class="section-intro construction-reveal-target">
        <p class="section-kicker">{{ content.eyebrow }}</p>
        <h2>{{ content.title }}</h2>
        <p class="section-lead">{{ content.description }}</p>
      </header>

      <div class="scope-switch" role="group" :aria-label="content.title">
        <button
          type="button"
          :aria-pressed="activeColumn === 'design'"
          @click="activeColumn = 'design'"
        >
          {{ content.designTitle }}
        </button>
        <button
          type="button"
          :aria-pressed="activeColumn === 'construction'"
          @click="activeColumn = 'construction'"
        >
          {{ content.constructionTitle }}
        </button>
      </div>

      <div class="scope-columns">
        <article class="scope-column" :class="{ 'is-inactive': activeColumn !== 'design' }">
          <div class="scope-column-heading">
            <span class="scope-column-index" aria-hidden="true">01</span>
            <h3>{{ content.designTitle }}</h3>
          </div>
        </article>

        <div class="scope-divider" aria-hidden="true">
          <span></span>
        </div>

        <article class="scope-column" :class="{ 'is-inactive': activeColumn !== 'construction' }">
          <div class="scope-column-heading">
            <span class="scope-column-index" aria-hidden="true">02</span>
            <h3>{{ content.constructionTitle }}</h3>
          </div>
        </article>

        <ol class="scope-timeline">
          <li
            v-for="row in scopeRows"
            :key="row.index"
            class="scope-row construction-reveal-target"
          >
            <div
              v-if="row.design"
              class="scope-step scope-column scope-step--design"
              :class="{ 'is-inactive': activeColumn !== 'design' }"
            >
              <span class="scope-step-number">{{ String(row.index + 1).padStart(2, '0') }}</span>
              <div>
                <h4>{{ row.design.title }}</h4>
                <p>{{ row.design.description }}</p>
              </div>
            </div>
            <div
              v-if="row.construction"
              class="scope-step scope-column scope-step--construction"
              :class="{ 'is-inactive': activeColumn !== 'construction' }"
            >
              <span class="scope-step-number">{{ String(row.index + 1).padStart(2, '0') }}</span>
              <div>
                <h4>{{ row.construction.title }}</h4>
                <p>{{ row.construction.description }}</p>
              </div>
            </div>
          </li>
        </ol>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { constructionServiceContent } from '~/data/constructionServiceContent'

const content = constructionServiceContent.scope
const activeColumn = ref<'design' | 'construction'>('design')
const scopeRows = Array.from(
  { length: Math.max(content.design.length, content.construction.length) },
  (_, index) => ({
    index,
    design: content.design[index],
    construction: content.construction[index],
  }),
)
</script>

<style scoped>
.construction-section {
  position: relative;
  padding: clamp(44px, 5vw, 72px) 0;
  scroll-margin-top: 90px;
}

.scope-section {
  background:
    radial-gradient(ellipse at 2% 5%, rgba(212, 175, 106, .09), transparent 34%),
    var(--surface);
}

.scope-shell {
  width: min(1040px, 70vw, calc(100% - clamp(24px, 4vw, 48px) * 2));
  margin: 0 auto;
}

.section-intro {
  max-width: 100%;
  margin-bottom: clamp(20px, 3vw, 34px);
}

.section-kicker {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
  color: var(--gold);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: .2em;
}

.section-kicker::after {
  width: 52px;
  height: 1px;
  background: var(--gold);
  content: '';
}

h2,
h3,
h4,
p {
  margin: 0;
}

.section-intro h2 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(34px, 3.8vw, 48px);
  font-weight: 500;
  letter-spacing: -.03em;
  line-height: 1.05;
}

.section-lead {
  max-width: 540px;
  margin-top: 14px;
  color: var(--muted);
  font-size: 15px;
  line-height: 1.65;
}

.scope-switch {
  display: none;
}

.scope-columns {
  --scope-gap: clamp(24px, 3.5vw, 54px);
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr) 1px minmax(0, 1fr);
  column-gap: var(--scope-gap);
  row-gap: 0;
  max-height: 66.67vh;
  overflow-y: auto;
  overscroll-behavior: contain;
}

.scope-column {
  min-width: 0;
}

.scope-columns > .scope-column:first-of-type {
  grid-column: 1;
}

.scope-columns > .scope-column:last-of-type {
  grid-column: 3;
}

.scope-column-heading {
  display: flex;
  align-items: baseline;
  gap: 14px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--line);
}

.scope-column-index {
  color: rgba(212, 175, 106, .64);
  font-family: var(--font-editorial);
  font-size: 44px;
  line-height: .8;
}

.scope-column-heading h3 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(22px, 2.2vw, 30px);
  font-weight: 500;
  line-height: 1.1;
}

.scope-timeline {
  position: relative;
  display: grid;
  gap: 0;
  grid-column: 1 / -1;
  grid-template-columns: minmax(0, 1fr) 1px minmax(0, 1fr);
  column-gap: var(--scope-gap);
  width: 100%;
  min-width: 0;
  padding: 10px 0 0;
  list-style: none;
}

/* .scope-timeline::before,
.scope-timeline::after {
  position: absolute;
  top: 28px;
  bottom: 38px;
  width: 1px;
  background: linear-gradient(var(--gold), rgba(212, 175, 106, .12));
  content: '';
  pointer-events: none;
}

.scope-timeline::before {
  left: 18px;
}

.scope-timeline::after {
  left: calc(50% + 18.5px);
} */

.scope-row {
  display: flex;
  align-items: stretch;
  gap: var(--scope-gap);
  width: 100%;
  min-width: 0;
  grid-column: 1 / -1;
}

.scope-step {
  position: relative;
  display: grid;
  flex: 1 1 0;
  min-width: 0;
  box-sizing: border-box;
  grid-template-columns: 28px minmax(0, 1fr);
  gap: 12px;
  padding: 10px 0;
  border-bottom: 1px solid rgba(212, 175, 106, .12);
}

.scope-step > div {
  width: 100%;
  min-width: 0;
  overflow-wrap: anywhere;
}

.scope-step-number {
  z-index: 1;
  display: grid;
  width: 28px;
  height: 28px;
  place-items: center;
  border: 1px solid rgba(212, 175, 106, .56);
  border-radius: 50%;
  background: var(--surface);
  color: var(--gold-light);
  font-size: 12px;
  transition: background-color 350ms ease, color 350ms ease, transform 350ms ease, box-shadow 350ms ease;
}

.scope-step:hover .scope-step-number {
  transform: scale(1.12);
  background: var(--gold);
  color: var(--bg);
  box-shadow: 0 0 26px rgba(212, 175, 106, .24);
}

.scope-step h4 {
  color: var(--text);
  font-size: 14px;
  font-weight: 600;
  line-height: 1.3;
}

.scope-step p {
  margin-top: 4px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.45;
}

.scope-divider {
  position: absolute;
  top: 0;
  bottom: 0;
  left: 50%;
  width: 1px;
  background: linear-gradient(180deg, transparent, var(--gold-dark) 12%, var(--gold-dark) 88%, transparent);
  opacity: .7;
  transform: translateX(-50%);
}

.scope-divider span {
  position: absolute;
  top: 12%;
  left: 50%;
  width: 9px;
  height: 9px;
  border: 1px solid var(--gold);
  border-radius: 50%;
  background: var(--surface);
  transform: translateX(-50%);
}

@media (max-width: 767px) {
  .section-intro {
    max-width: 640px;
  }

  .construction-section {
    padding: 52px 0;
  }

  .scope-shell {
    width: calc(100% - 40px);
  }

  .section-intro {
    margin-bottom: 28px;
  }

  .section-intro h2 {
    font-size: clamp(40px, 11vw, 50px);
  }

  .scope-switch {
    display: grid;
    grid-template-columns: 1fr 1fr;
    margin-bottom: 20px;
    padding: 4px;
    border: 1px solid rgba(212, 175, 106, .38);
    background: rgba(14, 14, 13, .68);
  }

  .scope-switch button {
    min-height: 46px;
    border: 0;
    background: transparent;
    color: var(--muted);
    font-size: 15px;
    font-weight: 600;
  }

  .scope-switch button[aria-pressed='true'] {
    background: var(--gold);
    color: var(--bg);
  }

  .scope-columns {
    display: block;
    max-height: none;
    overflow: visible;
  }

  .scope-column {
    display: block;
    grid-column: auto;
    grid-row: auto;
  }

  .scope-column.is-inactive {
    display: none;
  }

  .scope-divider {
    display: none;
  }

  .scope-timeline {
    grid-template-columns: minmax(0, 1fr);
    column-gap: 0;
  }

  .scope-timeline::after {
    display: none;
  }

  .scope-row {
    flex-direction: column;
    gap: 0;
  }

  .scope-column-heading {
    gap: 12px;
  }

  .scope-column-index {
    font-size: 42px;
  }

  .scope-column-heading h3 {
    font-size: 30px;
  }

  .scope-timeline::before {
    left: 16px;
  }

  .scope-timeline {
    grid-row: auto;
    grid-template-rows: auto;
  }

  .scope-step {
    flex-basis: auto;
    width: 100%;
    grid-template-columns: 34px minmax(0, 1fr);
    gap: 14px;
    padding: 14px 0;
  }

  .scope-step-number {
    width: 33px;
    height: 33px;
  }

  .scope-step p {
    font-size: 15px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .scope-step-number {
    transition: none;
  }
}
</style>
