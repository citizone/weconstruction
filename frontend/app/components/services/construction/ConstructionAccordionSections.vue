<template>
  <div class="accordion-sections">
    <section id="cam-nang-thi-cong" class="construction-section guide-section">
      <div class="guide-shell">
        <aside class="guide-sidebar construction-reveal-target">
          <div class="guide-sticky">
            <p class="section-kicker">{{ guide.eyebrow }}</p>
            <h2>{{ guide.title }}</h2>
            <nav class="guide-toc" :aria-label="guide.title">
              <button
                v-for="(item, index) in guide.items"
                :key="item.question"
                type="button"
                :class="{ 'is-active': activeGuideIndex === index }"
                :aria-current="activeGuideIndex === index ? 'location' : undefined"
                @click="openGuideItem(index)"
              >
                <span>{{ String(index + 1).padStart(2, '0') }}</span>
                {{ item.question }}
              </button>
            </nav>
          </div>
        </aside>

        <div ref="guideAccordion" class="guide-accordion">
          <article
            v-for="(item, index) in guide.items"
            :id="`construction-guide-${index + 1}`"
            :key="item.question"
            class="accordion-item guide-item construction-reveal-target"
            :style="{ '--item-index': index }"
          >
            <h3>
              <button
                :id="`construction-guide-trigger-${index + 1}`"
                type="button"
                :aria-expanded="openGuideIndex === index"
                :aria-controls="`construction-guide-panel-${index + 1}`"
                @click="toggleGuideItem(index)"
              >
                <span class="accordion-number">{{ String(index + 1).padStart(2, '0') }}</span>
                <span class="accordion-question">{{ item.question }}</span>
                <span class="accordion-indicator" aria-hidden="true">{{ openGuideIndex === index ? '−' : '+' }}</span>
              </button>
            </h3>
            <div
              :id="`construction-guide-panel-${index + 1}`"
              class="accordion-panel"
              :class="{ 'is-open': openGuideIndex === index }"
              role="region"
              :aria-labelledby="`construction-guide-trigger-${index + 1}`"
              :aria-hidden="openGuideIndex !== index"
            >
              <div class="accordion-panel-inner">
                <div class="guide-panel-copy">
                  <p v-if="item.answer">{{ item.answer }}</p>
                  <div v-for="detail in item.details" :key="detail.title" class="guide-detail">
                    <h4>{{ detail.title }}</h4>
                    <p>{{ detail.description }}</p>
                  </div>
                </div>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section id="cau-hoi-thuong-gap" class="construction-section faq-section">
      <div class="faq-shell">
        <div class="faq-accordion">
          <article
            v-for="(item, index) in faq.items"
            :key="item.question"
            class="accordion-item faq-item construction-reveal-target"
            :style="{ '--item-index': index }"
          >
            <h3>
              <button
                :id="`construction-faq-trigger-${index + 1}`"
                type="button"
                :aria-expanded="openFaqIndex === index"
                :aria-controls="`construction-faq-panel-${index + 1}`"
                @click="toggleFaqItem(index)"
              >
                <span class="accordion-number">{{ String(index + 1).padStart(2, '0') }}</span>
                <span class="accordion-question">{{ item.question }}</span>
                <span class="accordion-indicator" aria-hidden="true">{{ openFaqIndex === index ? '−' : '+' }}</span>
              </button>
            </h3>
            <div
              :id="`construction-faq-panel-${index + 1}`"
              class="accordion-panel"
              :class="{ 'is-open': openFaqIndex === index }"
              role="region"
              :aria-labelledby="`construction-faq-trigger-${index + 1}`"
              :aria-hidden="openFaqIndex !== index"
            >
              <div class="accordion-panel-inner">
                <p>{{ item.answer }}</p>
              </div>
            </div>
          </article>
        </div>

        <header class="faq-heading construction-reveal-target">
          <p class="section-kicker">{{ faq.eyebrow }}</p>
          <h2>{{ faq.title }}</h2>
        </header>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { constructionServiceContent } from '~/data/constructionServiceContent'

const guide = constructionServiceContent.guide
const faq = constructionServiceContent.faq
const openGuideIndex = ref(0)
const activeGuideIndex = ref(0)
const openFaqIndex = ref(0)
const guideAccordion = ref<HTMLElement | null>(null)
let guideObserver: IntersectionObserver | undefined

function toggleGuideItem(index: number): void {
  openGuideIndex.value = openGuideIndex.value === index ? -1 : index
  activeGuideIndex.value = index
}

function openGuideItem(index: number): void {
  openGuideIndex.value = index
  activeGuideIndex.value = index
  document.getElementById(`construction-guide-${index + 1}`)?.scrollIntoView({
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
    block: 'center',
  })
}

function toggleFaqItem(index: number): void {
  openFaqIndex.value = openFaqIndex.value === index ? -1 : index
}

onMounted(() => {
  const items = guideAccordion.value?.querySelectorAll<HTMLElement>('.guide-item')
  if (!items?.length || !('IntersectionObserver' in window)) return

  guideObserver = new IntersectionObserver((entries) => {
    const visible = entries
      .filter(entry => entry.isIntersecting)
      .sort((left, right) => left.boundingClientRect.top - right.boundingClientRect.top)[0]
    if (!visible) return
    const index = [...items].indexOf(visible.target as HTMLElement)
    if (index >= 0) activeGuideIndex.value = index
  }, {
    rootMargin: '-22% 0px -62% 0px',
    threshold: 0,
  })

  items.forEach(item => guideObserver?.observe(item))
})

onBeforeUnmount(() => guideObserver?.disconnect())
</script>

<style scoped>
.construction-section {
  position: relative;
  padding: clamp(86px, 9vw, 136px) 0;
  scroll-margin-top: 90px;
}

.guide-section {
  background:
    radial-gradient(ellipse at 2% 25%, rgba(212, 175, 106, .07), transparent 34%),
    var(--bg);
}

.guide-shell,
.faq-shell {
  display: grid;
  grid-template-columns: minmax(270px, .7fr) minmax(0, 1.3fr);
  gap: clamp(50px, 8vw, 128px);
  width: min(1320px, calc(100% - clamp(28px, 7vw, 112px) * 2));
  margin: 0 auto;
}

.guide-sticky {
  position: sticky;
  top: 126px;
}

.section-kicker {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
  color: var(--gold);
  font-size: 15px;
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

.guide-sidebar h2,
.faq-heading h2 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(44px, 5vw, 68px);
  font-weight: 500;
  letter-spacing: -.035em;
  line-height: .96;
}

.guide-toc {
  display: grid;
  margin-top: 38px;
  border-top: 1px solid var(--line);
}

.guide-toc button {
  display: grid;
  grid-template-columns: 30px minmax(0, 1fr);
  gap: 11px;
  align-items: baseline;
  min-height: 53px;
  padding: 14px 0;
  border: 0;
  border-bottom: 1px solid rgba(212, 175, 106, .12);
  background: transparent;
  color: var(--muted);
  font-size: 15px;
  line-height: 1.45;
  text-align: left;
  cursor: pointer;
  transition: color 250ms ease, padding-left 250ms ease;
}

.guide-toc button span {
  color: var(--gold-dark);
  font-family: var(--font-editorial);
  font-size: 18px;
}

.guide-toc button:hover,
.guide-toc button:focus-visible,
.guide-toc button.is-active {
  padding-left: 8px;
  color: var(--gold-light);
}

.guide-toc button.is-active span {
  color: var(--gold-light);
}

.guide-accordion,
.faq-accordion {
  border-top: 1px solid rgba(212, 175, 106, .42);
}

.accordion-item {
  border-bottom: 1px solid rgba(212, 175, 106, .3);
}

.accordion-item h3 {
  margin: 0;
  width: 100%;
}

.accordion-item h3 button {
  display: grid;
  width: 100%;
  min-height: 72px;
  grid-template-columns: 42px minmax(0, 1fr) 38px;
  align-items: center;
  gap: 16px;
  padding: 14px 8px;
  border: 0;
  background: transparent;
  color: var(--text);
  text-align: left;
  cursor: pointer;
}

.accordion-number {
  color: var(--gold);
  font-family: var(--font-editorial);
  font-size: 23px;
}

.accordion-question {
  font-family: var(--font-editorial);
  font-size: clamp(20px, 2.2vw, 27px);
  font-weight: 500;
  line-height: 1.2;
}

.accordion-indicator {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border: 1px solid rgba(212, 175, 106, .55);
  border-radius: 50%;
  color: var(--gold-light);
  font-family: var(--font-sans);
  font-size: 20px;
  font-weight: 300;
  transition: transform 300ms ease, background-color 300ms ease;
}

.accordion-item h3 button:hover .accordion-indicator,
.accordion-item h3 button:focus-visible .accordion-indicator,
.accordion-item h3 button[aria-expanded='true'] .accordion-indicator {
  transform: rotate(90deg);
  background: rgba(212, 175, 106, .12);
}

.accordion-panel {
  display: grid;
  grid-template-rows: 0fr;
  transition: grid-template-rows 500ms cubic-bezier(.2, .8, .2, 1);
}

.accordion-panel.is-open {
  grid-template-rows: 1fr;
}

.accordion-panel-inner {
  min-height: 0;
  overflow: hidden;
}

.accordion-panel[aria-hidden='true'] {
  visibility: hidden;
}

.accordion-panel.is-open {
  visibility: visible;
}

.guide-panel-copy,
.faq-item .accordion-panel-inner > p {
  margin: 0 8px 20px 58px;
  padding: 20px 22px;
  border-left: 2px solid var(--gold);
  background: var(--surface-2);
  color: var(--muted);
  font-size: 15px;
  line-height: 1.75;
}

.guide-detail {
  margin-top: 17px;
}

.guide-detail h4 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: 20px;
  font-weight: 500;
}

.guide-detail p {
  margin-top: 6px;
}

.faq-section {
  background:
    radial-gradient(ellipse at 100% 50%, rgba(212, 175, 106, .065), transparent 40%),
    var(--surface);
}

.faq-shell {
  grid-template-columns: minmax(0, 1.25fr) minmax(250px, .75fr);
  align-items: start;
}

.faq-heading {
  position: sticky;
  top: 126px;
  justify-self: end;
}

.faq-item .accordion-panel-inner > p {
  margin-left: 58px;
}

@media (max-width: 1023px) {
  .guide-shell,
  .faq-shell {
    gap: 42px;
  }
}

@media (max-width: 767px) {
  .construction-section {
    padding: 64px 0;
  }

  .guide-shell,
  .faq-shell {
    display: flex;
    width: calc(100% - 40px);
    flex-direction: column;
    gap: 32px;
  }

  .guide-sticky,
  .faq-heading {
    position: static;
  }

  .guide-sidebar h2,
  .faq-heading h2 {
    font-size: clamp(40px, 11vw, 50px);
  }

  .guide-toc {
    display: flex;
    gap: 8px;
    margin-top: 22px;
    overflow-x: auto;
    padding-bottom: 7px;
    scroll-snap-type: x mandatory;
  }

  .guide-toc button {
    display: flex;
    min-width: max-content;
    min-height: 44px;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border: 1px solid var(--line);
    font-size: 15px;
    scroll-snap-align: start;
  }

  .guide-toc button.is-active {
    border-color: var(--gold);
    background: rgba(212, 175, 106, .1);
  }

  .guide-accordion,
  .faq-accordion {
    width: 100%;
  }

  .accordion-item h3 button {
    min-height: 72px;
    grid-template-columns: 30px minmax(0, 1fr) 32px;
    gap: 10px;
    padding: 12px 0;
  }

  .accordion-number {
    font-size: 20px;
  }

  .accordion-question {
    font-size: 20px;
  }

  .accordion-indicator {
    width: 30px;
    height: 30px;
  }

  .guide-panel-copy,
  .faq-item .accordion-panel-inner > p {
    margin: 0 0 16px 40px;
    padding: 16px;
    font-size: 15px;
  }

  .faq-heading {
    order: -1;
    justify-self: auto;
  }
}

@media (prefers-reduced-motion: reduce) {
  .guide-toc button,
  .accordion-indicator,
  .accordion-panel {
    transition: none;
  }
}
</style>
