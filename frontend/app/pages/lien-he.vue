<template>
  <div>
    <UnderConstruction
      title="Trang Liên Hệ"
      endpoint="settings"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="settings"
      :items="settings ? [settings] : []"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useContent } from '~/composables/useContent'

useHead({
  title: 'Liên Hệ - WE Construction',
  meta: [
    { name: 'description', content: 'Thông tin liên hệ, văn phòng và địa chỉ trụ sở WE Construction' }
  ]
})

const { getSettings } = useContent()
const loading = ref(true)
const apiLoaded = ref(false)
const settings = ref<any>(null)

const fetchData = async () => {
  loading.value = true
  const res = await getSettings()
  if (res && res.success) {
    apiLoaded.value = true
    settings.value = res.data
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
