<template>
  <footer class="site-footer">
    <div class="footer-main">
      <div class="footer-brand">
        <a href="/" class="footer-wordmark"><span class="footer-monogram">WE</span><span>WECONS JSC</span></a>
        <h3 class="company-legal-name">CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS</h3>
        <p class="company-en-name">WECONS CONSTRUCTION INVESTMENT JOINT STOCK COMPANY</p>
        <div class="company-license-info">
          <span><strong>Mã số doanh nghiệp:</strong> 0305361561</span>
          <span><strong>Cấp ngày:</strong> 28/11/2007 tại Sở KH&ĐT TP. Hồ Chí Minh</span>
          <span><strong>Đại diện pháp luật:</strong> Phan Văn Chánh — Tổng giám đốc</span>
          <span><strong>Vốn điều lệ:</strong> 99.000.000.000 VNĐ</span>
        </div>
      </div>
      <div class="footer-column">
        <h2>KHÁM PHÁ</h2>
        <NuxtLink to="/about">Giới thiệu</NuxtLink>
        <NuxtLink to="/services">Dịch vụ</NuxtLink>
        <NuxtLink to="/house-models">Mẫu nhà đẹp</NuxtLink>
        <NuxtLink to="/projects">Dự án thực tế</NuxtLink>
        <NuxtLink to="/blog">Kiến thức xây dựng</NuxtLink>
      </div>
      <div class="footer-column">
        <h2>DỊCH VỤ CHÍNH</h2>
        <NuxtLink to="/services">Thiết kế kiến trúc</NuxtLink>
        <NuxtLink to="/services">Thi công phần thô</NuxtLink>
        <NuxtLink to="/services">Xây nhà trọn gói</NuxtLink>
        <NuxtLink to="/process">Quy trình làm việc</NuxtLink>
        <NuxtLink to="/pricing">Báo giá & dự toán</NuxtLink>
      </div>
      <div class="footer-column footer-contact">
        <h2>TRỤ SỞ & LIÊN HỆ</h2>
        <span class="contact-address"><strong>Trụ sở chính:</strong> Tầng 3, 14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh, Quận 1, TP. Hồ Chí Minh, Việt Nam</span>
        <span><strong>Hotline:</strong> <a href="tel:0903006985">0903 006 985</a></span>
        <span><strong>Fax:</strong> (028) 3920 8137</span>
        <span><strong>Email:</strong> <a href="mailto:info@wecons.vn">info@wecons.vn</a></span>
        <span><strong>Website:</strong> <a href="https://wecons.vn">wecons.vn</a> · <a href="https://xaydungwecons.com">xaydungwecons.com</a></span>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© {{ new Date().getFullYear() }} WECONS JSC (CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS). All rights reserved.</span>
      <span>GPKD/MST: 0305361561 · Tầng 3, 14B-C Cống Quỳnh, P. Nguyễn Cư Trinh, Q.1, TP.HCM</span>
    </div>
  </footer>
</template>

<style scoped>
.site-footer { padding: 74px max(24px, calc((100vw - 1280px) / 2)) 22px; border-top: 1px solid rgba(214, 179, 106, 0.2); background: #070707; color: #aaa7a0; }
.footer-main { display: grid; grid-template-columns: 1.5fr 0.8fr 0.9fr 1.1fr; gap: clamp(28px, 5vw, 76px); max-width: 1280px; margin: 0 auto; padding-bottom: 55px; }
.footer-wordmark { display: inline-flex; align-items: center; gap: 12px; color: #f5f2eb; font-size: 12px; font-weight: 600; letter-spacing: 1.6px; text-decoration: none; }
.footer-monogram { display: grid; width: 36px; height: 36px; place-items: center; border: 1px solid rgba(214, 179, 106, 0.7); color: #e8d6ae; font-family: Georgia, serif; font-size: 16px; letter-spacing: -2px; }
.footer-brand p { max-width: 360px; margin-top: 22px; color: #88857e; font-size: 13px; line-height: 1.9; }
.company-legal-name { margin-top: 16px; color: #e8d6ae; font-size: 13px; font-weight: 700; letter-spacing: 0.5px; line-height: 1.5; }
.company-en-name { margin-top: 4px !important; color: #77746f !important; font-size: 11px !important; font-style: italic; line-height: 1.4 !important; }
.company-license-info { margin-top: 14px; display: flex; flex-direction: column; gap: 6px; font-size: 11.5px; color: #88857e; line-height: 1.5; }
.company-license-info strong { color: #aaa7a0; font-weight: 500; }
.contact-address { line-height: 1.6 !important; }
.footer-column { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; }
.footer-column h2 { margin-bottom: 8px; color: #e8d6ae; font-size: 9px; font-weight: 600; letter-spacing: 1.7px; }
.footer-column a, .footer-column span { color: #aaa7a0; font-size: 12px; line-height: 1.65; text-decoration: none; }
.footer-column a:hover { color: #e8d6ae; }
.footer-contact { gap: 10px; }
.footer-contact a { color: #e8d6ae; font-weight: 500; }
.footer-social { padding-top: 5px; color: #77746f !important; }
.footer-bottom { display: flex; justify-content: space-between; gap: 20px; max-width: 1280px; margin: 0 auto; padding-top: 19px; border-top: 1px solid rgba(245, 242, 235, 0.1); color: #77746f; font-size: 10px; }
@media (max-width: 800px) { .footer-main { grid-template-columns: 1fr 1fr; } .footer-brand { grid-column: 1 / -1; } }
@media (max-width: 520px) { .site-footer { padding: 54px 22px 20px; } .footer-main { grid-template-columns: 1fr 1fr; gap: 34px 20px; } .footer-bottom { flex-direction: column; font-size: 9px; } }
</style>
