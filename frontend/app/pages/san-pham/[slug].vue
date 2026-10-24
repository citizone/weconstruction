<template>
  <div>
    <UnderConstruction
      :title="`Chi Tiết Sản Phẩm: ${slug}`"
      :endpoint="`properties/${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="property"
      :items="property ? [property] : []"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useRealEstate } from '~/composables/useRealEstate'

const route = useRoute()
const slug = computed(() => String(route.params.slug || ''))

useHead({
  title: computed(() => `Sản Phẩm ${slug.value} - WE Construction`),
})

const { getProperty } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const property = ref<any>(null)

onMounted(async () => {
  if (!slug.value) return
  const res = await getProperty(slug.value)
  if (res && res.success) {
    apiLoaded.value = true
    property.value = res.data
  }
  loading.value = false
})

await useCmsPageMeta('productDetail')
</script>
