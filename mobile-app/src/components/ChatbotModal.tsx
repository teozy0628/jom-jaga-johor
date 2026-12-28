import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { LinearGradient } from 'expo-linear-gradient';
import * as Location from 'expo-location';
import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  Keyboard,
  KeyboardAvoidingView,
  Modal,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  useWindowDimensions,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useAuth } from '../context/AuthContext';
import { useLocale } from '../context/LocaleContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { Complaint } from '../types';
import { compressEvidenceImage } from '../utils/imageCompress';

interface ChatDraft {
  description: string;
  category_id: number;
  category_name: string;
  authority_name: string;
  priority: string;
  attraction_id?: number | null;
  location: string;
  latitude: number;
  longitude: number;
  gpsPinned?: boolean;
  files: Array<{ uri: string; name: string; type: string }>;
}

interface ChatMessage {
  role: 'bot' | 'user';
  text: string;
  draft?: ChatDraft | null;
  ticket?: Complaint | null;
}

interface Props {
  visible: boolean;
  initialPrompt?: string | null;
  onClearInitialPrompt?: () => void;
  onClose: () => void;
  onGoToLogin: () => void;
  onOpenComplaint: (complaint: Complaint) => void;
}

export function ChatbotModal({
  visible,
  initialPrompt,
  onClearInitialPrompt,
  onClose,
  onGoToLogin,
  onOpenComplaint,
}: Props) {
  const { user, refreshUser } = useAuth();
  const { locale, t, tCategory } = useLocale();
  const insets = useSafeAreaInsets();
  const { height: windowHeight } = useWindowDimensions();
  const scrollRef = useRef<React.ComponentRef<typeof ScrollView>>(null);
  const inputRef = useRef<React.ComponentRef<typeof TextInput>>(null);

  const [input, setInput] = useState('');
  const [sending, setSending] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [keyboardHeight, setKeyboardHeight] = useState(0);
  const [backdropHeight, setBackdropHeight] = useState(0);
  const [messages, setMessages] = useState<ChatMessage[]>([
    { role: 'bot', text: t('chat_welcome') },
  ]);

  useEffect(() => {
    if (!visible) {
      setKeyboardHeight(0);
      return;
    }

    const showEvent = Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const hideEvent = Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';

    const showSub = Keyboard.addListener(showEvent, (e) => {
      setKeyboardHeight(e.endCoordinates?.height ?? 0);
      scrollToEnd();
    });
    const hideSub = Keyboard.addListener(hideEvent, () => {
      setKeyboardHeight(0);
    });

    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, [visible]);

  useEffect(() => {
    setMessages((prev) => {
      if (prev.length === 1 && prev[0].role === 'bot') {
        return [{ role: 'bot', text: t('chat_welcome') }];
      }
      return prev;
    });
  }, [locale]);

  useEffect(() => {
    if (visible && initialPrompt && initialPrompt.trim().length > 0) {
      const promptToSend = initialPrompt.trim();
      onClearInitialPrompt?.();
      sendMessage(promptToSend);
    }
  }, [visible, initialPrompt]);

  const scrollToEnd = () => {
    setTimeout(() => scrollRef.current?.scrollToEnd({ animated: true }), 120);
  };

  const sendMessage = async (overrideText?: string) => {
    const clean = (overrideText ?? input).trim();
    if (!clean || sending) return;

    setMessages((prev) => [...prev, { role: 'user', text: clean }]);
    if (!overrideText) setInput('');
    setSending(true);
    scrollToEnd();

    try {
      const res = await api.chatbotMessage({ message: clean, locale });
      const draft: ChatDraft | null = res.draft
        ? { ...res.draft, gpsPinned: false, files: [] }
        : null;
      setMessages((prev) => [...prev, { role: 'bot', text: res.reply, draft }]);
    } catch (err: unknown) {
      setMessages((prev) => [
        ...prev,
        {
          role: 'bot',
          text: err instanceof Error ? err.message : 'Unable to reach AI Assistant.',
        },
      ]);
    } finally {
      setSending(false);
      scrollToEnd();
    }
  };

  const updateDraft = (msgIndex: number, updater: (d: ChatDraft) => ChatDraft) => {
    setMessages((prev) =>
      prev.map((m, idx) => (idx === msgIndex && m.draft ? { ...m, draft: updater(m.draft) } : m))
    );
  };

  const handlePinGps = async (msgIndex: number) => {
    try {
      const perm = await Location.requestForegroundPermissionsAsync();
      if (!perm.granted) {
        Alert.alert('Permission Required', 'Allow location access to pin GPS.');
        return;
      }
      const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
      updateDraft(msgIndex, (d) => ({
        ...d,
        latitude: Number(pos.coords.latitude.toFixed(7)),
        longitude: Number(pos.coords.longitude.toFixed(7)),
        gpsPinned: true,
      }));
    } catch (err: unknown) {
      Alert.alert('GPS Error', err instanceof Error ? err.message : 'Unable to get GPS.');
    }
  };

  const handlePickPhoto = async (msgIndex: number, useCamera: boolean) => {
    try {
      const perm = useCamera
        ? await ImagePicker.requestCameraPermissionsAsync()
        : await ImagePicker.requestMediaLibraryPermissionsAsync();

      if (!perm.granted) {
        Alert.alert('Permission Required', 'Camera or Gallery permission is needed.');
        return;
      }

      const result = useCamera
        ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.75 })
        : await ImagePicker.launchImageLibraryAsync({
            mediaTypes: ['images'],
            allowsMultipleSelection: true,
            selectionLimit: 5,
            quality: 0.75,
          });

      if (!result.canceled && result.assets.length > 0) {
        const picked = await Promise.all(
          result.assets.map((a, idx) => compressEvidenceImage(a, `chat_photo_${idx}`))
        );
        updateDraft(msgIndex, (d) => ({
          ...d,
          files: [...d.files, ...picked].slice(0, 5),
        }));
      }
    } catch (err: unknown) {
      Alert.alert('Photo Error', err instanceof Error ? err.message : 'Unable to attach photo.');
    }
  };

  const handleSubmitDraft = async (msgIndex: number, draft: ChatDraft) => {
    if (draft.files.length === 0) {
      Alert.alert('Photo Required', 'Please attach at least 1 site photo.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await api.chatbotSubmitReport({
        description: draft.description,
        location: draft.location,
        category_id: draft.category_id,
        attraction_id: draft.attraction_id,
        latitude: draft.latitude,
        longitude: draft.longitude,
        images: draft.files,
      });

      await refreshUser();

      const dupText = res.duplicate_master
        ? `\n${t('dup_master_banner', { no: res.duplicate_master.complaint_no })}`
        : '';

      setMessages((prev) =>
        prev
          .map((m, idx) => (idx === msgIndex ? { ...m, draft: null } : m))
          .concat({
            role: 'bot',
            text: `✅ ${res.data.complaint_no} → ${res.data.authority?.name || draft.authority_name}${dupText}`,
            ticket: res.data,
          })
      );
      scrollToEnd();
    } catch (err: unknown) {
      Alert.alert('Submit Failed', err instanceof Error ? err.message : 'Unable to create ticket.');
    } finally {
      setSubmitting(false);
    }
  };

  const osAlreadyResized =
    Platform.OS === 'android' &&
    keyboardHeight > 0 &&
    backdropHeight > 0 &&
    backdropHeight < windowHeight - keyboardHeight * 0.45;
  const androidKeyboardPad =
    Platform.OS === 'android' && keyboardHeight > 0 && !osAlreadyResized ? keyboardHeight : 0;
  const sheetMaxHeight =
    keyboardHeight > 0
      ? Math.max(260, (backdropHeight || windowHeight) - androidKeyboardPad - Math.max(insets.top, 24))
      : Math.round(windowHeight * 0.88);
  const sheetMinHeight = keyboardHeight > 0 ? 0 : Math.round(windowHeight * 0.62);

  return (
    <Modal visible={visible} animationType="slide" transparent statusBarTranslucent onRequestClose={onClose}>
      <View
        style={[styles.backdrop, androidKeyboardPad > 0 && { paddingBottom: androidKeyboardPad }]}
        onLayout={(e) => setBackdropHeight(e.nativeEvent.layout.height)}
      >
        <KeyboardAvoidingView
          style={styles.kav}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={[styles.sheet, { maxHeight: sheetMaxHeight, minHeight: sheetMinHeight }]}>
          {/* Header */}
          <LinearGradient colors={['#4338CA', '#002B7F', '#0F172A']} style={styles.header}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, flex: 1 }}>
              <View style={styles.botBadge}>
                <Ionicons name="sparkles" size={17} color="#FDE68A" />
              </View>
              <View style={{ flex: 1 }}>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                  <Text style={styles.title}>{t('chat_title')}</Text>
                  <View style={styles.headerAiPill}>
                    <View style={styles.headerAiDot} />
                    <Text style={styles.headerAiPillText}>AI BOT</Text>
                  </View>
                </View>
                <Text style={styles.sub}>{t('chat_sub')}</Text>
              </View>
            </View>
            <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
              <Ionicons name="close" size={20} color="#fff" />
            </TouchableOpacity>
          </LinearGradient>

          {/* Quick Starter Chips */}
          <View style={styles.quickBar}>
            <TouchableOpacity style={styles.quickChip} onPress={() => sendMessage(t('chat_q1'))}>
              <Text style={styles.quickChipText}>🏮 {t('chat_q1')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.quickChip, { borderColor: '#FECDD3', backgroundColor: '#FFF1F2' }]}
              onPress={() => sendMessage(t('chat_q2'))}
            >
              <Text style={[styles.quickChipText, { color: COLORS.johorRed }]}>🚨 {t('chat_q2')}</Text>
            </TouchableOpacity>
          </View>

          {/* Messages */}
          <ScrollView
            ref={scrollRef}
            style={styles.messages}
            contentContainerStyle={{ gap: 10, paddingBottom: 12 }}
            keyboardShouldPersistTaps="handled"
          >
            {messages.map((msg, idx) => (
              <View
                key={idx}
                style={[styles.bubbleRow, msg.role === 'user' ? { justifyContent: 'flex-end' } : { justifyContent: 'flex-start', alignItems: 'flex-start', gap: 7 }]}
              >
                {msg.role === 'bot' && (
                  <LinearGradient colors={['#4F46E5', '#002B7F']} style={styles.msgBotAvatar}>
                    <Ionicons name="sparkles" size={12} color="#FDE68A" />
                  </LinearGradient>
                )}
                <View style={msg.role === 'user' ? styles.userBubble : styles.botBubble}>
                  {msg.role === 'bot' && (
                    <Text style={styles.msgBotLabel}>{t('chat_ai_badge')}</Text>
                  )}
                  <Text style={msg.role === 'user' ? styles.userText : styles.botText}>
                    {msg.role === 'bot'
                      ? msg.text.split(/(\*\*[^*]+\*\*)/g).map((part, i) =>
                          part.startsWith('**') && part.endsWith('**') && part.length > 4 ? (
                            <Text key={i} style={{ fontWeight: '700', color: '#0F172A' }}>
                              {part.slice(2, -2)}
                            </Text>
                          ) : (
                            part
                          )
                        )
                      : msg.text}
                  </Text>

                  {/* Conversational Quick Report Card */}
                  {msg.draft && (
                    <View style={styles.draftBox}>
                      <View style={styles.draftHeader}>
                        <Text style={styles.draftCat}>{tCategory(msg.draft.category_name)}</Text>
                        <Text style={styles.draftPrio}>
                          {t(`priority_${msg.draft.priority}`) !== `priority_${msg.draft.priority}`
                            ? t(`priority_${msg.draft.priority}`)
                            : msg.draft.priority}
                        </Text>
                      </View>
                      <Text style={styles.draftCouncil}>
                        {t('council_prefix')}: {msg.draft.authority_name}
                      </Text>

                      {user ? (
                        <>
                          <TouchableOpacity style={styles.gpsBtn} onPress={() => handlePinGps(idx)}>
                            <Ionicons name="locate" size={14} color={COLORS.johorBlue} />
                            <Text style={styles.gpsBtnText}>
                              {msg.draft.gpsPinned
                                ? `GPS: ${msg.draft.latitude}, ${msg.draft.longitude}`
                                : t('chat_gps')}
                            </Text>
                          </TouchableOpacity>

                          <TextInput
                            style={styles.draftInput}
                            placeholder={t('chat_loc_ph')}
                            placeholderTextColor={COLORS.textMuted}
                            value={msg.draft.location}
                            onChangeText={(txt) => updateDraft(idx, (d) => ({ ...d, location: txt }))}
                          />

                          <View style={{ flexDirection: 'row', gap: 8 }}>
                            <TouchableOpacity style={styles.photoBtn} onPress={() => handlePickPhoto(idx, true)}>
                              <Ionicons name="camera" size={14} color={COLORS.text} />
                              <Text style={styles.photoBtnText}>{t('chat_camera')}</Text>
                            </TouchableOpacity>
                            <TouchableOpacity style={styles.photoBtn} onPress={() => handlePickPhoto(idx, false)}>
                              <Ionicons name="images" size={14} color={COLORS.text} />
                              <Text style={styles.photoBtnText}>
                                {t('chat_gallery')} ({msg.draft.files.length}/5)
                              </Text>
                            </TouchableOpacity>
                          </View>

                          {msg.draft.files.length > 0 && (
                            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6 }}>
                              {msg.draft.files.map((f, fIdx) => (
                                <Image key={fIdx} source={{ uri: f.uri }} style={styles.thumb} />
                              ))}
                            </ScrollView>
                          )}

                          <TouchableOpacity
                            style={styles.submitBtn}
                            onPress={() => handleSubmitDraft(idx, msg.draft!)}
                            disabled={submitting}
                          >
                            {submitting ? (
                              <ActivityIndicator size="small" color="#fff" />
                            ) : (
                              <Text style={styles.submitBtnText}>{t('chat_submit')}</Text>
                            )}
                          </TouchableOpacity>
                        </>
                      ) : (
                        <TouchableOpacity
                          style={styles.loginPromptBtn}
                          onPress={() => {
                            onClose();
                            onGoToLogin();
                          }}
                        >
                          <Text style={styles.loginPromptText}>{t('chat_signin_cta')}</Text>
                        </TouchableOpacity>
                      )}
                    </View>
                  )}

                  {/* Created Ticket Card */}
                  {msg.ticket && (
                    <TouchableOpacity
                      style={styles.ticketCard}
                      onPress={() => {
                        onClose();
                        onOpenComplaint(msg.ticket!);
                      }}
                    >
                      <Text style={styles.ticketNo}>{msg.ticket.complaint_no}</Text>
                      <Text style={styles.ticketLink}>{t('chat_ticket_tap')}</Text>
                    </TouchableOpacity>
                  )}
                </View>
              </View>
            ))}

            {sending && (
              <View style={styles.botBubble}>
                <ActivityIndicator size="small" color={COLORS.johorBlue} />
              </View>
            )}
          </ScrollView>

          {/* Input Bar */}
          <View
            style={[
              styles.inputRow,
              { paddingBottom: keyboardHeight > 0 ? 10 : Math.max(insets.bottom, 12) },
            ]}
          >
            <TextInput
              ref={inputRef}
              style={styles.textInput}
              placeholder={t('chat_placeholder')}
              placeholderTextColor={COLORS.textMuted}
              value={input}
              onChangeText={setInput}
              editable={!sending}
              returnKeyType="send"
              onSubmitEditing={() => sendMessage()}
            />
            <TouchableOpacity
              style={[styles.sendBtn, (!input.trim() || sending) && { opacity: 0.45 }]}
              onPress={() => sendMessage()}
              disabled={!input.trim() || sending}
            >
              <Ionicons name="send" size={16} color="#fff" />
            </TouchableOpacity>
          </View>
        </View>
        </KeyboardAvoidingView>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(15,23,42,0.55)',
    justifyContent: 'flex-end',
  },
  kav: {
    width: '100%',
    justifyContent: 'flex-end',
  },
  sheet: {
    backgroundColor: '#fff',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    overflow: 'hidden',
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 14,
  },
  botBadge: {
    width: 34,
    height: 34,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { color: '#fff', fontSize: 14, fontWeight: '900' },
  sub: { color: '#CBD5E1', fontSize: 10, marginTop: 1 },
  headerAiPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(16,185,129,0.22)',
    borderWidth: 1,
    borderColor: 'rgba(110,231,183,0.45)',
    paddingHorizontal: 6,
    paddingVertical: 1.5,
    borderRadius: 999,
  },
  headerAiDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: '#34D399' },
  headerAiPillText: { color: '#A7F3D0', fontSize: 8.5, fontWeight: '900', letterSpacing: 0.4 },
  msgBotAvatar: {
    width: 24,
    height: 24,
    borderRadius: 9,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 2,
  },
  msgBotLabel: {
    fontSize: 9,
    fontWeight: '900',
    color: '#4F46E5',
    letterSpacing: 0.5,
    marginBottom: 3,
  },
  closeBtn: { padding: 6 },
  quickBar: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
    backgroundColor: '#F8FAFC',
    borderBottomWidth: 1,
    borderColor: COLORS.border,
  },
  quickChip: {
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  quickChipText: { fontSize: 11, fontWeight: '700', color: COLORS.johorBlue },
  messages: { flex: 1, paddingHorizontal: 14, paddingTop: 12, backgroundColor: '#F8FAFC' },
  bubbleRow: { flexDirection: 'row' },
  userBubble: {
    backgroundColor: COLORS.johorBlue,
    borderRadius: 16,
    borderBottomRightRadius: 4,
    paddingHorizontal: 13,
    paddingVertical: 10,
    maxWidth: '82%',
  },
  userText: { color: '#fff', fontSize: 12.5, lineHeight: 18 },
  botBubble: {
    backgroundColor: '#fff',
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 16,
    borderBottomLeftRadius: 4,
    paddingHorizontal: 13,
    paddingVertical: 10,
    maxWidth: '90%',
  },
  botText: { color: COLORS.text, fontSize: 12.5, lineHeight: 18 },
  draftBox: {
    marginTop: 10,
    paddingTop: 10,
    borderTopWidth: 1,
    borderColor: COLORS.border,
    gap: 8,
  },
  draftHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  draftCat: { fontSize: 11, fontWeight: '900', color: COLORS.indigo },
  draftPrio: {
    fontSize: 10,
    fontWeight: '800',
    color: COLORS.johorRed,
    backgroundColor: '#FFF1F2',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
  },
  draftCouncil: { fontSize: 11, color: COLORS.textSecondary, fontWeight: '600' },
  gpsBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    borderRadius: 10,
    paddingVertical: 8,
  },
  gpsBtnText: { fontSize: 11, fontWeight: '800', color: COLORS.johorBlue },
  draftInput: {
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 7,
    fontSize: 12,
    color: COLORS.text,
    backgroundColor: '#fff',
  },
  photoBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    backgroundColor: '#F1F5F9',
    borderRadius: 10,
    paddingVertical: 8,
  },
  photoBtnText: { fontSize: 11, fontWeight: '700', color: COLORS.text },
  thumb: { width: 52, height: 52, borderRadius: 8 },
  submitBtn: {
    backgroundColor: COLORS.johorRed,
    borderRadius: 10,
    paddingVertical: 10,
    alignItems: 'center',
  },
  submitBtnText: { color: '#fff', fontSize: 12, fontWeight: '900' },
  loginPromptBtn: {
    backgroundColor: COLORS.johorBlue,
    borderRadius: 10,
    paddingVertical: 8,
    alignItems: 'center',
  },
  loginPromptText: { color: '#fff', fontSize: 11, fontWeight: '800' },
  ticketCard: {
    marginTop: 8,
    backgroundColor: '#ECFDF5',
    borderWidth: 1,
    borderColor: '#A7F3D0',
    borderRadius: 10,
    padding: 9,
  },
  ticketNo: { fontSize: 12, fontWeight: '900', color: '#065F46' },
  ticketLink: { fontSize: 11, fontWeight: '700', color: COLORS.johorBlue, marginTop: 2 },
  inputRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    padding: 12,
    backgroundColor: '#fff',
    borderTopWidth: 1,
    borderColor: COLORS.border,
  },
  textInput: {
    flex: 1,
    minHeight: 44,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 9,
    fontSize: 13,
    color: COLORS.text,
    backgroundColor: '#F8FAFC',
  },
  sendBtn: {
    backgroundColor: COLORS.johorBlue,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
});
