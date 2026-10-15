<template>
  <section id="collections" class="section gallery-section">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> KHÔNG GIAN TRUYỀN CẢM HỨNG</p>
        <h2>Tìm phong cách<br><em>dành riêng cho bạn</em></h2>
      </div>
      <p class="section-intro">Tham khảo những ngôn ngữ kiến trúc khác nhau, từ nhà phố hiện đại đến không gian sống gần thiên nhiên.</p>
    </div>
    <div class="collection-grid">
      <a v-for="(item, index) in collections" :key="item.title" class="collection-card" :class="`collection-card-${index + 1}`" href="/danh-muc-san-pham">
        <img :src="item.image" :alt="item.alt" loading="lazy" width="900" height="1100">
        <span class="collection-overlay"></span>
        <span class="collection-copy"><small>{{ item.category }}</small><strong>{{ item.title }}</strong><span>{{ item.detail }} <i aria-hidden="true">↗</i></span></span>
      </a>
    </div>
  </section>

  <section id="stories" class="section stories-section">
    <div class="stories-copy">
      <p class="eyebrow"><span></span> HÀNH TRÌNH KIẾN TẠO</p>
      <h2>Nhìn gần hơn<br><em>mỗi chặng đường</em></h2>
      <p class="body-copy">Khu vực này dành cho video giới thiệu công trình, nhật ký thi công và chia sẻ từ khách hàng sau khi nội dung thực tế được cung cấp.</p>
      <span class="placeholder-note">NỘI DUNG TRUYỀN THÔNG SẼ ĐƯỢC CẬP NHẬT</span>
    </div>
    <div class="media-pair">
      <article class="media-placeholder media-main">
        <img src="/images/pg.png" alt="Ảnh minh họa kiến trúc, chờ thay bằng nội dung video công trình" loading="lazy" width="768" height="768">
        <span class="media-label">KHU VỰC VIDEO CÔNG TRÌNH · DEMO</span>
        <span class="play-mark" aria-hidden="true">▶</span>
      </article>
      <article class="media-placeholder media-secondary">
        <img src="https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=800&q=82" alt="Ảnh minh họa chi tiết không gian nội thất, chờ thay bằng nội dung dự án" loading="lazy" width="800" height="900">
        <span class="media-label">NHẬT KÝ HOÀN THIỆN · DEMO</span>
        <span class="media-caption">Từ bản vẽ đến không gian sống</span>
      </article>
    </div>
  </section>

  <section id="journal" class="section journal-section">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> KIẾN THỨC XÂY DỰNG</p>
        <h2>Thông tin hữu ích<br><em>trước khi xây nhà</em></h2>
      </div>
      <a class="text-link" href="/bai-viet">XEM TẤT CẢ BÀI VIẾT <span aria-hidden="true">↗</span></a>
    </div>
    <div class="journal-grid">
      <article v-for="article in articles" :key="article.title" class="journal-card">
        <a class="journal-image" href="/bai-viet">
          <img :src="article.image" :alt="article.alt" loading="lazy" width="900" height="620">
          <span aria-hidden="true">↗</span>
        </a>
        <div class="journal-meta"><span>{{ article.category }}</span><span>GÓC KIẾN TRÚC</span></div>
        <h3><a href="/bai-viet">{{ article.title }}</a></h3>
        <p>{{ article.detail }}</p>
        <a class="read-link" href="/bai-viet">ĐỌC BÀI VIẾT <span aria-hidden="true">→</span></a>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { articles, collections } from '~/data/homeContent'
</script>
