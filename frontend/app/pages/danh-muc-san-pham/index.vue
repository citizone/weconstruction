<template>
  <main class="house-models-page">
    <EditorialPageHero
      title-id="models-title"
      :eyebrow="t('house_models_page.hero_eyebrow')"
      :title="t('house_models_page.hero_title')"
      :title-accent="t('house_models_page.hero_title_accent')"
      :description="t('house_models_page.hero_desc')"
      image="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1800&q=85"
      image-alt="Nhà ở đương đại với mặt tiền nhiều lớp và cây xanh"
      :cta-label="t('house_models_page.hero_cta')"
      cta-to="/consultation#consultation-form"
      :caption="t('house_models_page.hero_caption')"
    />

    <section class="models-content" aria-labelledby="models-heading">
      <div class="models-heading">
        <div>
          <p class="eyebrow"><span></span> {{ t('house_models_page.section_eyebrow') }}</p>
          <h2 id="models-heading">
            {{ t('house_models_page.section_title') }}<br>
            <em>{{ t('house_models_page.section_title_accent') }}</em>
          </h2>
        </div>
        <p>{{ t('house_models_page.section_desc') }}</p>
      </div>
      <div class="models-grid">
        <ModelCard
          v-for="(model, index) in collections"
          :key="model.title"
          :model="model"
          :index="index"
        />
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import ModelCard from '~/components/catalog/ModelCard.vue'
import homeData from '~/data/homeContent.json'
import type { HomeImageItem } from '~/types/content'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

definePageMeta({ alias: ['/house-models'] })

const { t } = useI18n()
const collections = homeData.collections as HomeImageItem[]

const { siteUrl } = useNavigation()
const title = t('house_models_page.meta_title')
const description = t('house_models_page.meta_desc')
useHead({
  title,
  meta: [
    { name: 'description', content: description },
    { property: 'og:title', content: title },
    { property: 'og:description', content: description },
  ],
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/house-models` }],
})
</script>

<style scoped>
.house-models-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}
.models-content {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(82px, 9vw, 130px) 0;
}
.models-heading {
  display: flex;
  justify-content: space-between;
  align-items: end;
  gap: 30px;
  margin-bottom: 50px;
}
.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}
.eyebrow > span {
  width: 30px;
  height: 1px;
  background: currentColor;
}
.models-heading h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
}
.models-heading h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}
.models-heading > p {
  max-width: 380px;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.8;
}
.models-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 40px 24px;
}
@media (max-width: 900px) {
  .models-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 650px) {
  .models-heading {
    align-items: flex-start;
    flex-direction: column;
  }
  .models-grid {
    grid-template-columns: 1fr;
    gap: 30px;
  }
}
</style>
