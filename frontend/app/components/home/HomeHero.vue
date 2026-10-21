<template>
  <section
    class="hero-section"
    :class="{ 'hero-animation-active': animationActive }"
    aria-labelledby="hero-title"
  >
    <picture>
      <source media="(max-width: 768px)" srcset="/images/pg-mobile.webp" type="image/webp">
      <source media="(min-width: 769px)" srcset="/images/pg.webp" type="image/webp">
      <img
        class="hero-image"
        src="/images/pg.webp"
        alt="Biệt thự đương đại với mặt kính rộng và ánh sáng kiến trúc ấm"
        fetchpriority="high"
        width="1920"
        height="1080"
        decoding="async"
      />
    </picture>
    <div class="hero-shade"></div>
    <div class="hero-content-sticky">
      <div class="hero-content-container">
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
                {{ wordIndex ? " " : "" }}
                <span
                  v-for="character in word.characters"
                  :key="character.index"
                  class="hero-character"
                  :style="{ '--character-index': character.index }"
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
                {{ wordIndex ? " " : "" }}
                <span
                  v-for="character in word.characters"
                  :key="character.index"
                  class="hero-character"
                  :style="{ '--character-index': character.index }"
                >{{ character.value }}</span>
              </span>
            </em>
          </h1>
        </div>
        <div class="hero-content-bottom">
          <NuxtLink class="button-line hero-intro-button" to="/gioi-thieu">
            {{ t('home.hero.btn_intro') }} <span aria-hidden="true">↗</span>
          </NuxtLink>
          <p class="hero-description">
            {{ t('home.hero.desc') }}
          </p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { useI18n } from "~/composables/useI18n";

const { t } = useI18n();
const animationActive = ref(false);

const createHeadingWords = (text: string, initialIndex = 0) => {
  let characterIndex = initialIndex;

  return text.split("").map((word, wordIndex) => {
    if (wordIndex) characterIndex += 1;

    return {
      characters: Array.from(word, (value) => ({
        value,
        index: characterIndex++,
      })),
    };
  });
};

const headingFirstLine = computed(() => createHeadingWords(t('home.hero.title_1')));
const headingSecondLine = computed(() =>
  createHeadingWords(
    t('home.hero.title_2'),
    Array.from(t('home.hero.title_1') + " ").length
  )
);

onMounted(() => {
  if (!window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    animationActive.value = true;
  }
});
</script>
