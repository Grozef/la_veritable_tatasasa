// @vitest-environment node

import { beforeEach, describe, expect, it, vi } from 'vitest'

const getPhoto = vi.fn()

vi.mock('@capacitor/camera', () => ({
  Camera: { getPhoto: (...args: unknown[]) => getPhoto(...args) },
  CameraResultType: { Uri: 'uri' },
  CameraSource: { Camera: 'CAMERA', Photos: 'PHOTOS' },
}))

const { prendrePhoto } = await import('@/services/photo')

beforeEach(() => {
  getPhoto.mockReset()
  vi.unstubAllGlobals()
})

describe('prendrePhoto', () => {
  it('rend le blob de la photo, sans recadrage par l appareil', async () => {
    const image = new Blob(['jpeg'], { type: 'image/jpeg' })
    getPhoto.mockResolvedValue({ webPath: 'blob:photo' })
    vi.stubGlobal('fetch', vi.fn(async () => ({ blob: async () => image })))

    await expect(prendrePhoto('CAMERA' as never)).resolves.toBe(image)
    expect(getPhoto).toHaveBeenCalledWith({ resultType: 'uri', source: 'CAMERA', quality: 92, allowEditing: false })
  })

  it("rend null quand l'artiste annule", async () => {
    getPhoto.mockRejectedValue(new Error('User cancelled photos app'))

    await expect(prendrePhoto('PHOTOS' as never)).resolves.toBeNull()
  })

  it("rejette quand l'appareil ne rend rien ou echoue", async () => {
    getPhoto.mockResolvedValue({})
    await expect(prendrePhoto('CAMERA' as never)).rejects.toThrow("L'appareil n'a rien rendu")

    getPhoto.mockRejectedValue(new Error('No camera'))
    await expect(prendrePhoto('CAMERA' as never)).rejects.toThrow('No camera')
  })
})
