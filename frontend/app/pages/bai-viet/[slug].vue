<template>
  <div>
    <UnderConstruction
      :title="`Chi Tiết Bài Viết: ${post?.name || slug}`"
      :endpoint="`posts/${slug}`"
      :loading="loading"
      :api-loaded="apiLoaded"
      :api-data="post"
      :items="post ? [post] : []"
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
  title: computed(() => `Bài Viết ${slug.value} - WE Construction`),
  meta: [
    { name: 'description', content: 'Chi tiết bài viết chuyên ngành xây dựng và kiến trúc' }
  ]
})

const { getPost } = useBlog()
const loading = ref(true)
const apiLoaded = ref(false)
const post = ref<any>(null)

const fetchData = async () => {
  if (!slug.value) return
  loading.value = true
  const res = await getPost(slug.value)
  if (res && res.success) {
    apiLoaded.value = true
    post.value = res.data
  }
  loading.value = false
}

onMounted(() => {
  fetchData()
})
</script>
