import { Camera, CameraResultType, CameraSource } from '@capacitor/camera'

/**
 * Message de rejet de `@capacitor/camera` 8 quand l'artiste ferme l'appareil ou la
 * galerie sans rien choisir (LegacyCameraFlow.java `USER_CANCELLED`, et web.js sur
 * l'evenement `cancel` du selecteur). Ce n'est pas une panne : on ne dit rien.
 */
const ANNULATION = 'User cancelled photos app'

/**
 * Photo depuis l'appareil ou la galerie. `null` si l'artiste annule ; toute autre
 * panne (pas de camera, permission refusee, rien rendu) est rejetee avec son message.
 */
export async function prendrePhoto(source: CameraSource): Promise<Blob | null> {
  try {
    const photo = await Camera.getPhoto({
      resultType: CameraResultType.Uri,
      source,
      quality: 92,
      // Pas de recadrage par l'appareil : le redressement se fait a l'ecran suivant, sur
      // les quatre coins de la feuille, et un rognage prealable jetterait ces coins.
      allowEditing: false,
    })

    if (!photo.webPath) {
      throw new Error("L'appareil n'a rien rendu")
    }

    return await (await fetch(photo.webPath)).blob()
  } catch (cause) {
    if ((cause as Error).message === ANNULATION) {
      return null
    }

    throw cause
  }
}
