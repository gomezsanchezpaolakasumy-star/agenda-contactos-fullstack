<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiService } from '../services/apiService'

const route = useRoute()
const router = useRouter()

const contacto = ref(null)
const mensaje = ref('')
const esError = ref(false)
const cargando = ref(true)

onMounted(async () => {
  const id = route.params.id
  try {
    const res = await apiService.detalleContacto(id)
    if (res.success && res.data) {
      contacto.value = res.data
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se encontró el contacto.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error al consultar el detalle del contacto.'
  } finally {
    cargando.value = false
  }
})
</script>

<template>
  <section class="page-section">
    <button type="button" @click="router.push('/contactos')">← Volver al listado</button>

    <p v-if="cargando">Cargando detalle...</p>

    <p v-if="mensaje" :class="['alert', esError ? 'alert-error' : 'alert-success']">
      {{ mensaje }}
    </p>

    <article v-if="contacto" class="card detalle-card">
      <img
        v-if="contacto.foto"
        :src="contacto.foto"
        :alt="`Foto de ${contacto.nombre}`"
        class="avatar-lg"
      />
      <h2>{{ contacto.nombre }} {{ contacto.apellido }}</h2>
      <p><strong>Teléfono:</strong> {{ contacto.telefono }}</p>
      <p><strong>Correo electrónico:</strong> {{ contacto.email || 'No especificado' }}</p>
      <p><strong>Dirección:</strong> {{ contacto.direccion || 'No especificada' }}</p>
      <p><strong>Notas:</strong> {{ contacto.notas || 'Sin notas' }}</p>

      <div class="acciones">
        <button type="button" @click="router.push(`/contactos/${contacto.id}/editar`)">
          Editar contacto
        </button>
      </div>
    </article>
  </section>
</template>