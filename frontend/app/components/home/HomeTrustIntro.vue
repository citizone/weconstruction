<template>
  <section class="trust-strip" aria-label="Chỉ số minh họa">
    <div class="trust-inner">
      <div v-for="item in metrics" :key="item.value" class="trust-item">
        <strong>{{ item.value }}</strong><span>{{ item.label }}</span>
      </div>
      <p class="metric-note">Thông tin pháp lý xác thực theo GPKD số 0305361561 · Sở KH&ĐT TP.HCM</p>
    </div>
  </section>

  <section id="about" class="section intro-section">
    <div class="intro-image-wrap">
      <img
        :src="getOptimizedImageUrl('https://images.unsplash.com/photo-1600607687920-4e2a09cf159d', 900)"
        :srcset="getImageSrcset('https://images.unsplash.com/photo-1600607687920-4e2a09cf159d', [480, 800, 1200])"
        sizes="(max-width: 768px) 100vw, 650px"
        alt="Không gian kiến trúc hiện đại kết nối phòng khách với cảnh quan"
        loading="lazy"
        width="1300"
        height="960"
      >
      <span class="image-index">01 <i>/</i> TƯ DUY KIẾN TRÚC</span>
    </div>
    <div class="intro-copy">
      <p class="eyebrow"><span></span> VỀ CHÚNG TÔI</p>
      <h2>Xây dựng bằng tâm huyết.<br><em>Kiến tạo bằng tầm nhìn.</em></h2>
      <p class="body-copy">Thành lập từ năm 2007, CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS với hơn 17 năm kinh nghiệm và vốn điều lệ 99 tỷ đồng, luôn khẳng định uy tín vững chắc trong lĩnh vực thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp.</p>
      <div class="value-list">
        <div v-for="(value, index) in values" :key="value" class="value-item"><span>0{{ index + 1 }}</span><strong>{{ value }}</strong></div>
      </div>
      <a class="text-link" href="/gioi-thieu">TÌM HIỂU THÊM <span aria-hidden="true">↗</span></a>
    </div>
  </section>
</template>

<script setup lang="ts">
import { getOptimizedImageUrl, getImageSrcset } from '~/utils/imageHelper'
const metrics = [
  { value: '17+', label: 'NĂM KINH NGHIỆM (TỪ 2007)' },
  { value: '99 TỶ', label: 'VỐN ĐIỀU LỆ' },
  { value: '0305361561', label: 'MST / GPKD TP.HCM' },
  { value: '100%', label: 'MINH BẠCH PHÁP LÝ' },
]
const values = ['Thiết kế có chiều sâu', 'Thi công minh bạch', 'Chất lượng bền vững']
</script>
