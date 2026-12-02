<template>
  <div v-if="showUpdateTooltip" class="app-update-tooltip">
    <div>
      <strong>Aplikacja została zaktualizowana</strong>
      <p>Wczytano nową wersję aplikacji.</p>
      <small>Build: {{ currentBuild }}</small>
    </div>

    <button type="button" @click="closeTooltip" class="close-tooltip">
      OK
    </button>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const STORAGE_KEY = 'app_last_seen_build_id'

const showUpdateTooltip = ref(false)
const currentBuild = __APP_BUILD_ID__

onMounted(() => {
  const lastSeenBuild = localStorage.getItem(STORAGE_KEY)

  if (lastSeenBuild !== currentBuild) {
    showUpdateTooltip.value = true
  }
})

function closeTooltip() {
  localStorage.setItem(STORAGE_KEY, currentBuild)
  showUpdateTooltip.value = false
}
</script>

<style scoped>
.app-update-tooltip {
  position: fixed;
  right: 0px;
  bottom: 0px;
  z-index: 9999;
  width: 320px;
  padding: 16px;
  background: #111827;
  color: white;
  box-shadow: 0 12px 30px rgba(0, 0, 0, .25);
}

.app-update-tooltip p {
  margin: 6px 0;
  opacity: .9;
}

.app-update-tooltip small {
  display: block;
  margin-top: 6px;
  opacity: .65;
  font-size: 11px;
}

.app-update-tooltip button {
  margin-top: 12px;
  border: 0;
  border-radius: 8px;
  padding: 8px 12px;
  cursor: pointer;
    background: #111827;

}

.close-tooltip {
  color: rgba(255,255,255,.72);
  font-size: .9rem;
}


</style>