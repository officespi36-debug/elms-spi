<template>
  <div class="auth-background" aria-hidden="true" />
</template>

<style scoped>
.auth-background {
  position: absolute;
  inset: 0;
  z-index: 0;
  overflow: hidden;
  pointer-events: none;
  background-color: #f5f6fa;
  background-image:
    radial-gradient(ellipse 42% 54% at 50% 42%, rgba(112, 69, 245, 0.045), transparent 100%),
    linear-gradient(145deg, #fafbfc 0%, #f2f3f8 100%);
}

.dark .auth-background {
  background-color: #111318;
  background-image:
    radial-gradient(ellipse 42% 54% at 50% 42%, rgba(124, 106, 181, 0.075), transparent 100%),
    linear-gradient(145deg, #17191e 0%, #111318 58%, #101217 100%);
}
</style>
