// ProfileScreen.js
import React from 'react';
import { View, Text, TouchableOpacity, StyleSheet, ScrollView, Alert } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

function MenuItem({ icon, label, value, onPress, color = COLORS.text, danger = false }) {
  return (
    <TouchableOpacity style={ps.item} onPress={onPress} activeOpacity={0.85}>
      <View style={[ps.itemIcon, { backgroundColor: danger ? COLORS.errorBg : COLORS.bg }]}>
        <Ionicons name={icon} size={18} color={danger ? COLORS.error : color} />
      </View>
      <View style={{ flex:1 }}>
        <Text style={[ps.itemLabel, danger && { color: COLORS.error }]}>{label}</Text>
        {!!value && <Text style={ps.itemValue}>{value}</Text>}
      </View>
      {!danger && <Ionicons name="chevron-forward" size={16} color={COLORS.muted} />}
    </TouchableOpacity>
  );
}

export default function ProfileScreen({ navigation }) {
  const { user, logout } = useAuth();

  const handleLogout = () => {
    Alert.alert('Sign Out', 'Are you sure you want to sign out?', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Sign Out', style: 'destructive', onPress: async () => { await logout(); navigation.navigate('Home'); } },
    ]);
  };

  if (!user) {
    return (
      <SafeAreaView style={ps.safe} edges={['top']}>
        <View style={ps.header}><Text style={ps.headerTitle}>Profile</Text></View>
        <View style={ps.center}>
          <Text style={{ fontSize: 56 }}>👤</Text>
          <Text style={ps.bigTitle}>Sign in to your account</Text>
          <Text style={{ fontSize: 13, color: COLORS.muted, textAlign: 'center', marginBottom: 20 }}>Access your orders, wishlist and settings</Text>
          <TouchableOpacity style={ps.primaryBtn} onPress={() => navigation.navigate('Login')}>
            <Text style={ps.primaryBtnText}>Sign In</Text>
          </TouchableOpacity>
          <TouchableOpacity style={ps.outlineBtn} onPress={() => navigation.navigate('Register')}>
            <Text style={ps.outlineBtnText}>Create Account</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  const initials = user.name?.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase() || 'U';

  return (
    <SafeAreaView style={ps.safe} edges={['top']}>
      <View style={ps.header}><Text style={ps.headerTitle}>Profile</Text></View>
      <ScrollView showsVerticalScrollIndicator={false}>
        {/* Avatar */}
        <View style={ps.avatarSection}>
          <View style={ps.avatar}><Text style={ps.avatarText}>{initials}</Text></View>
          <Text style={ps.userName}>{user.name}</Text>
          <Text style={ps.userEmail}>{user.email}</Text>
          <View style={ps.roleBadge}>
            <Text style={ps.roleText}>{user.role === 'admin' ? '🛡️ Admin' : '🛍️ Customer'}</Text>
          </View>
        </View>

        <View style={ps.section}>
          <Text style={ps.sectionLabel}>ACCOUNT</Text>
          <View style={ps.card}>
            <MenuItem icon="person-outline"   label="Edit Profile"   onPress={() => Alert.alert('Coming Soon', 'Profile editing coming soon.')} />
            <MenuItem icon="bag-outline"       label="My Orders"     onPress={() => navigation.navigate('Orders')} />
            <MenuItem icon="heart-outline"     label="Wishlist"      onPress={() => Alert.alert('Coming Soon', 'Wishlist page coming soon.')} />
            <MenuItem icon="location-outline"  label="Addresses"     onPress={() => Alert.alert('Coming Soon', 'Address management coming soon.')} />
          </View>
        </View>

        <View style={ps.section}>
          <Text style={ps.sectionLabel}>PREFERENCES</Text>
          <View style={ps.card}>
            <MenuItem icon="notifications-outline" label="Notifications" onPress={() => Alert.alert('Coming Soon')} />
            <MenuItem icon="lock-closed-outline"   label="Change Password" onPress={() => navigation.navigate('Settings')} />
            <MenuItem icon="language-outline"      label="Language" value="English" onPress={() => {}} />
          </View>
        </View>

        {user.role === 'admin' && (
          <View style={ps.section}>
            <Text style={ps.sectionLabel}>ADMIN</Text>
            <View style={ps.card}>
              <MenuItem icon="grid-outline"  label="Admin Dashboard" color={COLORS.info} onPress={() => navigation.navigate('AdminDashboard')} />
              <MenuItem icon="bar-chart-outline" label="Analytics" color={COLORS.info} onPress={() => navigation.navigate('AdminAnalytics')} />
              <MenuItem icon="receipt-outline" label="Manage Orders" color={COLORS.info} onPress={() => navigation.navigate('AdminOrders')} />
              <MenuItem icon="people-outline" label="Manage Users" color={COLORS.info} onPress={() => navigation.navigate('AdminUsers')} />
              <MenuItem icon="pricetags-outline" label="Manage Categories" color={COLORS.info} onPress={() => navigation.navigate('AdminCategories')} />
              <MenuItem icon="settings-outline" label="Admin Settings" color={COLORS.info} onPress={() => navigation.navigate('Settings')} />
            </View>
          </View>
        )}

        <View style={ps.section}>
          <View style={ps.card}>
            <MenuItem icon="help-circle-outline" label="Help & Support" onPress={() => Alert.alert('Support', 'Contact us at support@digishop.com')} />
            <MenuItem icon="log-out-outline"     label="Sign Out"       danger onPress={handleLogout} />
          </View>
        </View>

        <View style={{ alignItems:'center', paddingVertical:24 }}>
          <Text style={{ fontSize:11, color:COLORS.muted }}>Digi Shop v1.0 · Made with ❤️ in Ghana</Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const ps = StyleSheet.create({
  safe:          { flex:1, backgroundColor:COLORS.bg },
  header:        { paddingHorizontal:16, paddingVertical:14, backgroundColor:COLORS.primary },
  headerTitle:   { fontSize:18, fontWeight:'900', color:'#fff' },
  center:        { flex:1, alignItems:'center', justifyContent:'center', padding:24, gap:8 },
  bigTitle:      { fontSize:18, fontWeight:'900', color:COLORS.text, marginBottom:4 },
  primaryBtn:    { backgroundColor:COLORS.primary, borderRadius:12, paddingHorizontal:32, paddingVertical:13, width:'100%', alignItems:'center' },
  primaryBtnText:{ fontSize:15, fontWeight:'900', color:COLORS.accent },
  outlineBtn:    { borderWidth:1.5, borderColor:COLORS.border, borderRadius:12, paddingHorizontal:32, paddingVertical:12, width:'100%', alignItems:'center' },
  outlineBtnText:{ fontSize:14, fontWeight:'700', color:COLORS.text },
  avatarSection: { alignItems:'center', paddingVertical:28, backgroundColor:'#fff', marginBottom:16 },
  avatar:        { width:76, height:76, borderRadius:38, backgroundColor:COLORS.accent, alignItems:'center', justifyContent:'center', marginBottom:10 },
  avatarText:    { fontSize:28, fontWeight:'900', color:'#000' },
  userName:      { fontSize:20, fontWeight:'900', color:COLORS.text, marginBottom:4 },
  userEmail:     { fontSize:13, color:COLORS.muted, marginBottom:8 },
  roleBadge:     { backgroundColor:COLORS.bg, borderRadius:20, paddingHorizontal:14, paddingVertical:5 },
  roleText:      { fontSize:12, fontWeight:'700', color:COLORS.text },
  section:       { paddingHorizontal:16, marginBottom:12 },
  sectionLabel:  { fontSize:10, fontWeight:'800', color:COLORS.muted, letterSpacing:0.8, marginBottom:8, marginLeft:2 },
  card:          { backgroundColor:'#fff', borderRadius:RADIUS.lg, overflow:'hidden', ...SHADOW.sm },
  item:          { flexDirection:'row', alignItems:'center', gap:12, paddingHorizontal:16, paddingVertical:14, borderBottomWidth:1, borderBottomColor:COLORS.border },
  itemIcon:      { width:36, height:36, borderRadius:10, alignItems:'center', justifyContent:'center' },
  itemLabel:     { fontSize:14, fontWeight:'600', color:COLORS.text },
  itemValue:     { fontSize:12, color:COLORS.muted, marginTop:1 },
});
