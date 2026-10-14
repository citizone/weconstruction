<template>
  <div>
    <UnderConstruction
      title="Danh Mục Sản Phẩm & Vật Tư Xây Dựng"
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
  title: 'Sản Phẩm & Vật Tư - WE Construction',
})

const { getCategories } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const categories = ref<any[]>([])

onMounted(async () => {
  const res = await getCategories()
  if (res && res.success) {
    apiLoaded.value = true
    categories.value = res.data || []
  }
  loading.value = false
})
</script>
