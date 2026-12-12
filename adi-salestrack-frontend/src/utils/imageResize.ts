/**
 * Memotong gambar jadi persegi (tengah) dan mengecilkannya sebelum diunggah,
 * supaya foto dari kamera HP (bisa >5 MB) tetap ringan (< ~200 KB).
 */
export const ACCEPTED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
export const MAX_SOURCE_MB = 10

function loadImage(file: File): Promise<HTMLImageElement> {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file)
    const img = new Image()
    img.onload = () => {
      URL.revokeObjectURL(url)
      resolve(img)
    }
    img.onerror = () => {
      URL.revokeObjectURL(url)
      reject(new Error('Gambar tidak dapat dibaca.'))
    }
    img.src = url
  })
}

export async function squareResize(file: File, size = 512, quality = 0.88): Promise<{ blob: Blob; filename: string }> {
  const img = await loadImage(file)
  const side = Math.min(img.naturalWidth, img.naturalHeight)
  if (side < 64) throw new Error('Resolusi foto terlalu kecil (minimal 64x64 piksel).')

  const target = Math.min(size, side)
  const canvas = document.createElement('canvas')
  canvas.width = target
  canvas.height = target
  const ctx = canvas.getContext('2d')
  if (!ctx) throw new Error('Browser tidak mendukung pengolahan gambar.')
  ctx.imageSmoothingQuality = 'high'
  ctx.fillStyle = '#ffffff' // latar putih untuk PNG transparan
  ctx.fillRect(0, 0, target, target)
  const sx = (img.naturalWidth - side) / 2
  const sy = (img.naturalHeight - side) / 2
  ctx.drawImage(img, sx, sy, side, side, 0, 0, target, target)

  const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality))
  if (!blob) throw new Error('Gagal memproses foto.')
  return { blob, filename: 'avatar.jpg' }
}
