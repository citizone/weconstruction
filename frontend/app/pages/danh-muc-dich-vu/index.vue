<template>
  <div>
    <UnderConstruction
      title="Danh Mục Dịch Vụ Thiết Kế & Thi Công"
      endpoint="features"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="services"
      :items="services"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRealEstate } from '~/composables/useRealEstate'

useHead({
  title: 'Danh Mục Dịch Vụ - WE Construction',
  meta: [
    { name: 'description', content: 'Các gói dịch vụ thiết kế kiến trúc, xây dựng trọn gói và cải tạo công trình' }
  ]
})

const { getFeatures } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const services = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getFeatures()
  if (res && res.success) {
    apiLoaded.value = true
    services.value = res.data || []
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})

await useCmsPageMeta('serviceCategories')
</script>
