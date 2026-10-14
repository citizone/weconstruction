<template>
  <div class="home-page">
    <!-- Hero Banner Component -->
    <HeroBanner :api-connected="apiConnected" />

    <!-- Services Section -->
    <section id="services" class="section bg-light">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">{{ t('home.services_title') }}</h2>
            <p class="section-subtitle">{{ t('home.services_subtitle') }}</p>
          </div>
          <NuxtLink to="/danh-muc-dich-vu" class="btn-outline">{{ t('home.view_all_services') }}</NuxtLink>
        </div>
        <div class="grid-services">
          <ServiceCard
            icon="📐"
            :title="t('services.design_title')"
            :description="t('services.design_desc')"
          />
          <ServiceCard
            icon="🏗️"
            :title="t('services.build_title')"
            :description="t('services.build_desc')"
          />
          <ServiceCard
            icon="🛋️"
            :title="t('services.interior_title')"
            :description="t('services.interior_desc')"
          />
        </div>
      </div>
    </section>

    <!-- Projects Section -->
    <section id="projects" class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">{{ t('home.projects_title') }}</h2>
            <p class="section-subtitle">{{ t('home.projects_subtitle') }}</p>
          </div>
          <div class="header-actions">
            <NuxtLink to="/du-an" class="btn-outline">{{ t('home.view_all_projects') }}</NuxtLink>
            <button class="btn-outline" @click="loadProjects" :disabled="loadingProjects">
              {{ loadingProjects ? t('common.loading') : t('common.refresh') }}
            </button>
          </div>
        </div>

        <div v-if="loadingProjects" class="state-box">
          <div class="spinner"></div>
          <span>{{ t('common.loading') }}</span>
        </div>

        <div v-else-if="projects.length > 0" class="grid-cards">
          <ProjectCard v-for="item in projects" :key="item.id" :project="item" />
        </div>

        <div v-else class="state-box empty-state">
          <p>{{ t('common.no_data') }}</p>
        </div>
      </div>
    </section>

    <!-- News Section -->
    <section id="news" class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">{{ t('home.news_title') }}</h2>
            <p class="section-subtitle">{{ t('home.news_subtitle') }}</p>
          </div>
          <div class="header-actions">
            <NuxtLink to="/bai-viet" class="btn-outline">{{ t('home.view_all_posts') }}</NuxtLink>
            <button class="btn-outline" @click="loadPosts" :disabled="loadingPosts">
              {{ loadingPosts ? t('common.loading') : t('common.refresh') }}
            </button>
          </div>
        </div>

        <div v-if="loadingPosts" class="state-box">
          <div class="spinner"></div>
          <span>{{ t('common.loading') }}</span>
        </div>

        <div v-else-if="posts.length > 0" class="grid-cards">
          <PostCard v-for="item in posts" :key="item.id" :post="item" />
        </div>

        <div v-else class="state-box empty-state">
          <p>{{ t('common.no_data') }}</p>
        </div>
      </div>
    </section>

    <!-- Quick Consultation Form Banner -->
    <section id="contact" class="section bg-light">
      <div class="container form-layout">
        <div class="form-info">
          <h2>{{ t('consult_form.title') }}</h2>
          <p>{{ t('consult_form.subtitle') }}</p>
          <ul class="benefit-list">
            <li>{{ t('consult_form.benefit_1') }}</li>
            <li>{{ t('consult_form.benefit_2') }}</li>
            <li>{{ t('consult_form.benefit_3') }}</li>
          </ul>
          <div class="action-wrap">
            <NuxtLink to="/bao-gia" class="btn-quote-link">
              {{ t('consult_form.btn_view_quote_page') }}
            </NuxtLink>
          </div>
        </div>

        <ConsultForm />
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { fetchFeaturedProjects, type ProjectItem } from '~/services/projectService'
import { fetchLatestPosts, type PostItem } from '~/services/blogService'
import { useI18n } from '~/composables/useI18n'
import HeroBanner from '~/app/components/HeroBanner.vue'
import ServiceCard from '~/app/components/ServiceCard.vue'
import ProjectCard from '~/app/components/ProjectCard.vue'
import PostCard from '~/app/components/PostCard.vue'
import ConsultForm from '~/app/components/ConsultForm.vue'

const { t } = useI18n()

useHead({
  title: 'WE Construction - Headless Architecture & Building Platform',
})

const apiConnected = ref(false)
const loadingProjects = ref(true)
const projects = ref<ProjectItem[]>([])
const loadingPosts = ref(true)
const posts = ref<PostItem[]>([])

const loadProjects = async () => {
  loadingProjects.value = true
  const res = await fetchFeaturedProjects(6)
  if (res.success) {
    apiConnected.value = true
    projects.value = res.projects
  }
  loadingProjects.value = false
}

const loadPosts = async () => {
  loadingPosts.value = true
  const res = await fetchLatestPosts(3)
  if (res.success) {
    apiConnected.value = true
    posts.value = res.posts
  }
  loadingPosts.value = false
}

onMounted(() => {
  loadProjects()
  loadPosts()
})
</script>

<style scoped>
.section {
  padding: 70px 0;
}

.bg-light {
  background-color: #f8fafc;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 40px;
  flex-wrap: wrap;
  gap: 16px;
}

.header-actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

.section-title {
  font-size: 28px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 8px;
}

.section-subtitle {
  color: #64748b;
  font-size: 14px;
}

.grid-services {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 24px;
}

.grid-cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 24px;
}

.form-layout {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 48px;
  align-items: center;
}

@media (max-width: 768px) {
  .form-layout {
    grid-template-columns: 1fr;
  }
}

.form-info h2 {
  font-size: 32px;
  font-weight: 800;
  color: #0f172a;
  margin-bottom: 16px;
}

.form-info p {
  color: #64748b;
  line-height: 1.6;
  margin-bottom: 24px;
}

.benefit-list {
  list-style: none;
  padding: 0;
}

.benefit-list li {
  font-size: 15px;
  color: #334155;
  margin-bottom: 12px;
  font-weight: 500;
}

.action-wrap {
  margin-top: 24px;
}

.btn-quote-link {
  display: inline-block;
  padding: 10px 20px;
  background: #d97706;
  color: #ffffff;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.2s;
}

.btn-quote-link:hover {
  background: #b45309;
}

.btn-outline {
  padding: 8px 16px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  text-decoration: none;
  transition: all 0.2s;
}

.btn-outline:hover:not(:disabled) {
  background: #f1f5f9;
  border-color: #94a3b8;
}

.state-box {
  padding: 40px;
  text-align: center;
  background: #f8fafc;
  border-radius: 12px;
  border: 1px dashed #cbd5e1;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
}

.spinner {
  width: 20px;
  height: 20px;
  border: 3px solid #e2e8f0;
  border-top-color: #d97706;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>
