<template>
  <section class="trust-strip" aria-label="Chỉ số minh họa">
    <div class="trust-inner">
      <div v-for="item in metrics" :key="item.value" class="trust-item">
        <strong>{{ item.value }}</strong><span>{{ item.label }}</span>
      </div>
      <p class="metric-note">Số liệu minh họa — cần xác nhận trước khi công bố</p>
    </div>
  </section>

  <section id="about" class="section intro-section">
    <div class="intro-image-wrap">
      <img src="https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1300&q=85" alt="Không gian kiến trúc hiện đại kết nối phòng khách với cảnh quan" loading="lazy" width="1300" height="960">
      <span class="image-index">01 <i>/</i> TƯ DUY KIẾN TRÚC</span>
    </div>
    <div class="intro-copy">
      <p class="eyebrow"><span></span> VỀ CHÚNG TÔI</p>
      <h2>Xây dựng bằng tâm huyết.<br><em>Kiến tạo bằng tầm nhìn.</em></h2>
      <p class="body-copy">Mỗi ngôi nhà bắt đầu từ một cách sống riêng. Chúng tôi tin rằng kiến trúc tốt cần dung hòa thẩm mỹ, công năng và sự an tâm trong suốt hành trình xây dựng.</p>
      <div class="value-list">
        <div v-for="(value, index) in values" :key="value" class="value-item"><span>0{{ index + 1 }}</span><strong>{{ value }}</strong></div>
      </div>
      <a class="text-link" href="/gioi-thieu">TÌM HIỂU THÊM <span aria-hidden="true">↗</span></a>
    </div>
  </section>
</template>

<script setup lang="ts">
const metrics = [
  { value: '10+', label: 'NĂM KINH NGHIỆM' },
  { value: '350+', label: 'CÔNG TRÌNH' },
  { value: '100.000+', label: 'M² DIỆN TÍCH XÂY DỰNG' },
  { value: '98%', label: 'KHÁCH HÀNG HÀI LÒNG' },
]
const values = ['Thiết kế có chiều sâu', 'Thi công minh bạch', 'Chất lượng bền vững']
</script>
