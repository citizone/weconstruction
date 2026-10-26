<template>
  <div>
    <UnderConstruction
      :title="t('common.category_detail_title', { slug: slug })"
      :endpoint="`properties?category=${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="properties"
      :items="properties"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useRealEstate } from '~/composables/useRealEstate'
import { useI18n } from '~/composables/useI18n'

const route = useRoute()
const { t } = useI18n()
const slug = computed(() => String(route.params.slug || ''))

const { getProperties } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const properties = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getProperties({ category: slug.value, per_page: 12 })
  if (res && res.success) {
    apiLoaded.value = true
    properties.value = res.data || []
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})

await useCmsPageMeta('productCategoryDetail', {
  title: computed(() => t('common.category_detail_meta', { slug: slug.value })),
  description: computed(() => t('house_models_page.meta_desc')),
})
</script>
