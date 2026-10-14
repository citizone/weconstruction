<template>
  <div>
    <UnderConstruction
      title="Danh Mục Sản Phẩm & Hạng Mục Xây Dựng"
      endpoint="categories"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="categories"
      :items="categories"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRealEstate } from '~/composables/useRealEstate'

useHead({
  title: 'Danh Mục Sản Phẩm & Vật Tư - WE Construction',
  meta: [
    { name: 'description', content: 'Tổng hợp danh mục vật tư xây dựng, nội thất và thiết bị hoàn thiện' }
  ]
})

const { getCategories } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const categories = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getCategories()
  if (res && res.success) {
    apiLoaded.value = true
    categories.value = res.data || []
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
