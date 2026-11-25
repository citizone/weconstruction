<template>
  <section id="tieu-chuan-dich-vu" class="construction-section standards-section">
    <div class="standards-shell">
      <div class="standards-visual construction-reveal-target">
        <div class="standards-visual-sticky">
          <p class="section-kicker">{{ content.eyebrow }}</p>
          <h2>{{ content.title }}</h2>
          <span class="gold-rule" aria-hidden="true"></span>
          <figure class="standards-image">
            <img
              src="/images/image-1.webp"
              alt="Hình ảnh tham khảo công trình nhà ở đang triển khai"
              width="900"
              height="1200"
              loading="lazy"
              @error="onImageError"
            >
            <span class="image-index" aria-hidden="true">03</span>
          </figure>
        </div>
      </div>

      <div class="standards-content">
        <p class="standards-lead construction-reveal-target">{{ content.description }}</p>

        <article
          v-for="(item, index) in content.items"
          :key="item.title"
          class="standard-card construction-reveal-target"
          :style="{ '--card-index': index }"
        >
          <span class="standard-index">{{ String(index + 1).padStart(2, '0') }}</span>
          <span class="standard-icon" aria-hidden="true">
            <svg v-if="index === 0" viewBox="0 0 32 32" fill="none">
              <path d="M7 25h18M10 21h12M12 17l3-10h3l3 10M13 14h8M9 25l2-4m12 4-2-4" />
            </svg>
            <svg v-else-if="index === 1" viewBox="0 0 32 32" fill="none">
              <path d="M5 25h22M8 21V8h16v13M12 12h8M12 16h8M12 20h4M9 25l2-4m12 4-2-4" />
            </svg>
            <svg v-else viewBox="0 0 32 32" fill="none">
              <path d="m7 16 6 6L25 9M6 27h20" />
            </svg>
          </span>
          <div>
            <h3>{{ item.title }}</h3>
            <p>{{ item.description }}</p>
          </div>
        </article>

        <blockquote class="standards-quote construction-reveal-target">
          <span aria-hidden="true"></span>
          <p>{{ content.closing }}</p>
        </blockquote>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { constructionServiceContent } from '~/data/constructionServiceContent'

const content = constructionServiceContent.standards

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = '/images/pg.webp'
}
</script>

<style scoped>
.construction-section {
  position: relative;
  padding: clamp(48px, 5vw, 76px) 0;
  scroll-margin-top: 90px;
}

.standards-section {
  background:
    radial-gradient(ellipse at 92% 10%, rgba(212, 175, 106, .07), transparent 36%),
    var(--surface-2);
}

.standards-shell {
  display: grid;
  grid-template-columns: minmax(270px, .75fr) minmax(0, 1.25fr);
  gap: clamp(40px, 6vw, 96px);
  width: min(1160px, calc(100% - clamp(28px, 7vw, 112px) * 2));
  margin: 0 auto;
}

.standards-visual-sticky {
  position: sticky;
  top: 132px;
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
p {
  margin: 0;
}

.standards-visual h2 {
  max-width: 470px;
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: clamp(40px, 4.5vw, 58px);
  font-weight: 500;
  letter-spacing: -.035em;
  line-height: .96;
}

.gold-rule {
  display: block;
  width: 64px;
  height: 1px;
  margin: 22px 0;
  background: var(--gold);
}

.standards-image {
  position: relative;
  width: min(100%, 320px);
  aspect-ratio: .79;
  margin: 0;
  overflow: hidden;
  border: 1px solid rgba(212, 175, 106, .45);
  border-radius: 48% 48% 4px 4px;
  background:
    linear-gradient(145deg, rgba(212, 175, 106, .2), transparent 45%),
    var(--surface);
}

.standards-image::after {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(14, 14, 13, .02), rgba(14, 14, 13, .58));
  content: '';
}

.standards-image img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 700ms cubic-bezier(.2, .8, .2, 1);
}

.standards-image:hover img {
  transform: scale(1.035);
}

.image-index {
  position: absolute;
  z-index: 1;
  right: 18px;
  bottom: 14px;
  color: rgba(232, 199, 127, .75);
  font-family: var(--font-editorial);
  font-size: 56px;
  line-height: 1;
}

.standards-content {
  padding-top: 10px;
}

.standards-lead {
  margin-bottom: 24px;
  color: var(--text);
  font-size: clamp(16px, 1.8vw, 20px);
  line-height: 1.55;
}

.standard-card {
  display: grid;
  grid-template-columns: 32px 38px minmax(0, 1fr);
  align-items: start;
  gap: 14px;
  padding: 16px 0;
  border-top: 1px solid rgba(212, 175, 106, .22);
}

.standard-index {
  padding-top: 7px;
  color: var(--gold);
  font-family: var(--font-editorial);
  font-size: 20px;
}

.standard-icon {
  display: grid;
  width: 36px;
  height: 36px;
  place-items: center;
  border: 1px solid rgba(212, 175, 106, .45);
  border-radius: 50%;
}

.standard-icon svg {
  width: 20px;
  height: 20px;
  stroke: var(--gold-light);
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.4;
}

.standard-card h3 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: 22px;
  font-weight: 500;
  line-height: 1.2;
}

.standard-card p {
  margin-top: 6px;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.55;
}

.standards-quote {
  position: relative;
  margin-top: 20px;
  padding: 18px 20px 18px 24px;
  border-left: 2px solid var(--gold);
  background: linear-gradient(90deg, rgba(212, 175, 106, .09), transparent);
  color: var(--text);
  font-size: 15px;
  font-style: italic;
  line-height: 1.75;
}

@media (max-width: 1023px) {
  .standards-shell {
    grid-template-columns: minmax(230px, .7fr) minmax(0, 1.3fr);
    gap: 32px;
  }
}

@media (max-width: 767px) {
  .construction-section {
    padding: 52px 0;
  }

  .standards-shell {
    display: block;
    width: calc(100% - 40px);
  }

  .standards-visual-sticky {
    position: static;
  }

  .standards-visual h2 {
    font-size: clamp(40px, 11vw, 50px);
  }

  .standards-image {
    width: min(70%, 280px);
    margin: 22px 0 28px auto;
  }

  .standard-card {
    grid-template-columns: 32px 38px minmax(0, 1fr);
    gap: 12px;
    padding: 14px 0;
  }

  .standard-icon {
    width: 36px;
    height: 36px;
  }

  .standard-card h3 {
    font-size: 20px;
  }

  .standard-card p {
    font-size: 14px;
  }

  .standards-quote {
    padding: 16px 16px 16px 20px;
    font-size: 15px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .standards-image img {
    transition: none;
  }
}
</style>
