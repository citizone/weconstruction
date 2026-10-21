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
            <span></span
            ><span class="hero-eyebrow-copy"
              >WECONS JSC · CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS</span
            >
          </p>
          <h1
            id="hero-title"
            aria-label="Kiến tạo không gian sống hiện đại, cao cấp"
          >
            <span aria-hidden="true"
              ><span
                v-for="(word, wordIndex) in headingFirstLine"
                :key="`first-${wordIndex}`"
                class="hero-heading-word"
                >{{ wordIndex ? " " : ""
                }}<span
                  v-for="character in word.characters"
                  :key="character.index"
                  class="hero-character"
                  :style="{ '--character-index': character.index }"
                  >{{ character.value }}</span
                ></span
              ></span
            ><br /><em aria-hidden="true"
              ><span
                v-for="(word, wordIndex) in headingSecondLine"
                :key="`second-${wordIndex}`"
                class="hero-heading-word"
                >{{ wordIndex ? " " : ""
                }}<span
                  v-for="character in word.characters"
                  :key="character.index"
                  class="hero-character"
                  :style="{ '--character-index': character.index }"
                  >{{ character.value }}</span
                ></span
              ></em
            >
          </h1>
        </div>
        <div class="hero-content-bottom">
          <a class="button-line hero-intro-button" href="/gioi-thieu"
            >GIỚI THIỆU <span aria-hidden="true">↗</span></a
          >
          <p class="hero-description">
            WECONS (MST: 0305361561) là đơn vị tổng thầu thiết kế kiến trúc và
            thi công xây dựng trọn gói uy tín hàng đầu với hơn 17 năm kinh
            nghiệm — khẳng định chất lượng vững bền và thẩm mỹ đẳng cấp.
          </p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onMounted, ref } from "vue";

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
const headingFirstLine = createHeadingWords("Kiến tạo không gian");
const headingSecondLine = createHeadingWords(
  "sống hiện đại, cao cấp",
  Array.from("Kiến tạo không gian ").length,
);

onMounted(() => {
  if (!window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    animationActive.value = true;
  }
});
</script>
