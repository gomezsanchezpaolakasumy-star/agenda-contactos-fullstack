<script setup>
import { ref, onMounted } from 'vue'
import { apiService } from '../services/apiService'
import { useAuthStore } from '../stores/auth'

const authStore = useAuthStore()

const nombreUsuario = ref('')
const password = ref('')
const fotoActual = ref('')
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

onMounted(async () => {
  cargando.value = true
  try {
    const res = await apiService.perfil()
    if (res.success && res.data) {
      nombreUsuario.value = res.data.nombre_de_usuario || ''
      fotoActual.value = res.data.foto || ''
    } else if (authStore.usuario) {
      nombreUsuario.value = authStore.usuario.nombre_de_usuario || ''
      fotoActual.value = authStore.usuario.foto || ''
    }
  } catch (_) {
    if (authStore.usuario) {
      nombreUsuario.value = authStore.usuario.nombre_de_usuario || ''
      fotoActual.value = authStore.usuario.foto || ''
    }
  } finally {
    cargando.value = false
  }
})

async function handleSubmit() {
  mensaje.value = ''
  esError.value = false

  if (!nombreUsuario.value.trim()) {
    esError.value = true
    mensaje.value = 'El nombre de usuario es obligatorio.'
    return
  }

  const formData = new FormData()
  formData.append('nombre_de_usuario', nombreUsuario.value.trim())
  if (password.value.trim()) {
    formData.append('password', password.value)
  }
  if (fotoFile.value) {
    formData.append('foto', fotoFile.value)
  }

  cargando.value = true
  try {
    const res = await apiService.editarPerfil(formData)
    if (res.success) {
      esError.value = false
      mensaje.value = res.message || 'Perfil actualizado correctamente'
      password.value = ''
      fotoFile.value = null
      if (res.data) {
        fotoActual.value = res.data.foto || fotoActual.value
        authStore.updateUsuario(res.data)
      } else {
        authStore.updateUsuario({ nombre_de_usuario: nombreUsuario.value.trim() })
      }
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se pudo actualizar el perfil.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error al actualizar el perfil.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="card form-card">
    <h2>Mi Perfil</h2>

    <p v-if="mensaje" :class="['alert', esError ? 'alert-error' : 'alert-success']">
      {{ mensaje }}
    </p>

    <div v-if="fotoActual" class="form-group">
      <img :src="fotoActual" alt="Foto de perfil" class="avatar-lg" />
    </div>

    <form @submit.prevent="handleSubmit" novalidate>
      <div class="form-group">
        <label for="p-usuario">Nombre de usuario *</label>
        <input id="p-usuario" v-model="nombreUsuario" type="text" required />
      </div>

      <div class="form-group">
        <label for="p-password">Nueva contraseña (opcional)</label>
        <input
          id="p-password"
          v-model="password"
          type="password"
          placeholder="Déjalo vacío si no deseas cambiarla"
        />
      </div>

      <div class="form-group">
        <label for="p-foto">Nueva foto de perfil (opcional: JPG, PNG, WEBP)</label>
        <input
          id="p-foto"
          type="file"
          accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
          @change="handleFileChange"
        />
      </div>

      <button type="submit" :disabled="cargando">
        {{ cargando ? 'Guardando...' : 'Guardar cambios' }}
      </button>
    </form>
  </section>
</template>