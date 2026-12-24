<template>
  <!-- Lotus-petal border under the sidebar logo -->
  <svg class="mx-auto mb-1 block shrink-0" aria-hidden="true" focusable="false" width="228" height="20" viewBox="0 0 228 20">
    <path v-for="n in 12" :key="n" :transform="`translate(${(n - 1) * 19} 0)`" fill="none" stroke="#C7A04C" stroke-width="1.2" d="M9.5 2.5C14.5 7 14.5 13 9.5 17C4.5 13 4.5 7 9.5 2.5ZM0 9C2.6 11.5 4 14.5 4.6 17M19 9C16.4 11.5 15 14.5 14.4 17M0 18.5H19" />
  </svg>
</template>
