import React, { useCallback, useEffect, useState } from 'react';
import { Alert, Linking, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { api } from '../api/client';

export default function EnquiryDetailScreen({ route }: any) {
  const { id } = route.params;
  const [enq, setEnq] = useState<any>(null);
  const [remarks, setRemarks] = useState('');
  const [outcome, setOutcome] = useState('INTERESTED');

  const load = useCallback(() => {
    api.get(`/admin/enquiries/${id}`).then((r) => setEnq(r.data.data));
  }, [id]);

  useEffect(() => { load(); }, [load]);

  const callBuyer = () => {
    if (!enq?.buyer_mobile) return;
    Linking.openURL(`tel:${enq.buyer_mobile}`);
  };

  const whatsappBuyer = () => {
    if (!enq?.buyer_mobile) return;
    const digits = String(enq.buyer_mobile).replace(/\D+/g, '');
    Linking.openURL(`https://wa.me/91${digits}`);
  };

  const logCall = async () => {
    if (!remarks.trim()) return Alert.alert('Required', 'Enter call discussion remarks.');
    await api.post(`/admin/enquiries/${id}/activities`, {
      activity_type: 'CALL',
      call_outcome: outcome,
      internal_remarks: remarks,
    });
    setRemarks('');
    Alert.alert('Saved', 'Call outcome saved to CRM timeline.');
    load();
  };

  if (!enq) return <View style={{ padding: 20 }}><Text>Loading…</Text></View>;

  return (
    <ScrollView style={{ flex: 1, backgroundColor: '#f1f5f9', padding: 14 }}>
      <View style={s.card}>
        <Text style={s.code}>{enq.enquiry_number} · {enq.status}</Text>
        <Text style={s.title}>{enq.buyer_name}</Text>
        <Text style={s.meta}>{enq.buyer_mobile} · {enq.buyer_email}</Text>
        {enq.property && <Text style={s.meta}>Property: {enq.property.property_code} — {enq.property.title}</Text>}
        <View style={{ flexDirection: 'row', gap: 10, marginTop: 12 }}>
          <TouchableOpacity style={[s.btn, { backgroundColor: '#16a34a', flex: 1 }]} onPress={callBuyer}><Text style={s.btnText}>Call Buyer</Text></TouchableOpacity>
          <TouchableOpacity style={[s.btn, { backgroundColor: '#0f766e', flex: 1 }]} onPress={whatsappBuyer}><Text style={s.btnText}>WhatsApp</Text></TouchableOpacity>
        </View>
      </View>

      <View style={s.card}>
        <Text style={{ fontWeight: '700', marginBottom: 8 }}>Save Call Outcome &amp; Discussion</Text>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginBottom: 8 }}>
          {['INTERESTED', 'CALL_BACK', 'NO_ANSWER', 'BUSY', 'NOT_INTERESTED'].map((o) => (
            <TouchableOpacity key={o} onPress={() => setOutcome(o)} style={[s.chip, outcome === o && s.chipActive]}>
              <Text style={{ fontSize: 11, color: outcome === o ? '#fff' : '#334155' }}>{o}</Text>
            </TouchableOpacity>
          ))}
        </View>
        <TextInput style={s.input} multiline value={remarks} onChangeText={setRemarks} placeholder="Discussion notes…" />
        <TouchableOpacity style={[s.btn, { backgroundColor: '#0b1f3a' }]} onPress={logCall}><Text style={s.btnText}>Save to CRM Timeline</Text></TouchableOpacity>
      </View>

      <View style={s.card}>
        <Text style={{ fontWeight: '700', marginBottom: 8 }}>CRM Timeline</Text>
        {(enq.activities || []).map((a: any) => (
          <View key={a.id} style={{ borderBottomWidth: 1, borderColor: '#e2e8f0', paddingVertical: 8 }}>
            <Text style={{ fontSize: 12, fontWeight: '700', color: '#0b1f3a' }}>{a.activity_type} {a.call_outcome ? `· ${a.call_outcome}` : ''}</Text>
            <Text style={{ fontSize: 13, marginTop: 2 }}>{a.internal_remarks || a.customer_feedback}</Text>
          </View>
        ))}
      </View>
    </ScrollView>
  );
}

const s = StyleSheet.create({
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 14, marginBottom: 12 },
  code: { fontSize: 12, color: '#0b1f3a', fontWeight: '700' },
  title: { fontSize: 18, fontWeight: '700', marginVertical: 4 },
  meta: { fontSize: 13, color: '#475569' },
  input: { borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 8, padding: 10, minHeight: 65, marginBottom: 10 },
  btn: { padding: 11, borderRadius: 8, alignItems: 'center' },
  btnText: { color: '#fff', fontWeight: '600' },
  chip: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 16, backgroundColor: '#e2e8f0' },
  chipActive: { backgroundColor: '#0b1f3a' },
});
