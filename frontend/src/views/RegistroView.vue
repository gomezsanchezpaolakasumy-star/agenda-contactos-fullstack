<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { apiService } from '../services/apiService'

const router = useRouter()

const nombreUsuario = ref('')
const password = ref('')
const fotoFile = ref(null)
const mensaje = ref('')
const esError = ref(false)
const cargando = ref(false)

const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp']

function handleFileChange(event) {
  const file = event.target.files?.[0] || null
  mensaje.value = ''
  esError.value = false

  if (!file) {
    fotoFile.value = null
    return
  }

  if (!tiposPermitidos.includes(file.type)) {
    esError.value = true
    mensaje.value = 'Solo se permiten imágenes JPG, PNG o WEBP.'
    event.target.value = ''
    fotoFile.value = null
    return
  }

  fotoFile.value = file
}

async function handleSubmit() {
  mensaje.value = ''
  esError.value = false

  if (!nombreUsuario.value.trim() || !password.value.trim()) {
    esError.value = true
    mensaje.value = 'El nombre de usuario y la contraseña son obligatorios.'
    return
  }

  if (nombreUsuario.value.trim().length > 50) {
    esError.value = true
    mensaje.value = 'El nombre de usuario no puede superar 50 caracteres.'
    return
  }

  const formData = new FormData()
  formData.append('nombre_de_usuario', nombreUsuario.value.trim())
  formData.append('password', password.value)

  if (fotoFile.value) {
    formData.append('foto', fotoFile.value)
  }

  cargando.value = true
  try {
    const res = await apiService.registrar(formData)
    if (res.success) {
      esError.value = false
      mensaje.value = res.message || 'Usuario registrado correctamente'
      setTimeout(() => {
        router.push('/login')
      }, 1000)
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se pudo completar el registro.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error de comunicación con el API.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="card auth-card">
    <h2>Registro de Usuario</h2>

    <p v-if="mensaje" :class="['alert', esError ? 'alert-error' : 'alert-success']">
      {{ mensaje }}
    </p>

    <form @submit.prevent="handleSubmit" novalidate>
      <div class="form-group">
        <label for="reg-usuario">Nombre de usuario *</label>
        <input
          id="reg-usuario"
          v-model="nombreUsuario"
          type="text"
          maxlength="50"
          placeholder="Elige un usuario"
          required
        />
      </div>

      <div class="form-group">
        <label for="reg-password">Contraseña *</label>
        <input
          id="reg-password"
          v-model="password"
          type="password"
          placeholder="Crea una contraseña"
          required
        />
      </div>

      <div class="form-group">
        <label for="reg-foto">Foto de perfil (opcional: JPG, PNG, WEBP)</label>
        <input
          id="reg-foto"
          type="file"
          accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
          @change="handleFileChange"
        />
      </div>

      <button type="submit" :disabled="cargando">
        {{ cargando ? 'Registrando...' : 'Crear cuenta' }}
      </button>
    </form>

    <p class="helper-link">
      ¿Ya tienes cuenta? <router-link to="/login">Inicia sesión</router-link>
    </p>
  </section>
</template>