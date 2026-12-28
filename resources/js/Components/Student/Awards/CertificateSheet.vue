<script setup lang="ts">
import type { Sheet } from './awards'

// The certificate as it is printed: the same places and sizes as resources/views/pdf/certificate.blade.php,
// in millimetres of an A4 page. It fills the width it is given.
defineProps<{ sheet: Sheet }>()
const mm = (value: number) => `calc(${value} * var(--mm))`
const pt = (value: number) => mm(value * 0.3528)
</script>

<template>
  <div class="sheet" role="img" :aria-label="`Certificate ${sheet.number}, ${sheet.student.en}, ${sheet.course.en}`" lang="en">
    <div class="paper">
      <span class="edge"></span><span class="line"></span>
      <img :src="'/images/certificate-logo.jpg'" alt="" :style="{ top: mm(19), left: mm(136.5), width: mm(24), height: mm(24) }" />
      <p :style="{ top: mm(46), fontSize: pt(14), letterSpacing: pt(1.5) }">SAINT PAUL INSTITUTE</p>
      <p :style="{ top: mm(57), fontSize: pt(38) }">Certificate of Completion</p>
      <p class="small" :style="{ top: mm(80) }">This is to certify that</p>
      <p :style="{ top: mm(88), fontSize: pt((sheet.student.en ?? '').length > 34 ? 24 : 32), fontStyle: 'italic' }">{{ sheet.student.en }}</p>
      <span class="gold"></span>
      <p class="small" :style="{ top: mm(109) }">has met all requirements of the course</p>
      <p :style="{ top: mm(118), fontSize: pt((sheet.course.en ?? '').length > 60 ? 15 : 21), fontWeight: 700 }">{{ sheet.course.en }}</p>
      <p class="small" :style="{ top: mm(134) }">{{ [`Grade ${sheet.grade}`, sheet.score !== null && `${sheet.score}%`, sheet.code && `Student ID ${sheet.code}`].filter(Boolean).join('  ·  ') }}</p>
      <div class="foot" :style="{ left: mm(25) }"><b>{{ sheet.day }}</b><span>Date of issue</span></div>
      <div class="foot" :style="{ left: mm(202) }"><b>{{ sheet.teacher }}</b><span>Course teacher</span></div>
      <svg v-if="sheet.qr" viewBox="0 0 33 33" shape-rendering="crispEdges" aria-hidden="true" :style="{ top: mm(149), left: mm(135.3), width: mm(26.4), height: mm(26.4) }"><path :d="sheet.qr" fill="#14213d" /></svg>
      <p class="sans" :style="{ top: mm(178.5), fontSize: pt(10) }">{{ sheet.number }}</p>
      <p class="small" :style="{ top: mm(184), fontSize: pt(8.5) }">Check it at {{ sheet.url.replace(/^https?:\/\//, '') }}</p>
      <strong v-if="sheet.status === 'revoked'" class="revoked">REVOKED</strong>
    </div>
  </div>
</template>

<style scoped>
.sheet { container-type: inline-size; width: 100%; aspect-ratio: 297 / 210; overflow: hidden; background: #fffdf8; }
.paper { --mm: calc(100cqw / 297); position: relative; width: 100%; height: 100%; font-family: 'Times New Roman', Tinos, 'Liberation Serif', serif; color: #14213d; }
.paper > * { position: absolute; }
.edge { inset: calc(8 * var(--mm)); border: max(1px, calc(.7 * var(--mm))) solid #14213d; }
.line { inset: calc(10.5 * var(--mm)); border: max(.5px, calc(.3 * var(--mm))) solid #b98a2f; }
.gold { top: calc(104.5 * var(--mm)); left: calc(88 * var(--mm)); width: calc(121 * var(--mm)); height: max(.5px, calc(.4 * var(--mm))); background: #b98a2f; }
p { left: calc(25 * var(--mm)); width: calc(247 * var(--mm)); text-align: center; line-height: 1.2; white-space: pre-wrap; }
.sans, .small, .foot span { font-family: Helvetica, Arial, sans-serif; }
.small { font-size: calc(3.88 * var(--mm)); color: #55607a; }
.foot { top: calc(163 * var(--mm)); width: calc(70 * var(--mm)); text-align: center; }
.foot b { display: block; height: calc(7 * var(--mm)); font-size: calc(4.94 * var(--mm)); font-weight: 400; line-height: 1.2; white-space: nowrap; }
.foot span { display: block; border-top: max(.5px, calc(.3 * var(--mm))) solid #14213d; padding-top: calc(2 * var(--mm)); font-size: calc(3.18 * var(--mm)); color: #55607a; }
.revoked { inset: 0; display: grid; place-items: center; background: #fffdf8b3; color: #c22744; font: 700 calc(30 * var(--mm)) Helvetica, Arial, sans-serif; letter-spacing: .06em; }
</style>
