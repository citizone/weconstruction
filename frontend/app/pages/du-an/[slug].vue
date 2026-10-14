<template>
  <div>
    <UnderConstruction
      :title="`Chi Tiết Dự Án: ${project?.name || slug}`"
      :endpoint="`projects/${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="project"
      :items="project ? [project] : []"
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
  title: computed(() => `Chi Tiết Dự Án ${slug.value} - WE Construction`),
  meta: [
    { name: 'description', content: 'Chi tiết hồ sơ thi công, mặt bằng và tiến độ dự án' }
  ]
})

const { getProject } = useRealEstate()
const loading = ref(true)
const apiLoaded = ref(false)
const project = ref<any>(null)

const fetchData = async () => {
  if (!slug.value) return
  loading.value = true
  const res = await getProject(slug.value)
  if (res && res.success) {
    apiLoaded.value = true
    project.value = res.data
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
