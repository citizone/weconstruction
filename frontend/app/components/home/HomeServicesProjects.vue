<template>
  <section id="services" class="section services-section">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> DỊCH VỤ CỦA CHÚNG TÔI</p>
        <h2>Giải pháp toàn diện<br><em>cho ngôi nhà của bạn</em></h2>
      </div>
      <p class="section-intro">Từ ý tưởng kiến trúc đến ngày bàn giao, mỗi giai đoạn được kết nối trong một hành trình rõ ràng và phù hợp với gia chủ.</p>
    </div>

    <div class="service-grid">
      <article v-for="(service, index) in services" :key="service.title" class="service-card">
        <a class="service-image" href="/danh-muc-dich-vu" :aria-label="`Khám phá dịch vụ ${service.title}`">
          <img :src="service.image" :alt="service.alt" loading="lazy" width="1100" height="740">
          <span class="service-number">0{{ index + 1 }}</span>
        </a>
        <div class="service-copy">
          <p class="card-kicker">{{ service.category }}</p>
          <h3>{{ service.title }}</h3>
          <p class="service-detail">{{ service.detail }}</p>
          <a class="text-link" href="/danh-muc-dich-vu">
            KHÁM PHÁ DỊCH VỤ <span aria-hidden="true">↗</span>
          </a>
        </div>
      </article>
    </div>
  </section>

  <section id="projects" class="section projects-section">
    <div class="section-heading projects-heading">
      <div>
        <p class="eyebrow"><span></span> CÔNG TRÌNH TIÊU BIỂU</p>
        <h2>Những không gian được<br><em>tạo nên để trường tồn</em></h2>
      </div>
      <div class="projects-heading-side">
        <p class="section-intro">Một tuyển chọn hình ảnh kiến trúc truyền cảm hứng. Thông tin địa điểm và diện tích sẽ được cập nhật theo hồ sơ dự án thực tế.</p>
        <a class="text-link" href="/du-an">XEM TẤT CẢ DỰ ÁN <span aria-hidden="true">↗</span></a>
      </div>
    </div>

    <div class="project-grid">
      <article
        v-for="(project, index) in projects"
        :key="project.title"
        class="project-card"
        :class="`project-card-${index + 1}`"
      >
        <a class="project-image" href="/du-an" :aria-label="`Xem dự án ${project.title}`">
          <img :src="project.image" :alt="project.alt" loading="lazy" width="1200" height="900">
          <div class="project-copy">
            <p class="card-kicker">{{ project.category }}</p>
            <h3>{{ project.title }}</h3>
            <p class="project-detail">{{ project.detail }}</p>
          </div>
          <span class="project-view" aria-hidden="true">↗</span>
        </a>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { projects, services } from '~/data/homeContent'
</script>
