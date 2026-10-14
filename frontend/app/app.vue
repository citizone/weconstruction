<template>
  <div class="we-app">
    <!-- Header -->
    <header class="header">
      <div class="container nav-container">
        <div class="brand">
          <div class="logo-mark">WE</div>
          <div class="brand-text">
            <span class="title">WE CONSTRUCTION</span>
            <span class="subtitle">Architecture & Building</span>
          </div>
        </div>

        <nav class="nav-links">
          <a href="#services" class="nav-item">Dịch Vụ</a>
          <a href="#projects" class="nav-item">Công Trình</a>
          <a href="#news" class="nav-item">Tin Tức</a>
          <a href="#contact" class="btn-primary">Nhận Báo Giá</a>
        </nav>
      </div>
    </header>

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
            <code>Endpoint: {{ apiBase }}</code>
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
          <button class="btn-outline" @click="fetchProjectsList" :disabled="loadingProjects">
            {{ loadingProjects ? 'Đang tải...' : 'Làm Mới Dữ Liệu' }}
          </button>
        </div>

        <div v-if="loadingProjects" class="loading-state">
          Đang kết nối API Backend và truy xuất danh sách dự án...
        </div>

        <div v-else-if="projects.length > 0" class="grid-cards">
          <div v-for="item in projects" :key="item.id" class="card">
            <div class="card-media">
              <img :src="item.image || '/placeholder-project.jpg'" :alt="item.name" />
              <span class="card-badge">{{ item.status || 'Đang thi công' }}</span>
            </div>
            <div class="card-body">
              <h3 class="card-title">{{ item.name }}</h3>
              <p class="card-loc">📍 {{ item.location || 'Toàn quốc' }}</p>
              <p class="card-desc">{{ item.description || 'Dự án kiến trúc chất lượng cao' }}</p>
            </div>
          </div>
        </div>

        <div v-else class="empty-state">
          <p>Chưa có dự án nào trong database Botble hoặc backend chưa khởi chạy.</p>
          <small>Dữ liệu mẫu sẽ tự động hiển thị ngay khi nạp database vào MySQL Docker!</small>
        </div>
      </div>
    </section>

    <!-- Contact & Consultation Form -->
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

    <!-- Footer -->
    <footer class="footer">
      <div class="container footer-content">
        <div>
          <div class="logo-mark small">WE</div>
          <p class="footer-copy">© 2026 WE Construction. Nền tảng xây dựng chuẩn Headless (Nuxt 3 + Laravel Botble API).</p>
        </div>
        <div class="footer-links">
          <span>Backend: Laravel Botble</span>
          <span>•</span>
          <span>Frontend: Nuxt 3</span>
          <span>•</span>
          <span>Docker Architecture</span>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRealEstate } from '~/composables/useRealEstate'
import { useApi } from '~/composables/useApi'

const { apiBase } = useApi()
const { getProjects, submitConsult } = useRealEstate()

const apiConnected = ref(false)
const loadingProjects = ref(true)
const projects = ref<any[]>([])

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
    apiConnected.value = false
    projects.value = []
  }
  loadingProjects.value = false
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
})
</script>

<style scoped>
:root {
  --primary: #d97706;
  --primary-hover: #b45309;
  --dark: #0f172a;
  --gray: #64748b;
  --light: #f8fafc;
  --border: #e2e8f0;
}

.we-app {
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  color: #1e293b;
  background-color: #ffffff;
  min-height: 100vh;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
}

.header {
  border-bottom: 1px solid #e2e8f0;
  position: sticky;
  top: 0;
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(8px);
  z-index: 100;
}

.nav-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  height: 76px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-mark {
  background: #d97706;
  color: #fff;
  font-weight: 800;
  font-size: 20px;
  width: 44px;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  letter-spacing: -1px;
}

.logo-mark.small {
  width: 32px;
  height: 32px;
  font-size: 14px;
  margin-bottom: 8px;
}

.brand-text .title {
  display: block;
  font-weight: 800;
  font-size: 16px;
  letter-spacing: 0.5px;
  color: #0f172a;
}

.brand-text .subtitle {
  display: block;
  font-size: 11px;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 24px;
}

.nav-item {
  text-decoration: none;
  color: #475569;
  font-weight: 500;
  font-size: 15px;
  transition: color 0.2s;
}

.nav-item:hover {
  color: #d97706;
}

.btn-primary {
  background: #d97706;
  color: #fff;
  padding: 10px 20px;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 600;
  transition: background 0.2s;
}

.btn-primary:hover {
  background: #b45309;
}

.hero {
  padding: 80px 0 60px;
  background: linear-gradient(180deg, #fffbeb 0%, #ffffff 100%);
  border-bottom: 1px solid #fef3c7;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #fef3c7;
  color: #92400e;
  padding: 6px 14px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 20px;
}

.dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #d97706;
}

.hero-title {
  font-size: 46px;
  line-height: 1.2;
  font-weight: 900;
  color: #0f172a;
  margin-bottom: 16px;
}

.highlight {
  color: #d97706;
}

.hero-desc {
  font-size: 18px;
  line-height: 1.6;
  color: #475569;
  max-width: 680px;
  margin-bottom: 32px;
}

.api-status-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 18px 24px;
  display: inline-flex;
  flex-direction: column;
  gap: 8px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.api-header {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
}

.api-pulse {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #f59e0b;
}

.api-pulse.active {
  background: #10b981;
}

.status-tag {
  font-size: 12px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 4px;
}

.tag-green {
  background: #d1fae5;
  color: #065f46;
}

.tag-orange {
  background: #fef3c7;
  color: #92400e;
}

.api-endpoint code {
  background: #f1f5f9;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 13px;
  color: #334155;
}

.section {
  padding: 70px 0;
}

.bg-light {
  background: #f8fafc;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 36px;
}

.section-title {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  margin-bottom: 6px;
}

.section-subtitle {
  color: #64748b;
  font-size: 15px;
}

.btn-outline {
  border: 1px solid #cbd5e1;
  background: #fff;
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  color: #334155;
  transition: all 0.2s;
}

.btn-outline:hover {
  background: #f1f5f9;
}

.grid-cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 24px;
}

.card {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  background: #fff;
  transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
  transform: translateY(-4px);
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
}

.card-media {
  position: relative;
  height: 200px;
  background: #e2e8f0;
}

.card-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.card-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  background: rgba(15, 23, 42, 0.8);
  color: #fff;
  font-size: 12px;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 4px;
}

.card-body {
  padding: 20px;
}

.card-title {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 8px;
  color: #0f172a;
}

.card-loc {
  font-size: 13px;
  color: #64748b;
  margin-bottom: 8px;
}

.card-desc {
  font-size: 14px;
  color: #475569;
  line-height: 1.5;
}

.loading-state,
.empty-state {
  padding: 48px;
  text-align: center;
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  border-radius: 12px;
  color: #64748b;
}

.form-container {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 48px;
  align-items: center;
}

.form-info h2 {
  font-size: 32px;
  font-weight: 800;
  color: #0f172a;
  margin-bottom: 12px;
}

.form-info p {
  color: #64748b;
  line-height: 1.6;
  margin-bottom: 24px;
}

.benefit-list {
  list-style: none;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
  color: #334155;
  font-weight: 600;
}

.consult-form {
  background: #fff;
  padding: 32px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
}

.form-group {
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 6px;
  color: #334155;
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 14px;
  box-sizing: border-box;
}

.form-group input:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #d97706;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.btn-submit {
  width: 100%;
  background: #d97706;
  color: #fff;
  border: none;
  padding: 12px;
  font-size: 15px;
  font-weight: 700;
  border-radius: 6px;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-submit:hover {
  background: #b45309;
}

.submit-msg {
  margin-top: 14px;
  font-size: 13px;
  font-weight: 600;
  text-align: center;
}

.msg-success {
  color: #059669;
}

.msg-error {
  color: #dc2626;
}

.footer {
  border-top: 1px solid #e2e8f0;
  padding: 36px 0;
  background: #0f172a;
  color: #94a3b8;
}

.footer-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.footer-copy {
  font-size: 13px;
}

.footer-links {
  display: flex;
  gap: 12px;
  font-size: 13px;
  color: #cbd5e1;
}

@media (max-width: 768px) {
  .hero-title {
    font-size: 32px;
  }
  .form-container {
    grid-template-columns: 1fr;
  }
  .nav-links {
    display: none;
  }
}
</style>
