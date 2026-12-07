<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { apiService } from '../services/apiService'

const router = useRouter()

const contactos = ref([])
const mensaje = ref('')
const esError = ref(false)
const cargando = ref(false)

async function cargarContactos() {
  cargando.value = true
  mensaje.value = ''
  esError.value = false

  try {
    const res = await apiService.listarContactos()
    if (res.success) {
      contactos.value = Array.isArray(res.data) ? res.data : []
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se pudieron cargar los contactos.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error al comunicarse con el servidor.'
  } finally {
    cargando.value = false
  }
}

async function handleEliminar(contacto) {
  const confirmado = window.confirm(
    `¿Seguro que deseas eliminar a "${contacto.nombre} ${contacto.apellido || ''}"?`
  )
  if (!confirmado) return

  mensaje.value = ''
  esError.value = false

  try {
    const res = await apiService.eliminarContacto(contacto.id)
    if (res.success) {
      esError.value = false
      mensaje.value = res.message || 'Contacto eliminado correctamente'
      contactos.value = contactos.value.filter((item) => item.id !== contacto.id)
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se pudo eliminar el contacto.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error al intentar eliminar el contacto.'
  }
}

function irDetalle(id) {
  router.push(`/contactos/${id}`)
}

function irEditar(id) {
  router.push(`/contactos/${id}/editar`)
}

onMounted(() => {
  cargarContactos()
})
</script>

<template>
  <section class="page-section">
    <div class="page-header">
      <h2>Mis Contactos</h2>
      <router-link class="btn-primary" to="/contactos/nuevo">+ Nuevo Contacto</router-link>
    </div>

    <p v-if="mensaje" :class="['alert', esError ? 'alert-error' : 'alert-success']">
      {{ mensaje }}
    </p>

    <p v-if="cargando">Cargando contactos...</p>

    <div v-else-if="contactos.length === 0" class="card">
      <p>Aún no tienes contactos registrados.</p>
    </div>

    <div v-else class="contactos-grid">
      <article v-for="contacto in contactos" :key="contacto.id" class="card contacto-card">
        <img
          v-if="contacto.foto"
          :src="contacto.foto"
          :alt="`Foto de ${contacto.nombre}`"
          class="avatar"
        />
        <div class="contacto-info">
          <h3>{{ contacto.nombre }} {{ contacto.apellido }}</h3>
          <p><strong>Teléfono:</strong> {{ contacto.telefono }}</p>
          <p v-if="contacto.email"><strong>Correo:</strong> {{ contacto.email }}</p>
        </div>
        <div class="acciones">
          <button type="button" @click="irDetalle(contacto.id)">Ver detalle</button>
          <button type="button" @click="irEditar(contacto.id)">Editar</button>
          <button type="button" class="btn-danger" @click="handleEliminar(contacto)">
            Eliminar
          </button>
        </div>
      </article>
    </div>
  </section>
</template>