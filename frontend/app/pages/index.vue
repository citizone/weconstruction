<template>
  <div>
    <!-- Hero Banner -->
    <section class="hero">
      <div class="container hero-content">
        <div class="hero-badge">
          <span class="dot"></span> Kết Nối Trực Tiếp RESTful API Botble Laravel
        </div>
        <h1 class="hero-title">
          Kiến Tạo Không Gian Sống <br />
          <span class="highlight">Bền Vững & Hiện Đại</span>
        </h1>
        <p class="hero-desc">
          Hệ sinh thái thi công và thiết kế xây dựng toàn diện. Frontend Nuxt 3 hoạt động độc lập kết nối API trực tiếp từ hệ quản trị Laravel Botble Headless CMS.
        </p>

        <div class="api-status-card">
          <div class="api-header">
            <div class="api-pulse" :class="{ active: apiConnected }"></div>
            <strong>Trạng thái kết nối API Backend:</strong>
            <span class="status-tag" :class="apiConnected ? 'tag-green' : 'tag-orange'">
              {{ apiConnected ? 'Đã kết nối (Online)' : 'Sẵn sàng chờ Backend' }}
            </span>
          </div>
          <div class="api-endpoint">
            <code>API: {{ apiBase }}</code>
            <code v-if="adminUrl">Admin: {{ adminUrl }}</code>
          </div>
        </div>
      </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="section bg-light">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">Dịch Vụ Thi Công & Thiết Kế</h2>
            <p class="section-subtitle">Giải pháp xây dựng chìa khóa trao tay chuyên nghiệp</p>
          </div>
          <NuxtLink to="/danh-muc-dich-vu" class="btn-outline">Xem Tất Cả Dịch Vụ →</NuxtLink>
        </div>
        <div class="grid-services">
          <div class="service-card">
            <div class="service-icon">📐</div>
            <h3>Thiết Kế Kiến Trúc</h3>
            <p>Quy hoạch và phối cảnh 3D hiện đại, tối ưu công năng và phong thủy cho từng gia chủ.</p>
          </div>
          <div class="service-card">
            <div class="service-icon">🏗️</div>
            <h3>Thi Công Xây Dựng</h3>
            <p>Thi công phần thô đến hoàn thiện trọn gói với vật tư kiểm định chất lượng nghiêm ngặt.</p>
          </div>
          <div class="service-card">
            <div class="service-icon">🛋️</div>
            <h3>Nội Thất Sang Trọng</h3>
            <p>Sản xuất và lắp đặt nội thất cao cấp theo kích thước thực tế, phong cách tinh tế.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Projects Section -->
    <section id="projects" class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">Công Trình & Dự Án Mới Nhất</h2>
            <p class="section-subtitle">Dữ liệu nạp thời gian thực từ <code>/api/v1/projects</code></p>
          </div>
          <div class="header-actions">
            <NuxtLink to="/du-an" class="btn-outline">Xem Tất Cả Dự Án →</NuxtLink>
            <button class="btn-outline" @click="fetchProjectsList" :disabled="loadingProjects">
              {{ loadingProjects ? 'Đang tải...' : 'Làm Mới' }}
            </button>
          </div>
        </div>

        <div v-if="loadingProjects" class="loading-state">
          Đang kết nối API Backend và truy xuất danh sách dự án...
        </div>

        <div v-else-if="projects.length > 0" class="grid-cards">
          <NuxtLink
            v-for="item in projects"
            :key="item.id"
            :to="`/du-an/${item.slug || item.id}`"
            class="card"
          >
            <div class="card-media">
              <img :src="item.image || '/placeholder-project.jpg'" :alt="item.name" />
              <span class="card-badge">{{ item.status || 'Đang thi công' }}</span>
            </div>
            <div class="card-body">
              <h3 class="card-title">{{ item.name }}</h3>
              <p class="card-loc">📍 {{ item.location || 'Toàn quốc' }}</p>
              <p class="card-desc">{{ item.description || 'Dự án kiến trúc chất lượng cao' }}</p>
            </div>
          </NuxtLink>
        </div>

        <div v-else class="empty-state">
          <p>Chưa có dự án nào trong database Botble hoặc backend chưa khởi chạy.</p>
          <small>Dữ liệu mẫu sẽ tự động hiển thị ngay khi nạp database vào MySQL Docker!</small>
        </div>
      </div>
    </section>

    <!-- News Section -->
    <section id="news" class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">Tin Tức & Hoạt Động Xây Dựng</h2>
            <p class="section-subtitle">Dữ liệu nạp thời gian thực từ <code>/api/v1/posts</code></p>
          </div>
          <div class="header-actions">
            <NuxtLink to="/bai-viet" class="btn-outline">Xem Tất Cả Bài Viết →</NuxtLink>
            <button class="btn-outline" @click="fetchPostsList" :disabled="loadingPosts">
              {{ loadingPosts ? 'Đang tải...' : 'Làm Mới' }}
            </button>
          </div>
        </div>

        <div v-if="loadingPosts" class="loading-state">
          Đang kết nối API Backend và truy xuất danh sách tin tức...
        </div>

        <div v-else-if="posts.length > 0" class="grid-cards">
          <NuxtLink
            v-for="item in posts"
            :key="item.id"
            :to="`/bai-viet/${item.slug || item.id}`"
            class="card"
          >
            <div class="card-media">
              <img :src="item.image || '/placeholder-project.jpg'" :alt="item.name" />
              <span class="card-badge" v-if="item.categories && item.categories.length">
                {{ item.categories[0].name }}
              </span>
            </div>
            <div class="card-body">
              <h3 class="card-title">{{ item.name }}</h3>
              <p class="card-desc">{{ item.description || 'Thông tin hoạt động và kiến thức xây dựng' }}</p>
            </div>
          </NuxtLink>
        </div>

        <div v-else class="empty-state">
          <p>Chưa có bài viết nào hoặc hệ thống đang khởi chạy.</p>
        </div>
      </div>
    </section>

    <!-- Quick Consultation Form Banner -->
    <section id="contact" class="section bg-light">
      <div class="container form-container">
        <div class="form-info">
          <h2>Đăng Ký Tư Vấn Thi Công</h2>
          <p>Điền thông tin để đội ngũ kiến trúc sư WE Construction liên hệ khảo sát và lập dự toán chi tiết.</p>
          <ul class="benefit-list">
            <li>✓ Khảo sát hiện trạng miễn phí 100%</li>
            <li>✓ Tư vấn hồ sơ pháp lý xây dựng nhanh chóng</li>
            <li>✓ Hợp đồng minh bạch, cam kết tiến độ</li>
          </ul>
          <div style="margin-top: 24px;">
            <NuxtLink to="/bao-gia" class="btn-primary" style="display: inline-block;">
              Xem Chi Tiết Trang Báo Giá & Dự Toán →
            </NuxtLink>
          </div>
        </div>

        <form class="consult-form" @submit.prevent="handleSubmit">
          <div class="form-group">
            <label>Họ và Tên *</label>
            <input v-model="form.name" type="text" required placeholder="Nguyễn Văn A" />
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Số Điện Thoại *</label>
              <input v-model="form.phone" type="tel" required placeholder="0901 234 567" />
            </div>
            <div class="form-group">
              <label>Email *</label>
              <input v-model="form.email" type="email" required placeholder="email@example.com" />
            </div>
          </div>
          <div class="form-group">
            <label>Yêu cầu công trình</label>
            <textarea v-model="form.content" rows="4" placeholder="Mô tả diện tích, phong cách hoặc địa điểm..."></textarea>
          </div>
          <button type="submit" class="btn-submit" :disabled="submitting">
            {{ submitting ? 'Đang gửi...' : 'Gửi Yêu Cầu Tư Vấn' }}
          </button>
          <p v-if="submitMessage" class="submit-msg" :class="{ 'msg-success': submitSuccess, 'msg-error': !submitSuccess }">
            {{ submitMessage }}
          </p>
        </form>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRealEstate } from '~/composables/useRealEstate'
import { useBlog } from '~/composables/useBlog'
import { useNavigation } from '~/composables/useNavigation'

useHead({
  title: 'WE Construction - Thiết Kế & Thi Công Xây Dựng Chuyên Nghiệp',
  meta: [
    { name: 'description', content: 'WE Construction - Đơn vị hàng đầu trong lĩnh vực thiết kế kiến trúc, nội thất và thi công công trình xây dựng.' }
  ]
})

const { apiBase, adminUrl } = useNavigation()
const { getProjects, submitConsult } = useRealEstate()
const { getPosts } = useBlog()

const apiConnected = ref(false)
const loadingProjects = ref(true)
const projects = ref<any[]>([])
const loadingPosts = ref(true)
const posts = ref<any[]>([])

const form = ref({
  name: '',
  phone: '',
  email: '',
  content: '',
})
const submitting = ref(false)
const submitMessage = ref('')
const submitSuccess = ref(false)

const fetchProjectsList = async () => {
  loadingProjects.value = true
  const res = await getProjects({ per_page: 6 })
  if (res && res.success) {
    apiConnected.value = true
    projects.value = res.data || []
  } else {
    projects.value = []
  }
  loadingProjects.value = false
}

const fetchPostsList = async () => {
  loadingPosts.value = true
  const res = await getPosts({ per_page: 3 })
  if (res && res.success) {
    apiConnected.value = true
    posts.value = res.data || []
  } else {
    posts.value = []
  }
  loadingPosts.value = false
}

const handleSubmit = async () => {
  submitting.value = true
  submitMessage.value = ''
  const res = await submitConsult(form.value)
  if (res && res.success) {
    submitSuccess.value = true
    submitMessage.value = 'Đã gửi yêu cầu tư vấn thành công! Chúng tôi sẽ liên hệ lại sớm nhất.'
    form.value = { name: '', phone: '', email: '', content: '' }
  } else {
    submitSuccess.value = false
    submitMessage.value = res.message || 'Không thể gửi thông tin lúc này. Vui lòng thử lại sau.'
  }
  submitting.value = false
}

onMounted(() => {
  fetchProjectsList()
  fetchPostsList()
})
</script>

<style scoped>
.hero {
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  color: #ffffff;
  padding: 80px 0 60px;
  text-align: center;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(217, 119, 6, 0.15);
  color: #fbbf24;
  border: 1px solid rgba(217, 119, 6, 0.3);
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 24px;
}

.dot {
  width: 8px;
  height: 8px;
  background-color: #22c55e;
  border-radius: 50%;
  display: inline-block;
  box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
}

.hero-title {
  font-size: 48px;
  line-height: 1.2;
  font-weight: 800;
  margin-bottom: 20px;
}

.highlight {
  color: #f59e0b;
}

.hero-desc {
  max-width: 680px;
  margin: 0 auto 36px;
  color: #94a3b8;
  font-size: 16px;
  line-height: 1.6;
}

.api-status-card {
  max-width: 580px;
  margin: 0 auto;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(8px);
  border-radius: 12px;
  padding: 16px 20px;
}

.api-header {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  font-size: 14px;
  margin-bottom: 10px;
}

.api-pulse {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #f59e0b;
}

.api-pulse.active {
  background: #22c55e;
  box-shadow: 0 0 10px #22c55e;
}

.status-tag {
  font-size: 12px;
  padding: 2px 8px;
  border-radius: 4px;
  font-weight: 600;
}

.tag-green {
  background: rgba(34, 197, 94, 0.2);
  color: #4ade80;
}

.tag-orange {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.api-endpoint {
  display: flex;
  gap: 12px;
  justify-content: center;
  flex-wrap: wrap;
}

.api-endpoint code {
  font-size: 12px;
  color: #cbd5e1;
  background: rgba(0, 0, 0, 0.3);
  padding: 3px 8px;
  border-radius: 4px;
}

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

.section-subtitle code {
  background: #e2e8f0;
  padding: 2px 6px;
  border-radius: 4px;
  color: #d97706;
}

.grid-services {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 24px;
}

.service-card {
  background: #ffffff;
  padding: 32px 24px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  transition: transform 0.2s, box-shadow 0.2s;
}

.service-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.1);
}

.service-icon {
  font-size: 36px;
  margin-bottom: 16px;
}

.service-card h3 {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 10px;
  color: #0f172a;
}

.service-card p {
  color: #64748b;
  font-size: 14px;
  line-height: 1.6;
}

.grid-cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 24px;
}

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

.form-container {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 48px;
  align-items: center;
}

@media (max-width: 768px) {
  .form-container {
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

.consult-form {
  background: #ffffff;
  padding: 32px;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.form-group {
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #334155;
  margin-bottom: 6px;
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 14px;
  box-sizing: border-box;
  outline: none;
  transition: border-color 0.2s;
}

.form-group input:focus,
.form-group textarea:focus {
  border-color: #d97706;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.btn-submit {
  width: 100%;
  padding: 12px;
  background: #d97706;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.2s;
}

.btn-submit:hover:not(:disabled) {
  background: #b45309;
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.submit-msg {
  margin-top: 12px;
  font-size: 13px;
  padding: 10px;
  border-radius: 6px;
  text-align: center;
}

.msg-success {
  background: #dcfce7;
  color: #166534;
}

.msg-error {
  background: #fee2e2;
  color: #991b1b;
}

.loading-state,
.empty-state {
  padding: 40px;
  text-align: center;
  background: #f8fafc;
  border-radius: 12px;
  border: 1px dashed #cbd5e1;
  color: #64748b;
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

.btn-primary {
  padding: 10px 20px;
  background: #d97706;
  color: #ffffff;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.2s;
}

.btn-primary:hover {
  background: #b45309;
}
</style>
