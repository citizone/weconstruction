<template>
  <div ref="heroScrollTrack" class="hero-scroll-track">
    <section
      ref="heroViewport"
      class="hero-section"
      aria-labelledby="hero-title"
    >
      <picture>
        <source media="(max-width: 768px)" srcset="/images/pg-mobile.webp" type="image/webp">
        <source media="(min-width: 769px)" srcset="/images/pg.webp" type="image/webp">
        <!-- <img
          class="hero-image"
          src="/images/pg.webp"
          alt="Biệt thự đương đại với mặt kính rộng và ánh sáng kiến trúc ấm"
          fetchpriority="high"
          width="1920"
          height="1080"
          decoding="async"
        /> -->
        <video class="hero-image" autoplay="true" src="https://demo.awaikenthemes.com/assets/videos/livora-intro-video.mp4" width="1920"
          height="1080"></video>
      </picture>
      <div class="hero-shade"></div>
      <div class="hero-content-container">
        <div class="hero-content-group">
          <div class="hero-content-top">
            <p class="eyebrow hero-eyebrow">
              <span></span>
              <span class="hero-eyebrow-copy">{{ t('home.hero.eyebrow') }}</span>
            </p>
            <h1
              id="hero-title"
              :aria-label="`${t('home.hero.title_1')} ${t('home.hero.title_2')}`"
            >
              <span aria-hidden="true">
                <span
                  v-for="(word, wordIndex) in headingFirstLine"
                  :key="`first-${wordIndex}`"
                  class="hero-heading-word"
                >
                  <span
                    v-for="character in word.characters"
                    :key="character.index"
                    class="hero-character"
                  >{{ character.value }}</span>
                </span>
              </span>
              <br />
              <em aria-hidden="true">
                <span
                  v-for="(word, wordIndex) in headingSecondLine"
                  :key="`second-${wordIndex}`"
                  class="hero-heading-word"
                >
                  <span
                    v-for="character in word.characters"
                    :key="character.index"
                    class="hero-character"
                  >{{ character.value }}</span>
                </span>
              </em>
            </h1>
          </div>
          <div class="hero-content-bottom" :inert="!detailVisible">
            <p class="hero-description">
              <span
                v-for="(word, wordIndex) in descriptionWords"
                :key="`description-${wordIndex}`"
                class="hero-description-word"
              ><span
                  v-for="character in word.characters"
                  :key="character.index"
                  class="hero-description-char"
                  :style="getDescriptionCharStyle(character.index)"
                >{{ character.value }}</span></span>
            </p>
            <NuxtLink class="button-line hero-intro-button" to="/gioi-thieu" :inert="!buttonVisible">
              {{ t('home.hero.btn_intro') }} <span aria-hidden="true">↗</span>
            </NuxtLink>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()
const heroScrollTrack = ref<HTMLElement | null>(null)
const heroViewport = ref<HTMLElement | null>(null)
const detailVisible = ref(false)
const buttonVisible = ref(false)
let scrollFrame = 0
let motionPreference: MediaQueryList | undefined
let prefersReducedMotion = false

const createHeadingWords = (text: string, initialIndex = 0) => {
  let characterIndex = initialIndex

  return text.split(' ').map((word, wordIndex) => {
    if (wordIndex) characterIndex += 1
    return {
      characters: Array.from(word, (value) => ({
        value,
        index: characterIndex++,
      })),
    }
  })
}

const headingFirstLine = computed(() => createHeadingWords(t('home.hero.title_1')))
const headingSecondLine = computed(() =>
  createHeadingWords(
    t('home.hero.title_2'),
    Array.from(t('home.hero.title_1') + ' ').length,
  ),
)
const descriptionText = computed(() => t('home.hero.desc'))
const descriptionWords = computed(() => createHeadingWords(descriptionText.value))
const descriptionCharacters = computed(() => Array.from(descriptionText.value))
const scrollProgress = ref(0)

const getDescriptionCharStyle = (index: number) => {
  const characterProgress = scrollProgress.value * descriptionCharacters.value.length - index
  const revealProgress = clampProgress(characterProgress)

  return {
    opacity: prefersReducedMotion ? 1 : 0.6 + revealProgress * 0.3,
    // transform: prefersReducedMotion
    //   ? 'none'
    //   : `translate3d(0, ${(1 - revealProgress) * 12}px, 0)`,
  }
}

const clampProgress = (value: number) => Math.max(0, Math.min(1, value))

const updateScrollProgress = () => {
  scrollFrame = 0
  const track = heroScrollTrack.value
  const viewport = heroViewport.value
  if (!track || !viewport) return

  const scrollDistance = Math.max(0, track.offsetHeight - window.innerHeight)
  const progress = prefersReducedMotion || scrollDistance === 0
    ? 0
    : clampProgress(-track.getBoundingClientRect().top / scrollDistance)
  scrollProgress.value = progress
  const detailProgress = clampProgress(progress / 0.3)
  const buttonProgress = clampProgress((progress - 0.18) / 0.3)

  detailVisible.value = prefersReducedMotion || progress > 0.01
  buttonVisible.value = prefersReducedMotion || buttonProgress >= 0.95
  viewport.style.setProperty('--hero-scroll-y', `${-progress * scrollDistance * 0.55}px`)
  viewport.style.setProperty('--hero-eyebrow-opacity', `${prefersReducedMotion ? 1 : clampProgress(progress / 0.2)}`)
  viewport.style.setProperty('--hero-detail-progress', `${prefersReducedMotion ? 1 : detailProgress}`)
  viewport.style.setProperty('--hero-button-progress', `${prefersReducedMotion ? 1 : buttonProgress}`)
  viewport.style.setProperty('--hero-detail-y', `${(1 - detailProgress) * 24}px`)
  viewport.style.setProperty('--hero-button-y', `${(1 - buttonProgress) * 24}px`)
}

const scheduleScrollUpdate = () => {
  if (scrollFrame) return
  scrollFrame = window.requestAnimationFrame(updateScrollProgress)
}

const onMotionPreferenceChange = (event: MediaQueryListEvent) => {
  prefersReducedMotion = event.matches
  scheduleScrollUpdate()
}

onMounted(() => {
  motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)')
  prefersReducedMotion = motionPreference.matches
  motionPreference.addEventListener('change', onMotionPreferenceChange)
  window.addEventListener('scroll', scheduleScrollUpdate, { passive: true })
  window.addEventListener('resize', scheduleScrollUpdate, { passive: true })
  updateScrollProgress()
})

onBeforeUnmount(() => {
  motionPreference?.removeEventListener('change', onMotionPreferenceChange)
  window.removeEventListener('scroll', scheduleScrollUpdate)
  window.removeEventListener('resize', scheduleScrollUpdate)
  if (scrollFrame) window.cancelAnimationFrame(scrollFrame)
})
</script>
