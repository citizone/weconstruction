<template>
  <div class="service-handbook-faq">
    <section
      :id="handbook.id"
      class="service-content-section handbook-section"
      :aria-labelledby="handbook.titleId"
    >
      <div class="section-shell handbook-layout">
        <aside class="handbook-aside">
          <div class="handbook-sticky">
            <p class="section-kicker">{{ handbook.eyebrow }}</p>
            <h2 :id="handbook.titleId">{{ handbook.title }}</h2>
            <nav aria-label="Mục lục">
              <ol>
                <li v-for="(item, index) in handbook.items" :key="item.title">
                  <a
                    :href="`#${handbook.itemIdPrefix}-${index + 1}`"
                    :aria-current="activeHandbookIndex === index ? 'location' : undefined"
                    @click="openHandbookItem(index)"
                  >
                    <span>{{ item.title }}</span>
                  </a>
                </li>
              </ol>
            </nav>
          </div>
        </aside>

        <div ref="handbookList" class="handbook-list">
          <details
            v-for="(item, index) in handbook.items"
            :id="`${handbook.itemIdPrefix}-${index + 1}`"
            :key="item.title"
            class="handbook-item"
            :open="openHandbookItems.includes(index)"
            @toggle="onHandbookToggle(index, $event)"
          >
            <summary>
              <span class="accordion-number">{{ String(index + 1).padStart(2, '0') }}</span>
              <span class="accordion-title">{{ item.title }}</span>
              <span class="accordion-icon" aria-hidden="true"></span>
            </summary>
            <div class="accordion-content">
              <p v-if="item.answer">{{ item.answer }}</p>
              <div
                v-for="block in item.blocks"
                :key="`${block.heading || ''}-${block.text}`"
                class="accordion-content-block"
              >
                <h3 v-if="block.heading">{{ block.heading }}</h3>
                <p>{{ block.text }}</p>
              </div>
            </div>
          </details>
        </div>
      </div>
    </section>

    <section
      :id="faq.id"
      class="service-content-section faq-section"
      :aria-labelledby="faq.titleId"
    >
      <div class="section-shell faq-layout" :class="`faq-heading-${faq.headingPosition || 'left'}`">
        <header class="faq-heading">
          <p class="section-kicker">{{ faq.eyebrow }}</p>
          <h2 :id="faq.titleId">{{ faq.title }}</h2>
        </header>

        <div ref="faqList" class="faq-list">
          <details
            v-for="(item, index) in faq.items"
            :id="`${faq.itemIdPrefix}-${index + 1}`"
            :key="item.question"
            class="faq-item"
            :open="openFaqItems.includes(index)"
            @toggle="onFaqToggle(index, $event)"
          >
            <summary>
              <span class="accordion-number">{{ String(index + 1).padStart(2, '0') }}</span>
              <span class="accordion-title">{{ item.question }}</span>
              <span class="accordion-icon" aria-hidden="true"></span>
            </summary>
            <div class="accordion-content">
              <p>{{ item.answer }}</p>
            </div>
          </details>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

interface HandbookBlock {
  heading?: string
  text: string
}

interface HandbookItem {
  title: string
  answer?: string
  blocks?: HandbookBlock[]
}

interface HandbookSection {
  id: string
  titleId: string
  itemIdPrefix: string
  eyebrow: string
  title: string
  items: HandbookItem[]
}

interface FaqItem {
  question: string
  answer: string
}

interface FaqSection {
  id: string
  titleId: string
  itemIdPrefix: string
  eyebrow: string
  title: string
  headingPosition?: 'left' | 'right'
  items: FaqItem[]
}

const props = withDefaults(defineProps<{
  handbook: HandbookSection
  faq: FaqSection
  singleOpen?: boolean
}>(), {
  singleOpen: false,
})

const handbookList = ref<HTMLElement | null>(null)
const faqList = ref<HTMLElement | null>(null)
const activeHandbookIndex = ref(0)
const openHandbookItems = ref<number[]>([0])
const openFaqItems = ref<number[]>([0])
let handbookObserver: IntersectionObserver | undefined

function openHandbookItem(index: number): void {
  activeHandbookIndex.value = index
  const items = handbookList.value?.querySelectorAll<HTMLDetailsElement>('.handbook-item')
  const target = items?.[index]
  if (!target) return

  openHandbookItems.value = props.singleOpen
    ? [index]
    : [...new Set([...openHandbookItems.value, index])]
  target.open = true
  if (props.singleOpen) {
    items.forEach((item, itemIndex) => {
      if (itemIndex !== index) item.open = false
    })
  }
}

function onHandbookToggle(index: number, event: Event): void {
  onToggle(handbookList, openHandbookItems, index, event)
}

function onFaqToggle(index: number, event: Event): void {
  onToggle(faqList, openFaqItems, index, event)
}

function onToggle(
  list: typeof handbookList,
  openItems: typeof openHandbookItems,
  index: number,
  event: Event,
): void {
  const target = event.currentTarget
  if (!(target instanceof HTMLDetailsElement)) return

  const items = list.value?.querySelectorAll<HTMLDetailsElement>('details')
  if (target.open) {
    openItems.value = props.singleOpen
      ? [index]
      : [...new Set([...openItems.value, index])]
  } else {
    openItems.value = openItems.value.filter(itemIndex => itemIndex !== index)
  }

  if (target.open && props.singleOpen && items) {
    items.forEach((item, itemIndex) => {
      if (itemIndex !== index) item.open = false
    })
  }
}

onMounted(() => {
  const items = handbookList.value?.querySelectorAll<HTMLElement>('.handbook-item')
  if (!items?.length || !('IntersectionObserver' in window)) return

  handbookObserver = new IntersectionObserver((entries) => {
    const visible = entries
      .filter(entry => entry.isIntersecting)
      .sort((left, right) => left.boundingClientRect.top - right.boundingClientRect.top)[0]
    if (!visible) return

    const index = [...items].indexOf(visible.target as HTMLElement)
    if (index >= 0) activeHandbookIndex.value = index
  }, {
    rootMargin: '-22% 0px -62% 0px',
    threshold: 0,
  })

  items.forEach(item => handbookObserver?.observe(item))
})

onBeforeUnmount(() => handbookObserver?.disconnect())
</script>

<style scoped>
.service-content-section {
  position: relative;
  padding: clamp(72px, 8vw, 124px) 0;
  scroll-margin-top: 96px;
}

.handbook-section {
  background:
    radial-gradient(ellipse at 2% 28%, rgba(212, 175, 106, .08), transparent 38%),
    var(--surface, #171715);
}

.faq-section {
  background:
    radial-gradient(ellipse at 100% 52%, rgba(212, 175, 106, .1), transparent 40%),
    var(--bg, #0e0e0d);
}

.section-shell {
  display: flex;
  width: min(var(--service-content-max, 1440px), calc(100% - var(--service-content-gutter, 20px) - var(--service-content-gutter, 20px)));
  align-items: flex-start;
  gap: clamp(36px, 7vw, 96px);
  margin: 0 auto;
}

.handbook-aside,
.faq-heading {
  flex: 0 0 clamp(240px, 32%, 420px);
  min-width: 0;
  padding-left: clamp(18px, 2.4vw, 32px);
  border-left: 1px solid rgba(212, 175, 106, .62);
}

.faq-heading,
.handbook-sticky {
  position: sticky;
  top: 112px;
}

.section-kicker {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
  color: var(--color-gold, #d4af6a);
  font-size: var(--font-size-medium);
  font-weight: 600;
  letter-spacing: .16em;
}

.section-kicker::after {
  width: 42px;
  height: 1px;
  flex: 0 0 42px;
  background: currentColor;
  content: '';
}

.handbook-aside h2,
.faq-heading h2 {
  margin: 0;
  color: var(--color-text, #f2efe8);
  font-family: var(--font-editorial, var(--font-heading, Georgia, serif));
  font-size: var(--font-size-large);
  font-weight: 500;
  letter-spacing: -.035em;
  line-height: 1.02;
}

.handbook-aside nav {
  margin-top: 30px;
}

.handbook-aside ol {
  margin: 0;
  padding-left: 24px;
  color: var(--color-gold, #d4af6a);
  list-style-type: decimal-leading-zero;
}

.handbook-aside li {
  padding: 0;
  border-top: 1px solid rgba(245, 242, 235, .14);
}

.handbook-aside li::marker {
  color: var(--color-gold, #d4af6a);
  font-family: var(--font-editorial, Georgia, serif);
  font-size: var(--font-size-medium);
}

.handbook-aside a {
  display: block;
  padding: 13px 0;
  color: var(--color-muted, #b3aea2);
  font-size: var(--font-size-medium);
  line-height: 1.6;
  text-decoration: none;
  transition: color .2s ease, padding-left .2s ease;
}

.handbook-aside a:hover,
.handbook-aside a:focus-visible,
.handbook-aside a[aria-current='location'] {
  padding-left: 6px;
  color: var(--color-champagne, #e8c77f);
}

.handbook-list,
.faq-list {
  flex: 1 1 0;
  min-width: 0;
  border-top: 1px solid rgba(212, 175, 106, .42);
}

.handbook-item,
.faq-item {
  border-bottom: 1px solid rgba(212, 175, 106, .3);
  transition: background-color .25s ease;
}

.handbook-item[open],
.faq-item[open] {
  background: linear-gradient(90deg, rgba(212, 175, 106, .08), transparent 78%);
}

.handbook-item summary,
.faq-item summary {
  display: flex;
  min-height: 82px;
  align-items: center;
  gap: 18px;
  padding: 18px 8px;
  color: var(--color-text, #f2efe8);
  font-family: var(--font-editorial, var(--font-heading, Georgia, serif));
  font-size: var(--font-size-large);
  font-weight: 500;
  line-height: 1.35;
  list-style: none;
  cursor: pointer;
  transition: color .2s ease;
}

.handbook-item summary::-webkit-details-marker,
.faq-item summary::-webkit-details-marker {
  display: none;
}

.handbook-item summary:hover,
.faq-item summary:hover,
.handbook-item[open] > summary,
.faq-item[open] > summary {
  color: var(--color-champagne, #e8c77f);
}

.accordion-number {
  flex: 0 0 38px;
  color: var(--color-gold, #d4af6a);
  font-family: var(--font-editorial, Georgia, serif);
  font-size: var(--font-size-medium);
  line-height: 1;
}

.accordion-title {
  flex: 1 1 auto;
  min-width: 0;
}

.accordion-icon {
  position: relative;
  width: 36px;
  height: 36px;
  flex: 0 0 36px;
  border: 1px solid rgba(212, 175, 106, .55);
  border-radius: 50%;
  color: var(--color-gold, #d4af6a);
  transition: background-color .2s ease;
}

.accordion-icon::before,
.accordion-icon::after {
  position: absolute;
  top: 17px;
  left: 11px;
  width: 12px;
  height: 1px;
  background: currentColor;
  content: '';
}

.accordion-icon::after {
  transform: rotate(90deg);
  transition: transform .25s ease;
}

.handbook-item[open] .accordion-icon,
.faq-item[open] .accordion-icon {
  background: rgba(212, 175, 106, .12);
}

.handbook-item[open] .accordion-icon::after,
.faq-item[open] .accordion-icon::after {
  transform: rotate(0);
}

.accordion-content {
  margin: 0 20px 24px 56px;
  padding: 0 0 0 clamp(18px, 3vw, 42px);
  border-left: 1px solid rgba(212, 175, 106, .48);
  color: var(--color-muted, #b3aea2);
  font-size: var(--font-size-medium);
  line-height: 1.8;
}

.accordion-content-block + .accordion-content-block {
  margin-top: 17px;
}

.accordion-content h3 {
  margin: 0 0 5px;
  color: var(--color-text, #f2efe8);
  font-size: var(--font-size-medium);
  font-weight: 600;
  line-height: 1.5;
}

.accordion-content p {
  margin: 0;
  font-size: inherit;
}

.faq-heading-right .faq-heading {
  order: 2;
}

.faq-heading-right .faq-list {
  order: 1;
}

@media (max-width: 760px) {
  .service-content-section {
    padding: 64px 0;
  }

  .section-shell {
    width: min(var(--service-content-max, 1440px), calc(100% - var(--service-content-gutter, 20px) - var(--service-content-gutter, 20px)));
    flex-direction: column;
    gap: 30px;
  }

  .handbook-aside,
  .faq-heading {
    position: static;
    flex: 0 0 auto;
    width: 100%;
  }

  .handbook-sticky {
    position: static;
  }

  .handbook-aside nav {
    margin-top: 22px;
  }

  .handbook-aside ol {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    margin: 0 -20px;
    padding: 0 20px 8px;
    list-style: none;
    scroll-snap-type: x mandatory;
  }

  .handbook-aside li {
    flex: 0 0 max-content;
    border: 1px solid rgba(212, 175, 106, .3);
    scroll-snap-align: start;
  }

  .handbook-aside a {
    padding: 10px 12px;
  }

  .handbook-list,
  .faq-list {
    width: 100%;
  }

  .faq-heading-right .faq-heading {
    order: -1;
  }

  .handbook-item summary,
  .faq-item summary {
    min-height: 70px;
    gap: 12px;
    padding: 14px 0;
    font-size: var(--font-size-medium);
  }

  .accordion-number {
    flex-basis: 30px;
    font-size: var(--font-size-medium);
  }

  .accordion-icon {
    width: 32px;
    height: 32px;
    flex-basis: 32px;
  }

  .accordion-icon::before,
  .accordion-icon::after {
    top: 15px;
    left: 9px;
  }

  .accordion-content {
    margin: 0 0 20px 42px;
    padding-left: 16px;
    font-size: var(--font-size-medium);
  }
}

@media (prefers-reduced-motion: reduce) {
  .handbook-aside a,
  .handbook-item,
  .handbook-item summary,
  .faq-item,
  .faq-item summary,
  .accordion-icon,
  .accordion-icon::after {
    transition: none;
  }
}
</style>
