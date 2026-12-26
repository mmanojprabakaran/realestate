import React from 'react';
import { Image, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useAuth } from '../context/AuthContext';

export default function ProfileScreen() {
  const { user, logout } = useAuth();

  return (
    <View style={s.wrap}>
      <View style={s.brandRow}>
        <Image source={require('../../assets/logo.jpg')} style={s.logo} resizeMode="contain" />
        <Image source={require('../../assets/founder.jpg')} style={s.founder} resizeMode="cover" />
      </View>
      <Text style={s.founderName}>K. Sivaprakash · Founder</Text>
      <View style={s.card}>
        <Text style={s.name}>{user?.name}</Text>
        <Text style={s.meta}>{user?.email}</Text>
        <Text style={s.meta}>{user?.mobile}</Text>
        <Text style={s.role}>{user?.roles?.map((r) => r.name).join(', ')}</Text>
      </View>
      <TouchableOpacity style={s.btn} onPress={logout}>
        <Text style={{ color: '#fff', fontWeight: '600' }}>Logout</Text>
      </TouchableOpacity>
    </View>
  );
}

const s = StyleSheet.create({
  wrap: { flex: 1, backgroundColor: '#f1f5f9', padding: 16 },
  brandRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', backgroundColor: '#fff', borderRadius: 12, padding: 12, marginBottom: 8 },
  logo: { width: 150, height: 90 },
  founder: { width: 78, height: 96, borderRadius: 12 },
  founderName: { textAlign: 'right', color: '#0b1f3a', fontWeight: '700', marginBottom: 12 },
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 18, marginBottom: 16 },
  name: { fontSize: 20, fontWeight: '700', color: '#0f172a' },
  meta: { fontSize: 14, color: '#475569', marginTop: 4 },
  role: { fontSize: 12, color: '#0b1f3a', fontWeight: '700', marginTop: 8 },
  btn: { backgroundColor: '#dc2626', padding: 14, borderRadius: 8, alignItems: 'center' },
});
