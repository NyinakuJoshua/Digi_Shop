// ─────────────────────────────────────────────
//  Digi Shop — CartScreen
// ─────────────────────────────────────────────
import React from 'react';
import {
  View, Text, FlatList, TouchableOpacity, StyleSheet,
  Image, Alert,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

export default function CartScreen({ navigation }) {
  const { items, subtotal, itemCount, updateQty, removeItem, loading } = useCart();
  const { user } = useAuth();
  const delivery = subtotal > 0 ? 15 : 0;

  if (!user) {
    return (
      <SafeAreaView style={cs.safe} edges={['top']}>
        <View style={cs.header}><Text style={cs.title}>My Cart</Text></View>
        <View style={cs.authPrompt}>
          <Text style={{ fontSize: 48 }}>🔐</Text>
          <Text style={cs.authTitle}>Sign in to view your cart</Text>
          <TouchableOpacity style={cs.authBtn} onPress={() => navigation.navigate('Login')}>
            <Text style={cs.authBtnText}>Sign In</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  if (items.length === 0) {
    return (
      <SafeAreaView style={cs.safe} edges={['top']}>
        <View style={cs.header}><Text style={cs.title}>My Cart</Text></View>
        <View style={cs.empty}>
          <Text style={{ fontSize: 56 }}>🛍️</Text>
          <Text style={cs.emptyTitle}>Your cart is empty</Text>
          <Text style={cs.emptySub}>Browse products and add items to your cart</Text>
          <TouchableOpacity style={cs.shopBtn} onPress={() => navigation.navigate('Home')}>
            <Ionicons name="storefront-outline" size={16} color="#fff" />
            <Text style={cs.shopBtnText}>Browse Products</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  const EMOJI_MAP = { 'Electronics':'📱','Fashion':'👗','Food & Drink':'🍫','Home & Living':'🏠' };

  return (
    <SafeAreaView style={cs.safe} edges={['top']}>
      <View style={cs.header}>
        <Text style={cs.title}>My Cart</Text>
        <Text style={cs.count}>{itemCount} item{itemCount !== 1 ? 's' : ''}</Text>
      </View>
      <FlatList
        data={items}
        keyExtractor={i => String(i.product_id)}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={{ padding: 16, paddingBottom: 120 }}
        renderItem={({ item }) => (
          <View style={cs.item}>
            <View style={cs.imgWrap}>
              {item.image_url
                ? <Image source={{ uri: item.image_url }} style={{ width: '100%', height: '100%' }} resizeMode="cover" />
                : <Text style={{ fontSize: 26 }}>{EMOJI_MAP[item.category] || '📦'}</Text>
              }
            </View>
            <View style={{ flex: 1 }}>
              <Text style={cs.itemCat}>{item.category}</Text>
              <Text style={cs.itemName} numberOfLines={2}>{item.name}</Text>
              <Text style={cs.itemPrice}>GH₵{parseFloat(item.price).toFixed(2)} each</Text>
              <View style={cs.qtyRow}>
                <TouchableOpacity style={cs.qBtn} onPress={() => { if (item.quantity <= 1) removeItem(item.product_id); else updateQty(item.product_id, item.quantity - 1); }}>
                  <Ionicons name={item.quantity <= 1 ? 'trash-outline' : 'remove'} size={14} color={item.quantity <= 1 ? COLORS.error : COLORS.text} />
                </TouchableOpacity>
                <Text style={cs.qVal}>{item.quantity}</Text>
                <TouchableOpacity style={cs.qBtn} onPress={() => updateQty(item.product_id, item.quantity + 1)}>
                  <Ionicons name="add" size={14} color={COLORS.text} />
                </TouchableOpacity>
                <Text style={cs.itemTotal}>GH₵{(item.price * item.quantity).toFixed(2)}</Text>
              </View>
            </View>
          </View>
        )}
        ListFooterComponent={(
          <View style={cs.summary}>
            <Text style={cs.summaryTitle}>Order Summary</Text>
            {[['Subtotal', `GH₵${subtotal.toFixed(2)}`], ['Delivery', `GH₵${delivery.toFixed(2)}`]].map(([l,v]) => (
              <View key={l} style={cs.summaryRow}><Text style={cs.summaryLabel}>{l}</Text><Text style={cs.summaryVal}>{v}</Text></View>
            ))}
            <View style={[cs.summaryRow, { borderTopWidth: 2, borderTopColor: COLORS.text, paddingTop: 12, marginTop: 4 }]}>
              <Text style={{ fontSize: 16, fontWeight: '900', color: COLORS.text }}>Total</Text>
              <Text style={{ fontSize: 16, fontWeight: '900', color: COLORS.text }}>GH₵{(subtotal + delivery).toFixed(2)}</Text>
            </View>
            <TouchableOpacity style={cs.checkoutBtn} onPress={() => navigation.navigate('Checkout')} activeOpacity={0.85}>
              <Ionicons name="lock-closed" size={16} color={COLORS.accent} />
              <Text style={cs.checkoutText}>Proceed to Checkout</Text>
            </TouchableOpacity>
            <View style={cs.secureRow}>
              <Ionicons name="shield-checkmark" size={12} color={COLORS.accent} />
              <Text style={cs.secureText}>Secure · MTN MoMo · Card</Text>
            </View>
          </View>
        )}
      />
    </SafeAreaView>
  );
}

const cs = StyleSheet.create({
  safe:         { flex: 1, backgroundColor: COLORS.bg },
  header:       { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 16, paddingVertical: 14, backgroundColor: COLORS.primary },
  title:        { fontSize: 18, fontWeight: '900', color: '#fff' },
  count:        { fontSize: 12, fontWeight: '700', color: COLORS.accent, backgroundColor: 'rgba(245,158,11,0.15)', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 20 },
  empty:        { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 10, padding: 32 },
  emptyTitle:   { fontSize: 20, fontWeight: '900', color: COLORS.text },
  emptySub:     { fontSize: 14, color: COLORS.muted, textAlign: 'center' },
  shopBtn:      { flexDirection: 'row', alignItems: 'center', gap: 8, backgroundColor: COLORS.primary, borderRadius: 12, paddingHorizontal: 20, paddingVertical: 12, marginTop: 8 },
  shopBtnText:  { fontSize: 14, fontWeight: '800', color: '#fff' },
  authPrompt:   { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 12 },
  authTitle:    { fontSize: 16, fontWeight: '700', color: COLORS.text },
  authBtn:      { backgroundColor: COLORS.primary, borderRadius: 12, paddingHorizontal: 28, paddingVertical: 12 },
  authBtnText:  { fontSize: 14, fontWeight: '800', color: COLORS.accent },
  item:         { flexDirection: 'row', gap: 12, backgroundColor: COLORS.white, borderRadius: RADIUS.lg, padding: 14, marginBottom: 10, ...SHADOW.sm },
  imgWrap:      { width: 70, height: 70, borderRadius: RADIUS.md, backgroundColor: COLORS.bg, alignItems: 'center', justifyContent: 'center', overflow: 'hidden' },
  itemCat:      { fontSize: 9, fontWeight: '800', color: COLORS.accentDark, textTransform: 'uppercase', marginBottom: 2 },
  itemName:     { fontSize: 13, fontWeight: '700', color: COLORS.text, lineHeight: 18, marginBottom: 4 },
  itemPrice:    { fontSize: 11, color: COLORS.muted, marginBottom: 8 },
  qtyRow:       { flexDirection: 'row', alignItems: 'center', gap: 0 },
  qBtn:         { width: 28, height: 28, borderRadius: 7, backgroundColor: COLORS.bg, borderWidth: 1, borderColor: COLORS.border, alignItems: 'center', justifyContent: 'center' },
  qVal:         { width: 32, textAlign: 'center', fontSize: 14, fontWeight: '800', color: COLORS.text },
  itemTotal:    { marginLeft: 'auto', fontSize: 14, fontWeight: '900', color: COLORS.text },
  summary:      { backgroundColor: COLORS.white, borderRadius: RADIUS.xl, padding: 20, ...SHADOW.md, marginTop: 8 },
  summaryTitle: { fontSize: 14, fontWeight: '800', color: COLORS.text, textTransform: 'uppercase', letterSpacing: 0.5, marginBottom: 14 },
  summaryRow:   { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 10 },
  summaryLabel: { fontSize: 14, color: COLORS.muted },
  summaryVal:   { fontSize: 14, fontWeight: '700', color: COLORS.text },
  checkoutBtn:  { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, backgroundColor: COLORS.primary, borderRadius: 13, height: 50, marginTop: 16, ...SHADOW.md },
  checkoutText: { fontSize: 15, fontWeight: '900', color: COLORS.accent },
  secureRow:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, marginTop: 10 },
  secureText:   { fontSize: 11, color: COLORS.muted },
});
