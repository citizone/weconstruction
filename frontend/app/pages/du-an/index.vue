<template>
  <div>
    <UnderConstruction
      title="Danh Sách Dự Án Xây Dựng"
      endpoint="projects"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="projects"
      :items="projects"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRealEstate } from '~/composables/useRealEstate'

useHead({
  title: 'Dự Án Thi Công - WE Construction',
  meta: [
    { name: 'description', content: 'Tổng hợp các công trình và dự án tiêu biểu do WE Construction triển khai' }
  ]
})

const { getProjects } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const projects = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getProjects({ per_page: 12 })
  if (res && res.success) {
    apiLoaded.value = true
    projects.value = res.data || []
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
