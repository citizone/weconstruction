<template>
  <NuxtLink :to="`/du-an/${project.slug || project.id}`" class="card">
    <div class="card-media">
      <img :src="getImageUrl(project.image)" :alt="project.name" loading="lazy" width="600" height="400" />
      <span class="card-badge">{{ project.status || 'Đang thi công' }}</span>
    </div>
    <div class="card-body">
      <h3 class="card-title">{{ project.name }}</h3>
      <p v-if="project.location" class="card-loc">📍 {{ project.location }}</p>
      <p class="card-desc">{{ truncateText(project.description, 100) }}</p>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
import type { ProjectItem } from '~/services/projectService'
import { getImageUrl, truncateText } from '~/utils/formatters'

defineProps<{
  project: ProjectItem
}>()
</script>

<style scoped>
.card {
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  overflow: hidden;
  text-decoration: none;
  color: inherit;
  display: flex;
  flex-direction: column;
  transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.1);
}

.card-media {
  position: relative;
  height: 200px;
  background-color: #e2e8f0;
}

.card-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.card-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  background: rgba(15, 23, 42, 0.8);
  color: #ffffff;
  padding: 4px 10px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  backdrop-filter: blur(4px);
}

.card-body {
  padding: 20px;
  flex: 1;
  display: flex;
  flex-direction: column;
}

.card-title {
  font-size: 17px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 8px;
}

.card-loc {
  font-size: 13px;
  color: #d97706;
  font-weight: 600;
  margin-bottom: 8px;
}

.card-desc {
  font-size: 13px;
  color: #64748b;
  line-height: 1.5;
  margin-top: auto;
}
</style>
