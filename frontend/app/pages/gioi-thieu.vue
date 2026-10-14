<template>
  <div>
    <UnderConstruction
      title="Trang Giới Thiệu"
      endpoint="pages/gioi-thieu"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="pageData"
      :items="pageData ? [pageData] : []"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useContent } from '~/composables/useContent'

useHead({
  title: 'Giới Thiệu - WE Construction',
  meta: [
    { name: 'description', content: 'Giới thiệu về năng lực thi công và thiết kế xây dựng của WE Construction' }
  ]
})

const { getPage } = useContent()
const loading = ref(true)
const apiLoaded = ref(false)
const pageData = ref<any>(null)

const fetchData = async () => {
  loading.value = true
  const res = await getPage('gioi-thieu')
  if (res && res.success) {
    apiLoaded.value = true
    pageData.value = res.data
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
