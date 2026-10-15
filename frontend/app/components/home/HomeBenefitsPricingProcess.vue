<template>
  <section class="section benefits-section">
    <div class="benefits-heading">
      <p class="eyebrow"><span></span> GIÁ TRỊ KHÁC BIỆT</p>
      <h2>Không chỉ xây dựng công trình,<br><em>chúng tôi xây dựng niềm tin</em></h2>
    </div>
    <div class="benefit-grid">
      <article v-for="(benefit, index) in benefits" :key="benefit.title" class="benefit-item">
        <div class="benefit-mark" aria-hidden="true"><span>0{{ index + 1 }}</span><i></i></div>
        <h3>{{ benefit.title }}</h3>
        <p>{{ benefit.body }}</p>
      </article>
    </div>
  </section>

  <section id="pricing" class="section pricing-section">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> BẢNG GIÁ THAM KHẢO</p>
        <h2>Giải pháp phù hợp<br><em>với ngân sách của bạn</em></h2>
      </div>
      <p class="section-intro">Chi phí thực tế phụ thuộc vào diện tích, quy mô, vật liệu và điều kiện thi công.</p>
    </div>
    <div class="pricing-grid">
      <article v-for="tier in pricingTiers" :key="tier.name" class="price-card" :class="{ 'price-card-featured': tier.featured }">
        <p v-if="tier.featured" class="recommended-label">GỢI Ý THAM KHẢO</p>
        <p v-else class="card-kicker">PHƯƠNG ÁN THI CÔNG</p>
        <h3>{{ tier.name }}</h3>
        <p class="price-description">{{ tier.description }}</p>
        <p class="price-placeholder">Liên hệ báo giá</p>
        <span class="price-unit">Đơn giá cần xác nhận theo hồ sơ công trình</span>
        <ul>
          <li v-for="item in tier.inclusions" :key="item">{{ item }}</li>
        </ul>
        <p class="finish-level">{{ tier.finish }}</p>
        <a class="price-cta" href="#consultation">
          TƯ VẤN GÓI NÀY
          <span class="cta-arrow cta-arrow-gold" aria-hidden="true"><img src="/images/right-arrow.gif" alt=""></span>
        </a>
      </article>
    </div>
    <p class="pricing-disclaimer">Bảng trên là khung tham khảo, không phải báo giá cố định. Dự toán cuối cùng cần được xác nhận sau khi khảo sát và thống nhất phạm vi công việc.</p>
  </section>

  <section id="process" class="section process-section">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> QUY TRÌNH LÀM VIỆC</p>
        <h2>Từ ý tưởng đầu tiên<br><em>đến ngày bàn giao</em></h2>
      </div>
      <p class="section-intro">Tám mốc phối hợp giúp gia chủ nắm rõ việc cần làm, người phụ trách và bước tiếp theo.</p>
    </div>
    <ol class="process-grid">
      <li v-for="(step, index) in processSteps" :key="step" class="process-step">
        <span class="step-number">0{{ index + 1 }}</span>
        <span class="step-rule"></span>
        <h3>{{ step }}</h3>
      </li>
    </ol>
  </section>
</template>

<script setup lang="ts">
import { benefits, pricingTiers, processSteps } from '~/data/homeContent'
</script>
