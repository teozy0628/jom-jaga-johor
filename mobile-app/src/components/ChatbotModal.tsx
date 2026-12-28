import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { LinearGradient } from 'expo-linear-gradient';
import * as Location from 'expo-location';
import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  BackHandler,
  Image,
  Keyboard,
  KeyboardAvoidingView,
  Platform,
  Pressable,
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
  isWelcome?: boolean;
  suggestions?: Array<{ label: string; prompt: string }>;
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
  const [availHeight, setAvailHeight] = useState(0);
  const [messages, setMessages] = useState<ChatMessage[]>([
    { role: 'bot', text: t('chat_welcome'), isWelcome: true },
  ]);

  useEffect(() => {
    if (!visible) {
      setKeyboardHeight(0);
      return;
    }

    const backSub = BackHandler.addEventListener('hardwareBackPress', () => {
      onClose();
      return true;
    });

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
      backSub.remove();
      showSub.remove();
      hideSub.remove();
    };
  }, [visible, onClose]);

  useEffect(() => {
    setMessages((prev) => {
      if (prev.length === 1 && prev[0].role === 'bot') {
        return [{ role: 'bot', text: t('chat_welcome'), isWelcome: true }];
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
      const suggestions = Array.isArray(res.suggestions) ? res.suggestions : [];
      setMessages((prev) => [...prev, { role: 'bot', text: res.reply, draft, suggestions }]);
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

  if (!visible) {
    return null;
  }

  const topGuard = Math.max(insets.top, 20);
  const usableHeight =
    availHeight > 0
      ? Math.max(220, availHeight - topGuard - 8)
      : Math.max(240, windowHeight - topGuard - keyboardHeight - 16);
  const sheetHeight = Math.min(Math.round(windowHeight * 0.82), usableHeight);

  return (
    <View style={styles.overlayRoot}>
      <KeyboardAvoidingView behavior="padding" style={styles.kav}>
        <View
          style={[styles.backdrop, { paddingTop: topGuard }]}
          onLayout={(e) => setAvailHeight(e.nativeEvent.layout.height)}
        >
          <Pressable style={{ flex: 1 }} onPress={onClose} />
          <View style={[styles.sheet, { height: sheetHeight }]}>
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

          {/* Quick Starter Chips (5 Scenarios, Scrollable) */}
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            style={styles.quickBarWrap}
            contentContainerStyle={styles.quickBar}
          >
            <TouchableOpacity style={styles.quickChip} onPress={() => sendMessage(t('chat_q1'))}>
              <Text style={styles.quickChipText}>{t('chat_q1_short')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.quickChip, { borderColor: '#FECDD3', backgroundColor: '#FFF1F2' }]}
              onPress={() => sendMessage(t('chat_q2'))}
            >
              <Text style={[styles.quickChipText, { color: COLORS.johorRed }]}>{t('chat_q2_short')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.quickChip, { borderColor: '#FDE68A', backgroundColor: '#FFFBEB' }]}
              onPress={() => sendMessage(t('chat_q3'))}
            >
              <Text style={[styles.quickChipText, { color: '#92400E' }]}>{t('chat_q3_short')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.quickChip, { borderColor: '#A7F3D0', backgroundColor: '#ECFDF5' }]}
              onPress={() => sendMessage(t('chat_q4'))}
            >
              <Text style={[styles.quickChipText, { color: '#065F46' }]}>{t('chat_q4_short')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.quickChip, { borderColor: '#C7D2FE', backgroundColor: '#EEF2FF' }]}
              onPress={() => sendMessage(t('chat_q5'))}
            >
              <Text style={[styles.quickChipText, { color: COLORS.indigo }]}>{t('chat_q5_short')}</Text>
            </TouchableOpacity>
          </ScrollView>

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

                  {/* Interactive Welcome Capability Cards */}
                  {msg.isWelcome && (
                    <View style={styles.capStack}>
                      <TouchableOpacity
                        style={[styles.capCard, { backgroundColor: '#EFF6FF', borderColor: '#BFDBFE' }]}
                        onPress={() => sendMessage(t('chat_q1'))}
                      >
                        <Text style={[styles.capTitle, { color: COLORS.johorBlue }]}>{t('chat_cap_1_t')}</Text>
                        <Text style={styles.capDesc}>{t('chat_cap_1_d')}</Text>
                      </TouchableOpacity>
                      <TouchableOpacity
                        style={[styles.capCard, { backgroundColor: '#FFF1F2', borderColor: '#FECDD3' }]}
                        onPress={() => sendMessage(t('chat_q2'))}
                      >
                        <Text style={[styles.capTitle, { color: COLORS.johorRed }]}>{t('chat_cap_2_t')}</Text>
                        <Text style={styles.capDesc}>{t('chat_cap_2_d')}</Text>
                      </TouchableOpacity>
                      <View style={[styles.capCard, { backgroundColor: '#EEF2FF', borderColor: '#C7D2FE' }]}>
                        <Text style={[styles.capTitle, { color: COLORS.indigo }]}>{t('chat_cap_3_t')}</Text>
                        <View style={styles.langRow}>
                          {['EN', 'BM', '中文', '日本語', '한국어'].map((badge) => (
                            <View key={badge} style={styles.langPill}>
                              <Text style={styles.langPillText}>{badge}</Text>
                            </View>
                          ))}
                        </View>
                      </View>
                    </View>
                  )}

                  {/* Dynamic Follow-up Action Pills */}
                  {msg.suggestions && msg.suggestions.length > 0 && (
                    <View style={styles.suggestRow}>
                      {msg.suggestions.map((sug, sIdx) => (
                        <TouchableOpacity
                          key={sIdx}
                          style={styles.suggestChip}
                          onPress={() => sendMessage(sug.prompt)}
                        >
                          <Text style={styles.suggestText}>{sug.label}</Text>
                        </TouchableOpacity>
                      ))}
                    </View>
                  )}

                  {/* Conversational Quick Report Card */}
                  {msg.draft && (
                    <View style={styles.draftBox}>
                      <View style={styles.stepsStrip}>
                        <Text style={[styles.stepTag, { color: COLORS.johorBlue }]}>{t('chat_step_1')}</Text>
                        <Text style={styles.stepArrow}>→</Text>
                        <Text style={[styles.stepTag, { color: COLORS.text }]}>{t('chat_step_2')}</Text>
                        <Text style={styles.stepArrow}>→</Text>
                        <Text style={[styles.stepTag, { color: COLORS.johorRed }]}>{t('chat_step_3')}</Text>
                      </View>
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
                            onFocus={scrollToEnd}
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
              onFocus={scrollToEnd}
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
        </View>
      </KeyboardAvoidingView>
    </View>
  );
}

const styles = StyleSheet.create({
  overlayRoot: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    zIndex: 999,
    elevation: 24,
    backgroundColor: 'rgba(15,23,42,0.55)',
  },
  kav: {
    flex: 1,
  },
  backdrop: {
    flex: 1,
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
  quickBarWrap: {
    flexGrow: 0,
    backgroundColor: '#F8FAFC',
    borderBottomWidth: 1,
    borderColor: COLORS.border,
  },
  quickBar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  capStack: { marginTop: 8, gap: 6 },
  capCard: {
    borderWidth: 1,
    borderRadius: 11,
    padding: 8,
  },
  capTitle: { fontSize: 11.5, fontWeight: '800' },
  capDesc: { fontSize: 10.5, color: COLORS.textSecondary, marginTop: 2, lineHeight: 14 },
  langRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 4, marginTop: 5 },
  langPill: {
    backgroundColor: '#fff',
    borderWidth: 1,
    borderColor: '#C7D2FE',
    borderRadius: 6,
    paddingHorizontal: 6,
    paddingVertical: 2,
  },
  langPillText: { fontSize: 9.5, fontWeight: '800', color: COLORS.indigo },
  suggestRow: {
    marginTop: 8,
    paddingTop: 8,
    borderTopWidth: 1,
    borderColor: COLORS.border,
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
  },
  suggestChip: {
    backgroundColor: '#EEF2FF',
    borderWidth: 1,
    borderColor: '#C7D2FE',
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 5,
  },
  suggestText: { fontSize: 10.5, fontWeight: '700', color: COLORS.indigo },
  stepsStrip: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 8,
    paddingHorizontal: 8,
    paddingVertical: 5,
  },
  stepTag: { fontSize: 9.5, fontWeight: '800' },
  stepArrow: { fontSize: 10, color: COLORS.textMuted },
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
