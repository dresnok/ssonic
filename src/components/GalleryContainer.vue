<template>
  <section class="gallery-container" aria-label="Galeria zdjęć">
      <div v-if="loading" class="loader-screen">
        <div class="loader"></div>
        <p>Generuję miniatury i ładuję galerię...</p>
      </div>

      <article v-else class="hero-portfolio--grid">
        <button
          v-for="(img, index) in paginated"
          :key="`${img.url}-${index}`"
          type="button"
          class="hero-portfolio--grid-item c-card"
          :class="{
            'is-focus': focusedIndex === index,
            'no-focus': focusedIndex !== null && focusedIndex !== index,
          }"
          @mouseenter="focusedIndex = index"
          @mouseleave="focusedIndex = null"
          @click="emit('open-preview', img)"
        >
          <img class="c-card--image" :src="img.thumb" loading="lazy" alt="" />
<span
  v-if="showCaptions && getCardCaption(img)"
  class="c-card--name"
>
  {{ getCardCaption(img) }}
</span>
        </button>
      </article>
  </section>
</template>

<script setup>
import { ref, watch } from 'vue'
const props = defineProps({
  loading: Boolean,
  paginated: { type: Array, default: () => [] },
  showCaptions: Boolean,
  getCardCaption: { type: Function, required: true },
})
const emit = defineEmits(['open-preview'])
const focusedIndex = ref(null)
watch(() => props.paginated, () => { focusedIndex.value = null })
</script>

<style scoped>
.gallery-container { padding: 1.5rem 1rem 3rem; }
.gallery-container .hero-portfolio--grid { top: 0; }

</style>
