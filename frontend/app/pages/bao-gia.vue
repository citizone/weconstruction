<template>
  <div class="quote-page">
    <div class="container">
      <!-- Banner Trang Đang Xây Dựng & Hướng Dẫn Báo Giá -->
      <div class="status-banner">
        <div class="badge-pill">
          <span class="pulse-dot"></span>
          <span>Tính Năng Dự Toán Đang Nâng Cấp</span>
        </div>
        <h1 class="page-title">Trang Báo Giá & Dự Toán Chi Phí Xây Dựng</h1>
        <p class="construction-notice">
          🚧 <strong>Trang đang xây dựng</strong> hệ thống tính toán chi phí tự động theo m² hoàn chỉnh. 
          Hiện tại quý khách có thể gửi trực tiếp yêu cầu báo giá đến bộ phận quản lý WE Construction qua biểu mẫu bên dưới.
        </p>
      </div>

      <div class="quote-grid">
        <!-- Form Gửi Yêu Cầu Báo Giá Đến Quản Lý -->
        <div class="quote-form-card">
          <div class="card-header">
            <h2>Gửi Yêu Cầu Báo Giá Trực Tiếp</h2>
            <p>Dữ liệu gửi an toàn qua RESTful API Backend: <code>POST /api/v1/consult</code></p>
          </div>

          <form @submit.prevent="handleSubmit" class="quote-form">
            <div class="form-group">
              <label>Họ và Tên Quý Khách *</label>
              <input v-model="form.name" type="text" required placeholder="Ví dụ: Nguyễn Văn A" />
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Số Điện Thoại Liên Hệ *</label>
                <input v-model="form.phone" type="tel" required placeholder="0901 234 567" />
              </div>
              <div class="form-group">
                <label>Địa Chỉ Email *</label>
                <input v-model="form.email" type="email" required placeholder="email@example.com" />
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Hạng Mục Cần Báo Giá</label>
                <select v-model="form.serviceType">
                  <option value="Xây nhà trọn gói">Xây dựng nhà trọn gói (Chìa khóa trao tay)</option>
                  <option value="Thi công phần thô">Thi công phần thô & nhân công hoàn thiện</option>
                  <option value="Thiết kế kiến trúc">Thiết kế kiến trúc & kết cấu</option>
                  <option value="Thiết kế nội thất">Thiết kế & thi công nội thất</option>
                  <option value="Cải tạo sửa chữa">Sửa chữa và nâng tầng cải tạo</option>
                </select>
              </div>

              <div class="form-group">
                <label>Dự Kiến Ngân Sách / Diện Tích (m²)</label>
                <input v-model="form.budgetArea" type="text" placeholder="Ví dụ: 120m², khoảng 1.5 - 2 tỷ" />
              </div>
            </div>

            <div class="form-group">
              <label>Mô Tả Chi Tiết Yêu Cầu & Địa Điểm Thi Công</label>
              <textarea
                v-model="form.content"
                rows="4"
                placeholder="Ví dụ: Nhà phố 3 tầng tại TP.HCM, mặt tiền 5m, phong cách hiện đại tối giản..."
              ></textarea>
            </div>

            <button type="submit" class="btn-submit" :disabled="submitting">
              {{ submitting ? 'Đang gửi yêu cầu đến quản lý...' : 'Gửi Yêu Cầu Báo Giá Ngay' }}
            </button>

            <div v-if="submitMessage" class="submit-msg" :class="{ 'msg-success': submitSuccess, 'msg-error': !submitSuccess }">
              {{ submitMessage }}
            </div>
          </form>
        </div>

        <!-- Thông Tin Liên Hệ Khẩn & Quy Trình Lập Giá -->
        <div class="quote-info-card">
          <div class="info-box">
            <h3>Quy Trình Nhận Báo Giá 3 Bước</h3>
            <ol class="step-list">
              <li>
                <strong>1. Tiếp Nhận Thông Tin:</strong>
                <p>Quản lý dự án tiếp nhận form đăng ký và liên hệ xác nhận trong 30 phút.</p>
              </li>
              <li>
                <strong>2. Khảo Sát & Bóc Tách:</strong>
                <p>Khảo sát hiện trạng thực tế và lập bảng bóc tách khối lượng (BOQ) miễn phí.</p>
              </li>
              <li>
                <strong>3. Gửi Bảng Dự Toán Chi Tiết:</strong>
                <p>Cung cấp bảng giá chi tiết từng hạng mục vật tư đạt chuẩn chất lượng.</p>
              </li>
            </ol>
          </div>

          <div class="contact-direct">
            <h4>Cần Báo Giá Gấp?</h4>
            <p>Liên hệ hotline phòng dự toán:</p>
            <a href="tel:0901234567" class="hotline-btn">📞 0901 234 567</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRealEstate } from '~/composables/useRealEstate'

useHead({
  title: 'Báo Giá & Dự Toán Chi Phí - WE Construction',
  meta: [
    { name: 'description', content: 'Gửi yêu cầu báo giá thi công xây dựng trọn gói, nội thất và thiết kế kiến trúc' }
  ]
})

const { submitConsult } = useRealEstate()

const form = ref({
  name: '',
  phone: '',
  email: '',
  serviceType: 'Xây nhà trọn gói',
  budgetArea: '',
  content: '',
})

const submitting = ref(false)
const submitMessage = ref('')
const submitSuccess = ref(false)

const handleSubmit = async () => {
  submitting.value = true
  submitMessage.value = ''

  const payload = {
    name: form.value.name,
    phone: form.value.phone,
    email: form.value.email,
    content: `[Yêu Cầu Báo Giá: ${form.value.serviceType} | Quy mô/Ngân sách: ${form.value.budgetArea || 'Chưa rõ'}]\nNội dung: ${form.value.content}`,
  }

  const res = await submitConsult(payload)
  if (res && res.success) {
    submitSuccess.value = true
    submitMessage.value = 'Yêu cầu báo giá của quý khách đã được gửi thành công đến bộ phận quản lý! Chúng tôi sẽ liên hệ lại ngay.'
    form.value = {
      name: '',
      phone: '',
      email: '',
      serviceType: 'Xây nhà trọn gói',
      budgetArea: '',
      content: '',
    }
  } else {
    submitSuccess.value = false
    submitMessage.value = res.message || 'Không thể gửi yêu cầu lúc này. Vui lòng liên hệ hotline trực tiếp.'
  }
  submitting.value = false
}
</script>

<style scoped>
.quote-page {
  padding: 48px 0 80px;
  background: #f8fafc;
  min-height: calc(100vh - 300px);
}

.container {
  max-width: 1100px;
  margin: 0 auto;
  padding: 0 24px;
}

.status-banner {
  text-align: center;
  margin-bottom: 40px;
}

.badge-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #fef3c7;
  color: #92400e;
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 16px;
}

.pulse-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #f59e0b;
  box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.25);
}

.page-title {
  font-size: 32px;
  font-weight: 800;
  color: #0f172a;
  margin-bottom: 12px;
}

.construction-notice {
  font-size: 15px;
  color: #64748b;
  max-width: 720px;
  margin: 0 auto;
  line-height: 1.6;
}

.construction-notice code {
  background: #e2e8f0;
  padding: 2px 8px;
  border-radius: 4px;
  color: #d97706;
}

.quote-grid {
  display: grid;
  grid-template-columns: 3fr 2fr;
  gap: 32px;
}

@media (max-width: 860px) {
  .quote-grid {
    grid-template-columns: 1fr;
  }
}

.quote-form-card {
  background: #ffffff;
  padding: 36px;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.card-header {
  margin-bottom: 24px;
}

.card-header h2 {
  font-size: 22px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 6px;
}

.card-header p {
  font-size: 13px;
  color: #64748b;
}

.card-header code {
  background: #f1f5f9;
  padding: 2px 6px;
  border-radius: 4px;
  color: #0284c7;
  font-weight: 600;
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
.form-group select,
.form-group textarea {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 14px;
  box-sizing: border-box;
  outline: none;
  background-color: #ffffff;
  transition: border-color 0.2s;
}

.form-group input:focus,
.form-group select:focus,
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
  padding: 14px;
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
  margin-top: 14px;
  font-size: 14px;
  padding: 12px;
  border-radius: 8px;
  text-align: center;
  line-height: 1.5;
}

.msg-success {
  background: #dcfce7;
  color: #166534;
  border: 1px solid #86efac;
}

.msg-error {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fca5a5;
}

.quote-info-card {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.info-box {
  background: #ffffff;
  padding: 28px;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
}

.info-box h3 {
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 16px;
}

.step-list {
  padding-left: 0;
  list-style: none;
}

.step-list li {
  margin-bottom: 16px;
}

.step-list strong {
  color: #0f172a;
  display: block;
  font-size: 14px;
  margin-bottom: 4px;
}

.step-list p {
  color: #64748b;
  font-size: 13px;
  line-height: 1.5;
  margin: 0;
}

.contact-direct {
  background: #0f172a;
  color: #ffffff;
  padding: 28px;
  border-radius: 16px;
  text-align: center;
}

.contact-direct h4 {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 6px;
}

.contact-direct p {
  color: #94a3b8;
  font-size: 13px;
  margin-bottom: 14px;
}

.hotline-btn {
  display: inline-block;
  padding: 10px 24px;
  background: #d97706;
  color: #ffffff;
  text-decoration: none;
  font-weight: 700;
  border-radius: 8px;
  font-size: 16px;
}
</style>
