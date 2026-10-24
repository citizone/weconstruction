<template>
  <div>
    <UnderConstruction
      :title="`Chi Tiết Danh Mục Sản Phẩm: ${slug}`"
      :endpoint="`properties?category=${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="properties"
      :items="properties"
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
  title: computed(() => `Danh Mục Sản Phẩm ${slug.value} - WE Construction`),
  meta: [
    { name: 'description', content: 'Chi tiết các sản phẩm, mẫu mã và bảng thông số hoàn thiện' }
  ]
})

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

await useCmsPageMeta('productCategoryDetail')
</script>
