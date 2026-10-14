<template>
  <div>
    <UnderConstruction
      :title="`Danh Mục Bài Viết: ${slug}`"
      :endpoint="`posts?category=${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="posts"
      :items="posts"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useBlog } from '~/composables/useBlog'

const route = useRoute()
const slug = computed(() => String(route.params.slug || ''))

useHead({
  title: computed(() => `Danh Mục Bài Viết ${slug.value} - WE Construction`),
  meta: [
    { name: 'description', content: 'Tổng hợp bài viết theo chuyên mục' }
  ]
})

const { getPosts } = useBlog()
const loading = ref(true)
const apiLoaded = ref(false)
const posts = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getPosts({ category: slug.value, per_page: 10 })
  if (res && res.success) {
    apiLoaded.value = true
    posts.value = res.data || []
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
