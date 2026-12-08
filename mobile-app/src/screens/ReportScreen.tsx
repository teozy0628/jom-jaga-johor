import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import * as Location from 'expo-location';
import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { PriorityBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { AiTriagePreview, Attraction, Complaint } from '../types';

interface Props {
  preselectedAttraction: Attraction | null;
  onClearAttraction: () => void;
  onGoToLogin: () => void;
  onSubmitted: (complaint: Complaint) => void;
}

interface PickedImage {
  uri: string;
  name: string;
  type: string;
}

export function ReportScreen({
  preselectedAttraction,
  onClearAttraction,
  onGoToLogin,
  onSubmitted,
}: Props) {
  const { user, meta, refreshUser } = useAuth();

  const [categoryId, setCategoryId] = useState<number | null>(null); // null => AI Auto-Detect
  const [locationText, setLocationText] = useState('');
  const [latitude, setLatitude] = useState<number>(1.4927);
  const [longitude, setLongitude] = useState<number>(103.7414);
  const [description, setDescription] = useState('');
  const [images, setImages] = useState<PickedImage[]>([]);

  const [locating, setLocating] = useState(false);
  const [analyzing, setAnalyzing] = useState(false);
  const [aiPreview, setAiPreview] = useState<AiTriagePreview | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (preselectedAttraction) {
      setLocationText(preselectedAttraction.location);
    }
  }, [preselectedAttraction]);

  if (!user) {
    return (
      <View style={styles.authGate}>
        <View style={styles.gateIcon}>
          <Ionicons name="lock-closed" size={34} color={COLORS.johorBlue} />
        </View>
        <Text style={styles.gateTitle}>Sign In Required</Text>
        <Text style={styles.gateSub}>
          Please sign in with your tourist or resident account to submit vandalism or facility complaints.
        </Text>
        <TouchableOpacity style={styles.gateBtn} onPress={onGoToLogin}>
          <Text style={styles.gateBtnText}>Go to Sign In / Register</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const handleGetGps = async () => {
    setLocating(true);
    try {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') {
        Alert.alert('Permission Required', 'Location permission is needed to pin GPS coordinates.');
        return;
      }

      const pos = await Location.getCurrentPositionAsync({
        accuracy: Location.Accuracy.Balanced,
      });

      setLatitude(Number(pos.coords.latitude.toFixed(7)));
      setLongitude(Number(pos.coords.longitude.toFixed(7)));

      if (!locationText.trim()) {
        const places = await Location.reverseGeocodeAsync({
          latitude: pos.coords.latitude,
          longitude: pos.coords.longitude,
        });
        if (places.length > 0) {
          const p = places[0];
          const formatted = [p.street, p.district || p.city, p.region].filter(Boolean).join(', ');
          if (formatted) setLocationText(formatted);
        }
      }
    } catch (err: unknown) {
      Alert.alert('GPS Error', err instanceof Error ? err.message : 'Could not fetch GPS.');
    } finally {
      setLocating(false);
    }
  };

  const pickFromCamera = async () => {
    if (images.length >= 5) {
      Alert.alert('Limit Reached', 'Maximum 5 evidence photos allowed.');
      return;
    }

    const perm = await ImagePicker.requestCameraPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Permission Required', 'Camera access is needed to snap evidence photos.');
      return;
    }

    const result = await ImagePicker.launchCameraAsync({
      mediaTypes: ['images'],
      quality: 0.75,
    });

    if (!result.canceled && result.assets.length > 0) {
      const asset = result.assets[0];
      setImages((prev) => [
        ...prev,
        {
          uri: asset.uri,
          name: asset.fileName || `camera_${Date.now()}.jpg`,
          type: asset.mimeType || 'image/jpeg',
        },
      ]);
    }
  };

  const pickFromGallery = async () => {
    if (images.length >= 5) {
      Alert.alert('Limit Reached', 'Maximum 5 evidence photos allowed.');
      return;
    }

    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Permission Required', 'Gallery permission is needed to select photos.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: true,
      selectionLimit: 5 - images.length,
      quality: 0.75,
    });

    if (!result.canceled && result.assets.length > 0) {
      const picked = result.assets.slice(0, 5 - images.length).map((asset, i) => ({
        uri: asset.uri,
        name: asset.fileName || `photo_${Date.now()}_${i}.jpg`,
        type: asset.mimeType || 'image/jpeg',
      }));
      setImages((prev) => [...prev, ...picked]);
    }
  };

  const handleAiPreview = async () => {
    if (description.trim().length < 5) {
      Alert.alert('Description Needed', 'Please enter at least 5 characters describing the issue.');
      return;
    }
    setAnalyzing(true);
    try {
      const res = await api.analyzeWithAi({
        description: description.trim(),
        location: locationText.trim(),
        attraction_id: preselectedAttraction?.id || null,
        latitude,
        longitude,
      });
      setAiPreview(res.data);
    } catch (err: unknown) {
      Alert.alert('AI Analysis Error', err instanceof Error ? err.message : 'Unable to analyze.');
    } finally {
      setAnalyzing(false);
    }
  };

  const handleSubmit = async () => {
    if (!locationText.trim()) {
      Alert.alert('Location Required', 'Please enter the landmark or street address.');
      return;
    }
    if (description.trim().length < 10) {
      Alert.alert('Description Too Short', 'Please provide at least 10 characters.');
      return;
    }
    if (images.length === 0) {
      Alert.alert('Evidence Photo Required', 'Please take or select at least 1 evidence photo.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await api.submitComplaint({
        category_id: categoryId,
        auto_classify: categoryId === null,
        attraction_id: preselectedAttraction?.id || null,
        location: locationText.trim(),
        latitude,
        longitude,
        description: description.trim(),
        images,
      });

      await refreshUser();

      // Reset form
      setCategoryId(null);
      setDescription('');
      setImages([]);
      setAiPreview(null);
      onClearAttraction();

      Alert.alert('Report Submitted!', res.message);
      onSubmitted(res.data);
    } catch (err: unknown) {
      Alert.alert('Submission Failed', err instanceof Error ? err.message : 'Please try again.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <Text style={styles.pageTitle}>Report Tourism / Heritage Issue</Text>
      <Text style={styles.pageSub}>
        Capture photos, pin GPS, and let AI automatically classify & route to the right Johor council.
      </Text>

      {/* Preselected Attraction */}
      {preselectedAttraction && (
        <View style={styles.selectedAttraction}>
          <View style={{ flex: 1 }}>
            <Text style={styles.selectedLabel}>LINKED ATTRACTION</Text>
            <Text style={styles.selectedName}>{preselectedAttraction.attraction_name}</Text>
          </View>
          <TouchableOpacity onPress={onClearAttraction}>
            <Ionicons name="close-circle" size={22} color={COLORS.johorBlue} />
          </TouchableOpacity>
        </View>
      )}

      {/* 1. Evidence Photos */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>1. Evidence Photos ({images.length}/5) *</Text>
        <View style={styles.photoBtnRow}>
          <TouchableOpacity style={styles.photoActionBtn} onPress={pickFromCamera}>
            <Ionicons name="camera" size={18} color={COLORS.johorBlue} />
            <Text style={styles.photoActionText}>Take Photo</Text>
          </TouchableOpacity>
          <TouchableOpacity style={styles.photoActionBtn} onPress={pickFromGallery}>
            <Ionicons name="images" size={18} color={COLORS.johorBlue} />
            <Text style={styles.photoActionText}>From Gallery</Text>
          </TouchableOpacity>
        </View>

        {images.length > 0 && (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10, marginTop: 12 }}>
            {images.map((img, idx) => (
              <View key={`${img.uri}-${idx}`} style={styles.thumbWrap}>
                <Image source={{ uri: img.uri }} style={styles.thumb} />
                <TouchableOpacity
                  style={styles.removeThumb}
                  onPress={() => setImages((prev) => prev.filter((_, i) => i !== idx))}
                >
                  <Ionicons name="close" size={14} color="#fff" />
                </TouchableOpacity>
              </View>
            ))}
          </ScrollView>
        )}
      </View>

      {/* 2. GPS Location */}
      <View style={styles.card}>
        <View style={styles.rowBetween}>
          <Text style={styles.sectionTitle}>2. GPS & Location *</Text>
          <TouchableOpacity style={styles.gpsBtn} onPress={handleGetGps} disabled={locating}>
            {locating ? (
              <ActivityIndicator size="small" color={COLORS.johorBlue} />
            ) : (
              <>
                <Ionicons name="locate" size={15} color={COLORS.johorBlue} />
                <Text style={styles.gpsBtnText}>Use My GPS</Text>
              </>
            )}
          </TouchableOpacity>
        </View>

        <Text style={styles.coordLabel}>
          📍 Pinned GPS: {latitude.toFixed(6)}, {longitude.toFixed(6)}
        </Text>

        <TextInput
          style={styles.input}
          placeholder="Street address or landmark (e.g. Jalan Tan Hiok Nee, JB)"
          value={locationText}
          onChangeText={setLocationText}
        />
      </View>

      {/* 3. Issue Category (Optional - AI Auto-Detect) */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>3. Category (AI Auto-Detect Supported)</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
          <TouchableOpacity
            style={[styles.catPill, categoryId === null && styles.catPillAiActive]}
            onPress={() => setCategoryId(null)}
          >
            <Ionicons
              name="sparkles"
              size={13}
              color={categoryId === null ? '#fff' : COLORS.indigo}
            />
            <Text style={[styles.catText, categoryId === null && { color: '#fff' }]}>
              AI Auto-Detect
            </Text>
          </TouchableOpacity>

          {meta?.categories.map((c) => (
            <TouchableOpacity
              key={c.id}
              style={[styles.catPill, categoryId === c.id && styles.catPillActive]}
              onPress={() => setCategoryId(c.id)}
            >
              <Text style={[styles.catText, categoryId === c.id && { color: '#fff' }]}>
                {c.category_name}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>
      </View>

      {/* 4. Description & AI Preview */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>4. Incident Description *</Text>
        <TextInput
          style={styles.textarea}
          multiline
          numberOfLines={4}
          placeholder="Describe the graffiti, broken walkway, litter, or safety hazard (English / BM / 中文)..."
          value={description}
          onChangeText={setDescription}
          textAlignVertical="top"
        />

        <TouchableOpacity
          style={styles.aiPreviewBtn}
          onPress={handleAiPreview}
          disabled={analyzing}
        >
          {analyzing ? (
            <ActivityIndicator size="small" color="#fff" />
          ) : (
            <>
              <Ionicons name="sparkles" size={16} color="#fff" />
              <Text style={styles.aiPreviewBtnText}>Preview AI Classification & Routing</Text>
            </>
          )}
        </TouchableOpacity>

        {aiPreview && (
          <View style={styles.aiBox}>
            <View style={styles.rowBetween}>
              <Text style={styles.aiBoxTitle}>AI Prediction ({aiPreview.confidence}%)</Text>
              <PriorityBadge priority={aiPreview.priority} />
            </View>
            <Text style={styles.aiField}>
              Category: <Text style={styles.aiVal}>{aiPreview.category_name}</Text>
            </Text>
            <Text style={styles.aiField}>
              Smart Council: <Text style={styles.aiVal}>{aiPreview.authority_name}</Text>
            </Text>
            <Text style={styles.aiReason}>{aiPreview.reasoning}</Text>
          </View>
        )}
      </View>

      {/* Submit Button */}
      <TouchableOpacity
        style={[styles.submitBtn, submitting && { opacity: 0.7 }]}
        onPress={handleSubmit}
        disabled={submitting}
      >
        {submitting ? (
          <ActivityIndicator color="#fff" />
        ) : (
          <>
            <Ionicons name="paper-plane" size={18} color="#fff" />
            <Text style={styles.submitBtnText}>Submit Complaint Now</Text>
          </>
        )}
      </TouchableOpacity>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  content: { padding: 16, gap: 14, paddingBottom: 36 },
  authGate: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 28, backgroundColor: COLORS.bg },
  gateIcon: {
    width: 72,
    height: 72,
    borderRadius: 24,
    backgroundColor: '#DBEAFE',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 16,
  },
  gateTitle: { fontSize: 20, fontWeight: '900', color: COLORS.text },
  gateSub: { fontSize: 13, color: COLORS.textSecondary, textAlign: 'center', marginTop: 8, lineHeight: 19 },
  gateBtn: {
    marginTop: 20,
    backgroundColor: COLORS.johorBlue,
    paddingHorizontal: 24,
    paddingVertical: 14,
    borderRadius: 14,
  },
  gateBtnText: { color: '#fff', fontWeight: '800', fontSize: 14 },
  pageTitle: { fontSize: 21, fontWeight: '900', color: COLORS.text },
  pageSub: { fontSize: 12, color: COLORS.textSecondary, lineHeight: 18, marginTop: -6 },
  selectedAttraction: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#EFF6FF',
    padding: 12,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#BFDBFE',
  },
  selectedLabel: { fontSize: 10, fontWeight: '800', color: COLORS.johorBlue },
  selectedName: { fontSize: 14, fontWeight: '800', color: COLORS.text, marginTop: 2 },
  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: COLORS.johorBlue, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  photoBtnRow: { flexDirection: 'row', gap: 10 },
  photoActionBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: '#EFF6FF',
    paddingVertical: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#BFDBFE',
  },
  photoActionText: { fontSize: 13, fontWeight: '700', color: COLORS.johorBlue },
  thumbWrap: { position: 'relative' },
  thumb: { width: 84, height: 84, borderRadius: 12, backgroundColor: '#E2E8F0' },
  removeThumb: {
    position: 'absolute',
    top: 4,
    right: 4,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: 'rgba(15,23,42,0.8)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  gpsBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 10,
    marginBottom: 8,
  },
  gpsBtnText: { fontSize: 11, fontWeight: '800', color: COLORS.johorBlue },
  coordLabel: { fontSize: 11, fontWeight: '700', color: COLORS.textSecondary, marginBottom: 10 },
  input: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    color: COLORS.text,
  },
  catPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: '#F1F5F9',
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  catPillAiActive: { backgroundColor: COLORS.indigo, borderColor: COLORS.indigo },
  catPillActive: { backgroundColor: COLORS.johorBlue, borderColor: COLORS.johorBlue },
  catText: { fontSize: 12, fontWeight: '700', color: COLORS.textSecondary },
  textarea: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 14,
    padding: 12,
    minHeight: 100,
    fontSize: 13,
    color: COLORS.text,
  },
  aiPreviewBtn: {
    marginTop: 12,
    backgroundColor: COLORS.indigo,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 11,
    borderRadius: 12,
  },
  aiPreviewBtnText: { color: '#fff', fontSize: 12, fontWeight: '800' },
  aiBox: {
    marginTop: 12,
    backgroundColor: COLORS.indigoLight,
    borderRadius: 14,
    padding: 12,
    borderWidth: 1,
    borderColor: '#C7D2FE',
    gap: 4,
  },
  aiBoxTitle: { fontSize: 12, fontWeight: '800', color: COLORS.indigo },
  aiField: { fontSize: 12, color: COLORS.textSecondary, marginTop: 2 },
  aiVal: { fontWeight: '800', color: COLORS.text },
  aiReason: { fontSize: 11, color: '#475569', marginTop: 4, lineHeight: 16 },
  submitBtn: {
    backgroundColor: COLORS.johorRed,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 16,
    borderRadius: 16,
    shadowColor: COLORS.johorRed,
    shadowOpacity: 0.25,
    shadowRadius: 10,
    elevation: 4,
  },
  submitBtnText: { color: '#fff', fontSize: 15, fontWeight: '900' },
});
