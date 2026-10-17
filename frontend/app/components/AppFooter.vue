<template>
  <footer class="site-footer">
    <div class="footer-main">
      <div class="footer-brand">
        <a href="/" class="footer-wordmark"><span class="footer-monogram">WE</span><span>WE CONSTRUCTION</span></a>
        <p>Thiết kế có chiều sâu, thi công bằng trách nhiệm — cùng tạo nên những không gian sống bền vững theo thời gian.</p>
      </div>
      <div class="footer-column">
        <h2>KHÁM PHÁ</h2>
        <NuxtLink to="/about">Giới thiệu</NuxtLink>
        <NuxtLink to="/services">Dịch vụ</NuxtLink>
        <NuxtLink to="/house-models">Mẫu nhà</NuxtLink>
        <NuxtLink to="/projects">Dự án</NuxtLink>
        <NuxtLink to="/blog">Kiến thức xây dựng</NuxtLink>
      </div>
      <div class="footer-column">
        <h2>DỊCH VỤ</h2>
        <NuxtLink to="/services">Thiết kế kiến trúc</NuxtLink>
        <NuxtLink to="/services">Thi công phần thô</NuxtLink>
        <NuxtLink to="/services">Xây nhà trọn gói</NuxtLink>
        <NuxtLink to="/process">Quy trình làm việc</NuxtLink>
        <NuxtLink to="/pricing">Dự toán tham khảo</NuxtLink>
      </div>
      <div class="footer-column footer-contact">
        <h2>KẾT NỐI</h2>
        <span>Điện thoại: <NuxtLink to="/consultation">Đang cập nhật</NuxtLink></span>
        <span>Email: <NuxtLink to="/consultation">Đang cập nhật</NuxtLink></span>
        <span>Khu vực phục vụ: vui lòng liên hệ</span>
        <span class="footer-social">Mạng xã hội: đang cập nhật</span>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© {{ new Date().getFullYear() }} WE Construction. All rights reserved.</span>
      <span>Thông tin liên hệ và nội dung thương hiệu cần được xác nhận trước khi công bố.</span>
    </div>
  </footer>
</template>

<style scoped>
.site-footer { padding: 74px max(24px, calc((100vw - 1280px) / 2)) 22px; border-top: 1px solid rgba(214, 179, 106, 0.2); background: #070707; color: #aaa7a0; }
.footer-main { display: grid; grid-template-columns: 1.5fr 0.8fr 0.9fr 1.1fr; gap: clamp(28px, 5vw, 76px); max-width: 1280px; margin: 0 auto; padding-bottom: 55px; }
.footer-wordmark { display: inline-flex; align-items: center; gap: 12px; color: #f5f2eb; font-size: 12px; font-weight: 600; letter-spacing: 1.6px; text-decoration: none; }
.footer-monogram { display: grid; width: 36px; height: 36px; place-items: center; border: 1px solid rgba(214, 179, 106, 0.7); color: #e8d6ae; font-family: Georgia, serif; font-size: 16px; letter-spacing: -2px; }
.footer-brand p { max-width: 360px; margin-top: 22px; color: #88857e; font-size: 13px; line-height: 1.9; }
.footer-column { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; }
.footer-column h2 { margin-bottom: 8px; color: #e8d6ae; font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.footer-column a, .footer-column span { color: #aaa7a0; font-size: 12px; line-height: 1.65; text-decoration: none; }
.footer-column a:hover { color: #e8d6ae; }
.footer-contact { gap: 9px; }
.footer-social { padding-top: 5px; color: #77746f !important; }
.footer-bottom { display: flex; justify-content: space-between; gap: 20px; max-width: 1280px; margin: 0 auto; padding-top: 19px; border-top: 1px solid rgba(245, 242, 235, 0.1); color: #77746f; font-size: 10px; }
@media (max-width: 800px) { .footer-main { grid-template-columns: 1fr 1fr; } .footer-brand { grid-column: 1 / -1; } }
@media (max-width: 520px) { .site-footer { padding: 54px 22px 20px; } .footer-main { grid-template-columns: 1fr 1fr; gap: 34px 20px; } .footer-bottom { flex-direction: column; font-size: 9px; } }
</style>
