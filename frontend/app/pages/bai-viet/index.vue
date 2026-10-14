<template>
  <div>
    <UnderConstruction
      title="Danh Sách Tin Tức & Bài Viết"
      endpoint="posts"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="posts"
      :items="posts"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useBlog } from '~/composables/useBlog'

useHead({
  title: 'Tin Tức & Bài Viết - WE Construction',
  meta: [
    { name: 'description', content: 'Tổng hợp cẩm nang kiến trúc, kiến thức xây dựng và hoạt động công trình' }
  ]
})

const { getPosts } = useBlog()
const loading = ref(true)
const apiLoaded = ref(false)
const posts = ref<any[]>([])

const fetchData = async () => {
  loading.value = true
  const res = await getPosts({ per_page: 12 })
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
