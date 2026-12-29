import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useAuth } from '../context/AuthContext';
import { useLocale } from '../context/LocaleContext';
import { api, getApiBaseUrl, resetApiBaseUrl, setApiBaseUrl } from '../services/api';
import { COLORS } from '../theme/colors';
import type { NotificationItem } from '../types';

interface Props {
  onOpenComplaintById: (complaintId: number) => void;
  isAdminMode?: boolean;
  onToggleAdminMode?: () => void;
  autoExpandServerTrigger?: number;
}

export function ProfileScreen({
  onOpenComplaintById,
  isAdminMode = false,
  onToggleAdminMode,
  autoExpandServerTrigger = 0,
}: Props) {
  const { user, serverReachable, unreadNotifications, login, register, logout, refreshUser, refreshMeta } = useAuth();
  const { t, tNotification } = useLocale();
  const scrollRef = useRef<React.ComponentRef<typeof ScrollView>>(null);
  const [mode, setMode] = useState<'login' | 'register'>('login');

  // Auth form fields
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirm, setPasswordConfirm] = useState('');
  const [submitting, setSubmitting] = useState(false);

  // Edit profile modal
  const [editModal, setEditModal] = useState(false);
  const [editName, setEditName] = useState('');
  const [editPhone, setEditPhone] = useState('');
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [newPasswordConfirm, setNewPasswordConfirm] = useState('');
  const [savingProfile, setSavingProfile] = useState(false);

  // Forgot Password modal
  const [forgotModal, setForgotModal] = useState(false);
  const [forgotStep, setForgotStep] = useState<'request' | 'reset'>('request');
  const [forgotEmail, setForgotEmail] = useState('');
  const [resetCode, setResetCode] = useState('');
  const [resetPw, setResetPw] = useState('');
  const [resetPwConfirm, setResetPwConfirm] = useState('');
  const [demoCodeHint, setDemoCodeHint] = useState<string | null>(null);
  const [forgotBusy, setForgotBusy] = useState(false);

  const showDemoAccounts = __DEV__ || process.env.EXPO_PUBLIC_ENABLE_DEMO_LOGIN === 'true';

  // Notifications
  const [notifications, setNotifications] = useState<NotificationItem[]>([]);
  const [loadingNotifs, setLoadingNotifs] = useState(false);

  // API Server URL override
  const [showServerConfig, setShowServerConfig] = useState(false);
  const [serverUrl, setServerUrl] = useState('');
  const [testingConn, setTestingConn] = useState(false);
  const [connFeedback, setConnFeedback] = useState<{ ok: boolean; text: string } | null>(null);

  useEffect(() => {
    getApiBaseUrl().then(setServerUrl);
  }, []);

  useEffect(() => {
    if (autoExpandServerTrigger > 0) {
      setShowServerConfig(true);
    }
  }, [autoExpandServerTrigger]);

  const loadNotifications = useCallback(async () => {
    if (!user) return;
    setLoadingNotifs(true);
    try {
      const res = await api.getNotifications();
      setNotifications(res.data);
    } catch {
      setNotifications([]);
    } finally {
      setLoadingNotifs(false);
    }
  }, [user]);

  useEffect(() => {
    if (user) {
      loadNotifications();
      setEditName(user.name);
      setEditPhone(user.phone || '');
    }
  }, [user, loadNotifications]);

  const handleLogin = async (overrideEmail?: string, overridePassword?: string) => {
    const e = (overrideEmail ?? email).trim();
    const p = overridePassword ?? password;
    if (!e || !p) {
      Alert.alert('Missing Fields', 'Please enter email and password.');
      return;
    }

    setSubmitting(true);
    try {
      await login(e, p);
    } catch (err: unknown) {
      Alert.alert('Login Failed', err instanceof Error ? err.message : 'Check your credentials.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleRegister = async () => {
    if (!name.trim() || !email.trim() || password.length < 6) {
      Alert.alert('Invalid Form', 'Please fill name, valid email, and password (6+ chars).');
      return;
    }
    if (password !== passwordConfirm) {
      Alert.alert(t('alert_error'), t('err_pw_mismatch'));
      return;
    }

    setSubmitting(true);
    try {
      await register({
        name: name.trim(),
        email: email.trim(),
        phone: phone.trim() || undefined,
        password,
        password_confirmation: passwordConfirm,
      });
    } catch (err: unknown) {
      Alert.alert('Registration Failed', err instanceof Error ? err.message : 'Please check inputs.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleSaveProfile = async () => {
    if (!editName.trim()) {
      Alert.alert('Validation', 'Name cannot be empty.');
      return;
    }
    if (newPassword && newPassword.length < 6) {
      Alert.alert(t('alert_error'), t('err_pw_min_6'));
      return;
    }
    if ((newPassword || newPasswordConfirm) && newPassword !== newPasswordConfirm) {
      Alert.alert(t('alert_error'), t('err_pw_mismatch'));
      return;
    }
    setSavingProfile(true);
    try {
      const res = await api.updateProfile({
        name: editName.trim(),
        phone: editPhone.trim() || undefined,
        current_password: currentPassword || undefined,
        new_password: newPassword || undefined,
        new_password_confirmation: newPasswordConfirm || undefined,
      });
      await refreshUser();
      setEditModal(false);
      setCurrentPassword('');
      setNewPassword('');
      setNewPasswordConfirm('');
      Alert.alert('Profile Updated', res.message);
    } catch (err: unknown) {
      Alert.alert('Update Failed', err instanceof Error ? err.message : 'Could not update profile.');
    } finally {
      setSavingProfile(false);
    }
  };

  const handleRequestResetCode = async () => {
    const cleanEmail = (forgotEmail || email).trim();
    if (!cleanEmail) {
      Alert.alert(t('alert_error'), t('ph_email'));
      return;
    }
    setForgotBusy(true);
    try {
      const res = await api.forgotPassword(cleanEmail);
      setForgotEmail(cleanEmail);
      setDemoCodeHint(res.demo_reset_code ?? null);
      setForgotStep('reset');
    } catch (err: unknown) {
      Alert.alert(t('alert_error'), err instanceof Error ? err.message : 'Unable to send reset code.');
    } finally {
      setForgotBusy(false);
    }
  };

  const handleConfirmResetPassword = async () => {
    if (resetCode.trim().length !== 6) {
      Alert.alert(t('alert_error'), t('err_reset_code_invalid'));
      return;
    }
    if (resetPw.length < 6) {
      Alert.alert(t('alert_error'), t('err_pw_min_6'));
      return;
    }
    if (resetPw !== resetPwConfirm) {
      Alert.alert(t('alert_error'), t('err_pw_mismatch'));
      return;
    }
    setForgotBusy(true);
    try {
      const res = await api.resetPassword({
        email: forgotEmail.trim(),
        code: resetCode.trim(),
        password: resetPw,
        password_confirmation: resetPwConfirm,
      });
      setForgotModal(false);
      setForgotStep('request');
      setResetCode('');
      setResetPw('');
      setResetPwConfirm('');
      setDemoCodeHint(null);
      setEmail(forgotEmail.trim());
      Alert.alert(t('ok'), res.message);
    } catch (err: unknown) {
      Alert.alert(t('alert_error'), err instanceof Error ? err.message : 'Unable to reset password.');
    } finally {
      setForgotBusy(false);
    }
  };

  const handleTestServerUrl = async () => {
    setTestingConn(true);
    setConnFeedback(null);
    const res = await api.probeHealth(serverUrl.trim() || undefined);
    setServerUrl(res.endpoint);
    if (res.ok) {
      setConnFeedback({ ok: true, text: t('conn_ok', { ms: res.latencyMs }) });
    } else {
      setConnFeedback({ ok: false, text: t('conn_fail', { msg: res.message || 'Unreachable' }) });
    }
    setTestingConn(false);
  };

  const handleSaveServerUrl = async () => {
    if (!serverUrl.trim()) return;
    setTestingConn(true);
    const saved = await setApiBaseUrl(serverUrl);
    setServerUrl(saved);
    const ok = await refreshMeta();
    const probe = await api.probeHealth(saved);
    setTestingConn(false);
    if (ok && probe.ok) {
      setConnFeedback({ ok: true, text: t('conn_ok', { ms: probe.latencyMs }) });
      Alert.alert(t('ok'), `${saved}\n${t('conn_ok', { ms: probe.latencyMs })}`);
    } else {
      setConnFeedback({ ok: false, text: t('conn_fail', { msg: probe.message || 'Unreachable' }) });
      Alert.alert(t('alert_error'), t('conn_fail', { msg: probe.message || 'Unreachable' }));
    }
  };

  const handleResetServerUrl = async () => {
    const reset = await resetApiBaseUrl();
    setServerUrl(reset);
    setConnFeedback(null);
    await refreshMeta();
    Alert.alert(t('ok'), reset);
  };

  const handleMarkAllRead = async () => {
    await api.markAllNotificationsRead();
    await Promise.all([loadNotifications(), refreshUser()]);
  };

  const handleTapNotif = async (item: NotificationItem) => {
    if (!item.is_read) {
      await api.markNotificationRead(item.id);
      await Promise.all([loadNotifications(), refreshUser()]);
    }
    if (item.complaint_id) {
      onOpenComplaintById(item.complaint_id);
    }
  };

  return (
    <ScrollView
      ref={scrollRef}
      style={styles.container}
      contentContainerStyle={styles.content}
      keyboardShouldPersistTaps="handled"
      keyboardDismissMode="on-drag"
    >
      {!user ? (
        <View style={styles.authCard}>
          <Text style={styles.authTitle}>
            {mode === 'login' ? t('auth_sign_in_title') : t('auth_register_title')}
          </Text>
          <Text style={styles.authSub}>
            {mode === 'login' ? t('auth_sub_login') : t('auth_sub_reg')}
          </Text>

          {mode === 'login' && showDemoAccounts && (
            <View style={styles.demoBox}>
              <Text style={styles.demoTitle}>{t('auth_demo_title')}</Text>
              <View style={styles.demoRow}>
                <TouchableOpacity
                  style={styles.demoBtn}
                  onPress={() => handleLogin('ahmad@example.com', 'password')}
                >
                  <Text style={styles.demoBtnText}>👤 Resident (Ahmad)</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={styles.demoBtn}
                  onPress={() => handleLogin('sarah.lim@example.com', 'password')}
                >
                  <Text style={styles.demoBtnText}>🧳 Tourist (Sarah)</Text>
                </TouchableOpacity>
              </View>
              <View style={[styles.demoRow, { marginTop: 8 }]}>
                <TouchableOpacity
                  style={[styles.demoBtn, { borderColor: '#A5B4FC', backgroundColor: '#EEF2FF' }]}
                  onPress={() => handleLogin('admin@johortourism.gov.my', 'password')}
                >
                  <Text style={[styles.demoBtnText, { color: COLORS.johorBlue }]}>
                    👑 Super Admin
                  </Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={[styles.demoBtn, { borderColor: '#A5B4FC', backgroundColor: '#EEF2FF' }]}
                  onPress={() => handleLogin('officer.mbjb@johortourism.gov.my', 'password')}
                >
                  <Text style={[styles.demoBtnText, { color: COLORS.johorBlue }]}>
                    🏛️ MBJB Officer
                  </Text>
                </TouchableOpacity>
              </View>
            </View>
          )}

          {mode === 'register' && (
            <TextInput
              style={styles.input}
              placeholder={t('ph_full_name')}
              placeholderTextColor={COLORS.textMuted}
              value={name}
              onChangeText={setName}
            />
          )}

          <TextInput
            style={styles.input}
            placeholder={t('ph_email')}
            placeholderTextColor={COLORS.textMuted}
            autoCapitalize="none"
            keyboardType="email-address"
            value={email}
            onChangeText={setEmail}
          />

          {mode === 'register' && (
            <TextInput
              style={styles.input}
              placeholder={t('ph_phone')}
              placeholderTextColor={COLORS.textMuted}
              keyboardType="phone-pad"
              value={phone}
              onChangeText={setPhone}
            />
          )}

          <TextInput
            style={styles.input}
            placeholder={t('ph_password')}
            placeholderTextColor={COLORS.textMuted}
            secureTextEntry
            value={password}
            onChangeText={setPassword}
          />

          {mode === 'register' && (
            <TextInput
              style={styles.input}
              placeholder={t('ph_confirm_password')}
              placeholderTextColor={COLORS.textMuted}
              secureTextEntry
              value={passwordConfirm}
              onChangeText={setPasswordConfirm}
            />
          )}

          {mode === 'login' && (
            <TouchableOpacity
              style={{ alignSelf: 'flex-end', marginTop: -4 }}
              onPress={() => {
                setForgotEmail(email.trim());
                setForgotStep('request');
                setDemoCodeHint(null);
                setForgotModal(true);
              }}
            >
              <Text style={{ fontSize: 12, fontWeight: '800', color: COLORS.johorBlue }}>
                {t('forgot_pw_link')}
              </Text>
            </TouchableOpacity>
          )}

          <TouchableOpacity
            style={styles.primaryBtn}
            onPress={() => (mode === 'login' ? handleLogin() : handleRegister())}
            disabled={submitting}
          >
            {submitting ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <Text style={styles.primaryBtnText}>
                {mode === 'login' ? t('auth_sign_in_btn') : t('auth_create_btn')}
              </Text>
            )}
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.switchBtn}
            onPress={() => setMode(mode === 'login' ? 'register' : 'login')}
          >
            <Text style={styles.switchText}>
              {mode === 'login' ? t('switch_to_register') : t('switch_to_login')}
            </Text>
          </TouchableOpacity>
        </View>
      ) : (
        <>
          {/* User Card */}
          <View style={styles.profileCard}>
            <View style={styles.avatar}>
              <Text style={styles.avatarText}>{user.name.charAt(0).toUpperCase()}</Text>
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.userName}>{user.name}</Text>
              <Text style={styles.userEmail}>{user.email}</Text>
              <Text style={styles.roleTag}>
                {user.role === 'admin' ? t('role_admin') : t('role_user')}
              </Text>
            </View>
            <TouchableOpacity style={styles.editBtn} onPress={() => setEditModal(true)}>
              <Ionicons name="create-outline" size={20} color={COLORS.johorBlue} />
            </TouchableOpacity>
            <TouchableOpacity style={styles.logoutBtn} onPress={logout}>
              <Ionicons name="log-out-outline" size={20} color={COLORS.johorRed} />
            </TouchableOpacity>
          </View>

          {/* Admin Role Mode Switcher */}
          {user.role === 'admin' && onToggleAdminMode && (
            <TouchableOpacity style={styles.modeCard} onPress={onToggleAdminMode}>
              <View style={{ flex: 1 }}>
                <Text style={styles.modeTitle}>
                  {isAdminMode ? t('mode_admin_active') : t('mode_public_active')}
                </Text>
                <Text style={styles.modeSub}>
                  {isAdminMode ? t('tap_switch_public') : t('tap_switch_admin')}
                </Text>
              </View>
              <Ionicons name="swap-horizontal" size={22} color="#fff" />
            </TouchableOpacity>
          )}

          {/* Notifications Inbox */}
          <View style={styles.notifCard}>
            <View style={styles.notifHeader}>
              <Text style={styles.sectionTitle}>
                {t('notifications_title')} {unreadNotifications > 0 ? `(${unreadNotifications})` : ''}
              </Text>
              {unreadNotifications > 0 && (
                <TouchableOpacity onPress={handleMarkAllRead}>
                  <Text style={styles.markAllText}>{t('mark_all_read')}</Text>
                </TouchableOpacity>
              )}
            </View>

            {loadingNotifs ? (
              <ActivityIndicator color={COLORS.johorBlue} style={{ padding: 16 }} />
            ) : notifications.length === 0 ? (
              <Text style={styles.emptyNotif}>{t('no_notifications')}</Text>
            ) : (
              <View style={{ gap: 10 }}>
                {notifications.map((item) => (
                  <TouchableOpacity
                    key={item.id}
                    style={[styles.notifItem, !item.is_read && styles.notifUnread]}
                    onPress={() => handleTapNotif(item)}
                  >
                    <View style={[styles.notifDot, !item.is_read && { backgroundColor: COLORS.johorRed }]} />
                    <View style={{ flex: 1 }}>
                      <Text style={styles.notifMsg}>{tNotification(item.message)}</Text>
                      <Text style={styles.notifDate}>
                        {new Date(item.created_at).toLocaleString()}
                      </Text>
                    </View>
                  </TouchableOpacity>
                ))}
              </View>
            )}
          </View>
        </>
      )}

      {/* Developer / LAN Backend URL Config */}
      <View style={styles.serverCard}>
        <TouchableOpacity
          style={styles.serverToggle}
          onPress={() => setShowServerConfig((v) => !v)}
        >
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
            <Ionicons
              name="server-outline"
              size={16}
              color={serverReachable ? '#059669' : '#DC2626'}
            />
            <Text style={styles.serverToggleText}>{t('server_settings')}</Text>
          </View>
          <Ionicons
            name={showServerConfig ? 'chevron-up' : 'chevron-down'}
            size={16}
            color={COLORS.textMuted}
          />
        </TouchableOpacity>

        {showServerConfig && (
          <View style={{ marginTop: 12, gap: 8 }}>
            <Text style={styles.serverHint}>
              {t('current_endpoint')}: {serverUrl}
            </Text>
            <Text style={[styles.serverHint, { fontSize: 10.5, color: COLORS.textMuted }]}>
              {t('server_url_hint')}
            </Text>
              <TextInput
                style={styles.input}
                value={serverUrl}
                onChangeText={setServerUrl}
                autoCapitalize="none"
                placeholder="https://your-domain.com/api/v1"
                placeholderTextColor={COLORS.textMuted}
                onFocus={() => setTimeout(() => scrollRef.current?.scrollToEnd({ animated: true }), 200)}
              />
            {connFeedback && (
              <Text
                style={{
                  fontSize: 11.5,
                  fontWeight: '800',
                  color: connFeedback.ok ? '#059669' : '#DC2626',
                }}
              >
                {connFeedback.ok ? '✅ ' : '❌ '}
                {connFeedback.text}
              </Text>
            )}
            <View style={{ flexDirection: 'row', gap: 8 }}>
              <TouchableOpacity
                style={[styles.resetUrlBtn, { backgroundColor: '#EFF6FF', borderWidth: 1, borderColor: '#BFDBFE' }]}
                onPress={handleTestServerUrl}
                disabled={testingConn}
              >
                {testingConn ? (
                  <ActivityIndicator size="small" color={COLORS.johorBlue} />
                ) : (
                  <Text style={[styles.resetUrlText, { color: COLORS.johorBlue }]}>{t('test_conn_btn')}</Text>
                )}
              </TouchableOpacity>
              <TouchableOpacity style={styles.saveUrlBtn} onPress={handleSaveServerUrl} disabled={testingConn}>
                <Text style={styles.saveUrlText}>{t('save_url')}</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.resetUrlBtn} onPress={handleResetServerUrl}>
                <Text style={styles.resetUrlText}>{t('reset_url')}</Text>
              </TouchableOpacity>
            </View>
          </View>
        )}
      </View>

      {/* Forgot Password Modal */}
      <Modal visible={forgotModal} transparent statusBarTranslucent animationType="slide" onRequestClose={() => setForgotModal(false)}>
        <KeyboardAvoidingView behavior="padding" style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>{t('forgot_pw_title')}</Text>
            <ScrollView keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
              <Text style={{ fontSize: 12, color: COLORS.textSecondary }}>{t('forgot_pw_sub')}</Text>

              <TextInput
                style={styles.input}
                placeholder={t('ph_email')}
                placeholderTextColor={COLORS.textMuted}
                autoCapitalize="none"
                keyboardType="email-address"
                value={forgotEmail}
                onChangeText={setForgotEmail}
              />

              {forgotStep === 'reset' && (
                <>
                  {demoCodeHint && (
                    <View style={styles.demoBox}>
                      <Text style={styles.demoTitle}>
                        {t('demo_code_hint', { code: demoCodeHint })}
                      </Text>
                    </View>
                  )}
                  <TextInput
                    style={styles.input}
                    placeholder={t('reset_code_ph')}
                    placeholderTextColor={COLORS.textMuted}
                    keyboardType="number-pad"
                    maxLength={6}
                    value={resetCode}
                    onChangeText={setResetCode}
                  />
                  <TextInput
                    style={styles.input}
                    placeholder={t('new_pw_ph')}
                    placeholderTextColor={COLORS.textMuted}
                    secureTextEntry
                    value={resetPw}
                    onChangeText={setResetPw}
                  />
                  <TextInput
                    style={styles.input}
                    placeholder={t('confirm_pw_ph')}
                    placeholderTextColor={COLORS.textMuted}
                    secureTextEntry
                    value={resetPwConfirm}
                    onChangeText={setResetPwConfirm}
                  />
                  {resetPwConfirm.length > 0 && resetPw !== resetPwConfirm && (
                    <Text style={styles.mismatchHint}>{t('err_pw_mismatch')}</Text>
                  )}
                </>
              )}
            </ScrollView>

            <View style={styles.modalBtns}>
              <TouchableOpacity style={styles.resetUrlBtn} onPress={() => setForgotModal(false)}>
                <Text style={styles.resetUrlText}>{t('cancel')}</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.saveUrlBtn}
                disabled={forgotBusy}
                onPress={forgotStep === 'request' ? handleRequestResetCode : handleConfirmResetPassword}
              >
                {forgotBusy ? (
                  <ActivityIndicator size="small" color="#fff" />
                ) : (
                  <Text style={styles.saveUrlText}>
                    {forgotStep === 'request' ? t('forgot_send_btn') : t('reset_confirm_btn')}
                  </Text>
                )}
              </TouchableOpacity>
            </View>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Edit Profile Modal */}
      <Modal visible={editModal} transparent statusBarTranslucent animationType="slide" onRequestClose={() => setEditModal(false)}>
        <KeyboardAvoidingView behavior="padding" style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>{t('edit_profile_btn')}</Text>
            <ScrollView keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
              <TextInput
                style={styles.input}
                placeholder={t('ph_full_name')}
                value={editName}
                onChangeText={setEditName}
              />
              <TextInput
                style={styles.input}
                placeholder={t('ph_phone')}
                value={editPhone}
                onChangeText={setEditPhone}
              />
              <Text style={styles.pwHeader}>{t('forgot_pw_title')}</Text>
              <TextInput
                style={styles.input}
                placeholder={t('ph_password')}
                secureTextEntry
                value={currentPassword}
                onChangeText={setCurrentPassword}
              />
              <TextInput
                style={styles.input}
                placeholder={t('new_pw_ph')}
                secureTextEntry
                value={newPassword}
                onChangeText={setNewPassword}
              />
              <TextInput
                style={styles.input}
                placeholder={t('confirm_pw_ph')}
                secureTextEntry
                value={newPasswordConfirm}
                onChangeText={setNewPasswordConfirm}
              />
            </ScrollView>
            <View style={styles.modalBtns}>
              <TouchableOpacity style={styles.resetUrlBtn} onPress={() => setEditModal(false)}>
                <Text style={styles.resetUrlText}>{t('cancel')}</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.saveUrlBtn} onPress={handleSaveProfile} disabled={savingProfile}>
                {savingProfile ? (
                  <ActivityIndicator size="small" color="#fff" />
                ) : (
                  <Text style={styles.saveUrlText}>{t('save')}</Text>
                )}
              </TouchableOpacity>
            </View>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  content: { padding: 16, gap: 14, paddingBottom: 72 },
  authCard: {
    backgroundColor: '#fff',
    borderRadius: 22,
    padding: 20,
    borderWidth: 1,
    borderColor: COLORS.border,
    gap: 12,
  },
  authTitle: { fontSize: 20, fontWeight: '900', color: COLORS.text },
  authSub: { fontSize: 12, color: COLORS.textSecondary, marginTop: -6 },
  demoBox: {
    backgroundColor: '#FFFBEB',
    borderRadius: 14,
    padding: 12,
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  demoTitle: { fontSize: 11, fontWeight: '800', color: '#92400E', marginBottom: 8 },
  demoRow: { flexDirection: 'row', gap: 8 },
  demoBtn: {
    flex: 1,
    backgroundColor: '#fff',
    borderWidth: 1,
    borderColor: '#FCD34D',
    paddingVertical: 8,
    borderRadius: 10,
    alignItems: 'center',
  },
  demoBtnText: { fontSize: 11, fontWeight: '800', color: '#78350F' },
  input: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 11,
    fontSize: 13,
    color: COLORS.text,
  },
  primaryBtn: {
    backgroundColor: COLORS.johorBlue,
    paddingVertical: 14,
    borderRadius: 14,
    alignItems: 'center',
  },
  primaryBtnText: { color: '#fff', fontSize: 14, fontWeight: '800' },
  switchBtn: { alignItems: 'center', paddingVertical: 6 },
  switchText: { fontSize: 12, fontWeight: '700', color: COLORS.johorRed },
  profileCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  avatar: {
    width: 48,
    height: 48,
    borderRadius: 15,
    backgroundColor: COLORS.johorBlue,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: { color: '#fff', fontSize: 19, fontWeight: '900' },
  userName: { fontSize: 15, fontWeight: '800', color: COLORS.text },
  userEmail: { fontSize: 11, color: COLORS.textSecondary },
  roleTag: { fontSize: 10, fontWeight: '800', color: COLORS.success, marginTop: 2, textTransform: 'uppercase' },
  editBtn: { padding: 8, backgroundColor: '#EFF6FF', borderRadius: 12 },
  logoutBtn: { padding: 8, backgroundColor: '#FEF2F2', borderRadius: 12 },
  modeCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.johorBlue,
    borderRadius: 18,
    padding: 15,
  },
  modeTitle: { color: '#fff', fontSize: 14, fontWeight: '900' },
  modeSub: { color: '#CBD5E1', fontSize: 11, marginTop: 2 },
  notifCard: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  notifHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 },
  sectionTitle: { fontSize: 14, fontWeight: '800', color: COLORS.text },
  markAllText: { fontSize: 12, fontWeight: '700', color: COLORS.johorBlue },
  emptyNotif: { fontSize: 12, color: COLORS.textMuted, textAlign: 'center', paddingVertical: 16 },
  notifItem: {
    flexDirection: 'row',
    gap: 10,
    padding: 12,
    borderRadius: 14,
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  notifUnread: { backgroundColor: '#EFF6FF', borderColor: '#BFDBFE' },
  notifDot: { width: 8, height: 8, borderRadius: 4, marginTop: 5, backgroundColor: 'transparent' },
  notifMsg: { fontSize: 12, color: COLORS.text, lineHeight: 17 },
  notifDate: { fontSize: 10, color: COLORS.textMuted, marginTop: 4 },
  serverCard: {
    backgroundColor: '#fff',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  serverToggle: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  serverToggleText: { fontSize: 12, fontWeight: '700', color: COLORS.textSecondary },
  serverHint: { fontSize: 11, color: COLORS.textMuted, lineHeight: 16 },
  saveUrlBtn: {
    flex: 1,
    backgroundColor: COLORS.johorBlue,
    paddingVertical: 11,
    borderRadius: 10,
    alignItems: 'center',
  },
  saveUrlText: { color: '#fff', fontWeight: '800', fontSize: 12 },
  resetUrlBtn: {
    backgroundColor: '#F1F5F9',
    paddingHorizontal: 16,
    paddingVertical: 11,
    borderRadius: 10,
    justifyContent: 'center',
  },
  resetUrlText: { color: COLORS.textSecondary, fontWeight: '700', fontSize: 12 },
  modalBackdrop: { flex: 1, backgroundColor: 'rgba(15,23,42,0.6)', justifyContent: 'flex-end' },
  modalCard: { backgroundColor: '#fff', borderTopLeftRadius: 24, borderTopRightRadius: 24, padding: 20, maxHeight: '85%' },
  modalTitle: { fontSize: 18, fontWeight: '900', color: COLORS.text, marginBottom: 12 },
  pwHeader: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue, marginTop: 6 },
  mismatchHint: { fontSize: 11.5, fontWeight: '700', color: COLORS.danger, marginTop: -2 },
  modalBtns: { flexDirection: 'row', gap: 10, marginTop: 16 },
});
