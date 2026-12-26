import React, { useEffect, useState } from 'react';
import { Alert, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { api } from '../api/client';

export default function PropertyDetailScreen({ route, navigation }: any) {
  const { id } = route.params;
  const [prop, setProp] = useState<any>(null);
  const [remarks, setRemarks] = useState('');

  useEffect(() => {
    api.get(`/admin/properties/${id}`).then((r) => setProp(r.data.data));
  }, [id]);

  const act = async (action: string) => {
    if ((action === 'REJECT' || action === 'REQUEST_CHANGES') && !remarks.trim()) {
      return Alert.alert('Remarks Required', 'Please enter a reason/remarks.');
    }
    try {
      await api.post(`/admin/properties/${id}/action`, { action, remarks });
      Alert.alert('Success', `Property ${action} applied.`);
      navigation.goBack();
    } catch (e: any) {
      Alert.alert('Error', e?.response?.data?.message || 'Action failed.');
    }
  };

  if (!prop) return <View style={{ padding: 20 }}><Text>Loading…</Text></View>;

  return (
    <ScrollView style={{ flex: 1, backgroundColor: '#f1f5f9', padding: 14 }}>
      <View style={s.card}>
        <Text style={s.code}>{prop.property_code} · {prop.status}</Text>
        <Text style={s.title}>{prop.title}</Text>
        <Text style={s.meta}>Price: ₹{Number(prop.expected_price || 0).toLocaleString('en-IN')}</Text>
        <Text style={s.meta}>Seller (Private): {prop.seller?.name} · {prop.seller?.mobile}</Text>
        <Text style={s.meta}>Contact Person: {prop.contact?.contact_person} · {prop.contact?.contact_mobile}</Text>
        <Text style={s.meta}>Documents Uploaded: {prop.documents?.length || 0}</Text>
        <Text style={{ marginTop: 10 }}>{prop.description}</Text>
      </View>

      <View style={s.card}>
        <Text style={{ fontWeight: '700', marginBottom: 8 }}>Admin Remarks / Rejection Reason</Text>
        <TextInput style={s.input} multiline value={remarks} onChangeText={setRemarks} placeholder="Enter remarks…" />
        <TouchableOpacity style={[s.btn, { backgroundColor: '#16a34a' }]} onPress={() => act('APPROVE_PUBLISH')}><Text style={s.btnText}>Approve &amp; Publish</Text></TouchableOpacity>
        <TouchableOpacity style={[s.btn, { backgroundColor: '#0284c7' }]} onPress={() => act('REQUEST_CHANGES')}><Text style={s.btnText}>Request Changes</Text></TouchableOpacity>
        <TouchableOpacity style={[s.btn, { backgroundColor: '#dc2626' }]} onPress={() => act('REJECT')}><Text style={s.btnText}>Reject Property</Text></TouchableOpacity>
      </View>
    </ScrollView>
  );
}

const s = StyleSheet.create({
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 14, marginBottom: 12 },
  code: { fontSize: 12, color: '#0b1f3a', fontWeight: '700' },
  title: { fontSize: 18, fontWeight: '700', marginVertical: 4 },
  meta: { fontSize: 13, color: '#475569', marginTop: 2 },
  input: { borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 8, padding: 10, minHeight: 70, marginBottom: 10 },
  btn: { padding: 12, borderRadius: 8, alignItems: 'center', marginBottom: 8 },
  btnText: { color: '#fff', fontWeight: '600' },
});
