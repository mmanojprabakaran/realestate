import React, { useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator, Alert, Image, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View,
} from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { api } from '../api/client';

type Photo = { uri: string; name: string; type: string };

const LISTING = [
  ['SALE', 'Sell'],
  ['RENT', 'Rent out'],
  ['LEASE', 'Lease'],
] as const;

export default function AddPropertyScreen({ navigation }: any) {
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [masters, setMasters] = useState<any>(null);
  const [formMeta, setFormMeta] = useState<any>(null);
  const [sellerMode, setSellerMode] = useState<'existing' | 'new'>('existing');
  const [sellerQuery, setSellerQuery] = useState('');
  const [photos, setPhotos] = useState<Record<string, Photo[]>>({ COVER: [] });
  const [form, setForm] = useState<Record<string, string>>({
    seller_id: '',
    seller_name: '',
    seller_mobile: '',
    seller_email: '',
    seller_city: 'Coimbatore',
    contact_person: '',
    relationship: 'OWNER',
    contact_mobile: '',
    listing_type: 'SALE',
    title: '',
    category_id: '',
    type_id: '',
    state_id: '',
    district_id: '',
    city_name: 'Coimbatore',
    locality_name: '',
    pincode: '',
    listing_kind: '',
    land_area: '',
    land_area_unit: 'SQFT',
    facing: '',
    plot_length: '',
    plot_width: '',
    road_width: '',
    built_up_area: '',
    bathrooms: '',
    bedrooms: '',
    expected_price: '',
    monthly_rent: '',
    description: '',
  });

  const set = (key: string, value: string) => setForm((prev) => ({ ...prev, [key]: value }));

  useEffect(() => {
    (async () => {
      try {
        const [m, f] = await Promise.all([api.get('/masters'), api.get('/admin/property-form')]);
        setMasters(m.data.data);
        setFormMeta(f.data.data);
        setForm((prev) => ({
          ...prev,
          state_id: String(f.data.data.default_state_id || ''),
          district_id: String(f.data.data.default_district_id || ''),
          category_id: String(m.data.data.categories?.[0]?.id || ''),
        }));
        if (!(f.data.data.sellers || []).length) setSellerMode('new');
      } catch (e: any) {
        Alert.alert('Could not load form', e?.response?.data?.message || 'Check your connection and try again.');
        navigation.goBack();
      } finally {
        setLoading(false);
      }
    })();
  }, [navigation]);

  const types = useMemo(() => {
    const all = (masters?.categories || []).flatMap((cat: any) => cat.types || []);
    if (form.listing_kind === 'land') return all.filter((t: any) => !t.has_building_details);
    if (form.listing_kind === 'house') return all.filter((t: any) => t.has_building_details);
    return [];
  }, [masters, form.listing_kind]);
  const selectedType = types.find((t: any) => String(t.id) === form.type_id);
  const isLand = form.listing_kind === 'land';
  const isHouse = form.listing_kind === 'house';

  const sellers = useMemo(() => {
    const q = sellerQuery.trim().toLowerCase();
    return (formMeta?.sellers || []).filter((s: any) => !q || `${s.name} ${s.mobile}`.toLowerCase().includes(q));
  }, [formMeta, sellerQuery]);

  const sections: Record<string, string> = formMeta?.photo_sections || {};

  const pick = async (section: string, multiple: boolean) => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      Alert.alert('Permission needed', 'Allow photo access to upload property pictures.');
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: multiple,
      quality: 0.8,
      selectionLimit: multiple ? 12 : 1,
    });
    if (result.canceled) return;
    const picked = result.assets.map((asset, i) => ({
      uri: asset.uri,
      name: asset.fileName || `${section.toLowerCase()}-${Date.now()}-${i}.jpg`,
      type: asset.mimeType || 'image/jpeg',
    }));
    setPhotos((prev) => {
      const current = prev[section] || [];
      const next = multiple ? [...current, ...picked].slice(0, 12) : picked.slice(0, 1);
      return { ...prev, [section]: next };
    });
  };

  const removePhoto = (section: string, index: number) => {
    setPhotos((prev) => ({ ...prev, [section]: (prev[section] || []).filter((_, i) => i !== index) }));
  };

  const uploadPhotos = async (propertyId: number) => {
    const cover = photos.COVER?.[0];
    if (cover) {
      const body = new FormData();
      body.append('image', { uri: cover.uri, name: cover.name, type: cover.type } as any);
      body.append('kind', 'MAIN');
      await api.post(`/admin/properties/${propertyId}/images`, body, { headers: { 'Content-Type': 'multipart/form-data' }, timeout: 60000 });
    }
    for (const [section, files] of Object.entries(photos)) {
      if (section === 'COVER') continue;
      for (const file of files) {
        const body = new FormData();
        body.append('image', { uri: file.uri, name: file.name, type: file.type } as any);
        body.append('kind', 'GALLERY');
        body.append('section', section);
        await api.post(`/admin/properties/${propertyId}/images`, body, { headers: { 'Content-Type': 'multipart/form-data' }, timeout: 60000 });
      }
    }
  };

  const save = async (submitAction: 'submit' | 'publish') => {
    if (!form.listing_kind) {
      Alert.alert('Choose land or house', 'Select whether this listing is land or a house / building.');
      return;
    }
    if (!form.title.trim() || !form.type_id || !form.expected_price || !form.city_name.trim()) {
      Alert.alert('Missing details', 'Enter title, property type, city and expected price.');
      return;
    }
    if (!form.facing) {
      Alert.alert('Facing required', 'Select which direction the land or building faces.');
      return;
    }
    if (isLand && !form.land_area) {
      Alert.alert('Land area required', 'Enter the land area and choose Sq.ft, Cent or Acre.');
      return;
    }
    if (isHouse && !form.built_up_area) {
      Alert.alert('Sq.ft required', 'Enter the built-up area in square feet.');
      return;
    }
    if (sellerMode === 'existing' && !form.seller_id) {
      Alert.alert('Seller required', 'Select the seller for this property.');
      return;
    }
    if (sellerMode === 'new' && (!form.seller_name.trim() || !/^[6-9]\d{9}$/.test(form.seller_mobile))) {
      Alert.alert('Seller required', 'Enter the new seller name and a valid 10-digit mobile number.');
      return;
    }
    const contactPerson = form.contact_person.trim() || form.seller_name.trim();
    const contactMobile = form.contact_mobile.trim() || form.seller_mobile.trim();
    if (!contactPerson || !contactMobile) {
      Alert.alert('Contact required', 'Enter the contact person and mobile number.');
      return;
    }

    setSaving(true);
    try {
      const chosen = (masters?.categories || []).flatMap((cat: any) => cat.types || []).find((t: any) => String(t.id) === form.type_id);
      const payload: Record<string, any> = {
        ...form,
        category_id: chosen?.category_id || form.category_id,
        seller_mode: sellerMode,
        contact_person: contactPerson,
        contact_mobile: contactMobile,
        preferred_contact_time: 'ANYTIME',
        authorization_confirmed: '1',
        is_negotiable: '1',
        price_type: 'TOTAL',
        submit_action: submitAction,
      };
      if (sellerMode === 'existing') {
        const seller = (formMeta?.sellers || []).find((s: any) => String(s.id) === form.seller_id);
        if (!form.contact_person.trim() && seller) payload.contact_person = seller.name;
        if (!form.contact_mobile.trim() && seller) payload.contact_mobile = seller.mobile;
      }
      const { data } = await api.post('/admin/properties', payload, { timeout: 30000 });
      const propertyId = data.data.id;
      await uploadPhotos(propertyId);
      Alert.alert('Saved', data.message || `Property ${data.data.property_code} saved.`);
      navigation.replace('PropertyDetail', { id: propertyId });
    } catch (e: any) {
      const errors = e?.response?.data?.errors;
      const first = errors ? Object.values(errors).flat()[0] : null;
      Alert.alert('Could not save', String(first || e?.response?.data?.message || 'Please check the details and try again.'));
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return <View style={s.center}><ActivityIndicator size="large" color="#0b1f3a" /></View>;
  }

  return (
    <ScrollView style={s.wrap} contentContainerStyle={{ paddingBottom: 40 }}>
      <Text style={s.h}>Who is selling this property?</Text>
      <View style={s.row}>
        <Chip label="Existing seller" active={sellerMode === 'existing'} onPress={() => setSellerMode('existing')} />
        <Chip label="New seller" active={sellerMode === 'new'} onPress={() => setSellerMode('new')} />
      </View>
      {sellerMode === 'existing' ? (
        <>
          <TextInput style={s.input} placeholder="Search seller by name or mobile" value={sellerQuery} onChangeText={setSellerQuery} />
          {sellers.slice(0, 8).map((seller: any) => (
            <TouchableOpacity key={seller.id} style={[s.seller, form.seller_id === String(seller.id) && s.sellerOn]} onPress={() => {
              set('seller_id', String(seller.id));
              if (!form.contact_person) set('contact_person', seller.name);
              if (!form.contact_mobile) set('contact_mobile', seller.mobile);
            }}>
              <Text style={s.sellerName}>{seller.name}</Text>
              <Text style={s.meta}>{seller.mobile}</Text>
            </TouchableOpacity>
          ))}
        </>
      ) : (
        <>
          <Field label="Seller name" value={form.seller_name} onChange={(v) => set('seller_name', v)} />
          <Field label="Seller mobile" value={form.seller_mobile} onChange={(v) => set('seller_mobile', v)} keyboard="phone-pad" />
          <Field label="Seller email (optional)" value={form.seller_email} onChange={(v) => set('seller_email', v)} />
          <Field label="Seller city" value={form.seller_city} onChange={(v) => set('seller_city', v)} />
        </>
      )}

      <Text style={s.h}>Private contact</Text>
      <Field label="Contact person" value={form.contact_person} onChange={(v) => set('contact_person', v)} />
      <Field label="Contact mobile" value={form.contact_mobile} onChange={(v) => set('contact_mobile', v)} keyboard="phone-pad" />

      <Text style={s.h}>Property</Text>
      <View style={s.row}>
        {LISTING.map(([value, label]) => (
          <Chip key={value} label={label} active={form.listing_type === value} onPress={() => set('listing_type', value)} />
        ))}
      </View>
      <Field label="Title" value={form.title} onChange={(v) => set('title', v)} />
      <Text style={s.label}>What are you listing?</Text>
      <View style={s.row}>
        <Chip label="Land / Plot" active={form.listing_kind === 'land'} onPress={() => { set('listing_kind', 'land'); set('type_id', ''); }} />
        <Chip label="House / Building" active={form.listing_kind === 'house'} onPress={() => { set('listing_kind', 'house'); set('type_id', ''); }} />
      </View>
      {!!form.listing_kind && (
        <>
          <Text style={s.label}>Property type</Text>
          <View style={s.wrapRow}>
            {types.map((type: any) => (
              <Chip key={type.id} label={type.name} active={form.type_id === String(type.id)} onPress={() => set('type_id', String(type.id))} />
            ))}
          </View>
        </>
      )}
      <Field label="City" value={form.city_name} onChange={(v) => set('city_name', v)} />
      <Field label="Locality" value={form.locality_name} onChange={(v) => set('locality_name', v)} />
      <Field label="Pincode" value={form.pincode} onChange={(v) => set('pincode', v)} keyboard="number-pad" />
      {(isLand || selectedType?.has_land_details) && (
        <>
          <Field label={isLand ? 'Land area' : 'Plot / land area'} value={form.land_area} onChange={(v) => set('land_area', v)} keyboard="decimal-pad" />
          <Text style={s.label}>Area unit</Text>
          <View style={s.wrapRow}>
            {(masters?.options?.area_unit || [{ code: 'SQFT', label: 'Sq.ft' }, { code: 'CENT', label: 'Cent' }, { code: 'ACRE', label: 'Acre' }]).map((opt: any) => (
              <Chip key={opt.code} label={opt.label} active={form.land_area_unit === opt.code} onPress={() => set('land_area_unit', opt.code)} />
            ))}
          </View>
          <Field label="Plot length (ft)" value={form.plot_length} onChange={(v) => set('plot_length', v)} keyboard="decimal-pad" />
          <Field label="Plot width (ft)" value={form.plot_width} onChange={(v) => set('plot_width', v)} keyboard="decimal-pad" />
          <Field label="Road width (ft)" value={form.road_width} onChange={(v) => set('road_width', v)} keyboard="decimal-pad" />
        </>
      )}
      <Text style={s.label}>Facing</Text>
      <View style={s.wrapRow}>
        {(masters?.options?.facing || []).map((opt: any) => (
          <Chip key={opt.code} label={opt.label} active={form.facing === opt.code} onPress={() => set('facing', opt.code)} />
        ))}
      </View>
      {isHouse && (
        <>
          <Field label="Built-up area (sq.ft)" value={form.built_up_area} onChange={(v) => set('built_up_area', v)} keyboard="decimal-pad" />
          <Field label="Bedrooms" value={form.bedrooms} onChange={(v) => set('bedrooms', v)} keyboard="number-pad" />
          <Field label="Bathrooms" value={form.bathrooms} onChange={(v) => set('bathrooms', v)} keyboard="number-pad" />
        </>
      )}
      <Field label="Expected price" value={form.expected_price} onChange={(v) => set('expected_price', v)} keyboard="decimal-pad" />
      {form.listing_type !== 'SALE' && <Field label="Monthly rent" value={form.monthly_rent} onChange={(v) => set('monthly_rent', v)} keyboard="decimal-pad" />}
      <Field label="Description" value={form.description} onChange={(v) => set('description', v)} multiline />

      <Text style={s.h}>Photos by section</Text>
      <Text style={s.meta}>Add several photos in each section. Cover photo is shown first on the website.</Text>
      <PhotoSection title="Cover photo" files={photos.COVER || []} onAdd={() => pick('COVER', false)} onRemove={(i) => removePhoto('COVER', i)} />
      {Object.entries(sections).filter(([code]) => {
        const houseOnly = ['LIVING', 'BEDROOM', 'KITCHEN', 'BATHROOM', 'BALCONY'];
        if (houseOnly.includes(code)) return isHouse;
        if (code === 'PLOT') return isLand || !!selectedType?.has_land_details;
        return true;
      }).map(([code, label]) => (
        <PhotoSection key={code} title={label} files={photos[code] || []} onAdd={() => pick(code, true)} onRemove={(i) => removePhoto(code, i)} />
      ))}

      <TouchableOpacity style={[s.save, { backgroundColor: '#c89b3c' }]} disabled={saving} onPress={() => save(formMeta?.can_publish ? 'publish' : 'submit')}>
        <Text style={s.saveText}>{saving ? 'Saving…' : formMeta?.can_publish ? 'Save & publish' : 'Save & send for approval'}</Text>
      </TouchableOpacity>
      {formMeta?.can_publish && (
        <TouchableOpacity style={[s.save, { backgroundColor: '#0b1f3a' }]} disabled={saving} onPress={() => save('submit')}>
          <Text style={s.saveText}>Save & send for approval</Text>
        </TouchableOpacity>
      )}
    </ScrollView>
  );
}

function Field({ label, value, onChange, keyboard, multiline }: { label: string; value: string; onChange: (v: string) => void; keyboard?: any; multiline?: boolean }) {
  return (
    <View style={{ marginBottom: 10 }}>
      <Text style={s.label}>{label}</Text>
      <TextInput style={[s.input, multiline && { height: 90, textAlignVertical: 'top' }]} value={value} onChangeText={onChange} keyboardType={keyboard} multiline={multiline} />
    </View>
  );
}

function Chip({ label, active, onPress }: { label: string; active: boolean; onPress: () => void }) {
  return (
    <TouchableOpacity onPress={onPress} style={[s.chip, active && s.chipOn]}>
      <Text style={[s.chipText, active && s.chipTextOn]}>{label}</Text>
    </TouchableOpacity>
  );
}

function PhotoSection({ title, files, onAdd, onRemove }: { title: string; files: Photo[]; onAdd: () => void; onRemove: (i: number) => void }) {
  return (
    <View style={s.photoBox}>
      <View style={s.photoHead}>
        <Text style={s.photoTitle}>{title}</Text>
        <TouchableOpacity onPress={onAdd}><Text style={s.addPhoto}>Add photos</Text></TouchableOpacity>
      </View>
      <View style={s.thumbs}>
        {files.map((file, i) => (
          <TouchableOpacity key={file.uri + i} onPress={() => onRemove(i)}>
            <Image source={{ uri: file.uri }} style={s.thumb} />
          </TouchableOpacity>
        ))}
      </View>
      {!files.length ? <Text style={s.meta}>No photos yet.</Text> : <Text style={s.meta}>Tap a photo to remove it.</Text>}
    </View>
  );
}

const s = StyleSheet.create({
  wrap: { flex: 1, backgroundColor: '#f8fafc', padding: 14 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  h: { fontSize: 16, fontWeight: '800', color: '#0b1f3a', marginTop: 14, marginBottom: 8 },
  label: { fontSize: 12, fontWeight: '700', color: '#475569', marginBottom: 4 },
  input: { backgroundColor: '#fff', borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 10, paddingHorizontal: 12, paddingVertical: 10, marginBottom: 8 },
  row: { flexDirection: 'row', gap: 8, marginBottom: 8 },
  wrapRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 8 },
  chip: { borderWidth: 1, borderColor: '#e2e8f0', backgroundColor: '#fff', borderRadius: 999, paddingHorizontal: 12, paddingVertical: 8 },
  chipOn: { backgroundColor: '#0b1f3a', borderColor: '#0b1f3a' },
  chipText: { color: '#334155', fontWeight: '700', fontSize: 12 },
  chipTextOn: { color: '#fff' },
  seller: { backgroundColor: '#fff', borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 10, padding: 10, marginBottom: 6 },
  sellerOn: { borderColor: '#0b1f3a', backgroundColor: '#eef3f9' },
  sellerName: { fontWeight: '700', color: '#0b1f3a' },
  meta: { color: '#64748b', fontSize: 12, marginBottom: 8 },
  photoBox: { backgroundColor: '#fff', borderRadius: 12, padding: 12, marginBottom: 10, borderWidth: 1, borderColor: '#e2e8f0' },
  photoHead: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 8 },
  photoTitle: { fontWeight: '700', color: '#0b1f3a' },
  addPhoto: { color: '#c89b3c', fontWeight: '800' },
  thumbs: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  thumb: { width: 72, height: 72, borderRadius: 8 },
  save: { borderRadius: 12, padding: 14, alignItems: 'center', marginTop: 10 },
  saveText: { color: '#fff', fontWeight: '800' },
});
