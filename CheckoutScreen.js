// CheckoutScreen.js
import React, { useState } from 'react';
import { View, Text, ScrollView, TouchableOpacity, TextInput, StyleSheet, Alert, ActivityIndicator, Modal } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { ordersAPI } from '../api/config';
import { useCart } from '../context/CartContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

const REGIONS = ['Greater Accra','Ashanti','Western','Eastern','Central','Volta','Northern','Upper East','Upper West','Brong-Ahafo','Oti','Bono East','Ahafo','Savannah','North East','Western North'];
const PAYMENT_OPTS = [
  { id:'momo',       label:'MTN Mobile Money',  icon:'phone-portrait-outline', color:'#FFF0CC', desc:'Pay with MTN MoMo wallet' },
  { id:'vodafone',   label:'Vodafone Cash',      icon:'phone-portrait-outline', color:'#FFE5E5', desc:'Pay with Vodafone Cash' },
  { id:'airteltigo', label:'AirtelTigo Money',   icon:'phone-portrait-outline', color:'#E5F0FF', desc:'Pay with AirtelTigo Money' },
  { id:'card',       label:'Debit / Credit Card',icon:'card-outline',           color:'#EDE9FE', desc:'Visa, Mastercard via Paystack' },
  { id:'mock',       label:'Cash on Delivery',   icon:'cash-outline',           color:'#D1FAE5', desc:'Pay in cash when order arrives' },
];

export default function CheckoutScreen({ navigation }) {
  const { items, subtotal, clearCart } = useCart();
  const delivery = 15;
  const total    = subtotal + delivery;

  const [form, setForm] = useState({ fname:'', lname:'', phone:'', region:'', city:'', address:'' });
  const [payment,  setPayment]  = useState('mock');
  const [momoNum,  setMomoNum]  = useState('');
  const [loading,  setLoading]  = useState(false);
  const [success,  setSuccess]  = useState(false);
  const [orderRef, setOrderRef] = useState('');

  const update = (k, v) => setForm(f => ({ ...f, [k]: v }));

  const handlePlace = async () => {
    if (!form.fname || !form.lname || !form.phone || !form.region || !form.city || !form.address) {
      Alert.alert('Missing Info', 'Please fill in all delivery details.'); return;
    }
    setLoading(true);
    const { ok, data } = await ordersAPI.place({ ...form, payment, momo_num: momoNum, total });
    setLoading(false);
    if (ok && data.order_id) {
      setOrderRef(`DS-${String(data.order_id).padStart(5,'0')}`);
      await clearCart();
      setSuccess(true);
    } else {
      Alert.alert('Error', data.error || 'Failed to place order. Please try again.');
    }
  };

  const isMoMo = ['momo','vodafone','airteltigo'].includes(payment);

  return (
    <SafeAreaView style={cks.safe} edges={['top']}>
      <View style={cks.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={cks.backBtn}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={cks.headerTitle}>Checkout</Text>
        <View style={{ width: 36 }} />
      </View>

      {/* Steps */}
      <View style={cks.steps}>
        {['Cart','Checkout','Confirm'].map((s,i) => (
          <React.Fragment key={s}>
            <View style={[cks.step, i === 1 && cks.stepActive]}>
              <View style={[cks.stepDot, i === 0 && cks.stepDone, i === 1 && cks.stepActiveDot, i === 2 && cks.stepPending]}>
                {i === 0 ? <Ionicons name="checkmark" size={10} color="#fff" /> : <Text style={[cks.stepNum, i===1 && { color:'#000' }]}>{i+1}</Text>}
              </View>
              <Text style={[cks.stepLabel, i===1 && { color: COLORS.text, fontWeight:'700' }]}>{s}</Text>
            </View>
            {i < 2 && <View style={cks.stepLine} />}
          </React.Fragment>
        ))}
      </View>

      <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 32 }} showsVerticalScrollIndicator={false}>

        {/* Delivery */}
        <View style={cks.section}>
          <Text style={cks.sectionTitle}><Ionicons name="location" size={14} color={COLORS.accent} /> Delivery Information</Text>
          <View style={cks.row}>
            <View style={{ flex: 1 }}>
              <Text style={cks.label}>First Name *</Text>
              <TextInput style={cks.input} placeholder="Kwame" value={form.fname} onChangeText={v => update('fname',v)} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={cks.label}>Last Name *</Text>
              <TextInput style={cks.input} placeholder="Asante" value={form.lname} onChangeText={v => update('lname',v)} />
            </View>
          </View>
          <View style={cks.row}>
            <View style={{ flex: 1 }}>
              <Text style={cks.label}>Phone *</Text>
              <TextInput style={cks.input} placeholder="024 000 0000" keyboardType="phone-pad" value={form.phone} onChangeText={v => update('phone',v)} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={cks.label}>City *</Text>
              <TextInput style={cks.input} placeholder="Accra" value={form.city} onChangeText={v => update('city',v)} />
            </View>
          </View>
          <Text style={cks.label}>Region *</Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 10 }}>
            {REGIONS.map(r => (
              <TouchableOpacity key={r} style={[cks.regionChip, form.region===r && cks.regionActive]} onPress={() => update('region',r)}>
                <Text style={[cks.regionText, form.region===r && { color:'#000' }]}>{r}</Text>
              </TouchableOpacity>
            ))}
          </ScrollView>
          <Text style={cks.label}>Street Address *</Text>
          <TextInput style={[cks.input, { height: 60 }]} placeholder="House number, street, landmark…" multiline value={form.address} onChangeText={v => update('address',v)} />
        </View>

        {/* Payment */}
        <View style={cks.section}>
          <Text style={cks.sectionTitle}><Ionicons name="card" size={14} color={COLORS.accent} /> Payment Method</Text>
          {PAYMENT_OPTS.map(opt => (
            <TouchableOpacity key={opt.id} style={[cks.payOpt, payment===opt.id && cks.payOptActive]} onPress={() => setPayment(opt.id)} activeOpacity={0.85}>
              <View style={[cks.payIcon, { backgroundColor: opt.color }]}>
                <Ionicons name={opt.icon} size={18} color={COLORS.text} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={cks.payLabel}>{opt.label}</Text>
                <Text style={cks.payDesc}>{opt.desc}</Text>
              </View>
              <View style={[cks.radio, payment===opt.id && cks.radioActive]}>
                {payment===opt.id && <View style={cks.radioDot} />}
              </View>
            </TouchableOpacity>
          ))}
          {isMoMo && (
            <View style={cks.momoField}>
              <Text style={cks.label}>Mobile Money Number</Text>
              <TextInput style={cks.input} placeholder="024 000 0000" keyboardType="phone-pad" value={momoNum} onChangeText={setMomoNum} />
              <Text style={cks.momoHint}>You will receive a prompt on your phone to approve the payment.</Text>
            </View>
          )}
        </View>

        {/* Summary */}
        <View style={cks.section}>
          <Text style={cks.sectionTitle}><Ionicons name="receipt" size={14} color={COLORS.accent} /> Order Summary</Text>
          {[['Subtotal',`GH₵${subtotal.toFixed(2)}`],['Delivery',`GH₵${delivery.toFixed(2)}`]].map(([l,v]) => (
            <View key={l} style={cks.sumRow}><Text style={{ fontSize:14, color:COLORS.muted }}>{l}</Text><Text style={{ fontSize:14, fontWeight:'700', color:COLORS.text }}>{v}</Text></View>
          ))}
          <View style={[cks.sumRow, { borderTopWidth:2, borderTopColor:COLORS.text, paddingTop:12, marginTop:4 }]}>
            <Text style={{ fontSize:17, fontWeight:'900', color:COLORS.text }}>Total</Text>
            <Text style={{ fontSize:17, fontWeight:'900', color:COLORS.text }}>GH₵{total.toFixed(2)}</Text>
          </View>
        </View>

        <TouchableOpacity style={cks.placeBtn} onPress={handlePlace} disabled={loading} activeOpacity={0.85}>
          {loading
            ? <ActivityIndicator color={COLORS.accent} />
            : <><Ionicons name="lock-closed" size={16} color={COLORS.accent} /><Text style={cks.placeText}>Place Order — GH₵{total.toFixed(2)}</Text></>
          }
        </TouchableOpacity>
        <View style={{ flexDirection:'row', alignItems:'center', justifyContent:'center', gap:5, marginTop:10 }}>
          <Ionicons name="shield-checkmark" size={12} color={COLORS.accent} />
          <Text style={{ fontSize:11, color:COLORS.muted }}>Encrypted & secure checkout</Text>
        </View>
      </ScrollView>

      {/* Success Modal */}
      <Modal visible={success} transparent animationType="fade">
        <View style={{ flex:1, backgroundColor:'rgba(0,0,0,0.6)', alignItems:'center', justifyContent:'center', padding:24 }}>
          <View style={{ backgroundColor:'#fff', borderRadius:24, padding:28, alignItems:'center', width:'100%', ...SHADOW.lg }}>
            <View style={{ width:70, height:70, borderRadius:35, backgroundColor:COLORS.successBg, alignItems:'center', justifyContent:'center', marginBottom:16 }}>
              <Text style={{ fontSize:32 }}>✅</Text>
            </View>
            <Text style={{ fontSize:22, fontWeight:'900', color:COLORS.text, marginBottom:6 }}>Order Placed!</Text>
            <Text style={{ fontSize:14, color:COLORS.muted, textAlign:'center', marginBottom:16 }}>Your order has been received and is being processed.</Text>
            <View style={{ backgroundColor:COLORS.bg, borderRadius:10, paddingHorizontal:20, paddingVertical:10, marginBottom:20 }}>
              <Text style={{ fontSize:20, fontWeight:'900', color:COLORS.text, letterSpacing:2 }}>{orderRef}</Text>
            </View>
            <TouchableOpacity style={{ backgroundColor:COLORS.primary, borderRadius:12, paddingHorizontal:28, paddingVertical:13, marginBottom:10, width:'100%', alignItems:'center' }}
              onPress={() => { setSuccess(false); navigation.navigate('Orders'); }}>
              <Text style={{ fontSize:15, fontWeight:'900', color:COLORS.accent }}>Track My Order</Text>
            </TouchableOpacity>
            <TouchableOpacity onPress={() => { setSuccess(false); navigation.navigate('Home'); }}>
              <Text style={{ fontSize:14, color:COLORS.muted, fontWeight:'600' }}>Continue Shopping</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const cks = StyleSheet.create({
  safe:          { flex:1, backgroundColor:COLORS.bg },
  header:        { flexDirection:'row', alignItems:'center', paddingHorizontal:16, paddingVertical:12, backgroundColor:COLORS.primary, gap:10 },
  backBtn:       { width:36, height:36, borderRadius:10, backgroundColor:'rgba(255,255,255,0.1)', alignItems:'center', justifyContent:'center' },
  headerTitle:   { flex:1, fontSize:16, fontWeight:'900', color:'#fff', textAlign:'center' },
  steps:         { flexDirection:'row', alignItems:'center', justifyContent:'center', backgroundColor:'#fff', paddingVertical:14, paddingHorizontal:24, borderBottomWidth:1, borderBottomColor:COLORS.border },
  step:          { alignItems:'center', gap:4 },
  stepDot:       { width:26, height:26, borderRadius:13, alignItems:'center', justifyContent:'center' },
  stepDone:      { backgroundColor:COLORS.primary },
  stepActiveDot: { backgroundColor:COLORS.accent },
  stepPending:   { backgroundColor:COLORS.border },
  stepNum:       { fontSize:11, fontWeight:'800', color:COLORS.muted },
  stepLabel:     { fontSize:11, fontWeight:'600', color:COLORS.muted },
  stepLine:      { flex:1, height:1, backgroundColor:COLORS.border, marginHorizontal:8 },
  section:       { backgroundColor:'#fff', borderRadius:RADIUS.lg, padding:16, marginBottom:14, ...SHADOW.sm },
  sectionTitle:  { fontSize:13, fontWeight:'800', color:COLORS.text, textTransform:'uppercase', letterSpacing:0.5, marginBottom:14 },
  row:           { flexDirection:'row', gap:10, marginBottom:10 },
  label:         { fontSize:10, fontWeight:'800', color:COLORS.text, textTransform:'uppercase', letterSpacing:0.5, marginBottom:5 },
  input:         { borderWidth:1.5, borderColor:COLORS.border, borderRadius:10, padding:11, fontSize:14, color:COLORS.text, backgroundColor:'#FCFCFB', marginBottom:10 },
  regionChip:    { paddingHorizontal:12, paddingVertical:7, borderRadius:20, backgroundColor:COLORS.bg, borderWidth:1.5, borderColor:COLORS.border, marginRight:8, marginBottom:10 },
  regionActive:  { backgroundColor:COLORS.accent, borderColor:COLORS.accent },
  regionText:    { fontSize:12, fontWeight:'700', color:COLORS.text },
  payOpt:        { flexDirection:'row', alignItems:'center', gap:12, padding:14, borderRadius:12, borderWidth:1.5, borderColor:COLORS.border, marginBottom:9 },
  payOptActive:  { borderColor:COLORS.accent, backgroundColor:'#FFFBEB' },
  payIcon:       { width:40, height:40, borderRadius:10, alignItems:'center', justifyContent:'center' },
  payLabel:      { fontSize:14, fontWeight:'700', color:COLORS.text },
  payDesc:       { fontSize:11, color:COLORS.muted },
  radio:         { width:20, height:20, borderRadius:10, borderWidth:2, borderColor:COLORS.border, alignItems:'center', justifyContent:'center' },
  radioActive:   { borderColor:COLORS.accent },
  radioDot:      { width:10, height:10, borderRadius:5, backgroundColor:COLORS.accent },
  momoField:     { backgroundColor:COLORS.accentLight, borderRadius:10, padding:12, marginTop:4 },
  momoHint:      { fontSize:11, color:COLORS.accentDark, marginTop:4 },
  sumRow:        { flexDirection:'row', justifyContent:'space-between', marginBottom:10 },
  placeBtn:      { flexDirection:'row', alignItems:'center', justifyContent:'center', gap:8, backgroundColor:COLORS.primary, borderRadius:14, height:52, ...SHADOW.md },
  placeText:     { fontSize:15, fontWeight:'900', color:COLORS.accent, letterSpacing:0.2 },
});
