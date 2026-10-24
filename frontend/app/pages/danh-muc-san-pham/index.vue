<template>
  <HouseModelsPage />
</template>

<script setup lang="ts">
import HouseModelsPage from '~/components/catalog/HouseModelsPage.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'

const { t } = useI18n()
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
  link: [{ rel: 'canonical', href: `${siteUrl.replace(/\/$/, '')}/danh-muc-san-pham` }],
})

await useCmsPageMeta('productCategories')
</script>
