<template>
  <nav class="floating-contacts" aria-label="Liên hệ nhanh">
    <a
      class="floating-contact"
      href="tel:+84903006985"
      aria-label="Gọi WECONS"
      title="Gọi WECONS"
    >
      <i class="fa-solid fa-phone-volume" aria-hidden="true"></i>
    </a>
    <a
      class="floating-contact"
      href="https://zalo.me/0903006985"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Liên hệ WECONS qua Zalo"
      title="Zalo"
    >
      <img
        class="zalo-icon"
        src="/images/icons/icon-zalo-chat-white.png"
        alt=""
        aria-hidden="true"
      >
    </a>
    <a
      class="floating-contact"
      href="https://www.facebook.com/"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="WECONS trên Facebook"
      title="Facebook"
    >
      <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
    </a>
    <a
      class="floating-contact"
      href="https://m.me/"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Nhắn tin cho WECONS qua Messenger"
      title="Messenger"
    >
      <i class="fa-brands fa-facebook-messenger" aria-hidden="true"></i>
    </a>
  </nav>
</template>

<style scoped>
.floating-contacts {
  position: fixed;
  right: clamp(16px, 3vw, 36px);
  bottom: calc(clamp(16px, 3vw, 36px) + 0px + 0px);
  z-index: 40;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.floating-contact {
  display: grid;
  width: 56px;
  height: 56px;
  place-items: center;
  border: 1px solid rgba(245, 242, 235, 0.65);
  border-radius: 50%;
  color: #fff;
  text-decoration: none;
  transition:
    border-color 180ms ease,
    background-color 180ms ease,
    transform 180ms ease;
}

.floating-contact:hover {
  border-color: var(--color-gold);
  background: rgba(214, 179, 106, 0.14);
  transform: translateY(-2px);
}

.floating-contact:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.floating-contact i {
  font-size: 25px;
}

.zalo-icon {
  width: 30px;
  height: 30px;
  object-fit: contain;
}

@media (max-width: 600px) {
  .floating-contacts {
    gap: 8px;
  }

  .floating-contact {
    width: 48px;
    height: 48px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .floating-contact {
    transition: none;
  }
}
</style>
