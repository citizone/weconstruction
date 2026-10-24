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
  title: computed(() => `Dịch Vụ ${slug.value} - WE Construction`),
})

const { getProjects } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const projects = ref<any[]>([])

onMounted(async () => {
  const res = await getProjects({ service: slug.value, per_page: 6 })
  if (res && res.success) {
    apiLoaded.value = true
    projects.value = res.data || []
  }
  loading.value = false
})

await useCmsPageMeta('serviceDetail')
</script>
