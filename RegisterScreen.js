import React, { useState } from 'react';
import {
  View, Text, TextInput, TouchableOpacity, ScrollView,
  StyleSheet, KeyboardAvoidingView, Platform, ActivityIndicator, Alert,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

function StrengthBar({ password }) {
  let score = 0;
  if (password.length >= 6) score++;
  if (password.length >= 10) score++;
  if (/[A-Z]/.test(password) && /[0-9]/.test(password)) score++;
  if (/[^A-Za-z0-9]/.test(password)) score++;
  const colors = [COLORS.error, COLORS.warning, COLORS.info, COLORS.success];
  const labels = ['Weak', 'Fair', 'Good', 'Strong'];
  if (!password.length) return null;
  return (
    <View style={str.wrap}>
      {[0,1,2,3].map(i => (
        <View key={i} style={[str.seg, { backgroundColor: i <= score - 1 ? colors[Math.min(score-1,3)] : COLORS.border }]} />
      ))}
      <Text style={[str.label, { color: colors[Math.min(score-1,3)] }]}>{labels[Math.min(score-1,3)]}</Text>
    </View>
  );
}
const str = StyleSheet.create({
  wrap:  { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 6 },
  seg:   { flex: 1, height: 3, borderRadius: 2 },
  label: { fontSize: 10, fontWeight: '700', minWidth: 36, textAlign: 'right' },
});

export default function RegisterScreen({ navigation }) {
  const { register } = useAuth();
  const [name,     setName]     = useState('');
  const [email,    setEmail]    = useState('');
  const [password, setPassword] = useState('');
  const [confirm,  setConfirm]  = useState('');
  const [showPwd,  setShowPwd]  = useState(false);
  const [loading,  setLoading]  = useState(false);
  const [error,    setError]    = useState('');

  const handleRegister = async () => {
    if (!name || !email || !password || !confirm) { setError('Please fill in all fields.'); return; }
    if (password.length < 6)  { setError('Password must be at least 6 characters.'); return; }
    if (password !== confirm)  { setError('Passwords do not match.'); return; }
    setError(''); setLoading(true);
    const result = await register(name.trim(), email.trim(), password);
    setLoading(false);
    if (!result.success) { setError(result.error); return; }
    navigation.reset({
      index: 0,
      routes: [{ name: 'Main' }],
    });
  };

  const handleSocial = (p) => Alert.alert(`${p} Sign Up`, `${p} sign up will redirect to your browser.\n\nFor now, please use the email form below.`, [{ text: 'OK' }]);

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
      <LinearGradient colors={['#1A1A2E', '#16213E', '#0F3460']} style={{ flex: 1 }}>
        <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>

          {/* Logo */}
          <View style={styles.logoWrap}>
            <View style={styles.logoMark}><Text style={styles.logoLetter}>D</Text></View>
            <Text style={styles.logoText}>Digi<Text style={{ color: COLORS.accent }}>Shop</Text></Text>
          </View>

          <View style={styles.card}>
            <Text style={styles.title}>Join Digi Shop ✨</Text>
            <Text style={styles.sub}>Create your free account</Text>

            {!!error && (
              <View style={styles.errorBox}>
                <Ionicons name="alert-circle" size={14} color={COLORS.error} />
                <Text style={styles.errorText}>{error}</Text>
              </View>
            )}

            {/* Perks */}
            <View style={styles.perks}>
              {['Shop thousands of products', 'Pay with MTN MoMo & card', 'Track orders to your door'].map(p => (
                <View key={p} style={styles.perk}>
                  <View style={styles.perkDot}><Text style={{ fontSize: 9, color: COLORS.success }}>✓</Text></View>
                  <Text style={styles.perkText}>{p}</Text>
                </View>
              ))}
            </View>

            {/* Social */}
            <TouchableOpacity style={[styles.socialBtn, { backgroundColor: '#000' }]} onPress={() => handleSocial('Apple')} activeOpacity={0.8}>
              <Ionicons name="logo-apple" size={18} color="#fff" />
              <Text style={[styles.socialText, { color: '#fff' }]}>Continue with Apple</Text>
            </TouchableOpacity>
            <View style={styles.socialRow}>
              <TouchableOpacity style={[styles.halfBtn, { backgroundColor: '#4285F4' }]} onPress={() => handleSocial('Google')} activeOpacity={0.8}>
                <Text style={{ fontSize: 14, fontWeight: '900', color: '#fff' }}>G</Text>
                <Text style={[styles.halfText, { color: '#fff' }]}>Google</Text>
              </TouchableOpacity>
              <TouchableOpacity style={[styles.halfBtn, { backgroundColor: '#1877F2' }]} onPress={() => handleSocial('Facebook')} activeOpacity={0.8}>
                <Ionicons name="logo-facebook" size={16} color="#fff" />
                <Text style={[styles.halfText, { color: '#fff' }]}>Facebook</Text>
              </TouchableOpacity>
            </View>

            <View style={styles.divider}>
              <View style={styles.dLine} />
              <Text style={styles.dText}>or sign up with email</Text>
              <View style={styles.dLine} />
            </View>

            {/* Name */}
            <View style={styles.fgroup}>
              <Text style={styles.flabel}>FULL NAME</Text>
              <View style={styles.iwrap}>
                <Ionicons name="person-outline" size={16} color={COLORS.muted} style={styles.iico} />
                <TextInput style={styles.input} placeholder="Kwame Asante" placeholderTextColor={COLORS.muted}
                  value={name} onChangeText={setName} autoCapitalize="words" />
              </View>
            </View>

            {/* Email */}
            <View style={styles.fgroup}>
              <Text style={styles.flabel}>EMAIL</Text>
              <View style={styles.iwrap}>
                <Ionicons name="mail-outline" size={16} color={COLORS.muted} style={styles.iico} />
                <TextInput style={styles.input} placeholder="you@example.com" placeholderTextColor={COLORS.muted}
                  value={email} onChangeText={setEmail} keyboardType="email-address" autoCapitalize="none" />
              </View>
            </View>

            {/* Password */}
            <View style={styles.fgroup}>
              <Text style={styles.flabel}>PASSWORD</Text>
              <View style={styles.iwrap}>
                <Ionicons name="lock-closed-outline" size={16} color={COLORS.muted} style={styles.iico} />
                <TextInput style={[styles.input, { paddingRight: 44 }]} placeholder="Min. 6 characters" placeholderTextColor={COLORS.muted}
                  value={password} onChangeText={setPassword} secureTextEntry={!showPwd} autoCapitalize="none" />
                <TouchableOpacity style={styles.eyeBtn} onPress={() => setShowPwd(!showPwd)}>
                  <Ionicons name={showPwd ? 'eye-off-outline' : 'eye-outline'} size={16} color={COLORS.muted} />
                </TouchableOpacity>
              </View>
              <StrengthBar password={password} />
            </View>

            {/* Confirm */}
            <View style={styles.fgroup}>
              <Text style={styles.flabel}>CONFIRM PASSWORD</Text>
              <View style={styles.iwrap}>
                <Ionicons name="lock-closed-outline" size={16} color={COLORS.muted} style={styles.iico} />
                <TextInput style={styles.input} placeholder="Repeat password" placeholderTextColor={COLORS.muted}
                  value={confirm} onChangeText={setConfirm} secureTextEntry autoCapitalize="none" />
              </View>
            </View>

            <TouchableOpacity style={styles.submitBtn} onPress={handleRegister} activeOpacity={0.85} disabled={loading}>
              {loading
                ? <ActivityIndicator color={COLORS.accent} />
                : <><Ionicons name="person-add" size={18} color={COLORS.accent} /><Text style={styles.submitText}>Create Account</Text></>
              }
            </TouchableOpacity>

            <TouchableOpacity style={styles.switchLink} onPress={() => navigation.navigate('Login')}>
              <Text style={styles.switchText}>Already have an account? <Text style={styles.switchAccent}>Sign in →</Text></Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      </LinearGradient>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  scroll:      { flexGrow: 1, justifyContent: 'center', padding: 20, paddingVertical: 48 },
  logoWrap:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10, marginBottom: 24 },
  logoMark:    { width: 44, height: 44, borderRadius: 13, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
  logoLetter:  { fontSize: 22, fontWeight: '900', color: '#000' },
  logoText:    { fontSize: 26, fontWeight: '900', color: '#fff', letterSpacing: -0.5 },
  card:        { backgroundColor: COLORS.white, borderRadius: 24, padding: 24, ...SHADOW.lg },
  title:       { fontSize: 22, fontWeight: '900', color: COLORS.text, letterSpacing: -0.5, marginBottom: 4 },
  sub:         { fontSize: SIZES.md, color: COLORS.textLight, marginBottom: 16 },
  errorBox:    { flexDirection: 'row', alignItems: 'center', gap: 6, backgroundColor: COLORS.errorBg, borderRadius: RADIUS.md, padding: 11, marginBottom: 14, borderWidth: 1, borderColor: '#FECACA' },
  errorText:   { fontSize: SIZES.sm, color: COLORS.error, flex: 1 },
  perks:       { gap: 6, marginBottom: 16 },
  perk:        { flexDirection: 'row', alignItems: 'center', gap: 8 },
  perkDot:     { width: 18, height: 18, borderRadius: 9, backgroundColor: COLORS.successBg, alignItems: 'center', justifyContent: 'center' },
  perkText:    { fontSize: 12, color: COLORS.textLight },
  socialBtn:   { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10, padding: 13, borderRadius: 13, marginBottom: 9 },
  socialText:  { fontSize: SIZES.md, fontWeight: '700' },
  socialRow:   { flexDirection: 'row', gap: 8, marginBottom: 0 },
  halfBtn:     { flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, padding: 12, borderRadius: 12 },
  halfText:    { fontSize: 13, fontWeight: '700' },
  divider:     { flexDirection: 'row', alignItems: 'center', gap: 10, marginVertical: 16 },
  dLine:       { flex: 1, height: 1, backgroundColor: COLORS.border },
  dText:       { fontSize: 11, fontWeight: '700', color: COLORS.muted, letterSpacing: 0.3, textTransform: 'uppercase' },
  fgroup:      { marginBottom: 13 },
  flabel:      { fontSize: 10, fontWeight: '800', color: COLORS.text, letterSpacing: 0.7, textTransform: 'uppercase', marginBottom: 5 },
  iwrap:       { flexDirection: 'row', alignItems: 'center', borderWidth: 1.5, borderColor: COLORS.border, borderRadius: 12, backgroundColor: '#FCFCFB' },
  iico:        { paddingLeft: 12 },
  input:       { flex: 1, padding: 12, paddingLeft: 8, fontSize: SIZES.md, color: COLORS.text },
  eyeBtn:      { padding: 12 },
  submitBtn:   { backgroundColor: COLORS.primary, borderRadius: 13, padding: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, marginTop: 4, ...SHADOW.md },
  submitText:  { fontSize: SIZES.lg, fontWeight: '900', color: COLORS.accent, letterSpacing: 0.3 },
  switchLink:  { marginTop: 16, alignItems: 'center' },
  switchText:  { fontSize: SIZES.sm, color: COLORS.textLight },
  switchAccent:{ color: COLORS.primary, fontWeight: '800' },
});
