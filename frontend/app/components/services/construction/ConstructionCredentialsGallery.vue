<template>
  <div class="portfolio-sections">
    <section id="nang-luc-ho-so" class="construction-section credentials-section">
      <div class="portfolio-shell">
        <header class="portfolio-heading construction-reveal-target">
          <div>
            <p class="section-kicker">{{ credentials.eyebrow }}</p>
            <h2>{{ credentials.title }}</h2>
          </div>
          <p class="portfolio-lead">{{ credentials.description }}</p>
        </header>

        <div class="credential-grid">
          <article
            v-for="(item, index) in credentials.items"
            :key="item.title"
            class="credential-card construction-reveal-target"
            :style="{ '--card-index': index }"
          >
            <div class="credential-document" aria-hidden="true">
              <span class="document-brand">WECONS</span>
              <span class="document-kicker">{{ item.kicker }}</span>
              <span class="document-lines"></span>
              <span class="document-image-placeholder">{{ item.imageLabel }}</span>
              <span class="document-placeholder-tag">[PLACEHOLDER]</span>
              <span class="document-stamp">W</span>
            </div>
            <div class="credential-copy">
              <span class="credential-index">{{ String(index + 1).padStart(2, '0') }}</span>
              <h3>{{ item.title }}</h3>
              <p>{{ item.description }}</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section id="cong-trinh-i" class="construction-section editorial-gallery-section">
      <div class="portfolio-shell">
        <header class="gallery-heading construction-reveal-target">
          <div>
            <p class="section-kicker">{{ gallery.eyebrow }}</p>
            <h2>{{ gallery.title }}</h2>
          </div>
          <p class="gallery-lead">{{ gallery.description }}</p>
        </header>

        <div
          ref="galleryTrack"
          class="editorial-gallery"
          :aria-label="gallery.title"
          @scroll.passive="updateActiveImage"
        >
          <article
            v-for="(item, index) in gallery.items"
            :key="item.title"
            class="editorial-project construction-reveal-target"
            :style="{ '--gallery-index': index }"
          >
            <div class="editorial-image">
              <img
                :src="item.image"
                :alt="item.alt"
                width="900"
                height="1200"
                loading="lazy"
                @error="onImageError"
              >
              <span class="editorial-image-number" aria-hidden="true">
                {{ String(index + 1).padStart(2, '0') }}
              </span>
              <span class="editorial-image-shade" aria-hidden="true"></span>
              <div class="editorial-caption">
                <p>{{ item.kicker }}</p>
                <h3>{{ item.title }}</h3>
                <span>{{ item.description }}</span>
              </div>
            </div>
          </article>
        </div>

        <div class="gallery-indicator" role="group" :aria-label="gallery.title">
          <button
            v-for="(item, index) in gallery.items"
            :key="item.title"
            type="button"
            :aria-label="String(index + 1).padStart(2, '0')"
            :aria-current="activeImage === index ? 'true' : undefined"
            @click="selectImage(index)"
          >
            <span></span>
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { constructionServiceContent } from '~/data/constructionServiceContent'

const credentials = constructionServiceContent.credentials
const gallery = constructionServiceContent.editorialProjects
const galleryTrack = ref<HTMLElement | null>(null)
const activeImage = ref(0)

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = '/images/pg.webp'
}

function updateActiveImage(): void {
  const track = galleryTrack.value
  if (!track) return
  const cards = [...track.querySelectorAll<HTMLElement>('.editorial-project')]
  const trackCenter = track.scrollLeft + track.clientWidth / 2
  activeImage.value = cards.reduce((nearest, card, index) => {
    const center = card.offsetLeft + card.offsetWidth / 2
    const nearestCenter = cards[nearest].offsetLeft + cards[nearest].offsetWidth / 2
    return Math.abs(center - trackCenter) < Math.abs(nearestCenter - trackCenter) ? index : nearest
  }, 0)
}

function selectImage(index: number): void {
  const card = galleryTrack.value?.querySelectorAll<HTMLElement>('.editorial-project')[index]
  if (!card) return
  card.scrollIntoView({
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
    block: 'nearest',
    inline: 'center',
  })
  activeImage.value = index
}
</script>

<style scoped>
.construction-section {
  position: relative;
  padding: clamp(86px, 9vw, 136px) 0;
  scroll-margin-top: 90px;
}

.portfolio-shell {
  width: min(var(--service-content-max, 1440px), calc(100% - var(--service-content-gutter, 20px) - var(--service-content-gutter, 20px)));
  margin: 0 auto;
}

.credentials-section {
  overflow: hidden;
  /* background:
    radial-gradient(ellipse at 4% 12%, rgba(212, 175, 106, .09), transparent 34%),
    var(--bg); */
}

.portfolio-heading,
.gallery-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 42px;
  margin-bottom: clamp(36px, 5vw, 64px);
}

.section-kicker {
  display: flex;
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

h2,
h3,
p {
  margin: 0;
}

.portfolio-heading h2,
.gallery-heading h2 {
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  font-weight: 500;
  letter-spacing: -.035em;
  line-height: .98;
}

.portfolio-lead,
.gallery-lead {
  max-width: 470px;
  color: var(--muted);
  font-size: var(--font-size-medium);
  line-height: 1.75;
}

.credential-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: clamp(18px, 3vw, 42px);
}

.credential-card {
  position: relative;
  display: grid;
  min-height: 348px;
  grid-template-columns: minmax(160px, .75fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(20px, 3vw, 42px);
  overflow: hidden;
  padding: clamp(20px, 3vw, 36px);
  border: 1px solid rgba(212, 175, 106, .28);
  background:
    linear-gradient(120deg, rgba(212, 175, 106, .13), transparent 70%),
    var(--surface);
}

.credential-card::after {
  position: absolute;
  right: -54px;
  bottom: -96px;
  width: 240px;
  height: 240px;
  border: 1px solid rgba(212, 175, 106, .2);
  border-radius: 50%;
  content: '';
  pointer-events: none;
}

.credential-document {
  position: relative;
  display: flex;
  min-height: 260px;
  flex-direction: column;
  justify-content: flex-start;
  overflow: hidden;
  padding: 18px;
  border: 1px solid rgba(232, 199, 127, .6);
  background:
    linear-gradient(155deg, rgba(232, 199, 127, .16), transparent 45%),
    repeating-linear-gradient(0deg, transparent 0 17px, rgba(212, 175, 106, .045) 18px),
    #171715;
  box-shadow: 0 22px 40px rgba(0, 0, 0, .35);
  transform: perspective(800px) rotateY(-7deg) rotateZ(-2deg);
  transition: transform 500ms cubic-bezier(.2, .8, .2, 1), box-shadow 500ms ease;
}

.credential-card:hover .credential-document,
.credential-card:focus-within .credential-document {
  transform: perspective(800px) rotateY(0) rotateZ(0) translateY(-4px);
  box-shadow: 0 28px 54px rgba(0, 0, 0, .44);
}

.document-brand {
  color: var(--gold-light);
  font-family: var(--font-editorial);
  font-size: var(--font-size-medium);
  letter-spacing: .08em;
}

.document-kicker {
  margin-top: 25px;
  color: var(--text);
  font-size: var(--font-size-medium);
  letter-spacing: .14em;
}

.document-lines {
  display: block;
  width: 100%;
  height: 42px;
  margin-top: 15px;
  background: repeating-linear-gradient(180deg, rgba(242, 239, 232, .22) 0 1px, transparent 1px 9px);
  opacity: .7;
}

.document-image-placeholder {
  display: grid;
  min-height: 64px;
  place-items: center;
  margin-top: auto;
  border: 1px dashed rgba(212, 175, 106, .58);
  color: var(--muted);
  font-size: var(--font-size-medium);
  letter-spacing: .1em;
}

.document-placeholder-tag {
  margin-top: 8px;
  color: var(--gold-light);
  font-size: var(--font-size-medium);
  letter-spacing: .12em;
}

.document-stamp {
  position: absolute;
  right: 12px;
  top: 62px;
  display: grid;
  width: 36px;
  height: 36px;
  place-items: center;
  border: 1px solid rgba(212, 175, 106, .66);
  border-radius: 50%;
  color: var(--gold);
  font-family: var(--font-editorial);
}

.credential-copy {
  position: relative;
  z-index: 1;
}

.credential-index {
  color: rgba(212, 175, 106, .7);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
}

.credential-copy h3 {
  margin-top: 12px;
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  font-weight: 500;
  line-height: 1.15;
}

.credential-copy p {
  margin-top: 12px;
  color: var(--muted);
  font-size: var(--font-size-medium);
  line-height: 1.7;
}

.editorial-gallery-section {
  overflow: hidden;
  background: var(--surface-2);
}

.gallery-heading {
  align-items: flex-end;
}

.gallery-lead {
  max-width: 430px;
}

.editorial-gallery {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  align-items: start;
  gap: clamp(14px, 2vw, 28px);
}

.editorial-project {
  position: relative;
  min-width: 0;
}

.editorial-project:nth-child(2) {
  margin-top: 78px;
}

.editorial-project:nth-child(3) {
  margin-top: 28px;
}

.editorial-image {
  position: relative;
  aspect-ratio: .79;
  overflow: hidden;
  background: var(--surface);
}

.editorial-image img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 700ms cubic-bezier(.2, .8, .2, 1);
}

.editorial-project:hover img,
.editorial-project:focus-within img {
  transform: scale(1.05);
}

.editorial-image-number {
  position: absolute;
  z-index: 2;
  top: 12px;
  left: 16px;
  color: rgba(232, 199, 127, .7);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  line-height: .85;
  pointer-events: none;
}

.editorial-image-shade {
  position: absolute;
  inset: 20% 0 0;
  background: linear-gradient(180deg, transparent, rgba(14, 14, 13, .86));
  opacity: .88;
  transition: opacity 400ms ease;
}

.editorial-caption {
  position: absolute;
  right: 0;
  bottom: 0;
  left: 0;
  z-index: 2;
  padding: 30px clamp(16px, 2vw, 26px);
  transform: translateY(14px);
  transition: transform 500ms cubic-bezier(.2, .8, .2, 1);
}

.editorial-project:hover .editorial-caption,
.editorial-project:focus-within .editorial-caption {
  transform: translateY(0);
}

.editorial-caption > p {
  color: var(--gold-light);
  font-size: var(--font-size-medium);
  font-weight: 600;
  letter-spacing: .17em;
  opacity: 0;
  transform: translateY(8px);
  transition: opacity 350ms ease, transform 350ms ease;
}

.editorial-project:hover .editorial-caption > p,
.editorial-project:focus-within .editorial-caption > p {
  opacity: 1;
  transform: translateY(0);
}

.editorial-caption h3 {
  margin-top: 8px;
  color: var(--text);
  font-family: var(--font-editorial);
  font-size: var(--font-size-large);
  font-weight: 500;
  line-height: 1.1;
}

.editorial-caption > span {
  display: block;
  max-height: 0;
  overflow: hidden;
  color: var(--muted);
  font-size: var(--font-size-medium);
  line-height: 1.6;
  opacity: 0;
  transition: max-height 350ms ease, opacity 350ms ease, margin 350ms ease;
}

.editorial-project:hover .editorial-caption > span,
.editorial-project:focus-within .editorial-caption > span {
  max-height: 90px;
  margin-top: 8px;
  opacity: 1;
}

.gallery-indicator {
  display: none;
}

.gallery-note {
  margin-top: 30px;
  color: var(--muted);
  font-size: var(--font-size-medium);
  line-height: 1.65;
}

@media (max-width: 900px) {
  .credential-card {
    grid-template-columns: minmax(130px, .7fr) minmax(0, 1fr);
    min-height: 310px;
    gap: 18px;
    padding: 20px;
  }

  .credential-document {
    min-height: 220px;
    padding: 13px;
  }
}

@media (max-width: 767px) {
  .construction-section {
    padding: 64px 0;
  }

  .portfolio-heading,
  .gallery-heading {
    display: block;
    margin-bottom: 30px;
  }

  .portfolio-heading h2,
  .gallery-heading h2 {
    font-size: var(--font-size-large);
  }

  .portfolio-lead,
  .gallery-lead {
    margin-top: 16px;
  }

  .credential-grid {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .credential-card {
    min-height: 280px;
    grid-template-columns: minmax(120px, .72fr) minmax(0, 1fr);
  }

  .credential-document {
    min-height: 220px;
  }

  .credential-copy h3 {
    font-size: var(--font-size-large);
  }

  .editorial-gallery {
    display: flex;
    gap: 14px;
    overflow-x: auto;
    overscroll-behavior-x: contain;
    padding-bottom: 6px;
    scroll-snap-type: x mandatory;
    scrollbar-width: none;
  }

  .editorial-gallery::-webkit-scrollbar {
    display: none;
  }

  .editorial-project,
  .editorial-project:nth-child(2),
  .editorial-project:nth-child(3) {
    width: min(82vw, 390px);
    flex: 0 0 min(82vw, 390px);
    margin-top: 0;
    scroll-snap-align: center;
  }

  .editorial-image {
    aspect-ratio: .86;
  }

  .editorial-caption {
    transform: none;
  }

  .editorial-caption > p,
  .editorial-caption > span {
    max-height: none;
    margin-top: 8px;
    opacity: 1;
    transform: none;
  }

  .gallery-indicator {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 16px;
  }

  .gallery-indicator button {
    display: grid;
    width: 32px;
    height: 32px;
    place-items: center;
    border: 0;
    background: transparent;
  }

  .gallery-indicator button span {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: rgba(242, 239, 232, .35);
    transition: width 250ms ease, border-radius 250ms ease, background-color 250ms ease;
  }

  .gallery-indicator button[aria-current='true'] span {
    width: 24px;
    border-radius: 8px;
    background: var(--gold);
  }
}

@media (prefers-reduced-motion: reduce) {
  .credential-document,
  .editorial-image img,
  .editorial-caption,
  .editorial-caption > p,
  .editorial-caption > span,
  .gallery-indicator button span {
    transition: none;
  }
}
</style>
