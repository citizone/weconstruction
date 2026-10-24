<template>
  <div>
    <UnderConstruction
      :title="`Chi Tiết Dịch Vụ: ${slug}`"
      :endpoint="`projects?service=${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="projects"
      :items="projects"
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
  title: computed(() => `Chi Tiết Dịch Vụ ${slug.value} - WE Construction`),
  meta: [
    { name: 'description', content: 'Chi tiết quy trình thiết kế, thi công và đơn giá tham khảo theo dịch vụ' }
  ]
})

const { getProjects } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const projects = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getProjects({ service: slug.value, per_page: 6 })
  if (res && res.success) {
    apiLoaded.value = true
    projects.value = res.data || []
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})

await useCmsPageMeta('serviceCategoryDetail')
</script>
