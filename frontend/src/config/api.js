let cachedApiUrl = null

export async function getApiUrl() {
  if (cachedApiUrl) {
    return cachedApiUrl
  }

  const response = await fetch('./config.json')
  if (!response.ok) {
    throw new Error('No se pudo cargar config.json')
  }

  const config = await response.json()
  cachedApiUrl = config.API_URL.replace(/\/+$/, '')
  return cachedApiUrl
}