<template>
  <section class="hero-section" aria-labelledby="hero-title">
    <img class="hero-image" src="/images/pg.png" alt="Biệt thự đương đại với mặt kính rộng và ánh sáng kiến trúc ấm" fetchpriority="high" width="768" height="768">
    <div class="hero-shade"></div>
    <div class="hero-content">
      <p class="eyebrow"><span></span> THIẾT KẾ & THI CÔNG KIẾN TRÚC</p>
      <h1 id="hero-title">
        <span v-for="character in headingLines.first" :key="character.key" class="hero-character" :style="{ animationDelay: `${character.index * 40}ms` }">{{ character.value }}</span><br>
        <span v-for="character in headingLines.second" :key="character.key" class="hero-character" :style="{ animationDelay: `${character.index * 40}ms` }">{{ character.value }}</span><span class="hero-last-line"><span v-for="character in headingLines.third" :key="character.key" class="hero-character" :style="{ animationDelay: `${character.index * 40}ms` }">{{ character.value }}</span></span><br>
        <em><span v-for="character in headingLines.fourth" :key="character.key" class="hero-character" :style="{ animationDelay: `${character.index * 40}ms` }">{{ character.value }}</span></em>
      </h1>
      <p class="hero-description">Giải pháp thiết kế và thi công nhà ở trọn gói, kết hợp thẩm mỹ kiến trúc, công năng tối ưu và chất lượng bền vững.</p>
      <div class="hero-actions">
        <a class="button-gold" href="#consultation">
          NHẬN TƯ VẤN
          <span class="cta-arrow" aria-hidden="true"><img src="/images/right-arrow.gif" alt=""></span>
        </a>
        <a class="button-line" href="#projects">KHÁM PHÁ DỰ ÁN <span aria-hidden="true">↓</span></a>
      </div>
      <p class="hero-trust">Thiết kế chỉn chu <i>·</i> Thi công minh bạch <i>·</i> Đồng hành tận tâm</p>
    </div>
    <div class="hero-caption"><span>KIẾN TRÚC ĐƯƠNG ĐẠI</span><span>01 — 04</span></div>
    <a class="hero-scroll" href="#about" aria-label="Cuộn đến phần giới thiệu"><span></span> CUỘN ĐỂ KHÁM PHÁ</a>
  </section>
</template>

<script setup lang="ts">
const splitCharacters = (text: string, offset: number) =>
  Array.from(text.normalize('NFC'), (value, index) => ({
    value,
    index: offset + index,
    key: `${offset + index}-${value}`,
  }))

const firstLine = 'KIẾN TẠO'
const secondLine = 'KHÔNG GIAN '
const thirdLine = 'SỐNG'
const fourthLine = 'ĐẲNG CẤP'
const firstChars = splitCharacters(firstLine, 0)
const secondChars = splitCharacters(secondLine, firstChars.length)
const thirdChars = splitCharacters(thirdLine, firstChars.length + secondChars.length)
const fourthChars = splitCharacters(fourthLine, firstChars.length + secondChars.length + thirdChars.length)

const headingLines = {
  first: firstChars,
  second: secondChars,
  third: thirdChars,
  fourth: fourthChars,
}
</script>
