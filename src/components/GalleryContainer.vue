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

  <span
    class="photo-share"
    role="button"
    tabindex="0"
    title="Udostępnij zdjęcie"
    aria-label="Udostępnij zdjęcie"
    @click.stop.prevent="sharePhoto(img)"
    @keydown.enter.stop.prevent="sharePhoto(img)"
    @keydown.space.stop.prevent="sharePhoto(img)"
  >
    <Share2 :size="14" :stroke-width="1.5" />
  </span>
</span>
        </button>
      </article>
  </section>
</template>

<script setup>
import { ref, watch } from 'vue'
import { Share2 } from 'lucide-vue-next'

const sharePhoto = async (image) => {
  const url = new URL(image.url, window.location.origin).href
  const fileName = image.url.split('/').pop()

  try {
    if (navigator.share) {
      await navigator.share({
        title: fileName,
        text: 'Zobacz zdjęcie',
        url: url
      })
    } else {
      await navigator.clipboard.writeText(url)
      alert('Link do zdjęcia został skopiowany.')
    }
  } catch (error) {
    if (error.name !== 'AbortError') {
      console.error('Błąd udostępniania:', error)
    }
  }
}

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


.photo-share {
  display: inline-flex;
  align-items: center;
  vertical-align: middle;
  margin-left: 5px;
  cursor: pointer;
  color: inherit;
}

.photo-share .lucide {
  width: 14px;
  height: 14px;
  margin: 0;
}
</style>
