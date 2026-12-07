<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { apiService } from '../services/apiService'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const nombreUsuario = ref('')
const password = ref('')
const mensaje = ref('')
const esError = ref(false)
const cargando = ref(false)

async function handleSubmit() {
  mensaje.value = ''
  esError.value = false

  if (!nombreUsuario.value.trim() || !password.value.trim()) {
    esError.value = true
    mensaje.value = 'Ingresa tu nombre de usuario y contraseña.'
    return
  }

  cargando.value = true
  try {
    const res = await apiService.login({
      nombre_de_usuario: nombreUsuario.value.trim(),
      password: password.value
    })

    if (res.success && res.token) {
      authStore.setSession(res.token, res.usuario)
      esError.value = false
      mensaje.value = res.message || 'Inicio de sesión exitoso'
      router.push('/contactos')
    } else {
      esError.value = true
      mensaje.value = res.message || 'Usuario o clave incorrectos.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'No se pudo conectar con el servidor.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="card auth-card">
    <h2>Iniciar Sesión</h2>

    <p v-if="mensaje" :class="['alert', esError ? 'alert-error' : 'alert-success']">
      {{ mensaje }}
    </p>

    <form @submit.prevent="handleSubmit" novalidate>
      <div class="form-group">
        <label for="login-usuario">Nombre de usuario</label>
        <input
          id="login-usuario"
          v-model="nombreUsuario"
          type="text"
          placeholder="Ej. admin"
          required
        />
      </div>

      <div class="form-group">
        <label for="login-password">Contraseña</label>
        <input
          id="login-password"
          v-model="password"
          type="password"
          placeholder="Tu contraseña"
          required
        />
      </div>

      <button type="submit" :disabled="cargando">
        {{ cargando ? 'Ingresando...' : 'Entrar' }}
      </button>
    </form>

    <p class="helper-link">
      ¿No tienes cuenta? <router-link to="/registro">Regístrate aquí</router-link>
    </p>
  </section>
</template>
