/**
 * Shrink a picked profile picture to a centred square (256 px by default) before it is uploaded.
 * Profile pictures are stored in the database, so they must be small (about 10–40 KB).
 * If the browser cannot do it, the original file is returned and the server still accepts it.
 */
export async function resizeAvatarFile(file: File, size = 256): Promise<File> {
  if (typeof window === 'undefined' || !file.type.startsWith('image/')) return file

  try {
    const image = await loadImage(file)
    const width = 'naturalWidth' in image ? image.naturalWidth : image.width
    const height = 'naturalHeight' in image ? image.naturalHeight : image.height
    const side = Math.min(width, height)
    if (!side) return file

    const target = Math.min(size, side)
    const canvas = document.createElement('canvas')
    canvas.width = target
    canvas.height = target
    const ctx = canvas.getContext('2d')
    if (!ctx) return file
    ctx.imageSmoothingQuality = 'high'
    ctx.drawImage(image, (width - side) / 2, (height - side) / 2, side, side, 0, 0, target, target)
    if ('close' in image) image.close()

    let blob = await toBlob(canvas, 'image/webp', 0.86)
    if (!blob || blob.type !== 'image/webp') blob = await toBlob(canvas, 'image/jpeg', 0.88)
    if (!blob || blob.size >= file.size) return file

    return new File([blob], blob.type === 'image/webp' ? 'avatar.webp' : 'avatar.jpg', { type: blob.type })
  } catch {
    return file
  }
}

async function loadImage(file: File): Promise<ImageBitmap | HTMLImageElement> {
  if (typeof createImageBitmap === 'function') {
    try {
      return await createImageBitmap(file)
    } catch {
      // fall back to an <img> element below
    }
  }
  const url = URL.createObjectURL(file)
  try {
    const img = new Image()
    img.src = url
    await img.decode()
    return img
  } finally {
    URL.revokeObjectURL(url)
  }
}

function toBlob(canvas: HTMLCanvasElement, type: string, quality: number): Promise<Blob | null> {
  return new Promise((resolve) => canvas.toBlob(resolve, type, quality))
}
