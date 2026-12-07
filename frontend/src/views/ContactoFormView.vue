<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiService } from '../services/apiService'

const route = useRoute()
const router = useRouter()

const esEdicion = computed(() => Boolean(route.params.id))

const nombre = ref('')
const apellido = ref('')
const telefono = ref('')
const email = ref('')
const direccion = ref('')
const notas = ref('')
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
  if (!esEdicion.value) return

  cargando.value = true
  try {
    const res = await apiService.detalleContacto(route.params.id)
    if (res.success && res.data) {
      nombre.value = res.data.nombre || ''
      apellido.value = res.data.apellido || ''
      telefono.value = res.data.telefono || ''
      email.value = res.data.email || ''
      direccion.value = res.data.direccion || ''
      notas.value = res.data.notas || ''
      fotoActual.value = res.data.foto || ''
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se pudo cargar el contacto para editar.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error al cargar los datos del contacto.'
  } finally {
    cargando.value = false
  }
})

async function handleSubmit() {
  mensaje.value = ''
  esError.value = false

  if (!nombre.value.trim() || !telefono.value.trim()) {
    esError.value = true
    mensaje.value = 'Los campos nombre y teléfono son obligatorios.'
    return
  }

  if (!esEdicion.value && !fotoFile.value) {
    esError.value = true
    mensaje.value = 'La foto del contacto es obligatoria al crear.'
    return
  }

  const formData = new FormData()
  if (esEdicion.value) {
    formData.append('id', String(route.params.id))
  }
  formData.append('nombre', nombre.value.trim())
  formData.append('apellido', apellido.value.trim())
  formData.append('telefono', telefono.value.trim())
  formData.append('email', email.value.trim())
  formData.append('direccion', direccion.value.trim())
  formData.append('notas', notas.value.trim())

  if (fotoFile.value) {
    formData.append('foto', fotoFile.value)
  }

  cargando.value = true
  try {
    const res = esEdicion.value
      ? await apiService.actualizarContacto(formData)
      : await apiService.crearContacto(formData)

    if (res.success) {
      esError.value = false
      mensaje.value =
        res.message ||
        (esEdicion.value ? 'Contacto actualizado correctamente' : 'Contacto creado correctamente')
      setTimeout(() => {
        router.push('/contactos')
      }, 800)
    } else {
      esError.value = true
      mensaje.value = res.message || 'No se pudo guardar el contacto.'
    }
  } catch (_) {
    esError.value = true
    mensaje.value = 'Error al enviar el formulario al servidor.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="card form-card">
    <h2>{{ esEdicion ? 'Editar Contacto' : 'Nuevo Contacto' }}</h2>

    <p v-if="mensaje" :class="['alert', esError ? 'alert-error' : 'alert-success']">
      {{ mensaje }}
    </p>

    <form @submit.prevent="handleSubmit" novalidate>
      <div class="form-group">
        <label for="c-nombre">Nombre *</label>
        <input id="c-nombre" v-model="nombre" type="text" required />
      </div>

      <div class="form-group">
        <label for="c-apellido">Apellido</label>
        <input id="c-apellido" v-model="apellido" type="text" />
      </div>

      <div class="form-group">
        <label for="c-telefono">Teléfono *</label>
        <input id="c-telefono" v-model="telefono" type="text" required />
      </div>

      <div class="form-group">
        <label for="c-email">Correo electrónico</label>
        <input id="c-email" v-model="email" type="email" />
      </div>

      <div class="form-group">
        <label for="c-direccion">Dirección</label>
        <input id="c-direccion" v-model="direccion" type="text" />
      </div>

      <div class="form-group">
        <label for="c-notas">Notas</label>
        <textarea id="c-notas" v-model="notas" rows="3"></textarea>
      </div>

      <div v-if="esEdicion && fotoActual" class="form-group">
        <p>Foto actual:</p>
        <img :src="fotoActual" alt="Foto actual del contacto" class="avatar" />
      </div>

      <div class="form-group">
        <label for="c-foto">
          Foto {{ esEdicion ? '(opcional, conserva la actual si no eliges otra)' : '*' }} (JPG, PNG, WEBP)
        </label>
        <input
          id="c-foto"
          type="file"
          accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
          @change="handleFileChange"
        />
      </div>

      <div class="acciones">
        <button type="submit" :disabled="cargando">
          {{ cargando ? 'Guardando...' : 'Guardar' }}
        </button>
        <button type="button" @click="router.push('/contactos')">Cancelar</button>
      </div>
    </form>
  </section>
</template>