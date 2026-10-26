<template>
  <div>
    <UnderConstruction
      :title="t('common.service_detail_title', { slug: slug })"
      :endpoint="`projects?service=${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="projects"
      :items="projects"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useRealEstate } from '~/composables/useRealEstate'
import { useI18n } from '~/composables/useI18n'

const route = useRoute()
const { t } = useI18n()
const slug = computed(() => String(route.params.slug || ''))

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

await useCmsPageMeta('serviceCategoryDetail', {
  title: computed(() => t('common.service_detail_meta', { slug: slug.value })),
  description: computed(() => t('services_page.meta_desc')),
})
</script>
