import React, { useState } from 'react';
import {
  View, Text, TextInput, TouchableOpacity, ScrollView,
  StyleSheet, KeyboardAvoidingView, Platform, Alert,
  ActivityIndicator, Dimensions,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

const { width } = Dimensions.get('window');

// ── SOCIAL BUTTON ─────────────────────────────
function SocialBtn({ icon, label, bg, textColor = '#1F2937', onPress, children }) {
  return (
    <TouchableOpacity
      style={[styles.socialBtn, { backgroundColor: bg }]}
      onPress={onPress}
      activeOpacity={0.8}
    >
      {children}
      <Text style={[styles.socialBtnText, { color: textColor }]}>{label}</Text>
    </TouchableOpacity>
  );
}

export default function LoginScreen({ navigation }) {
  const { login }  = useAuth();
  const [email,    setEmail]    = useState('');
  const [password, setPassword] = useState('');
  const [showPwd,  setShowPwd]  = useState(false);
  const [loading,  setLoading]  = useState(false);
  const [error,    setError]    = useState('');

  const handleLogin = async () => {
    if (!email.trim() || !password.trim()) {
      setError('Please fill in all fields.');
      return;
    }
    setError('');
    setLoading(true);
    const result = await login(email.trim(), password);
    setLoading(false);
    if (!result.success) {
      setError(result.error);
      return;
    }

    if (result.user?.role === 'admin') {
      navigation.reset({
        index: 1,
        routes: [{ name: 'Main' }, { name: 'AdminDashboard' }],
      });
      return;
    }

    navigation.reset({
      index: 0,
      routes: [{ name: 'Main' }],
    });
  };

  const handleSocialPress = (provider) => {
    Alert.alert(
      `${provider} Sign In`,
      `To use ${provider} sign in:\n\n1. Open ${provider} login in your browser\n2. It will redirect back to the app\n\nFor now, please use email login.\n\n(Demo: admin@digishop.com / password)`,
      [{ text: 'OK' }]
    );
  };

  return (
    <KeyboardAvoidingView
      style={{ flex: 1 }}
      behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
    >
      <LinearGradient colors={['#1A1A2E', '#16213E', '#0F3460']} style={styles.gradient}>
        <ScrollView
          contentContainerStyle={styles.scroll}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {/* Logo */}
          <View style={styles.logoWrap}>
            <View style={styles.logoMark}>
              <Text style={styles.logoLetter}>D</Text>
            </View>
            <Text style={styles.logoText}>
              Digi<Text style={styles.logoAccent}>Shop</Text>
            </Text>
          </View>

          {/* Card */}
          <View style={styles.card}>
            <Text style={styles.cardTitle}>Welcome back 👋</Text>
            <Text style={styles.cardSub}>Sign in to continue shopping</Text>

            {/* Error */}
            {!!error && (
              <View style={styles.errorBox}>
                <Ionicons name="alert-circle" size={14} color={COLORS.error} />
                <Text style={styles.errorText}>{error}</Text>
              </View>
            )}

            {/* ── SOCIAL BUTTONS ── */}
            {/* Apple */}
            <SocialBtn label="Continue with Apple" bg="#000000" textColor="#fff" onPress={() => handleSocialPress('Apple')}>
              <Ionicons name="logo-apple" size={18} color="#fff" style={styles.socialIcon} />
            </SocialBtn>

            {/* Google */}
            <SocialBtn label="Continue with Google" bg="#fff" onPress={() => handleSocialPress('Google')}>
              <View style={styles.gIcon}>
                <Text style={{ fontSize: 14, fontWeight: '900', color: '#4285F4' }}>G</Text>
              </View>
            </SocialBtn>

            {/* Facebook + GitHub row */}
            <View style={styles.socialRow}>
              <TouchableOpacity
                style={[styles.socialBtnHalf, { backgroundColor: '#1877F2' }]}
                onPress={() => handleSocialPress('Facebook')}
                activeOpacity={0.8}
              >
                <Ionicons name="logo-facebook" size={18} color="#fff" />
                <Text style={[styles.socialBtnHalfText, { color: '#fff' }]}>Facebook</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.socialBtnHalf, { backgroundColor: '#24292e' }]}
                onPress={() => handleSocialPress('GitHub')}
                activeOpacity={0.8}
              >
                <Ionicons name="logo-github" size={18} color="#fff" />
                <Text style={[styles.socialBtnHalfText, { color: '#fff' }]}>GitHub</Text>
              </TouchableOpacity>
            </View>

            {/* Divider */}
            <View style={styles.divider}>
              <View style={styles.dividerLine} />
              <Text style={styles.dividerText}>or sign in with email</Text>
              <View style={styles.dividerLine} />
            </View>

            {/* Email */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>EMAIL ADDRESS</Text>
              <View style={styles.inputWrap}>
                <Ionicons name="mail-outline" size={16} color={COLORS.muted} style={styles.inputIcon} />
                <TextInput
                  style={styles.input}
                  placeholder="you@example.com"
                  placeholderTextColor={COLORS.muted}
                  value={email}
                  onChangeText={setEmail}
                  keyboardType="email-address"
                  autoCapitalize="none"
                  autoCorrect={false}
                />
              </View>
            </View>

            {/* Password */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>PASSWORD</Text>
              <View style={styles.inputWrap}>
                <Ionicons name="lock-closed-outline" size={16} color={COLORS.muted} style={styles.inputIcon} />
                <TextInput
                  style={[styles.input, { paddingRight: 44 }]}
                  placeholder="••••••••"
                  placeholderTextColor={COLORS.muted}
                  value={password}
                  onChangeText={setPassword}
                  secureTextEntry={!showPwd}
                  autoCapitalize="none"
                />
                <TouchableOpacity
                  style={styles.eyeBtn}
                  onPress={() => setShowPwd(!showPwd)}
                >
                  <Ionicons
                    name={showPwd ? 'eye-off-outline' : 'eye-outline'}
                    size={16} color={COLORS.muted}
                  />
                </TouchableOpacity>
              </View>
            </View>

            {/* Submit */}
            <TouchableOpacity
              style={styles.submitBtn}
              onPress={handleLogin}
              activeOpacity={0.85}
              disabled={loading}
            >
              {loading
                ? <ActivityIndicator color={COLORS.accent} />
                : <>
                    <Ionicons name="arrow-forward-circle" size={18} color={COLORS.accent} />
                    <Text style={styles.submitText}>Sign In</Text>
                  </>
              }
            </TouchableOpacity>

            {/* Demo */}
            <View style={styles.demoBox}>
              <Text style={styles.demoTitle}>🔑 Demo Credentials</Text>
              <Text style={styles.demoText}>admin@digishop.com  ·  password</Text>
            </View>

            {/* Register link */}
            <TouchableOpacity
              style={styles.switchLink}
              onPress={() => navigation.navigate('Register')}
            >
              <Text style={styles.switchText}>
                No account?{' '}
                <Text style={styles.switchAccent}>Create one free →</Text>
              </Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      </LinearGradient>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  gradient:       { flex: 1 },
  scroll:         { flexGrow: 1, justifyContent: 'center', padding: 20, paddingVertical: 48 },
  logoWrap:       { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10, marginBottom: 28 },
  logoMark:       { width: 44, height: 44, borderRadius: 13, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
  logoLetter:     { fontSize: 22, fontWeight: '900', color: '#000' },
  logoText:       { fontSize: 26, fontWeight: '900', color: '#fff', letterSpacing: -0.5 },
  logoAccent:     { color: COLORS.accent },
  card:           { backgroundColor: COLORS.white, borderRadius: 24, padding: 24, ...SHADOW.lg },
  cardTitle:      { fontSize: SIZES.xxl, fontWeight: '900', color: COLORS.text, letterSpacing: -0.5, marginBottom: 4 },
  cardSub:        { fontSize: SIZES.md, color: COLORS.textLight, marginBottom: 20 },

  errorBox:       { flexDirection: 'row', alignItems: 'center', gap: 6, backgroundColor: COLORS.errorBg, borderWidth: 1, borderColor: '#FECACA', borderRadius: RADIUS.md, padding: 12, marginBottom: 14 },
  errorText:      { fontSize: SIZES.sm, color: COLORS.error, flex: 1 },

  // Social
  socialBtn:      { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10, padding: 13, borderRadius: 13, marginBottom: 9, borderWidth: 1.5, borderColor: '#E5E7EB' },
  socialBtnText:  { fontSize: SIZES.md, fontWeight: '700' },
  socialIcon:     {},
  gIcon:          { width: 20, height: 20, borderRadius: 10, backgroundColor: '#F0F4FF', alignItems: 'center', justifyContent: 'center' },
  socialRow:      { flexDirection: 'row', gap: 8, marginBottom: 0 },
  socialBtnHalf:  { flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 7, padding: 12, borderRadius: 12 },
  socialBtnHalfText: { fontSize: 13, fontWeight: '700' },

  divider:        { flexDirection: 'row', alignItems: 'center', gap: 10, marginVertical: 18 },
  dividerLine:    { flex: 1, height: 1, backgroundColor: COLORS.border },
  dividerText:    { fontSize: 11, fontWeight: '700', color: COLORS.muted, letterSpacing: 0.4, textTransform: 'uppercase' },

  inputGroup:     { marginBottom: 14 },
  label:          { fontSize: 10, fontWeight: '800', color: COLORS.text, letterSpacing: 0.7, textTransform: 'uppercase', marginBottom: 6 },
  inputWrap:      { flexDirection: 'row', alignItems: 'center', borderWidth: 1.5, borderColor: COLORS.border, borderRadius: 12, backgroundColor: '#FCFCFB' },
  inputIcon:      { paddingLeft: 13 },
  input:          { flex: 1, padding: 12, paddingLeft: 8, fontSize: SIZES.md, color: COLORS.text },
  eyeBtn:         { padding: 12 },

  submitBtn:      { backgroundColor: COLORS.primary, borderRadius: 13, padding: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, marginTop: 4, ...SHADOW.md },
  submitText:     { fontSize: SIZES.lg, fontWeight: '900', color: COLORS.accent, letterSpacing: 0.3 },

  demoBox:        { backgroundColor: COLORS.accentLight, borderWidth: 1.5, borderColor: '#FDE68A', borderRadius: 12, padding: 12, marginTop: 14, alignItems: 'center' },
  demoTitle:      { fontSize: 11, fontWeight: '800', color: '#78350F', marginBottom: 2 },
  demoText:       { fontSize: 11, color: '#92400E', fontFamily: 'monospace' },

  switchLink:     { marginTop: 18, alignItems: 'center' },
  switchText:     { fontSize: SIZES.sm, color: COLORS.textLight },
  switchAccent:   { color: COLORS.primary, fontWeight: '800' },
});
