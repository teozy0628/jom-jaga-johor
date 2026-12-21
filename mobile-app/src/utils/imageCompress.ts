import * as ImageManipulator from 'expo-image-manipulator';
import { Platform } from 'react-native';

export interface UploadableImage {
  uri: string;
  name: string;
  type: string;
}

/**
 * Resize long-edge photos to at most 1400px JPEG (quality 0.72) before upload
 * so slow mobile networks stay fast and safely under the 5MB server cap.
 */
export async function compressEvidenceImage(
  asset: { uri: string; fileName?: string | null; mimeType?: string | null; width?: number | null },
  fallbackPrefix = 'evidence'
): Promise<UploadableImage> {
  const defaultName = asset.fileName || `${fallbackPrefix}_${Date.now()}.jpg`;

  if (Platform.OS === 'web') {
    return {
      uri: asset.uri,
      name: defaultName,
      type: asset.mimeType || 'image/jpeg',
    };
  }

  try {
    const actions: ImageManipulator.Action[] =
      !asset.width || asset.width > 1400 ? [{ resize: { width: 1400 } }] : [];

    const manipulated = await ImageManipulator.manipulateAsync(asset.uri, actions, {
      compress: 0.72,
      format: ImageManipulator.SaveFormat.JPEG,
    });

    const baseName = defaultName.replace(/\.[^.]+$/, '');
    return {
      uri: manipulated.uri,
      name: `${baseName}.jpg`,
      type: 'image/jpeg',
    };
  } catch {
    return {
      uri: asset.uri,
      name: defaultName,
      type: asset.mimeType || 'image/jpeg',
    };
  }
}
