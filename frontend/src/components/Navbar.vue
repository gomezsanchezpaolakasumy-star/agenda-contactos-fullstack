<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { apiService } from '../services/apiService'

const router = useRouter()
const authStore = useAuthStore()

async function handleLogout() {
  try {
    await apiService.logout()
  } catch (_) {
    // Limpiamos sesión local aunque el servidor responda error
  } finally {
    authStore.clearSession()
    router.push('/login')
  }
}
</script>

<template>
  <header class="navbar">
    <div class="brand">Agenda Full Stack</div>

    <nav class="nav-links" v-if="authStore.isAuthenticated">
      <router-link to="/contactos">Contactos</router-link>
      <router-link to="/contactos/nuevo">Nuevo Contacto</router-link>
      <router-link to="/perfil">Perfil ({{ authStore.usuario?.nombre_de_usuario }})</router-link>
      <button type="button" @click="handleLogout">Cerrar sesión</button>
    </nav>

    <nav class="nav-links" v-else>
      <router-link to="/login">Iniciar sesión</router-link>
      <router-link to="/registro">Registrarse</router-link>
    </nav>
  </header>
</template>