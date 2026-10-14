<template>
  <div>
    <UnderConstruction
      title="Dịch Vụ Thi Công & Thiết Kế"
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
  title: 'Dịch Vụ - WE Construction',
})

const { getFeatures } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const services = ref<any[]>([])

onMounted(async () => {
  const res = await getFeatures()
  if (res && res.success) {
    apiLoaded.value = true
    services.value = res.data || []
  }
  loading.value = false
})
</script>
